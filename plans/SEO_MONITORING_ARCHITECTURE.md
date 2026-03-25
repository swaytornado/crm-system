# SEO Domain Monitoring — Architecture

## Обзор

Система мониторинга SEO метрик доменов на основе существующего CRM стека.

---

## Стек (дополнительно к существующему)

| Компонент | Технология |
|-----------|-----------|
| Data Collection | Ahrefs API + GSC API + Screaming Frog CLI |
| Queue | Laravel Horizon (Redis) |
| Scheduler | Laravel Scheduler (cron) |
| Monitoring | Charts.js / Recharts |
| Selenium | для анализа дропов (опционально) |

---

## Модели данных

### 1. Domain

```php
// app/Domain/Seo/Domain.php
Schema::create('domains', function (Blueprint $table) {
    $table->id();

    // Основная инфа
    $table->string('name')->unique();           // example.com
    $table->enum('status', ['active', 'dropped', 'expired', 'parked'])->default('active');

    // Доменная инфа (WHOIS)
    $table->date('registered_at')->nullable();
    $table->date('expires_at')->nullable();
    $table->integer('age_days')->nullable();    // computed

    // Восстановление (для дропов)
    $table->date('recovered_at')->nullable();   // дата восстановления
    $table->integer('days_since_recovery')->nullable();

    // Настройки мониторинга
    $table->boolean('monitor_enabled')->default(true);
    $table->string('ahrefs_target')->nullable(); // домен для Ahrefs (если отличается)

    // Метаданные
    $table->json('tags')->nullable();           // ["pbn", "money"]
    $table->text('notes')->nullable();

    // Статусы API
    $table->string('ahrefs_last_error')->nullable();
    $table->timestamp('ahrefs_checked_at')->nullable();

    $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('created_by')->constrained('users');

    $table->timestamps();
    $table->softDeletes();
});
```

### 2. DomainMetric — снапшоты метрик

```php
// app/Domain/Seo/DomainMetric.php
Schema::create('domain_metrics', function (Blueprint $table) {
    $table->id();
    $table->foreignId('domain_id')->constrained()->cascadeOnDelete();

    // Ahrefs метрики
    $table->integer('dr')->nullable();                  // Domain Rating
    $table->integer('ur')->nullable();                  // URL Rating
    $table->integer('backlinks_count')->nullable();      // всего ссылок
    $table->integer('referring_domains')->nullable();    // домены-доноры
    $table->integer('traffic')->nullable();             // органический трафик
    $table->integer('traffic_value')->nullable();        // стоимость трафика в $
    $table->integer('organic_keywords')->nullable();     // ключи в топе
    $table->integer('organic_keywords_top3')->nullable(); // в топ-3

    // Индексация (GSC + Screaming Frog)
    $table->integer('total_pages')->nullable();         // всего страниц (SF)
    $table->integer('indexed_pages')->nullable();       // в индексе (GSC)
    $table->integer('not_indexed_pages')->nullable(); // не в индексе
    $table->decimal('indexed_percent', 5, 2)->nullable(); // % в индексе

    // Ссылки (детализация)
    $table->integer('do_follow_links')->nullable();    // dofollow
    $table->integer('no_follow_links')->nullable();    // nofollow
    $table->integer('toxic_links')->nullable();        // токсичные
    $table->integer('good_links')->nullable();         // качественные

    // Контент
    $table->integer('articles_count')->nullable();      // кол-во статей
    $table->integer('pages_in_top')->nullable();       // страниц в топе
    $table->json('top_keywords')->nullable();          // топ ключей [{"query": "xxx", "pos": 1}]

    // Период (для истории)
    $table->date('metric_date');                      // дата метрики
    $table->enum('source', ['ahrefs', 'gsc', 'screaming_frog', 'manual'])->default('ahrefs');

    // Дельты (относительно предыдущего)
    $table->integer('dr_delta')->nullable();
    $table->integer('traffic_delta')->nullable();
    $table->integer('backlinks_delta')->nullable();

    $table->timestamps();

    $table->unique(['domain_id', 'metric_date', 'source']);
    $table->index(['domain_id', 'metric_date']);
    $table->index('metric_date');
});
```

