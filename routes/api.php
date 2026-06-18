<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DataImportController;
use App\Http\Controllers\MockDataController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Using web middleware for session-based auth (since you're not using API tokens)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });

    // Dashboard stats
    Route::get('/dashboard/stats', function (Request $request) {
        $user = $request->user();
        $campaigns = $user->campaigns()->get();
        
        // Calculate average ROI
        $campaignsWithRoi = $campaigns->map(function($campaign) {
            $revenue = $campaign->conversions * ($campaign->cpa > 0 ? $campaign->cpa * 2 : 100);
            return $campaign->spend > 0 ? (($revenue - $campaign->spend) / $campaign->spend) * 100 : 0;
        });
        
        return response()->json([
            'total_campaigns' => $campaigns->count(),
            'active_campaigns' => $campaigns->where('status', 'active')->count(),
            'total_spend' => $campaigns->sum('spend'),
            'total_conversions' => $campaigns->sum('conversions'),
            'avg_ctr' => round($campaigns->avg('ctr') ?? 0, 2),
            'avg_roi' => round($campaignsWithRoi->avg() ?? 0, 2),
        ]);
    });

    // Chat endpoints (Main AI functionality)
    Route::prefix('chat')->group(function () {
        Route::post('/message', [ChatController::class, 'sendMessage']);
        Route::get('/conversations', [ChatController::class, 'getConversations']);
        Route::get('/conversations/{id}', [ChatController::class, 'getConversation']);
        Route::delete('/conversations/{id}', [ChatController::class, 'deleteConversation']);
    });

    // Campaigns
    Route::get('/campaigns', [CampaignController::class, 'index']);
    Route::get('/campaigns/{id}', [CampaignController::class, 'show']);
    Route::post('/campaigns/upload', [CampaignController::class, 'upload']);
    Route::post('/campaigns/sync-mock', [MockDataController::class, 'syncMockCampaigns']);
    
    // Data Import (CSV uploads)
    Route::get('/campaigns/import/template', [DataImportController::class, 'downloadTemplate']);
    Route::post('/campaigns/import', [DataImportController::class, 'uploadCampaigns']);

    // Recommendations
    Route::get('/recommendations', [RecommendationController::class, 'index']);
    Route::get('/recommendations/{id}', [RecommendationController::class, 'show']);
    Route::post('/recommendations/{id}/accept', [RecommendationController::class, 'accept']);
    Route::post('/recommendations/{id}/reject', [RecommendationController::class, 'reject']);
    
    // Reports
    Route::get('/reports', [ReportController::class, 'index']);
    Route::post('/reports/generate', [ReportController::class, 'generate']);
    Route::get('/reports/{id}', [ReportController::class, 'show']);
    Route::get('/reports/{id}/download', [ReportController::class, 'download']);
});
