<?php
// app/Services/LLMService.php (With Mock Fallback)

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LLMService
{
protected string $endpoint;
protected bool $useMock;

public function __construct()
{
    $this->endpoint = config('services.llm.endpoint', 'http://localhost:8000');
    $this->useMock = config('services.llm.use_mock', false);
}

/**
 * Generate chat completion
 */
public function chat(array $messages, array $context = []): array
{
    $startTime = microtime(true);
    
    // Use mock for testing
    if ($this->useMock || !$this->isLLMAvailable()) {
        return $this->mockChatResponse($messages, $context, $startTime);
    }

    try {
        $response = Http::timeout(30)
            ->post("{$this->endpoint}/chat", [
                'messages' => $messages,
                'context' => $context,
                'temperature' => 0.7,
                'max_tokens' => 1024,
            ]);

        if ($response->successful()) {
            $data = $response->json();
            
            return [
                'success' => true,
                'content' => $data['content'] ?? '',
                'sources' => $data['sources'] ?? [],
                'metadata' => $data['metadata'] ?? [],
                'response_time' => round(microtime(true) - $startTime, 3),
            ];
        }

        // Fallback to mock on error
        Log::warning('LLM API failed, using mock response');
        return $this->mockChatResponse($messages, $context, $startTime);
        
    } catch (\Exception $e) {
        Log::error('LLM Service Error', [
            'error' => $e->getMessage(),
        ]);

        return $this->mockChatResponse($messages, $context, $startTime);
    }
}

/**
 * Generate embeddings (not used in keyword approach, but kept for interface)
 */
public function embed(string $text): ?array
{
    // Not implemented for keyword-based approach
    return null;
}

/**
 * Check if LLM endpoint is available
 */
protected function isLLMAvailable(): bool
{
    try {
        $response = Http::timeout(2)->get($this->endpoint . '/health');
        return $response->successful();
    } catch (\Exception $e) {
        return false;
    }
}

/**
 * Mock chat response for testing/demo
 */
protected function mockChatResponse(array $messages, array $context, float $startTime): array
{
    $lastMessage = end($messages);
    $userQuery = $lastMessage['content'] ?? '';

    // Extract context information
    $contextSummary = $this->summarizeContext($context);

    // Generate a simple template response
    $response = $this->generateTemplateResponse($userQuery, $contextSummary);

    return [
        'success' => true,
        'content' => $response,
        'sources' => array_map(fn($ctx) => $ctx['source'] ?? [], $context),
        'metadata' => [
            'mock' => true,
            'context_items' => count($context),
        ],
        'response_time' => round(microtime(true) - $startTime, 3),
    ];
}

/**
 * Summarize context for mock response
 */
protected function summarizeContext(array $context): array
{
    $summary = [
        'campaigns' => [],
        'has_summary' => false,
    ];

    foreach ($context as $item) {
        if ($item['metadata']['type'] === 'campaign') {
            $summary['campaigns'][] = $item['metadata']['name'];
        } elseif ($item['metadata']['type'] === 'summary_stats') {
            $summary['has_summary'] = true;
        }
    }

    return $summary;
}

/**
 * Generate template-based response
 */
protected function generateTemplateResponse(string $query, array $context): string
{
    $query = strtolower($query);

    if (str_contains($query, 'best') || str_contains($query, 'top')) {
        return $this->generateBestCampaignResponse($context);
    }

    if (str_contains($query, 'improve') || str_contains($query, 'optimize')) {
        return $this->generateOptimizationResponse($context);
    }

    if (str_contains($query, 'summary') || str_contains($query, 'overview')) {
        return $this->generateSummaryResponse($context);
    }

    // Default response
    return $this->generateDefaultResponse($context);
}

protected function generateBestCampaignResponse(array $context): string
{
    if (!empty($context['campaigns'])) {
        $campaignName = $context['campaigns'][0];
        return "Based on the performance data, **'{$campaignName}'** is currently your top-performing campaign. It shows strong ROI and conversion metrics. Would you like a detailed breakdown of its performance?";
    }

    return "I can help you identify your best-performing campaigns. Please ensure you have campaign data uploaded to get specific insights.";
}

protected function generateOptimizationResponse(array $context): string
{
    if (!empty($context['campaigns'])) {
        return "I've analyzed your campaigns and here are some recommendations:\n\n" .
               "1. **Increase budget** for high-performing campaigns to maximize ROI\n" .
               "2. **Review targeting** for campaigns with low CTR (<1%)\n" .
               "3. **A/B test** ad creatives to improve conversion rates\n" .
               "4. **Pause or optimize** underperforming campaigns to reduce wasted spend\n\n" .
               "Would you like specific recommendations for any particular campaign?";
    }

    return "To provide optimization recommendations, I'll need to analyze your campaign data. Please upload your campaign performance data or connect your advertising platforms.";
}

protected function generateSummaryResponse(array $context): string
{
    if ($context['has_summary']) {
        return "Here's your campaign performance summary:\n\n" .
               "Your account shows good overall performance with opportunities for optimization. " .
               "I recommend focusing on scaling your top performers and addressing underperforming campaigns. " .
               "Would you like me to generate a detailed report?";
    }

    return "I can provide a comprehensive summary of your campaigns. Please ensure you have campaign data available.";
}

protected function generateDefaultResponse(array $context): string
{
    return "I'm here to help you analyze your marketing campaigns and provide actionable insights. " .
           "I can help you with:\n\n" .
           "- **Campaign Performance Analysis**: Identify top and underperforming campaigns\n" .
           "- **Optimization Recommendations**: Get specific advice to improve ROI\n" .
           "- **Report Generation**: Create detailed performance reports\n" .
           "- **Budget Analysis**: Understand your spending and budget utilization\n\n" .
           "What would you like to know about your campaigns?";
}
}