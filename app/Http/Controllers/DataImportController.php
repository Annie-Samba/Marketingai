<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DataImportController extends Controller
{
    /**
     * Download CSV template for campaign import
     */
    public function downloadTemplate(Request $request)
    {
        $platform = $request->query('platform', 'google_ads');
        
        $headers = $this->getTemplateHeaders($platform);
        
        $filename = "campaign_template_{$platform}_" . date('Y-m-d') . ".csv";
        
        $callback = function() use ($headers, $platform) {
            $file = fopen('php://output', 'w');
            
            // Write headers
            fputcsv($file, $headers);
            
            // Write example row
            fputcsv($file, $this->getExampleRow($platform));
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
    
    /**
     * Upload and process campaign CSV file
     */
    public function uploadCampaigns(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
            'platform' => 'required|in:google_ads,meta,facebook,instagram,tiktok',
        ]);
        
        $platform = $request->input('platform');
        $file = $request->file('file');
        
        $results = [
            'total' => 0,
            'success' => 0,
            'updated' => 0,
            'errors' => [],
            'campaigns' => [],
        ];
        
        try {
            // Open and read CSV
            $handle = fopen($file->getPathname(), 'r');
            
            // Read header row
            $headers = fgetcsv($handle);
            
            if (!$this->validateHeaders($headers, $platform)) {
                throw new \Exception('Invalid CSV format. Please use the template.');
            }
            
            $rowNumber = 1;
            
            while (($data = fgetcsv($handle)) !== false) {
                $rowNumber++;
                $results['total']++;
                
                // Map data to array with headers as keys
                $row = array_combine($headers, $data);
                
                // Validate row
                $validation = $this->validateRow($row, $platform);
                
                if (!$validation['valid']) {
                    $results['errors'][] = [
                        'row' => $rowNumber,
                        'errors' => $validation['errors'],
                    ];
                    continue;
                }
                
                // Create or update campaign
                try {
                    $campaign = $this->createOrUpdateCampaign(
                        $request->user(),
                        $row,
                        $platform
                    );
                    
                    if ($campaign->wasRecentlyCreated) {
                        $results['success']++;
                    } else {
                        $results['updated']++;
                    }
                    
                    $results['campaigns'][] = $campaign;
                    
                } catch (\Exception $e) {
                    $results['errors'][] = [
                        'row' => $rowNumber,
                        'errors' => [$e->getMessage()],
                    ];
                }
            }
            
            fclose($handle);
            
            return response()->json([
                'success' => true,
                'message' => "Imported {$results['success']} campaigns, updated {$results['updated']}",
                'results' => $results,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process CSV: ' . $e->getMessage(),
            ], 422);
        }
    }
    
    /**
     * Get template headers based on platform
     */
    protected function getTemplateHeaders($platform)
    {
        $common = [
            'campaign_name',
            'campaign_id',
            'status',
            'budget',
            'spend',
            'impressions',
            'clicks',
            'conversions',
            'ctr',
            'cpa',
            'start_date',
            'end_date',
        ];
        
        switch ($platform) {
            case 'google_ads':
                return array_merge($common, ['quality_score', 'ad_group']);
            case 'meta':
            case 'facebook':
            case 'instagram':
                return array_merge($common, ['ad_set', 'objective']);
            case 'tiktok':
                return array_merge($common, ['ad_group', 'placement']);
            default:
                return $common;
        }
    }
    
    /**
     * Get example row for template
     */
    protected function getExampleRow($platform)
    {
        return [
            'Summer Sale Campaign',
            'camp_' . Str::random(8),
            'active',
            '50000',
            '35000',
            '125000',
            '5200',
            '280',
            '4.16',
            '125',
            '2024-01-01',
            '2024-03-31',
            // Platform-specific fields
            ...$this->getPlatformExampleFields($platform),
        ];
    }
    
    protected function getPlatformExampleFields($platform)
    {
        switch ($platform) {
            case 'google_ads':
                return ['7.5', 'Ad Group 1'];
            case 'meta':
            case 'facebook':
            case 'instagram':
                return ['Main Ad Set', 'CONVERSIONS'];
            case 'tiktok':
                return ['TikTok Feed', 'For You Page'];
            default:
                return [];
        }
    }
    
    /**
     * Validate CSV headers
     */
    protected function validateHeaders($headers, $platform)
    {
        $required = [
            'campaign_name',
            'status',
            'spend',
            'impressions',
            'clicks',
            'conversions',
        ];
        
        foreach ($required as $field) {
            if (!in_array($field, $headers)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Validate a single row
     */
    protected function validateRow($row, $platform)
    {
        $validator = Validator::make($row, [
            'campaign_name' => 'required|string|max:255',
            'status'        => 'required|in:active,paused,ended',
            'budget'        => 'nullable|numeric|min:0',
            'spend'         => 'required|numeric|min:0',
            'impressions'   => 'required|integer|min:0',
            'clicks'        => 'required|integer|min:0',
            'conversions'   => 'required|integer|min:0',
            'ctr'           => 'nullable|numeric|min:0|max:100',
            'cpa'           => 'nullable|numeric|min:0',
        ]);
        
        return [
            'valid' => !$validator->fails(),
            'errors' => $validator->errors()->all(),
        ];
    }
    
    /**
     * Create or update campaign from CSV row
     */
    protected function createOrUpdateCampaign($user, $row, $platform)
    {
        $campaignId = $row['campaign_id'] ?? null;
        
        // Try to find existing campaign
        $campaign = null;
        if ($campaignId) {
            $campaign = Campaign::where('user_id', $user->id)
                ->where('external_id', $campaignId)
                ->first();
        }
        
        // If not found, try by name
        if (!$campaign && isset($row['campaign_name'])) {
            $campaign = Campaign::where('user_id', $user->id)
                ->where('platform', $platform)
                ->where('name', $row['campaign_name'])
                ->first();
        }
        
        $impressions = (int) ($row['impressions'] ?? 0);
        $clicks      = (int) ($row['clicks'] ?? 0);
        $conversions = (int) ($row['conversions'] ?? 0);
        $spend       = (float) ($row['spend'] ?? 0);

        $data = [
            'user_id'       => $user->id,
            'name'          => $row['campaign_name'],
            'platform'      => $platform,
            'status'        => $row['status'],
            'budget'        => (float) ($row['budget'] ?? $spend),   // default to spend if missing
            'spend'         => $spend,
            'impressions'   => $impressions,
            'clicks'        => $clicks,
            'conversions'   => $conversions,
            'ctr'           => (float) ($row['ctr'] ?? ($impressions > 0 ? ($clicks / $impressions) * 100 : 0)),
            'cpc'           => $clicks > 0 ? $spend / $clicks : 0,
            'cpa'           => (float) ($row['cpa'] ?? ($conversions > 0 ? $spend / $conversions : 0)),
            'external_id'   => $campaignId ?: 'import_' . Str::random(12), // never null
            'last_synced_at' => now(),
        ];
        
        if ($campaign) {
            $campaign->update($data);
        } else {
            // Use updateOrCreate to safely handle the unique external_id+platform constraint
            $campaign = Campaign::updateOrCreate(
                [
                    'external_id' => $data['external_id'],
                    'platform'    => $data['platform'],
                ],
                $data
            );
        }
        
        return $campaign;
    }
}