### 3. DomainAlert — уведомления

```php
Schema::create('domain_alerts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('domain_id')->constrained()->cascadeOnDelete();

    $table->enum('type', [
        'dr_drop',           // DR упал
        'traffic_drop',      // Трафик упал
        'links_drop',        // Ссылки упали
        'index_change',      // Индекс изменился
        'domain_expires',    // Домен истекает
        'toxic_links',       // Токсичные ссылки
    ]);

    $table->string('message');
    $table->json('details')->nullable();           // {"old_dr": 25, "new_dr": 20}
    $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');

    $table->boolean('acknowledged')->default(false);
    $table->timestamp('acknowledged_at')->nullable();

    $table->timestamps();
});
```

### 4. Project (для группировки)

```php
Schema::create('projects', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('color', 7)->default('#6366f1');
    $table->text('description')->nullable();

    $table->json('settings')->nullable();         // {"alert_dr_drop": 5, "alert_traffic_drop": 20}

    $table->foreignId('created_by')->constrained('users');

    $table->timestamps();
});
```

---

## Service Layer

### AhrefsService

```php
// app/Services/AhrefsService.php
class AhrefsService
{
    public function getDomainMetrics(string $domain): array
    {
        // Ahrefs API v3
        // - /v3/site-explorer/metrics
        // - /v3/site-explorer/backlinks
        // - /v3/keywords-explorer
    }

    public function getBacklinks(string $domain, int $limit = 100): array
    {
        // Получает ссылки с DR/UR/DoFollow/NoFollow
    }

    public function getTrafficStats(string $domain): array
    {
        // Органический трафик, ключи
    }
}
```

### ScreamingFrogService

```php
// app/Services/ScreamingFrogService.php
class ScreamingFrogService
{
    // Запуск SF CLI
    // Парсинг HTML/CSV отчёта
    // Подсчёт total_pages
}
```

### GSCService

```php
// app/Services/GSCService.php
class GSCService
{
    // Google Search Console API
    // indexed_pages, indexed_percent
}
```

### MetricCollectorService

```php
// app/Services/MetricCollectorService.php
class MetricCollectorService
{
    public function collectAllMetrics(int $domainId): void
    {
        $domain = Domain::findOrFail($domainId);

        DB::transaction(function () use ($domain) {
            // 1. Ahrefs
            $ahrefs = $this->ahrefs->getDomainMetrics($domain->name);

            // 2. Screaming Frog (если включено)
            $sf = $this->screamingFrog->crawl($domain->name);

            // 3. GSC (если настроено)
            $gsc = $this->gsc->getIndexStats($domain->name);

            // Сохраняем метрику
            $metric = DomainMetric::create([
                'domain_id' => $domain->id,
                'dr' => $ahrefs['domain_rating'] ?? null,
                'ur' => $ahrefs['url_rating'] ?? null,
                'backlinks_count' => $ahrefs['backlinks'] ?? null,
                'referring_domains' => $ahrefs['referring_domains'] ?? null,
                'traffic' => $ahrefs['traffic'] ?? null,
                'organic_keywords' => $ahrefs['organic_keywords'] ?? null,
                'total_pages' => $sf['total_pages'] ?? null,
                'indexed_pages' => $gsc['indexed'] ?? null,
                // ...
            ]);

            // 5. Проверяем алерты
            $this->checkAlerts($domain, $metric);
        });
    }
}
```

---

## Jobs (Queue)

### CollectDomainMetricsJob

