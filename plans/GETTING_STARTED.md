# CRM — Старт проекта

## 1. Установка Laravel

```bash
# Новый проект
composer create-project laravel/laravel crm-backend

# Зависимости бэкенда
composer require \
    laravel/sanctum \
    spatie/laravel-permission \
    owen-it/laravel-auditing \
    laravel/horizon \
    dedoc/scramble \
    spatie/laravel-query-builder \
    maatwebsite/excel

# Dev
composer require --dev \
    pestphp/pest \
    pestphp/pest-plugin-laravel \
    larastan/larastan
```

## 2. Публикация конфигов

```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan vendor:publish --provider="OwenIt\Auditing\AuditingServiceProvider" --tag="config"
php artisan vendor:publish --provider="Laravel\Horizon\HorizonServiceProvider"
```

## 3. .env (минимальный)

```env
APP_NAME="CRM"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm
DB_USERNAME=root
DB_PASSWORD=secret

SANCTUM_STATEFUL_DOMAINS=localhost:5173

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
QUEUE_CONNECTION=redis

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025

# Feature flags
FEATURE_CUSTOM_FIELDS=false
FEATURE_IMPORT_EXPORT=true
FEATURE_TELEGRAM=false
FEATURE_MEILISEARCH=false
```

## 4. Миграции и сиды

```bash
php artisan migrate

php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan db:seed --class=PipelineSeeder
php artisan db:seed --class=AdminUserSeeder
```

## 5. Сиды (Roles & Permissions)

```php
// database/seeders/RolesAndPermissionsSeeder.php
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Contacts
            'contacts.view', 'contacts.create', 'contacts.update', 'contacts.delete', 'contacts.import',
            // Companies
            'companies.view', 'companies.create', 'companies.update', 'companies.delete',
            // Deals
            'deals.view', 'deals.create', 'deals.update', 'deals.delete', 'deals.move',
            // Activities
            'activities.view', 'activities.create', 'activities.update',
            // Users
            'users.view', 'users.create', 'users.update', 'users.delete',
            // Reports
            'reports.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Roles
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions($permissions);  // Всё

        $manager = Role::firstOrCreate(['name' => 'manager']);
        $manager->syncPermissions([
            'contacts.view', 'contacts.create', 'contacts.update',
            'companies.view', 'companies.create', 'companies.update',
            'deals.view', 'deals.create', 'deals.update', 'deals.move',
            'activities.view', 'activities.create', 'activities.update',
            'reports.view',
        ]);

        $user = Role::firstOrCreate(['name' => 'user']);
        $user->syncPermissions([
            'contacts.view', 'contacts.create',
            'deals.view', 'deals.create',
            'activities.view', 'activities.create',
        ]);
    }
}
```

## 6. Сид воронки по умолчанию

```php
// database/seeders/PipelineSeeder.php
class PipelineSeeder extends Seeder
{
    public function run(): void
    {
        $pipeline = Pipeline::create(['name' => 'Основная воронка', 'is_default' => true]);

        $stages = [
            ['name' => 'Новый лид',       'color' => '#94a3b8', 'order' => 0],
            ['name' => 'Квалификация',    'color' => '#3b82f6', 'order' => 1],
            ['name' => 'Переговоры',      'color' => '#f59e0b', 'order' => 2],
            ['name' => 'Коммерческое предложение', 'color' => '#8b5cf6', 'order' => 3],
            ['name' => 'Выиграна',        'color' => '#22c55e', 'order' => 4, 'is_won' => true],
            ['name' => 'Проиграна',       'color' => '#ef4444', 'order' => 5, 'is_lost' => true],
        ];

        foreach ($stages as $stage) {
            $pipeline->stages()->create($stage);
        }
    }
}
```

## 7. Установка фронтенда

```bash
# Новый проект
npm create vite@latest crm-frontend -- --template react-ts
cd crm-frontend

# Зависимости
npm install \
    @tanstack/react-query \
    @tanstack/react-query-devtools \
    zustand \
    axios \
    react-router-dom \
    @hello-pangea/dnd \
    recharts \
    date-fns

# shadcn/ui
npx shadcn@latest init
npx shadcn@latest add button input badge avatar card dialog
npx shadcn@latest add dropdown-menu separator table pagination
npx shadcn@latest add form select textarea toast

# Dev
npm install -D \
    @types/react \
    @typescript-eslint/eslint-plugin \
    prettier \
    eslint
```

## 8. vite.config.ts

```ts
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import path from 'path'

export default defineConfig({
    plugins: [react()],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, './src'),
        },
    },
    server: {
        proxy: {
            '/api': {
                target: 'http://localhost:8000',
                changeOrigin: true,
            },
        },
    },
})
```

## 9. Запуск

```bash
# Backend
php artisan serve           # API на :8000
php artisan horizon         # Queue worker с UI
php artisan scramble:export  # Генерация OpenAPI spec

# Frontend (другой терминал)
npm run dev                 # Vite на :5173

# Генерация TypeScript типов из OpenAPI
npx openapi-typescript http://localhost:8000/docs/api.json -o src/types/api.d.ts
```

## 10. Порядок разработки (рекомендуемый)

```
Неделя 1: Foundation
  ✓ Laravel + Auth + Sanctum
  ✓ Users, Roles, Permissions
  ✓ Event system + базовый Audit
  ✓ React scaffold + React Query + shadcn/ui
  ✓ Layout, Sidebar, Auth форма

Неделя 2: Core CRM
  ✓ Contacts CRUD (бэк + фронт)
  ✓ Companies CRUD
  ✓ Список + фильтры + пагинация

Неделя 3: Deals
  ✓ Deals CRUD
  ✓ Pipeline + Stages
  ✓ Kanban Board (drag-n-drop)
  ✓ MoveDeal action + события

Неделя 4: Activities
  ✓ Activities CRUD
  ✓ Timeline на карточке контакта/сделки
  ✓ Dashboard: виджеты, воронка, KPI

Неделя 5+: Расширения
  → Поиск (FULLTEXT → Meilisearch)
  → Import/Export (за feature flag)
  → Уведомления (email, telegram)
  → Отчёты
```

## Тесты (Pest)

```php
// tests/Feature/Contact/CreateContactTest.php
it('creates contact with valid data', function () {
    $user = User::factory()->withRole('manager')->create();

    $response = actingAs($user)
        ->postJson('/api/v1/contacts', [
            'first_name' => 'Иван',
            'last_name'  => 'Петров',
            'email'      => 'ivan@example.com',
            'status'     => 'lead',
        ]);

    $response->assertCreated()
        ->assertJsonPath('data.full_name', 'Иван Петров')
        ->assertJsonPath('data.status.value', 'lead');

    assertDatabaseHas('contacts', ['email' => 'ivan@example.com']);
});

it('fires ContactCreated event', function () {
    Event::fake([ContactCreated::class]);

    $user = User::factory()->withRole('manager')->create();

    actingAs($user)->postJson('/api/v1/contacts', [
        'first_name' => 'Test',
        'last_name'  => 'User',
    ]);

    Event::assertDispatched(ContactCreated::class);
});
```
