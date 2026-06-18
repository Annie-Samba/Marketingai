<?php
// app/Services/RAGService.php (Final Version)

namespace App\Services;

use App\Models\Campaign;
use App\Models\User;
use App\Models\Embedding;
use Illuminate\Support\Facades\Log;

class RAGService
{
protected LLMService $llmService;

public function __construct(LLMService $llmService)
{
    $this->llmService = $llmService;
}

/**
 * Retrieve relevant context for user query
 * Uses keyword-based search with MySQL
 */
public function retrieveContext(User $user, string $query): array
{
    Log::info('RAG Context Retrieval', [
        'user_id' => $user->id,
        'query' => $query,
    ]);

    $context = [];
    
    // Extract keywords and intent
    $keywords = $this->extractKeywords($query);
    $intent = $this->detectQueryIntent($query);

    // Search campaigns based on intent
    $campaigns = $this->searchCampaigns($user, $keywords, $query, $intent);
    
    foreach ($campaigns as $campaign) {
        $context[] = [
            'content' => $this->formatCampaignData($campaign),
            'metadata' => [
                'type' => 'campaign',
                'platform' => $campaign->platform,
                'name' => $campaign->name,
                'id' => $campaign->id,
            ],
            'source' => [
                'type' => 'campaign',
                'id' => $campaign->id,
                'platform' => $campaign->platform,
                'last_updated' => $campaign->last_synced_at?->diffForHumans(),
            ],
            'relevance' => 0.85,
        ];
    }

    // Add summary statistics if relevant
    if ($this->needsSummaryStats($intent, $keywords)) {
        $context[] = [
            'content' => $this->getUserSummaryStats($user),
            'metadata' => [
                'type' => 'summary_stats',
            ],
            'source' => [
                'type' => 'aggregate',
                'id' => 'summary',
            ],
            'relevance' => 0.9,
        ];
    }

    Log::info('RAG Context Retrieved', [
        'context_items' => count($context),
        'intent' => $intent,
    ]);

    return $context;
}

/**
 * Search campaigns using MySQL pattern matching
 */
protected function searchCampaigns(User $user, array $keywords, string $query, string $intent): \Illuminate\Database\Eloquent\Collection
{
    $queryBuilder = $user->campaigns();

    // Apply filters based on intent
    switch ($intent) {
        case 'best_performing':
            $queryBuilder->where('status', 'active')
                ->orderByRaw('(conversions / NULLIF(spend, 0)) DESC');
            break;

        case 'worst_performing':
            $queryBuilder->where('status', 'active')
                ->where('spend', '>', 0)
                ->orderByRaw('(conversions / NULLIF(spend, 0)) ASC');
            break;

        case 'budget_analysis':
            $queryBuilder->where('budget', '>', 0)
                ->orderBy('budget', 'DESC');
            break;

        case 'recent':
            $queryBuilder->latest('last_synced_at');
            break;

        default:
            // General search by name/platform
            if (!empty($query)) {
                $searchTerm = '%' . $query . '%';
                $queryBuilder->where(function($q) use ($searchTerm) {
                    $q->where('name', 'LIKE', $searchTerm)
                      ->orWhere('platform', 'LIKE', $searchTerm);
                });
            }

            // Add keyword filters
            foreach ($keywords as $keyword) {
                $queryBuilder->orWhere('name', 'LIKE', "%{$keyword}%");
            }

            $queryBuilder->latest('last_synced_at');
    }

    return $queryBuilder->limit(5)->get();
}

/**
 * Detect query intent from patterns
 */
protected function detectQueryIntent(string $query): string
{
    $query = strtolower($query);

    $intentPatterns = [
        'best_performing' => ['best', 'top', 'highest', 'performing', 'great'],
        'worst_performing' => ['worst', 'lowest', 'poor', 'underperform', 'bad'],
        'budget_analysis' => ['budget', 'spend', 'spending', 'cost', 'expensive'],
        'conversion_optimization' => ['conversion', 'improve', 'increase', 'optimize', 'boost'],
        'summary' => ['summary', 'overview', 'total', 'aggregate', 'all'],
        'recent' => ['recent', 'latest', 'new', 'current'],
    ];

    foreach ($intentPatterns as $intent => $patterns) {
        foreach ($patterns as $pattern) {
            if (str_contains($query, $pattern)) {
                return $intent;
            }
        }
    }

    return 'general';
}

/**
 * Extract relevant keywords from query
 */
protected function extractKeywords(string $query): array
{
    $query = strtolower($query);
    
    $keywords = [
        // Campaign-related
        'campaign', 'campaigns',
        
        // Metrics
        'performance', 'conversion', 'conversions', 'roi', 'roas',
        'ctr', 'cpc', 'cpa', 'clicks', 'impressions', 'reach',
        'budget', 'spend', 'cost',
        
        // Platforms
        'google', 'meta', 'facebook', 'instagram', 'tiktok', 'ads',
        
        // Actions
        'improve', 'optimize', 'increase', 'decrease', 'reduce',
        'recommendation', 'suggest', 'advice',
        
        // Status
        'active', 'paused', 'completed', 'running',
        
        // Performance indicators
        'best', 'worst', 'top', 'bottom', 'high', 'low',
    ];

    return array_filter($keywords, fn($k) => str_contains($query, $k));
}

/**
 * Check if query needs summary statistics
 */
protected function needsSummaryStats(string $intent, array $keywords): bool
{
    return in_array($intent, ['summary', 'general']) ||
           !empty(array_intersect($keywords, ['total', 'all', 'summary', 'overview']));
}

/**
 * Get user's summary statistics
 */
protected function getUserSummaryStats(User $user): string
{
    $campaigns = $user->campaigns;
    
    $totalBudget = $campaigns->sum('budget');
    $totalSpend = $campaigns->sum('spend');
    $totalConversions = $campaigns->sum('conversions');
    $activeCampaigns = $campaigns->where('status', 'active')->count();

    return sprintf(
        "Account Summary: %d total campaigns (%d active), Total Budget: KES %s, Total Spend: KES %s, Total Conversions: %d, Average ROI: %s%%",
        $campaigns->count(),
        $activeCampaigns,
        number_format($totalBudget, 2),
        number_format($totalSpend, 2),
        $totalConversions,
        $totalSpend > 0 ? number_format((($totalConversions * 5000 - $totalSpend) / $totalSpend) * 100, 1) : '0'
    );
}

/**
 * Format campaign data for context
 */
protected function formatCampaignData(Campaign $campaign): string
{
    $roi = $campaign->roi;
    $conversionRate = $campaign->clicks > 0 
        ? round(($campaign->conversions / $campaign->clicks) * 100, 2) 
        : 0;

    return sprintf(
        "Campaign: '%s' | Platform: %s | Status: %s | Budget: KES %s | Spend: KES %s (%.1f%% utilized) | Impressions: %s | Clicks: %d | CTR: %s%% | Conversions: %d | Conversion Rate: %s%% | CPC: KES %s | CPA: KES %s | ROI: %s%%",
        $campaign->name,
        ucfirst($campaign->platform),
        ucfirst($campaign->status),
        number_format($campaign->budget, 2),
        number_format($campaign->spend, 2),
        $campaign->budget > 0 ? ($campaign->spend / $campaign->budget) * 100 : 0,
        number_format($campaign->impressions),
        $campaign->clicks,
        $campaign->ctr,
        $campaign->conversions,
        $conversionRate,
        number_format($campaign->cpc, 2),
        number_format($campaign->cpa, 2),
        number_format($roi, 1)
    );
}
}