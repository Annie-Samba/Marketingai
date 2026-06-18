<?php
// app/Http/Controllers/ChatController.php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\IntentService;
use App\Services\LLMService;
use App\Services\RAGService;
use App\Services\RecommendationEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
public function __construct(
    protected LLMService $llm,
    protected RAGService $rag,
    protected IntentService $intent,
    protected RecommendationEngine $recommendations
) {}

/**
 * Handle chat message (Main endpoint for conversational AI)
 */
public function sendMessage(Request $request)
{
    $request->validate([
        'message' => 'required|string|max:2000',
        'conversation_id' => 'nullable|exists:conversations,id',
    ]);

    $user = $request->user();
    $startTime = microtime(true);

    // TC03: Handle empty input
    if (empty(trim($request->message))) {
        return response()->json([
            'success' => false,
            'message' => 'Please enter a query to get started. For example, "Show my best performing campaign" or "How can I improve conversions?"',
            'suggestions' => $this->getQuickSuggestions($user),
        ]);
    }

    // Get or create conversation
    $conversation = $request->conversation_id
        ? Conversation::findOrFail($request->conversation_id)
        : $this->createConversation($user);

    // Add user message
    $conversation->addMessage('user', $request->message);
    $conversation->updateActivity();

    // Detect intent
    $intentData = $this->intent->detectIntent($request->message);
    $entities = $this->intent->extractEntities($request->message);

    Log::info('Intent Detection', [
        'intent' => $intentData,
        'entities' => $entities,
    ]);

    // Handle specific intents with direct responses (TC01, TC02)
    $directResponse = $this->handleDirectIntent(
        $user,
        $intentData['primary_intent'],
        $entities
    );

    if ($directResponse) {
        $assistantMessage = $conversation->addMessage(
            'assistant',
            $directResponse['content'],
            ['intent' => $intentData],
            $directResponse['sources'] ?? []
        );

        $assistantMessage->update([
            'response_time' => round(microtime(true) - $startTime, 3)
        ]);

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'message' => $directResponse['content'],
            'sources' => $directResponse['sources'] ?? [],
            'metadata' => [
                'intent' => $intentData,
                'response_time' => round(microtime(true) - $startTime, 3),
            ],
        ]);
    }

    // RAG: Retrieve context
    $context = $this->rag->retrieveContext($user, $request->message);

    // Prepare messages for LLM
    $messages = $this->prepareMessages($conversation, $request->message, $context);

    // Call LLM
    $llmResponse = $this->llm->chat($messages, $context);

    if (!$llmResponse['success']) {
        return response()->json([
            'success' => false,
            'message' => 'I apologize, but I encountered an error processing your request. Please try again.',
            'error' => $llmResponse['error'] ?? 'Unknown error',
        ], 500);
    }

    // Save assistant response
    $assistantMessage = $conversation->addMessage(
        'assistant',
        $llmResponse['content'],
        [
            'intent' => $intentData,
            'context_used' => count($context),
        ],
        $llmResponse['sources'] ?? []
    );

    $assistantMessage->update([
        'response_time' => $llmResponse['response_time']
    ]);

    // NFR-01: Check response time (<3 seconds)
    if ($llmResponse['response_time'] > 3.0) {
        Log::warning('Slow Response Time', [
            'response_time' => $llmResponse['response_time'],
            'conversation_id' => $conversation->id,
        ]);
    }

    return response()->json([
        'success' => true,
        'conversation_id' => $conversation->id,
        'message' => $llmResponse['content'],
        'sources' => $llmResponse['sources'] ?? [],
        'metadata' => [
            'intent' => $intentData,
            'response_time' => $llmResponse['response_time'],
            'context_items' => count($context),
        ],
    ]);
}

/**
 * Handle direct intents without LLM (faster responses)
 */
