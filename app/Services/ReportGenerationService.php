<?php
// app/Services/ReportGenerationService.php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Models\Campaign;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ReportGenerationService
{
/**
 * Generate campaign performance report (FR-02)
 */
public function generateCampaignReport(User $user, array $filters): Report
{
    $report = Report::create([
        'user_id' => $user->id,
        'conversation_id' => $filters['conversation_id'] ?? null,
        'title' => $filters['title'] ?? 'Campaign Performance Report',
        'type' => $filters['type'] ?? 'campaign_summary',
        'filters' => $filters,
        'content' => [],
        'status' => 'generating',
    ]);

    try {
        // Gather campaign data
        $campaigns = $this->getCampaignsForReport($user, $filters);
        $summary = $this->calculateSummaryMetrics($campaigns);
        $insights = $this->generateInsights($campaigns, $summary);

        $content = [
            'summary' => $summary,
            'campaigns' => $campaigns->map(function ($campaign) {
                return [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'platform' => $campaign->platform,
                    'status' => $campaign->status,
                    'metrics' => [
                        'budget' => $campaign->budget,
                        'spend' => $campaign->spend,
                        'impressions' => $campaign->impressions,
                        'clicks' => $campaign->clicks,
                        'conversions' => $campaign->conversions,
                        'ctr' => $campaign->ctr,
                        'cpc' => $campaign->cpc,
                        'cpa' => $campaign->cpa,
                        'roi' => $campaign->roi,
                    ],
                ];
            }),
            'insights' => $insights,
            'generated_at' => now()->toDateTimeString(),
        ];

        // Generate PDF
        $filePath = $this->generatePDF($report, $content);

        $report->update([
            'content' => $content,
            'file_path' => $filePath,
            'status' => 'completed',
        ]);

        return $report->fresh();

    } catch (\Exception $e) {
        $report->update(['status' => 'failed']);
        throw $e;
    }
}

/**
 * Get campaigns based on filters
 */
protected function getCampaignsForReport(User $user, array $filters)
{
    $query = $user->campaigns();

    // Date range filter
    if (!empty($filters['date_from'])) {
        $query->where('created_at', '>=', $filters['date_from']);
    }
    if (!empty($filters['date_to'])) {
        $query->where('created_at', '<=', $filters['date_to']);
    }

    // Platform filter
    if (!empty($filters['platforms'])) {
        $query->whereIn('platform', $filters['platforms']);
    }

    // Status filter
    if (!empty($filters['status'])) {
        $query->where('status', $filters['status']);
    }

    // Campaign IDs filter
    if (!empty($filters['campaign_ids'])) {
        $query->whereIn('id', $filters['campaign_ids']);
    }

    return $query->get();
}

/**
 * Calculate summary metrics
 */
protected function calculateSummaryMetrics($campaigns): array
{
    $totalBudget = $campaigns->sum('budget');
    $totalSpend = $campaigns->sum('spend');
    $totalImpressions = $campaigns->sum('impressions');
    $totalClicks = $campaigns->sum('clicks');
    $totalConversions = $campaigns->sum('conversions');

    $avgCTR = $totalImpressions > 0 ? ($totalClicks / $totalImpressions) * 100 : 0;
    $avgCPC = $totalClicks > 0 ? $totalSpend / $totalClicks : 0;
    $avgCPA = $totalConversions > 0 ? $totalSpend / $totalConversions : 0;

    // Calculate ROI (assuming avg conversion value of KES 5000)
    $avgConversionValue = 5000;
    $totalRevenue = $totalConversions * $avgConversionValue;
    $roi = $totalSpend > 0 ? (($totalRevenue - $totalSpend) / $totalSpend) * 100 : 0;

    return [
        'total_campaigns' => $campaigns->count(),
        'active_campaigns' => $campaigns->where('status', 'active')->count(),
        'total_budget' => round($totalBudget, 2),
        'total_spend' => round($totalSpend, 2),
        'budget_utilization' => $totalBudget > 0 ? round(($totalSpend / $totalBudget) * 100, 1) : 0,
        'total_impressions' => $totalImpressions,
        'total_clicks' => $totalClicks,
        'total_conversions' => $totalConversions,
        'avg_ctr' => round($avgCTR, 2),
        'avg_cpc' => round($avgCPC, 2),
        'avg_cpa' => round($avgCPA, 2),
        'roi' => round($roi, 1),
        'total_revenue' => round($totalRevenue, 2),
    ];
}

/**
 * Generate insights from campaign data
 */
protected function generateInsights($campaigns, array $summary): array
{
    $insights = [];

    // Best performing campaign
    $bestCampaign = $campaigns->sortByDesc(function ($campaign) {
        return $campaign->conversions / max($campaign->spend, 1);
    })->first();

    if ($bestCampaign) {
        $insights[] = [
            'type' => 'success',
            'title' => 'Top Performer',
            'message' => "'{$bestCampaign->name}' delivered the best ROI at " . 
                        round($bestCampaign->roi, 1) . "% with {$bestCampaign->conversions} conversions.",
        ];
    }

    // Budget utilization insight
    if ($summary['budget_utilization'] < 60) {
        $insights[] = [
            'type' => 'warning',
            'title' => 'Low Budget Utilization',
            'message' => "Only {$summary['budget_utilization']}% of allocated budget has been spent. Consider reallocating or extending campaigns.",
        ];
    }

    // CTR insight
    if ($summary['avg_ctr'] < 1.5) {
        $insights[] = [
            'type' => 'alert',
            'title' => 'CTR Below Benchmark',
            'message' => "Average CTR of {$summary['avg_ctr']}% is below industry standard (2-3%). Review ad creative and targeting.",
        ];
    }

    // High performing platform
    $platformPerformance = $campaigns->groupBy('platform')->map(function ($group) {
        return $group->sum('conversions');
    })->sortDesc();

    if ($platformPerformance->isNotEmpty()) {
        $topPlatform = $platformPerformance->keys()->first();
        $insights[] = [
            'type' => 'info',
            'title' => 'Platform Performance',
            'message' => ucfirst(str_replace('_', ' ', $topPlatform)) . 
                        " is your highest converting platform with " . 
                        $platformPerformance->first() . " total conversions.",
        ];
    }

    return $insights;
}

/**
 * Generate PDF from report content
 */
protected function generatePDF(Report $report, array $content): string
{
    $pdf = Pdf::loadView('reports.campaign-report', [
        'report' => $report,
        'content' => $content,
    ]);

    $filename = 'reports/' . $report->id . '_' . time() . '.pdf';
    Storage::put('public/' . $filename, $pdf->output());

    return $filename;
}

/**
 * Generate DOCX export (simplified - you can enhance with PHPWord)
 */
public function generateDocx(Report $report): string
{
    // For thesis purposes, you can implement basic DOCX or just offer PDF
    // Using phpoffice/phpword if needed
    throw new \Exception('DOCX export not yet implemented');
}
}