```php
// app/Jobs/CollectDomainMetricsJob.php
class CollectDomainMetricsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        public int $domainId,
    ) {}

    public function handle(MetricCollectorService $collector): void
    {
        $collector->collectAllMetrics($this->domainId);
    }

    public function failed(Throwable $exception): void
    {
        Log::error("Failed to collect metrics for domain {$this->domainId}", [
            'error' => $exception->getMessage(),
        ]);

        Domain::where('id', $this->domainId)->update([
            'ahrefs_last_error' => $exception->getMessage(),
        ]);
    }
}
```

### CollectAllDomainsJob

```php
// app/Jobs/CollectAllDomainsJob.php
class CollectAllDomainsJob implements ShouldQueue
{
    public function __construct(
        public ?int $projectId = null,  // опционально - только конкретный проект
    ) {}

    public function handle(): void
    {
        $query = Domain::where('monitor_enabled', true);

        if ($this->projectId) {
            $query->where('project_id', $this->projectId);
        }

        $domains = $query->get();

        foreach ($domains as $domain) {
            // Рейтинг приоритетом: последний проверенный давно
            CollectDomainMetricsJob::dispatch($domain->id)
                ->onQueue('seo-metrics')
                ->delay(now()->addSeconds(rand(5, 60))); // случайная задержка
        }
    }
}
```

---

## Commands

```php
// app/Console/Commands/CollectSeoMetrics.php
class CollectSeoMetrics extends Command
{
    protected $signature = 'seo:collect {--project=} {--domain=}';

    protected $description = 'Collect SEO metrics for domains';

    public function handle(): int
    {
        if ($this->option('domain')) {
            CollectDomainMetricsJob::dispatch($this->option('domain'));
            return 0;
        }

        CollectAllDomainsJob::dispatch($this->option('project'));

        return 0;
    }
}
```

---

## Scheduler (cron)

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule): void
{
    // Полный сбор - каждые 24 часа (утром)
    $schedule->command('seo:collect')
        ->dailyAt('06:00')
        ->onSuccess(function () {
            Log::info('SEO metrics collection completed');
        })
        ->onFailure(function () {
            Log::error('SEO metrics collection failed');
        });

    // Проверка истекающих доменов
    $schedule->command('seo:check-expiring')
        ->dailyAt('09:00');

    // Алерты - каждые 6 часов
    $schedule->command('seo:check-alerts')
        ->everySixHours();
}
```

---

## Frontend Components

```
src/features/seo/
├── api/
│   ├── useDomains.ts
│   ├── useDomain.ts
│   ├── useDomainMetrics.ts
│   └── useCollectMetrics.ts
├── components/
│   ├── DomainList.tsx
│   ├── DomainCard.tsx
│   ├── DomainMetricsTable.tsx
│   ├── MetricChart.tsx           # график DR/трафика во времени
│   ├── AlertPanel.tsx
│   └── DomainFilters.tsx
└── types.ts
```

### DomainList — основные колонки

```
| Домен | DR | UR | Трафик | Ссылки | Индекс | % | Статус | Дата истечения | Дней |
|-------|----|----|--------|--------|--------|---|--------|----------------|------|
```

### DomainDetail — карточка домена

```
┌─────────────────────────────────────────────────────────────┐
│ example.com                            [Обновить] [Ред.] │
│                                                            │
│ Основные метрики (последний сбор: 2 часа назад)            │
│ ┌───────────┬───────────┬───────────┬───────────┐        │
│ │ DR: 25    │ UR: 18    │ Трафик: 5K│ Ссылок: 1.2K│        │
│ └───────────┴───────────┴───────────┴───────────┘        │
│                                                            │
│ График DR / Трафика                                        │
│ [Chart.js canvas]                                          │
│                                                            │
│ Индексация                                                 │
│ Всего: 10K | В индексе: 8K (80%) | Дроп: 2K               │
│                                                            │
│ Ссылки                                                     │
│ DoFollow: 1K | NoFollow: 200 | Токсичные: 15             │
│                                                            │
│ Алерты (2)                                                 │
│ ⚠ DR упал с 27 до 25 (2 дня назад)                       │
│ ⚠ Домен истекает через 15 дней                           │
└─────────────────────────────────────────────────────────────┘
```

---

## API Routes

```php
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {
    // Домены
    Route::apiResource('domains', DomainController::class);
    Route::post('domains/{domain}/collect', [DomainController::class, 'collect']);
    Route::get('domains/{domain}/metrics', [DomainController::class, 'metrics']);
    Route::get('domains/{domain}/history', [DomainController::class, 'history']);
    Route::get('domains/{domain}/alerts', [DomainController::class, 'alerts']);

    // Проекты
    Route::apiResource('projects', ProjectController::class);

    // Алерты
    Route::get('alerts', [AlertController::class, 'index']);
    Route::patch('alerts/{alert}/acknowledge', [AlertController::class, 'acknowledge']);
});
```

---

## Конфигурация (.env)

```env
# Ahrefs API
AHREFS_API_TOKEN=your-token
AHREFS_API_RATE_LIMIT=2   # запросов/секунда