protected function handleDirectIntent($user, string $intent, array $entities): ?array
{
    switch ($intent) {
        case 'show_best_campaign': // TC01
            $campaign = $this->recommendations->getBestCampaign(
                $user,
                $entities['platforms'][0] ?? null
            );

            if (!$campaign) {
                return [
                    'content' => "I couldn't find any active campaigns in your account. Would you like to connect your advertising platforms?",
                    'sources' => [],
                ];
            }

            $roi = $campaign->roi;
            $content = "**Your top performing campaign:**\n\n";
            $content .= "📊 **{$campaign->name}** ({$campaign->platform})\n\n";
            $content .= "**Performance Metrics:**\n";
            $content .= "- **Conversions:** {$campaign->conversions}\n";
            $content .= "- **CTR:** {$campaign->ctr}%\n";
            $content .= "- **CPA:** KES " . number_format($campaign->cpa, 2) . "\n";
            $content .= "- **ROI:** " . number_format($roi, 1) . "%\n";
            $content .= "- **Budget Utilization:** " . number_format(($campaign->spend / $campaign->budget) * 100, 1) . "%\n\n";
            
            if ($roi > 100) {
                $content .= "✅ This campaign has excellent ROI. Consider increasing its budget.";
            }

            return [
                'content' => $content,
                'sources' => [
                    [
                        'type' => 'campaign',
                        'id' => $campaign->id,
                        'platform' => $campaign->platform,
                        'last_updated' => $campaign->last_synced_at?->diffForHumans(),
                    ],
                ],
            ];

        case 'improve_conversions': // TC02
            $recs = $this->recommendations->generateConversionRecommendations($user);

            if (empty($recs)) {
                return [
                    'content' => "Great news! Your campaigns are performing well. All conversion rates are above benchmarks. 🎉",
                    'sources' => [],
                ];
            }

            $content = "**Here are actionable recommendations to improve your conversions:**\n\n";
            
            foreach (array_slice($recs, 0, 3) as $index => $rec) {
                $content .= ($index + 1) . ". **{$rec->title}**\n";
                $content .= "   {$rec->description}\n\n";
                $content .= "   **Actions:**\n";
                foreach ($rec->actions as $action) {
                    $content .= "   - {$action}\n";
                }
                $content .= "\n";
            }

            return [
                'content' => $content,
                'sources' => array_map(fn($rec) => [
                    'type' => 'recommendation',
                    'id' => $rec->id,
                    'confidence' => $rec->confidence_score,
                ], $recs),
            ];

        default:
            return null;
    }
}

/**
 * Prepare messages for LLM with context
 */
protected function prepareMessages(Conversation $conversation, string $newMessage, array $context): array
{
    $messages = [
        [
            'role' => 'system',
            'content' => $this->getSystemPrompt($context),
        ],
    ];

    // Add conversation history (last 5 messages)
    $history = $conversation->messages()
        ->latest()
        ->limit(5)
        ->get()
        ->reverse();

    foreach ($history as $msg) {
        if (in_array($msg->role, ['user', 'assistant'])) {
            $messages[] = [
                'role' => $msg->role,
                'content' => $msg->content,
            ];
        }
    }

    // Add new user message
    $messages[] = [
        'role' => 'user',
        'content' => $newMessage,
    ];

    return $messages;
}

/**
 * System prompt with marketing context
 */
protected function getSystemPrompt(array $context): string
{
    $prompt = "You are an expert AI marketing assistant specialized in helping advertising agencies and marketers in Kenya analyze campaign performance and make data-driven decisions.\n\n";
    
    $prompt .= "**Your capabilities:**\n";
    $prompt .= "- Analyze campaign data from Google Ads, Meta, TikTok, and Instagram\n";
    $prompt .= "- Provide actionable recommendations to improve ROI\n";
    $prompt .= "- Generate insights on audience targeting, budget optimization, and content performance\n";
    $prompt .= "- Create clear, client-ready reports\n\n";
    
    $prompt .= "**Guidelines:**\n";
    $prompt .= "- Always cite your sources when referencing specific data\n";
    $prompt .= "- Be concise but comprehensive\n";
    $prompt .= "- Use KES (Kenyan Shillings) for monetary values\n";
    $prompt .= "- Provide specific, actionable advice\n";
    $prompt .= "- If data is insufficient, ask clarifying questions\n\n";

    if (!empty($context)) {
        $prompt .= "**Relevant context for this query:**\n";
        foreach ($context as $item) {
            $prompt .= "- {$item['content']}\n";
        }
        $prompt .= "\n";
    }

    return $prompt;
}

/**
 * Create new conversation
 */
protected function createConversation($user): Conversation
{
    return Conversation::create([
        'user_id' => $user->id,
        'title' => 'New Conversation',
    ]);
}

/**
 * Get quick action suggestions
 */
protected function getQuickSuggestions($user): array
{
    return [
        "Show my best performing campaign",
        "How can I improve conversions?",
        "Generate a report for last month",
        "What's my average cost per acquisition?",
    ];
}

/**
 * Get conversation history
 */
public function getConversation(Request $request, $id)
{
    $conversation = Conversation::with('messages')
        ->where('user_id', $request->user()->id)
        ->findOrFail($id);

    return response()->json([
        'success' => true,
        'conversation' => $conversation,
    ]);
}

/**
 * List all conversations
 */
public function listConversations(Request $request)
{
    $conversations = $request->user()
        ->conversations()
        ->latest('last_activity_at')
        ->paginate(20);

    return response()->json($conversations);
}

/**
 * Alias for getConversations (API route)
 */
public function getConversations(Request $request)
{
    return $this->listConversations($request);
}

/**
 * Delete a conversation
 */
public function deleteConversation(Request $request, $id)
{
    $conversation = Conversation::where('user_id', $request->user()->id)
        ->findOrFail($id);
    
    $conversation->delete();

    return response()->json([
        'success' => true,
        'message' => 'Conversation deleted successfully',
    ]);
}
}
