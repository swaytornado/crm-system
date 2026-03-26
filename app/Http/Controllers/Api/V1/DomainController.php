<?php

namespace App\Http\Controllers\Api\V1;

use App\Jobs\CollectAllDomainsJob;
use App\Jobs\CollectDomainMetricsJob;
use App\Domain\Seo\Domain;
use App\Domain\Seo\DomainStatus;
use App\Domain\Seo\DomainMetric;
use App\Domain\Seo\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\Domain\CreateDomainRequest;
use App\Http\Requests\Domain\UpdateDomainRequest;
use App\Http\Resources\DomainResource;
use App\Http\Resources\DomainMetricResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DomainController extends Controller
{
    /**
     * Список доменов с фильтрами (ВСЕ домены, пагинация на фронте)
     */
    public function index(Request $request): ResourceCollection
    {
        $query = Domain::query()
            ->with(['project', 'creator', 'metrics' => function ($query) {
                $query->orderByDesc('metric_date')->limit(30);
            }]);

        // Фильтр по проекту
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        // Фильтр по статусу
        if ($request->filled('status')) {
            $query->where('status', DomainStatus::from($request->status));
        }

        // Фильтр по мониторингу
        if ($request->filled('monitor_enabled')) {
            $query->where('monitor_enabled', $request->boolean('monitor_enabled'));
        }

        // Фильтр по тегам
        if ($request->filled('tags')) {
            $query->whereJsonContains('tags', $request->tags);
        }

        // Поиск
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        // Сортировка ТОЛЬКО по полям домена (метрики - на фронте)
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');

        $allowedSort = ['name', 'status', 'created_at', 'updated_at', 'expires_at', 'monitor_enabled', 'days_until_expiry'];

        if ($sortBy === 'days_until_expiry') {
            $query->orderBy('expires_at', $sortDir);
        } elseif (in_array($sortBy, $allowedSort)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            // Для метрик игнорируем сортировку на бэкенде
            $query->orderBy('created_at', 'desc');
        }

        // Получаем ВСЕ домены (пагинация на фронте)
        $domains = $query->get();

        return DomainResource::collection($domains);
    }

    /**
     * Создать домен
     */
    public function store(CreateDomainRequest $request): DomainResource
    {
        $domain = Domain::create(array_merge(
            $request->validated(),
            ['created_by' => auth()->id()]
        ));

        // Автоматически запускаем сбор метрик
        if ($domain->monitor_enabled) {
            CollectDomainMetricsJob::dispatch($domain->id);
        }

        return new DomainResource($domain->load(['project', 'creator']));
    }

    /**
     * Получить домен с метриками
     */
    public function show(int $id): DomainResource
    {
        $domain = Domain::with(['project', 'creator', 'metrics' => function ($query) {
            $query->orderByDesc('metric_date')->limit(30); // Последние 30 записей
        }])->findOrFail($id);

        return new DomainResource($domain);
    }

    /**
     * Обновить домен
     */
    public function update(UpdateDomainRequest $request, Domain $domain): DomainResource
    {
        $domain->update($request->validated());

        return new DomainResource($domain->load(['project', 'creator']));
    }

    /**
     * Удалить домен
     */
    public function destroy(Domain $domain): JsonResponse
    {
        $domain->delete();

        return response()->json(['message' => 'Домен удалён'], 200);
    }

    /**
     * Запустить сбор метрик для домена
     */
    public function collect(Domain $domain): JsonResponse
    {
        CollectDomainMetricsJob::dispatch($domain->id);

        return response()->json([
            'message' => 'Сбор метрик запущен',
            'domain_id' => $domain->id,
        ], 202);
    }

    /**
     * Получить историю метрик домена
     */
    public function history(int $id, Request $request): ResourceCollection
    {
        $domain = Domain::findOrFail($id);

        $metrics = DomainMetric::where('domain_id', $domain->id)
            ->where('source', 'ahrefs')
            ->orderByDesc('metric_date')
            ->paginate($request->get('per_page', 100));

        return DomainMetricResource::collection($metrics);
    }

    /**
     * Получить последнюю метрику домена
     */
    public function metrics(int $id): DomainMetricResource
    {
        $domain = Domain::findOrFail($id);

        $metric = $domain->metrics()->orderByDesc('metric_date')->firstOrFail();

        return new DomainMetricResource($metric);
    }

    /**
     * Запустить сбор метрик для всех доменов (или конкретного проекта)
     */
    public function collectAll(Request $request): JsonResponse
    {
        CollectAllDomainsJob::dispatch($request->get('project_id'));

        return response()->json([
            'message' => 'Сбор метрик для всех доменов запущен',
        ], 202);
    }

    /**
     * Статистика по доменам
     */
    public function stats(): JsonResponse
    {
        $total = Domain::count();
        $active = Domain::where('status', DomainStatus::Active)->count();
        $monitoring = Domain::where('monitor_enabled', true)->count();
        $dropped = Domain::where('status', DomainStatus::Dropped)->count();
        $expiringSoon = Domain::whereDate('expires_at', '<=', now()->addDays(30))->count();

        return response()->json([
            'total' => $total,
            'active' => $active,
            'monitoring' => $monitoring,
            'dropped' => $dropped,
            'expiring_soon' => $expiringSoon,
        ]);
    }

    /**
     * Импорт доменов из файла
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'domains' => 'required|string|max:100000',
            'status' => 'in:active,dropped,expired,parked',
            'monitor_enabled' => 'boolean',
        ]);

        $domainsText = $request->domains;
        $status = $request->get('status', 'dropped');
        $monitorEnabled = $request->boolean('monitor_enabled', true);

        // Парсим список доменов (по одному на строку, разделённые запятой или пробелом)
        $domains = preg_split('/[\r\n,;]+/', $domainsText);
        $domains = array_map('trim', $domains);
        $domains = array_filter($domains, fn($d) => !empty($d));

        // Debug logging
        \Log::debug('Domain import started', [
            'domains_count' => count($domains),
            'first_few_domains' => array_slice($domains, 0, 5),
            'status' => $status,
            'monitor_enabled' => $monitorEnabled,
            'user_id' => auth()->id(),
        ]);

        $created = 0;
        $restored = 0;
        $skipped = 0;
        $errors = [];

        foreach ($domains as $domainName) {
            // Очищаем домен от http/https и пути
            $domainName = preg_replace('/^https?:\/\//', '', $domainName);
            $domainName = preg_replace('/\/.*/', '', $domainName);

            if (empty($domainName)) {
                continue;
            }

            try {
                // Сначала ищем домен (включая soft deleted)
                $existing = Domain::withTrashed()->where('name', $domainName)->first();

                if ($existing) {
                    if ($existing->deleted_at) {
                        // Якщо домен в soft deleted стані - відновлюємо його
                        $existing->restore();
                        $existing->update([
                            'status' => DomainStatus::from($status),
                            'monitor_enabled' => $monitorEnabled,
                            'ahrefs_target' => $domainName,
                        ]);
                        $restored++;

                        // Запускаємо збір метрик якщо потрібно
                        if ($monitorEnabled) {
                            CollectDomainMetricsJob::dispatch($existing->id);
                        }
                    } else {
                        // Домен вже активний - рахуємо як пропущений
                        $skipped++;
                    }
                    continue;
                }

                // Створюємо новий домен
                $domain = Domain::create([
                    'name' => $domainName,
                    'status' => DomainStatus::from($status),
                    'monitor_enabled' => $monitorEnabled,
                    'created_by' => auth()->id(),
                    'ahrefs_target' => $domainName,
                ]);

                $created++;

                // Если включён мониторинг, запускаем сбор метрик
                if ($monitorEnabled) {
                    CollectDomainMetricsJob::dispatch($domain->id);
                }
            } catch (\Throwable $e) {
                \Log::error('Failed to import domain', [
                    'domain' => $domainName,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                $errors[] = [
                    'domain' => $domainName,
                    'error' => $e->getMessage(),
                ];
            }
        }

        \Log::debug('Domain import completed', [
            'created' => $created,
            'restored' => $restored,
            'skipped' => $skipped,
            'errors_count' => count($errors),
        ]);

        return response()->json([
            'message' => 'Импорт завершён',
            'total' => count($domains),
            'created' => $created,
            'restored' => $restored,
            'skipped' => $skipped,
            'errors' => $errors,
        ]);
    }

    /**
     * Удалить все домены (для сброса перед импортом)
     */
    public function clearAll(Request $request): JsonResponse
    {
        $status = $request->get('status');

        $query = Domain::query();

        if ($status) {
            $query->where('status', DomainStatus::from($status));
        }

        $count = $query->delete();

        return response()->json([
            'message' => 'Удалено доменов',
            'count' => $count,
        ]);
    }
}
