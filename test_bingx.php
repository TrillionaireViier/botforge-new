<?php

/**
 * Quick test script for BingX VST API (https://open-api-vst.bingx.com).
 * Run: php test_bingx.php
 */

$baseUrl = 'https://open-api-vst.bingx.com';
$apiKey = getenv('BINGX_API_KEY') ?: 'HOkiqHhwaIyd8Ba2bh3MBXInc7XMFvJp5QKUgVG13wBVXSE9i04YmG2Uu2u7UVZJnZ52ajz2aVvNyXD28eQ';
$secretKey = getenv('BINGX_SECRET_KEY') ?: 'NPmKwvMcrdO3rNll7fWEhh1MGqUpysMP56dtHZruDrCXL1ZUskxEzu0bL9g6wgPJwSNXPPbZvnSr0jauCw';

function bingxRequest(string $baseUrl, string $path, string $apiKey, string $secretKey, array $params = [], bool $signed = true): array
{
    if ($signed) {
        $params['timestamp'] = (int) round(microtime(true) * 1000);
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $signature = hash_hmac('sha256', $query, $secretKey);
        $url = "{$baseUrl}{$path}?{$query}&signature={$signature}";
    } else {
        $query = $params ? ('?' . http_build_query($params)) : '';
        $url = "{$baseUrl}{$path}{$query}";
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => $signed ? ["X-BX-APIKEY: {$apiKey}"] : [],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return ['error' => $err, 'http_code' => $code];
    }

    return ['http_code' => $code, 'data' => json_decode($raw, true) ?? $raw];
}

echo "1. Testing BingX VST Server Time...\n";
print_r(bingxRequest($baseUrl, '/openApi/swap/v2/server/time', $apiKey, $secretKey, [], false));

echo "\n2. Testing BingX VST Account Balance...\n";
print_r(bingxRequest($baseUrl, '/openApi/swap/v2/user/balance', $apiKey, $secretKey, [], true));
