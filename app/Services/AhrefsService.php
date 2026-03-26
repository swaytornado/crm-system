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
    private ?float $lastRequestTime = null;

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
            'select' => 'domain_rating,url_rating,backlinks,referring_domains,traffic,traffic_value,organic_keywords,organic_keywords_1_3,organic_keywords_1_10,impressions,ahrefs_rank',
        ]);

        $metrics = $response['metrics'] ?? [];

        // Ahrefs API returns different field names than expected
        // org_traffic and org_cost are in units of 10 (per API docs)
        $orgTraffic = $metrics['org_traffic'] ?? null;
        $orgCost = $metrics['org_cost'] ?? null;

        return [
            'dr' => null, // domain_rating not available in metrics endpoint; will be set in getFullDomainMetrics from backlinks data
            'ur' => null, // url_rating not available in metrics endpoint; will be set in getFullDomainMetrics from backlinks data
            'backlinks_count' => null, // Not available in metrics endpoint; will be set in getFullDomainMetrics from backlinks summary
            'referring_domains' => null, // Not available in metrics endpoint
            'traffic' => $orgTraffic !== null ? $orgTraffic * 10 : null, // Convert from units of 10 to actual traffic
            'traffic_value' => $orgCost !== null ? $orgCost * 10 : null, // Convert from units of 10 to actual value in cents
            'organic_keywords' => $metrics['org_keywords'] ?? null,
            'organic_keywords_top3' => $metrics['org_keywords_1_3'] ?? null,
            'organic_keywords_top10' => null, // Not directly available in metrics endpoint
            'impressions' => null, // Not available in metrics endpoint
            'ahrefs_rank' => null, // Not available in metrics endpoint
        ];
    }

    /**
     * Получить информацию о ссылках
     */
    public function getBacklinks(string $domain, int $limit = 100): array
    {
        $target = $this->formatTarget($domain);

        $response = $this->request('/site-explorer/all-backlinks', [
            'target' => $target,
            'mode' => 'subdomains',
            'limit' => $limit,
            'order_by' => 'domain_rating_source:desc',
            'select' => 'url_from,url_to,domain_rating_source,url_rating_source,is_dofollow,first_seen,last_seen,anchor',
        ]);

        if (!$response || empty($response['backlinks'])) {
            return [];
        }

        $backlinks = $response['backlinks'];

        return collect($backlinks)->map(function ($link) {
            return [
                'url_from' => $link['url_from'] ?? null,
                'url_to' => $link['url_to'] ?? null,
                'domain_rating' => $link['domain_rating_source'] ?? null,
                'url_rating' => $link['url_rating_source'] ?? null,
                'dofollow' => $link['is_dofollow'] === true || $link['is_dofollow'] == 1,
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

        // Запрашиваем backlinks с нужными полями для анализа
        // Используем all-backlinks endpoint и получаем до 1000 ссылок для анализа
        $response = $this->request('/site-explorer/all-backlinks', [
            'target' => $target,
            'mode' => 'subdomains',
            'limit' => 1000,
            'select' => 'is_dofollow,domain_rating_source,url_rating_source',
        ]);

        if (!$response || empty($response['backlinks'])) {
            return [
                'do_follow_links' => 0,
                'no_follow_links' => 0,
                'total_links' => 0,
                'toxic_links' => 0,
                'good_links' => 0,
            ];
        }

        $backlinks = $response['backlinks'];

        // Подсчитываем dofollow/no-follow
        $doFollowCount = collect($backlinks)->filter(function ($link) {
            return $link['is_dofollow'] === true || $link['is_dofollow'] == 1;
        })->count();
        $totalCount = count($backlinks);

        // Анализируем качество ссылок на основе domain_rating_source
        $toxicCount = collect($backlinks)->filter(function ($link) {
            $dr = (int)($link['domain_rating_source'] ?? 0);
            $ur = (int)($link['url_rating_source'] ?? 0);
            // Считаем токсичными: DR < 10 или URL Rating < 5
            return $dr < 10 || $ur < 5;
        })->count();

        return [
            'do_follow_links' => $doFollowCount,
            'no_follow_links' => $totalCount - $doFollowCount,
            'total_links' => $totalCount,
            'toxic_links' => $toxicCount,
            'good_links' => $totalCount - $toxicCount,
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
            'select' => 'domain_rating,url_rating,backlinks,referring_domains,traffic,traffic_value,organic_keywords,organic_keywords_1_3,organic_keywords_1_10,impressions,ahrefs_rank',
        ]);

        if (!$response) {
            return [];
        }

        $metrics = $response['metrics'] ?? [];

        // Также получаем статистику по ссылкам (использует новый all-backlinks endpoint)
        $backlinksSummary = $this->getBacklinksSummary($domain);

        // Try to get Domain Rating and URL Rating from backlinks data
        // We'll make a separate call to get a sample of backlinks with DR/UR fields
        $drUrsample = $this->request('/site-explorer/all-backlinks', [
            'target' => $target,
            'mode' => 'subdomains',
            'limit' => 10,
            'select' => 'domain_rating_source,url_rating_source',
        ]);

        $domainRating = null;
        $urlRating = null;

        if ($drUrsample && !empty($drUrsample['backlinks'])) {
            $domainRatings = collect($drUrsample['backlinks'])->map(fn($link) => $link['domain_rating_source'])->filter()->toArray();
            $urlRatings = collect($drUrsample['backlinks'])->map(fn($link) => $link['url_rating_source'])->filter()->toArray();

            // Use average of available ratings, or first available if no averages
            if (!empty($domainRatings)) {
                $domainRating = array_sum($domainRatings) / count($domainRatings);
            }
            if (!empty($urlRatings)) {
                $urlRating = array_sum($urlRatings) / count($urlRatings);
            }
        }

        return [
            // Основные метрики - Ahrefs API returns different field names
            'dr' => $domainRating, // Domain Rating from backlinks sample
            'ur' => $urlRating, // URL Rating from backlinks sample
            'backlinks_count' => null, // Not available in metrics endpoint
            'referring_domains' => null, // Not available in metrics endpoint
            'traffic' => ($metrics['org_traffic'] ?? null) !== null ? ($metrics['org_traffic'] * 10) : null, // Convert from units of 10
            'traffic_value' => ($metrics['org_cost'] ?? null) !== null ? ($metrics['org_cost'] * 10) : null, // Convert from units of 10 to actual value in cents
            'organic_keywords' => $metrics['org_keywords'] ?? null,
            'organic_keywords_top3' => $metrics['org_keywords_1_3'] ?? null,
            'organic_keywords_top10' => null, // Not directly available
            'impressions' => null, // Not available in metrics endpoint
            'ahrefs_rank' => null, // Not available in metrics endpoint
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
            'date' => '2025-10-09', // As per user request: Ahrefs traffic as of 9.10.2025
            'select' => 'domain_rating,url_rating,backlinks,traffic',
        ]);

        return !empty($response);
    }

    /**
     * Выполнить запрос к API с rate limiting
     */
    public function request(string $endpoint, array $params = []): ?array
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

        $params = $this->normalizeParams($params);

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
     * Нормализовать параметры запроса перед отправкой в Ahrefs.
     */
    private function normalizeParams(array $params): array
    {
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $params[$key] = implode(',', array_map(static fn ($item) => (string) $item, $value));
            } elseif (is_bool($value)) {
                $params[$key] = $value ? '1' : '0';
            }
        }

        return $params;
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
