<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Guest routes (not logged in)
Route::middleware('guest')->group(function () {
    Route::inertia('/', 'Login')->name('login');
    Route::inertia('/register', 'Register')->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $campaigns = $user->campaigns();
        
        // Calculate average ROI from campaigns
        $campaignsWithRoi = $user->campaigns()->get()->map(function($campaign) {
            // ROI = ((Conversions * Average Order Value) - Spend) / Spend * 100
            // For demo purposes, assume average conversion value or calculate based on CPA
            $revenue = $campaign->conversions * ($campaign->cpa > 0 ? $campaign->cpa * 2 : 100);
            $roi = $campaign->spend > 0 ? (($revenue - $campaign->spend) / $campaign->spend) * 100 : 0;
            return $roi;
        });
        
        $avgRoi = $campaignsWithRoi->avg() ?? 0;
        
        return inertia('Dashboard', [
            'stats' => [
                'total_campaigns' => $campaigns->count(),
                'active_campaigns' => $campaigns->where('status', 'active')->count(),
                'total_spend' => $campaigns->sum('spend'),
                'total_conversions' => $campaigns->sum('conversions'),
                'avg_ctr' => round($campaigns->avg('ctr') ?? 0, 2),
                'avg_roi' => round($avgRoi, 2),
            ],
            'recentCampaigns' => $user->campaigns()
                ->latest()
                ->limit(5)
                ->get()
                ->map(function($campaign) {
                    $revenue = $campaign->conversions * ($campaign->cpa > 0 ? $campaign->cpa * 2 : 100);
                    $roi = $campaign->spend > 0 ? (($revenue - $campaign->spend) / $campaign->spend) * 100 : 0;
                    
                    return [
                        'id' => $campaign->id,
                        'name' => $campaign->name,
                        'platform' => $campaign->platform,
                        'status' => $campaign->status,
                        'spend' => $campaign->spend,
                        'conversions' => $campaign->conversions,
                        'ctr' => $campaign->ctr,
                        'roi' => round($roi, 2),
                    ];
                }),
            'pendingRecommendations' => $user->recommendations()
                ->where('status', 'pending')
                ->count(),
        ]);
    })->name('dashboard');
    
    Route::inertia('/chat', 'Chat')->name('chat');
    Route::inertia('/campaigns', 'Campaign')->name('campaigns');
    Route::inertia('/campaigns/{id}', 'CampaignDetail')->name('campaigns.detail');
    Route::inertia('/reports', 'Reports')->name('reports');
    Route::inertia('/recommendations', 'Recommendations')->name('recommendations');
    Route::inertia('/chart-example', 'ChartExample')->name('chart.example');
    
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

