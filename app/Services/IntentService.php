<?php
// app/Services/IntentService.php

namespace App\Services;

class IntentService
{
/**
 * Test Case mapping from your test plan
 */
protected array $intentPatterns = [
    'show_best_campaign' => [
        'patterns' => ['best', 'top', 'highest', 'performing', 'performance'],
        'entities' => ['campaign'],
    ],
    'improve_conversions' => [
        'patterns' => ['improve', 'increase', 'boost', 'optimize', 'better'],
        'entities' => ['conversion', 'sales', 'leads'],
    ],
    'campaign_summary' => [
        'patterns' => ['summary', 'overview', 'report', 'status'],
        'entities' => ['campaign'],
    ],
    'budget_analysis' => [
        'patterns' => ['budget', 'spend', 'spending', 'cost'],
        'entities' => ['budget', 'money', 'ksh', 'kes'],
    ],
];

public function detectIntent(string $query): array
{
    $query = strtolower($query);
    $scores = [];

    foreach ($this->intentPatterns as $intent => $config) {
        $score = 0;
        
        foreach ($config['patterns'] as $pattern) {
            if (str_contains($query, $pattern)) {
                $score += 2;
            }
        }
        
        foreach ($config['entities'] as $entity) {
            if (str_contains($query, $entity)) {
                $score += 1;
            }
        }
        
        if ($score > 0) {
            $scores[$intent] = $score;
        }
    }

    arsort($scores);
    
    return [
        'primary_intent' => array_key_first($scores) ?? 'general_query',
        'confidence' => !empty($scores) ? max($scores) / 10 : 0.5,
        'all_intents' => $scores,
    ];
}

public function extractEntities(string $query): array
{
    $entities = [];
    
    // Extract campaign names (quoted strings)
    if (preg_match_all('/"([^"]+)"/', $query, $matches)) {
        $entities['campaigns'] = $matches[1];
    }
    
    // Extract platforms
    $platforms = ['google', 'meta', 'facebook', 'instagram', 'tiktok'];
    foreach ($platforms as $platform) {
        if (str_contains(strtolower($query), $platform)) {
            $entities['platforms'][] = $platform;
        }
    }
    
    // Extract date ranges
    if (preg_match('/last (\d+) (day|week|month)s?/', $query, $matches)) {
        $entities['date_range'] = [
            'value' => (int)$matches[1],
            'unit' => $matches[2],
        ];
    }
    
    return $entities;
}
}