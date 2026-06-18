<?php
// app/Http/Controllers/CampaignController.php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
/**
 * List user's campaigns
 */
public function index(Request $request)
{
    $query = $request->user()->campaigns();

    // Filter by platform
    if ($request->has('platform')) {
        $query->where('platform', $request->platform);
    }

    // Filter by status
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }

    // Sort by performance
    if ($request->sort === 'performance') {
        $query->orderByDesc(DB::raw('(conversions / NULLIF(spend, 0))'));
    } else {
        $query->latest('last_synced_at');
    }

    $campaigns = $query->paginate(15);

    return response()->json($campaigns);
}

/**
 * Get single campaign details
 */
public function show(Request $request, Campaign $campaign)
{
    $this->authorize('view', $campaign);

    $campaign->load('recommendations');

    return response()->json([
        'success' => true,
        'campaign' => $campaign,
        'metrics' => [
            'performance_score' => $campaign->performance_score,
            'roi' => $campaign->roi,
            'conversion_rate' => $campaign->clicks > 0 
                ? round(($campaign->conversions / $campaign->clicks) * 100, 2)
                : 0,
        ],
    ]);
}

/**
 * Sync campaigns from platforms
 */
public function sync(Request $request)
{
    // This would trigger background jobs to fetch from APIs
    // See Phase 6 for implementation
    
    return response()->json([
        'success' => true,
        'message' => 'Campaign sync initiated',
    ]);
}
}