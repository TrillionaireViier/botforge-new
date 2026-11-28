<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class BingxService
{
    private string $baseUrl;
    private string $apiKey;
    private string $secretKey;

    public function __construct(
        ?string $apiKey = null,
        ?string $secretKey = null,
        string $baseUrl = 'https://open-api-vst.bingx.com'
    ) {
        $this->apiKey = $apiKey ?? (string) env('BINGX_API_KEY', '');
        $this->secretKey = $secretKey ?? (string) env('BINGX_SECRET_KEY', '');
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function getServerTime(): array
    {
        $response = Http::get("{$this->baseUrl}/openApi/swap/v2/server/time");
        return $response->json() ?? ['status' => $response->status(), 'body' => $response->body()];
    }

    public function getAccountBalance(): array
    {
        return $this->signedGet('/openApi/swap/v2/user/balance');
    }

    public function getPositions(?string $symbol = null): array
    {
        $params = $symbol ? ['symbol' => $symbol] : [];
        return $this->signedGet('/openApi/swap/v2/user/positions', $params);
    }

    private function signedGet(string $path, array $params = []): array
    {
        $params['timestamp'] = (int) round(microtime(true) * 1000);
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $signature = hash_hmac('sha256', $query, $this->secretKey);

        $url = "{$this->baseUrl}{$path}?{$query}&signature={$signature}";
        $response = Http::withHeaders([
            'X-BX-APIKEY' => $this->apiKey,
        ])->get($url);

        return $response->json() ?? ['status' => $response->status(), 'body' => $response->body()];
    }
}