# Google Search Console
GSC_CREDENTIALS_PATH=storage/app/gsc-credentials.json

# Screaming Frog
SCREAMING_FROG_PATH=C:/Program Files/Screaming Frog SEO Spider/screamingfrogseospider.exe
SF_MAX_PAGES=5000

# Мониторинг
SEO_MONITORING_ENABLED=true
SEO_CHECK_INTERVAL_HOURS=24
```

---

## Дельты и тренды

При сохранении метрики вычисляем дельты:

```php
$previous = DomainMetric::where('domain_id', $domainId)
    ->where('metric_date', '<', today())
    ->orderByDesc('metric_date')
    ->first();

if ($previous) {
    $metric->dr_delta = $metric->dr - $previous->dr;
    $metric->traffic_delta = $metric->traffic - $previous->traffic;
    $metric->backlinks_delta = $metric->backlinks_count - $previous->backlinks_count;
}
```

---

## MVP Scope (версия 1.0)

**Что делаем в первую очередь:**

- [ ] Модель Domain + миграция
- [ ] Модель DomainMetric + миграция
- [ ] AhrefsService (базовый)
- [ ] CollectDomainMetricsJob
- [ ] DomainController (CRUD)
- [ ] DomainList (React)
- [ ] DomainDetail с таблицей метрик
- [ ] Команда `seo:collect`
- [ ] Кнопка "Обновить метрики" на UI

**Во второй версии:**

- [ ] GSC интеграция
- [ ] Screaming Frog интеграция
- [ ] Алерты
- [ ] Графики истории
- [ ] Проекты/теги
- [ ] Дроп-чекер через Selenium
- [ ] Экспорт в Excel

---

## Ahrefs API Endpoints

| Endpoint | Для чего |
|----------|----------|
| `GET /v3/site-explorer/metrics` | DR, UR, backlinks, referring_domains |
| `GET /v3/site-explorer/backlinks` | Список ссылок с DR/UR |
| `GET /v3/keywords-explorer` | Трафик, ключи, позиции |
| `GET /v3/site-explorer/broken-backlinks` | Битые ссылки |

**Rate limiting:** 2 запроса/секунда на стандартный план

---

## Структура папок (дополнительно)

```
app/
├── Domain/
│   └── Seo/
│       ├── Domain.php
│       ├── DomainMetric.php
│       ├── DomainAlert.php
│       ├── Project.php
│       └── DomainStatus.php    # enum
├── Services/
│   ├── AhrefsService.php
│   ├── ScreamingFrogService.php
│   ├── GSCService.php
│   └── MetricCollectorService.php
├── Jobs/
│   ├── CollectDomainMetricsJob.php
│   └── CollectAllDomainsJob.php
└── Console/Commands/
    └── CollectSeoMetrics.php
```
