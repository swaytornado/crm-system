<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AhrefsService
{
    private string $apiKey;
    private string $baseUrl = 'https://api.ahrefs.com/v3';
    private int $rateLimit; // запросов в секунду
    private bool $sslVerification = true;
    private ?int $lastRequestTime = null;

    public function __construct()
    {
        $this->apiKey = config('services.ahrefs.token');
        $this->rateLimit = config('services.ahrefs.rate_limit', 2);
        $this->sslVerification = config('services.ahrefs.ssl_verification', true);

        if (empty($this->apiKey)) {
            Log::warning('Ahrefs API token not configured');
        }
    }

    /**
     * Получить основные метрики домена
     */
    public function getDomainMetrics(string $domain): array
    {
        $target = $this->formatTarget($domain);

        // Get comprehensive metrics using a single request with select
        $response = $this->request('/site-explorer/metrics', [
            'target' => $target,
            'mode' => 'subdomains',
            'date' => today()->toDateString(),
            'select' => [
                'domain_rating',
                'url_rating',
                'backlinks',
                'referring_domains',
                'traffic',
                'traffic_value',
                'organic_keywords',
                'organic_keywords_1_3',
                'organic_keywords_1_10',
                'impressions',
                'ahrefs_rank',
            ],
        ]);

        $metrics = $response['metrics'] ?? [];

        return [
            'dr' => $metrics['domain_rating'] ?? null,
            'ur' => $metrics['url_rating'] ?? null,
            'backlinks_count' => $metrics['backlinks'] ?? null,
            'referring_domains' => $metrics['referring_domains'] ?? null,
            'traffic' => $metrics['traffic'] ?? null,
            'traffic_value' => $metrics['traffic_value'] ?? null,
            'organic_keywords' => $metrics['organic_keywords'] ?? null,
            'organic_keywords_top3' => $metrics['organic_keywords_1_3'] ?? null,
            'organic_keywords_top10' => $metrics['organic_keywords_1_10'] ?? null,
            'impressions' => $metrics['impressions'] ?? null,
            'ahrefs_rank' => $metrics['ahrefs_rank'] ?? null,
        ];
    }

    /**
     * Получить информацию о ссылках
     */
    public function getBacklinks(string $domain, int $limit = 100): array
    {
        $target = $this->formatTarget($domain);

        $response = $this->request('/site-explorer/backlinks', [
            'target' => $target,
            'mode' => 'subdomains',
            'limit' => $limit,
            'order_by' => 'domain_rating:desc',
            'where' => ['dofollow' => 'lt|1'], // Все ссылки, не только dofollow
        ]);

        if (!$response) {
            return [];
        }

        $backlinks = $response['backlinks'] ?? [];

        return collect($backlinks)->map(function ($link) {
            return [
                'url_from' => $link['url_from'] ?? null,
                'url_to' => $link['url_to'] ?? null,
                'domain_rating' => $link['domain_rating'] ?? null,
                'url_rating' => $link['url_rating'] ?? null,
                'dofollow' => $link['dofollow'] ?? false,
                'first_seen' => $link['first_seen'] ?? null,
                'last_seen' => $link['last_seen'] ?? null,
                'anchor' => $link['anchor'] ?? null,
            ];
        })->toArray();
    }

    /**
     * Получить сводку по ссылкам
     */
    public function getBacklinksSummary(string $domain): array
    {
        $target = $this->formatTarget($domain);

        // Сначала получаем dofollow ссылки
        $responseDofollow = $this->request('/site-explorer/backlinks', [
            'target' => $target,
            'mode' => 'subdomains',
            'limit' => 1,
            'where' => ['dofollow' => 'gt|0'],
            'select' => ['*', 'count'],
        ]);

        // И все ссылки
        $responseAll = $this->request('/site-explorer/backlinks', [
            'target' => $target,
            'mode' => 'subdomains',
            'limit' => 1,
            'select' => ['*', 'count'],
        ]);

        $doFollowCount = $responseDofollow['backlinks'][0]['count'] ?? 0;
        $totalCount = $responseAll['backlinks'][0]['count'] ?? 0;

        // Получаем ссылки для анализа качества (первые 100)
        $backlinks = $this->getBacklinks($domain, 100);

        // Анализируем качество ссылок
        $toxicCount = collect($backlinks)->filter(function ($link) {
            // Считаем токсичными: DR < 10 или URL Rating < 5
            return ($link['domain_rating'] ?? 0) < 10 || ($link['url_rating'] ?? 0) < 5;
        })->count();

        return [
            'do_follow_links' => $doFollowCount,
            'no_follow_links' => $totalCount - $doFollowCount,
            'total_links' => $totalCount,
            'toxic_links' => $toxicCount,
            'good_links' => count($backlinks) - $toxicCount,
        ];
    }

    /**
     * Получить полную сводку по домену (объединяет все метрики)
     */
    public function getFullDomainMetrics(string $domain): array
    {
        $target = $this->formatTarget($domain);

        // Единый запрос для всех основных метрик
        $response = $this->request('/site-explorer/metrics', [
            'target' => $target,
            'mode' => 'subdomains',
            'date' => today()->toDateString(),
            'select' => [
                'domain_rating',
                'url_rating',
                'backlinks',
                'referring_domains',
                'traffic',
                'traffic_value',
                'organic_keywords',
                'organic_keywords_1_3',
                'organic_keywords_1_10',
                'impressions',
                'ahrefs_rank',
            ],
        ]);

        if (!$response) {
            return [];
        }

        $metrics = $response['metrics'] ?? [];

        // Также получаем статистику по ссылкам
        $backlinksSummary = $this->getBacklinksSummary($domain);

        return [
            // Основные метрики
            'dr' => $metrics['domain_rating'] ?? null,
            'ur' => $metrics['url_rating'] ?? null,
            'backlinks_count' => $metrics['backlinks'] ?? null,
            'referring_domains' => $metrics['referring_domains'] ?? null,
            'traffic' => $metrics['traffic'] ?? null,
            'traffic_value' => $metrics['traffic_value'] ?? null,
            'organic_keywords' => $metrics['organic_keywords'] ?? null,
            'organic_keywords_top3' => $metrics['organic_keywords_1_3'] ?? null,
            'organic_keywords_top10' => $metrics['organic_keywords_1_10'] ?? null,
            'impressions' => $metrics['impressions'] ?? null,
            'ahrefs_rank' => $metrics['ahrefs_rank'] ?? null,
            // Метрики по ссылкам
            'do_follow_links' => $backlinksSummary['do_follow_links'] ?? null,
            'no_follow_links' => $backlinksSummary['no_follow_links'] ?? null,
            'total_links' => $backlinksSummary['total_links'] ?? null,
            'toxic_links' => $backlinksSummary['toxic_links'] ?? null,
            'good_links' => $backlinksSummary['good_links'] ?? null,
        ];
    }

    /**
     * Получить органический трафик и ключи
     */
    public function getTrafficStats(string $domain): array
    {
        $target = $this->formatTarget($domain);

        $response = $this->request('/keywords-explorer/overview', [
            'target' => $target,
            'mode' => 'domain',
        ]);

        if (!$response) {
            return [];
        }

        return [
            'traffic' => $response['traffic'] ?? null,
            'traffic_value' => $response['traffic_value'] ?? null,
            'organic_keywords' => $response['organic_keywords'] ?? null,
        ];
    }

    /**
     * Проверить состояние API
     */
    public function testConnection(): bool
    {
        $response = $this->request('/site-explorer/metrics', [
            'target' => 'ahrefs.com',
            'limit' => 1,
            'date' => '2025-10-09', // As per user request: Ahrefs traffic as of 9.10.2025
        ]);

        return !empty($response);
    }

    /**
     * Выполнить запрос к API с rate limiting
     */
    private function request(string $endpoint, array $params = []): ?array
    {
        if (empty($this->apiKey)) {
            Log::error('Ahrefs API token not configured');
            return null;
        }

        // Rate limiting
        $this->applyRateLimit();

        $http = Http::timeout(30)
            ->withToken($this->apiKey);

        // Disable SSL verification if configured (for local testing)
        if (!$this->sslVerification) {
            $http = $http->withoutVerifying();
        }

        $response = $http->get($this->baseUrl . $endpoint, $params);

        if ($response->successful()) {
            return $response->json();
        }

        Log::error('Ahrefs API error', [
            'endpoint' => $endpoint,
            'params' => $params,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if ($response->status() === 401) {
            Log::error('Ahrefs API unauthorized - check token');
        }

        if ($response->status() === 429) {
            Log::warning('Ahrefs API rate limit exceeded, waiting...');
            sleep(5);
            return $this->request($endpoint, $params);
        }

        return null;
    }

    /**
     * Rate limiting - не превышать лимит запросов
     */
    private function applyRateLimit(): void
    {
        if ($this->lastRequestTime !== null) {
            $timeSinceLastRequest = microtime(true) - $this->lastRequestTime;
            $minInterval = 1 / $this->rateLimit;

            if ($timeSinceLastRequest < $minInterval) {
                $sleepTime = $minInterval - $timeSinceLastRequest;
                usleep((int)($sleepTime * 1_000_000)); // Конвертируем в микросекунды
            }
        }

        $this->lastRequestTime = microtime(true);
    }

    /**
     * Форматировать домен для Ahrefs API
     */
    private function formatTarget(string $domain): string
    {
        // Убираем протокол, путь и пробелы
        $domain = trim($domain);
        $domain = preg_replace('/^https?:\/\//', '', $domain);
        $domain = preg_replace('/\/.*/', '', $domain);

        // Ahrefs Site Explorer ожидает домен/хост, а не полный URL
        return $domain;
    }
}
