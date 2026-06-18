#!/usr/bin/env php
<?php

/**
 * API Endpoint Test Script
 * Tests all key endpoints of the Marketing AI Assistant
 */

// Base URL - adjust if needed
$baseUrl = 'http://marketing-ai-assistant.test';
$apiUrl = $baseUrl . '/api';

// Colors for terminal output
function green($text) { return "\033[32m{$text}\033[0m"; }
function red($text) { return "\033[31m{$text}\033[0m"; }
function yellow($text) { return "\033[33m{$text}\033[0m"; }
function blue($text) { return "\033[34m{$text}\033[0m"; }

echo blue("\n=== Marketing AI Assistant - API Endpoint Tests ===\n\n");

// Test credentials
$testEmail = 'test@example.com';
$testPassword = 'password';
$cookies = '';

// Test counter
$passed = 0;
$failed = 0;
$skipped = 0;

/**
 * Make HTTP request
 */
function makeRequest($method, $url, $data = null, $cookies = '') {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    
    if ($cookies) {
        curl_setopt($ch, CURLOPT_COOKIE, $cookies);
    }
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            if (is_array($data)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            } else {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            }
        }
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'X-Requested-With: XMLHttpRequest',
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Extract headers and body
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'headers' => $headers,
        'body' => $body,
        'json' => json_decode($body, true),
    ];
}

/**
 * Extract cookies from headers
 */
function extractCookies($headers) {
    preg_match_all('/Set-Cookie:\s*([^;]+)/i', $headers, $matches);
    return implode('; ', $matches[1]);
}

/**
 * Run test
 */
function test($name, $method, $url, $expectedCode, $data = null, &$cookies = '', $checkResponse = null) {
    global $passed, $failed, $skipped;
    
    echo "Testing: {$name}... ";
    
    $response = makeRequest($method, $url, $data, $cookies);
    
    // Update cookies if present
    if (!empty($response['headers'])) {
        $newCookies = extractCookies($response['headers']);
        if ($newCookies) {
            $cookies = $newCookies;
        }
    }
    
    if ($response['code'] == $expectedCode) {
        // Additional response validation
        if ($checkResponse && !$checkResponse($response)) {
            echo red("✗ FAILED") . " (Invalid response)\n";
            $failed++;
            return false;
        }
        
        echo green("✓ PASSED") . " ({$response['code']})\n";
        $passed++;
        return true;
    } else {
        echo red("✗ FAILED") . " (Expected {$expectedCode}, got {$response['code']})\n";
        if (!empty($response['json'])) {
            echo "  Response: " . json_encode($response['json']) . "\n";
        }
        $failed++;
        return false;
    }
}

// ===========================================
// 1. AUTHENTICATION TESTS
// ===========================================
echo yellow("\n--- Authentication Tests ---\n");

// Login (assuming seeded test user exists)
$loginResult = test(
    'POST /login',
    'POST',
    $baseUrl . '/login',
    302, // Redirect to dashboard
    [
        'email' => $testEmail,
        'password' => $testPassword,
    ],
    $cookies
);

if (!$loginResult) {
    echo red("\n⚠ Login failed. Please ensure database is seeded with test user.\n");
    echo "Run: php artisan db:seed\n";
    echo "Credentials: {$testEmail} / {$testPassword}\n\n";
    $skipped = 10; // Skip remaining tests
} else {
    
    // Get authenticated user
    test(
        'GET /api/user',
        'GET',
        $apiUrl . '/user',
        200,
        null,
        $cookies,
        function($r) { return isset($r['json']['user']); }
    );
    
    // ===========================================
    // 2. DASHBOARD TESTS
    // ===========================================
    echo yellow("\n--- Dashboard Tests ---\n");
    
    test(
        'GET /api/dashboard/stats',
        'GET',
        $apiUrl . '/dashboard/stats',
        200,
        null,
        $cookies,
        function($r) { return isset($r['json']['total_campaigns']); }
    );
    
    // ===========================================
    // 3. CAMPAIGN TESTS
    // ===========================================
    echo yellow("\n--- Campaign Tests ---\n");
    
    test(
        'GET /api/campaigns',
        'GET',
        $apiUrl . '/campaigns',
        200,
        null,
        $cookies
    );
    
    // Sync mock campaigns for testing
    test(
        'POST /api/campaigns/sync-mock',
        'POST',
        $apiUrl . '/campaigns/sync-mock',
        200,
        ['count' => 5],
        $cookies
    );
    
    // Download CSV template
    test(
        'GET /api/campaigns/import/template',
        'GET',
        $apiUrl . '/campaigns/import/template?platform=google_ads',
        200,
        null,
        $cookies
    );
    
    // ===========================================
    // 4. CHAT TESTS
    // ===========================================
    echo yellow("\n--- Chat Tests (AI Core Feature) ---\n");
    
    test(
        'POST /api/chat/message',
        'POST',
        $apiUrl . '/chat/message',
        200,
        json_encode(['message' => 'Show me my best performing campaign']),
        $cookies,
        function($r) { return isset($r['json']['response']); }
    );
    
    test(
        'GET /api/chat/conversations',
        'GET',
        $apiUrl . '/chat/conversations',
        200,
        null,
        $cookies
    );
    
    // ===========================================
    // 5. RECOMMENDATIONS TESTS
    // ===========================================
    echo yellow("\n--- Recommendations Tests ---\n");
    
    test(
        'GET /api/recommendations',
        'GET',
        $apiUrl . '/recommendations',
        200,
        null,
        $cookies
    );
    
    // ===========================================
    // 6. REPORTS TESTS
    // ===========================================
    echo yellow("\n--- Reports Tests ---\n");
    
    test(
        'GET /api/reports',
        'GET',
        $apiUrl . '/reports',
        200,
        null,
        $cookies
    );
    
    test(
        'POST /api/reports/generate',
        'POST',
        $apiUrl . '/reports/generate',
        200,
        json_encode([
            'title' => 'Test Report',
            'type' => 'campaign_summary',
        ]),
        $cookies
    );
}

// ===========================================
// SUMMARY
// ===========================================
echo yellow("\n--- Test Summary ---\n");
echo "Passed:  " . green($passed) . "\n";
echo "Failed:  " . red($failed) . "\n";
if ($skipped > 0) {
    echo "Skipped: " . yellow($skipped) . "\n";
}
echo "\nTotal:   " . ($passed + $failed + $skipped) . "\n";

if ($failed === 0 && $skipped === 0) {
    echo green("\n✓ All tests passed! The API is working correctly.\n\n");
    exit(0);
} else {
    echo red("\n✗ Some tests failed. Please check the output above.\n\n");
    exit(1);
}
