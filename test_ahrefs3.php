<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$app->make('Illuminate\Contracts\Http\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;

// Temporarily disable SSL verification for testing
Http::macro('withoutSSLVerification', function () {
    return Http::withOptions([
        'verify' => false,
    ]);
});

$service = new App\Services\AhrefsService();
// Override the request method to disable SSL verification for this test
$reflection = new ReflectionClass(App\Services\AhrefsService::class);
$method = $reflection->getMethod('request');
$method->setAccessible(true);

// We'll monkey-patch the request method temporarily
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
            ->withoutSSLVerification() // Disable SSL verification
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
echo "Testing Ahrefs connection with SSL verification disabled...\n";
$result = $testService->testConnection();
var_dump($result);