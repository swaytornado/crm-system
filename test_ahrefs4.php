<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

echo "Ahrefs token from config: " . Config::get('services.ahrefs.token') . "\n";
echo "Ahrefs rate limit: " . Config::get('services.ahrefs.rate_limit') . "\n";

// Now test the service
$service = new App\Services\AhrefsService();
echo "Testing Ahrefs connection...\n";

// We'll modify the service to not use SSL verification for this test by extending it
class TestAhrefsService extends App\Services\AhrefsService {
    private function request(string $endpoint, array $params = []): ?array
    {
        if (empty($this->apiKey)) {
            \Illuminate\Support\Facades\Log::error('Ahrefs API token not configured');
            return null;
        }

        // Rate limiting
        $this->applyRateLimit();

        $response = Http::timeout(30)
            ->withToken($this->apiKey)
            ->withoutSSLVerification()
            ->get($this->baseUrl . $endpoint, $params);

        if ($response->successful()) {
            return $response->json();
        }

        \Illuminate\Support\Facades\Log::error('Ahrefs API error', [
            'endpoint' => $endpoint,
            'params' => $params,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if ($response->status() === 401) {
            \Illuminate\Support\Facades\Log::error('Ahrefs API unauthorized - check token');
        }

        if ($response->status() === 429) {
            \Illuminate\Support\Facades\Log::warning('Ahrefs API rate limit exceeded, waiting...');
            sleep(5);
            return $this->request($endpoint, $params);
        }

        return null;
    }
}

$testService = new TestAhrefsService();
$result = $testService->testConnection();
var_dump($result);