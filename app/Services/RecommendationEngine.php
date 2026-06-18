<?php
// app/Services/RecommendationEngine.php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecommendationEngine
{
/**
 * Generate recommendations for improving conversions (TC02)
 */
public function generateConversionRecommendations(User $user): array
{
    $recommendations = [];
    
    // Get underperforming campaigns
    $campaigns = $user->campaigns()
        ->where('status', 'active')
        ->whereRaw('(conversions / clicks) * 100 < 2') // Low conversion rate
        ->get();

    foreach ($campaigns as $campaign) {
        $recommendations[] = $this->createRecommendation(
            $user,
            $campaign,
            'conversion_optimization',
            "Improve conversion rate for '{$campaign->name}'",
            $this->analyzeConversionIssues($campaign),
            0.85
        );
    }

    return $recommendations;
}

/**
 * Analyze specific conversion issues
 */
protected function analyzeConversionIssues(Campaign $campaign): array
{
    $issues = [];
    $actions = [];
    $data = [];

    // Low CTR issue
    if ($campaign->ctr < 1.0) {
        $issues[] = "Click-through rate ({$campaign->ctr}%) is below industry average (2-3%)";
        $actions[] = "Test new ad copy with stronger call-to-action";
        $actions[] = "Review and refine audience targeting";
        $data['current_ctr'] = $campaign->ctr;
        $data['benchmark_ctr'] = 2.5;
    }

    // High CPA issue
    $targetCPA = $campaign->budget / 50; // Example target
    if ($campaign->cpa > $targetCPA) {
        $issues[] = "Cost per acquisition (KES {$campaign->cpa}) exceeds target (KES {$targetCPA})";
        $actions[] = "Pause underperforming ad placements";
        $actions[] = "Optimize bidding strategy for conversions";
        $data['current_cpa'] = $campaign->cpa;
        $data['target_cpa'] = $targetCPA;
    }

    // Low conversion rate
    $conversionRate = $campaign->clicks > 0 ? ($campaign->conversions / $campaign->clicks) * 100 : 0;
    if ($conversionRate < 2) {
        $issues[] = "Conversion rate ({$conversionRate}%) suggests landing page issues";
        $actions[] = "A/B test landing page design and messaging";
        $actions[] = "Simplify conversion funnel";
        $data['conversion_rate'] = round($conversionRate, 2);
    }

    return [
        'description' => implode('. ', $issues),
        'actions' => $actions,
        'supporting_data' => $data,
    ];
}

/**
 * Create recommendation record
 */
protected function createRecommendation(
    User $user,
    Campaign $campaign,
    string $type,
    string $title,
    array $analysis,
    float $confidence
): Recommendation {
    return Recommendation::create([
        'user_id' => $user->id,
        'campaign_id' => $campaign->id,
        'type' => $type,
        'title' => $title,
        'description' => $analysis['description'],
        'actions' => $analysis['actions'],
        'confidence_score' => $confidence,
        'supporting_data' => $analysis['supporting_data'],
        'status' => 'pending',
    ]);
}

/**
 * Get best performing campaign (TC01)
 */
public function getBestCampaign(User $user, ?string $platform = null): ?Campaign
{
    $query = $user->campaigns()
        ->where('status', 'active');

    if ($platform) {
        $query->where('platform', $platform);
    }

    return $query->orderByDesc(
        DB::raw('(conversions / NULLIF(spend, 0)) * 100')
    )->first();
}
}