<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MockDataController extends Controller
{
    /**
     * Sync mock campaign data for testing purposes
     * This simulates fetching data from ad platforms
     */
    public function syncMockCampaigns(Request $request)
    {
        $user = $request->user();
        $count = $request->input('count', 10);
        
        $platforms = ['google_ads', 'meta', 'facebook', 'instagram', 'tiktok'];
        $statuses = ['active', 'paused', 'ended'];
        $campaignTypes = [
            'Brand Awareness',
            'Lead Generation',
            'E-commerce Sales',
            'App Installs',
            'Traffic',
            'Engagement',
            'Video Views',
            'Conversions',
        ];
        
        $created = [];
        
        for ($i = 0; $i < $count; $i++) {
            $platform = $platforms[array_rand($platforms)];
            $status = $statuses[array_rand($statuses)];
            $type = $campaignTypes[array_rand($campaignTypes)];
            
            // Generate realistic metrics
            $budget = rand(10000, 100000);
            $spend = rand(5000, $budget);
            $impressions = rand(50000, 500000);
            $clicks = rand(1000, 15000);
            $conversions = rand(50, 500);
            $ctr = $impressions > 0 ? ($clicks / $impressions) * 100 : 0;
            $cpc = $clicks > 0 ? $spend / $clicks : 0;
            $cpa = $conversions > 0 ? $spend / $conversions : 0;
            
            // Calculate ROI
            $avgConversionValue = rand(3000, 10000);
            $revenue = $conversions * $avgConversionValue;
            $roi = $spend > 0 ? (($revenue - $spend) / $spend) * 100 : 0;
            
            $campaign = Campaign::create([
                'user_id' => $user->id,
                'name' => $type . ' - ' . ucfirst($platform) . ' ' . date('M Y'),
                'platform' => $platform,
                'status' => $status,
                'budget' => $budget,
                'spend' => $spend,
                'impressions' => $impressions,
                'clicks' => $clicks,
                'conversions' => $conversions,
                'ctr' => round($ctr, 2),
                'cpc' => round($cpc, 2),
                'cpa' => round($cpa, 2),
                'external_id' => 'mock_' . Str::random(12),
                'last_synced_at' => now(),
                'start_date' => now()->subDays(rand(30, 90)),
                'end_date' => $status === 'ended' ? now()->subDays(rand(1, 10)) : null,
            ]);
            
            $created[] = $campaign;
            
            // Create recommendations for some campaigns with poor performance
            if ($ctr < 2.0 || $cpa > 150 || $roi < 50) {
                $this->createMockRecommendation($campaign, $ctr, $cpa, $roi);
            }
        }
        
        return response()->json([
            'success' => true,
            'message' => "Created {$count} mock campaigns",
            'campaigns' => $created,
        ]);
    }
    
    /**
     * Create mock recommendations based on campaign performance
     */
    protected function createMockRecommendation($campaign, $ctr, $cpa, $roi)
    {
        $recommendations = [];
        
        // Low CTR recommendation
        if ($ctr < 2.0) {
            $recommendations[] = [
                'type' => 'content_improvement',
                'title' => 'Improve Ad Creative',
                'description' => "Your CTR of {$ctr}% is below the industry average of 2-3%. Consider testing new ad copy and creative elements.",
                'priority' => 'high',
                'impact_score' => 8.5,
                'confidence_score' => 0.85,
            ];
        }
        
        // High CPA recommendation
        if ($cpa > 150) {
            $recommendations[] = [
                'type' => 'audience_targeting',
                'title' => 'Refine Audience Targeting',
                'description' => "CPA of KES {$cpa} is high. Review audience segments and exclude non-converting demographics.",
                'priority' => 'high',
                'impact_score' => 7.8,
                'confidence_score' => 0.82,
            ];
        }
        
        // Low ROI recommendation
        if ($roi < 50) {
            $recommendations[] = [
                'type' => 'budget_optimization',
                'title' => 'Optimize Budget Allocation',
                'description' => "ROI of {$roi}% is below target. Consider reallocating budget to better-performing campaigns.",
                'priority' => 'medium',
                'impact_score' => 7.2,
                'confidence_score' => 0.78,
            ];
        }
        
        foreach ($recommendations as $rec) {
            Recommendation::create([
                'user_id' => $campaign->user_id,
                'campaign_id' => $campaign->id,
                'type' => $rec['type'],
                'title' => $rec['title'],
                'description' => $rec['description'],
                'priority' => $rec['priority'],
                'impact_score' => $rec['impact_score'],
                'confidence_score' => $rec['confidence_score'],
                'status' => 'pending',
                'metadata' => [
                    'current_ctr' => $ctr,
                    'current_cpa' => $cpa,
                    'current_roi' => $roi,
                ],
            ]);
        }
    }
}
