# CRM Architecture — Архивариус-style

## Стек

| Слой | Технология |
|------|-----------|
| Backend | Laravel 11, PHP 8.3 |
| Auth | Laravel Sanctum (SPA) |
| Permissions | spatie/laravel-permission |
| Audit | owen-it/laravel-auditing |
| Queue | Redis + Laravel Horizon |
| Search | MySQL FULLTEXT → Meilisearch |
| Frontend | React 18 + TypeScript |
| State | Zustand (UI) + React Query (server) |
| UI Kit | shadcn/ui + Tailwind CSS |
| API Docs | dedoc/scramble → openapi-typescript |

---

## Backend: структура папок

```
app/
├── Domain/                        # Бизнес-логика (чистая, без Laravel)
│   ├── Contact/
│   │   ├── Contact.php            # Eloquent Model
│   │   ├── ContactRepository.php  # Interface
│   │   ├── ContactDTO.php         # Data Transfer Object
│   │   ├── ContactStatus.php      # Enum
│   │   └── Events/
│   │       ├── ContactCreated.php
│   │       └── ContactUpdated.php
│   ├── Company/
│   │   ├── Company.php
│   │   ├── CompanyRepository.php
│   │   └── CompanyDTO.php
│   ├── Deal/
│   │   ├── Deal.php
│   │   ├── DealRepository.php
│   │   ├── DealDTO.php
│   │   ├── DealStatus.php         # Enum: new, in_progress, won, lost
│   │   ├── Pipeline.php
│   │   └── Events/
│   │       ├── DealCreated.php
│   │       ├── DealStatusChanged.php
│   │       └── DealAssigned.php
│   ├── Activity/
│   │   ├── Activity.php
│   │   ├── ActivityType.php       # Enum: call, email, meeting, task, note
│   │   └── ActivityDTO.php
│   └── User/
│       ├── User.php
│       └── UserDTO.php
│
├── Application/                   # Use Cases / Services
│   ├── Contact/
│   │   ├── CreateContactAction.php
│   │   ├── UpdateContactAction.php
│   │   └── ImportContactsAction.php
│   ├── Deal/
│   │   ├── CreateDealAction.php
│   │   ├── MoveDealAction.php     # Меняет статус/этап воронки
│   │   └── AssignDealAction.php
│   └── Activity/
│       └── LogActivityAction.php
│
├── Infrastructure/                # Реализации интерфейсов
│   ├── Repositories/
│   │   ├── EloquentContactRepository.php
│   │   ├── EloquentDealRepository.php
│   │   └── EloquentCompanyRepository.php
│   └── Search/
│       └── MeilisearchContactSearch.php
│
├── Http/
│   ├── Controllers/
│   │   ├── Api/V1/
│   │   │   ├── ContactController.php
│   │   │   ├── CompanyController.php
│   │   │   ├── DealController.php
│   │   │   ├── ActivityController.php
│   │   │   ├── PipelineController.php
│   │   │   └── AuthController.php
│   │   └── Webhook/
│   │       └── TelegramWebhookController.php
│   ├── Requests/
│   │   ├── Contact/
│   │   │   ├── CreateContactRequest.php
│   │   │   └── UpdateContactRequest.php
│   │   └── Deal/
│   │       └── CreateDealRequest.php
│   └── Resources/
│       ├── ContactResource.php
│       ├── ContactCollection.php
│       ├── DealResource.php
│       └── UserResource.php
│
├── Jobs/
│   ├── ImportContactsJob.php
│   ├── ExportContactsJob.php
│   └── SendNotificationJob.php
│
├── Listeners/
│   ├── AuditContactChanges.php    # → auditing
│   ├── NotifyDealAssigned.php     # → email/telegram
│   └── UpdateDealStats.php        # → кэш воронки
│
└── Providers/
    ├── RepositoryServiceProvider.php  # Binding interfaces → implementations
    └── EventServiceProvider.php       # Event → Listener map
```

---

## Frontend: структура папок

```
src/
├── app/
│   ├── router.tsx                  # React Router v6
│   ├── providers.tsx               # Query + Auth + Theme providers
│   └── store.ts                    # Zustand store (UI state only)
│
├── features/                       # Feature-first (каждая фича изолирована)
│   ├── auth/
│   │   ├── api/                    # React Query hooks
│   │   ├── components/
│   │   └── store/                  # Zustand slice
│   ├── contacts/
│   │   ├── api/
│   │   │   ├── useContacts.ts
│   │   │   ├── useContact.ts
│   │   │   └── useCreateContact.ts
│   │   ├── components/
│   │   │   ├── ContactList.tsx
│   │   │   ├── ContactCard.tsx
│   │   │   ├── ContactForm.tsx
│   │   │   └── ContactFilters.tsx
│   │   ├── hooks/
│   │   └── types.ts                # Сгенерированные из OpenAPI
│   ├── deals/
│   │   ├── api/
│   │   ├── components/
│   │   │   ├── KanbanBoard.tsx     # Воронка
│   │   │   ├── DealCard.tsx
│   │   │   └── DealForm.tsx
│   │   └── types.ts
│   ├── companies/
│   ├── activities/
│   └── dashboard/
│       └── components/
│           ├── StatCard.tsx
│           ├── FunnelChart.tsx
│           └── RecentActivities.tsx
│
├── shared/
│   ├── api/
│   │   └── client.ts               # Axios instance + interceptors
│   ├── components/
│   │   ├── ui/                     # shadcn/ui переэкспорт
│   │   ├── DataTable.tsx           # Переиспользуемая таблица
│   │   ├── ConfirmDialog.tsx
│   │   └── PageHeader.tsx
│   ├── hooks/
│   │   ├── useDebounce.ts
│   │   └── usePermission.ts
│   └── lib/
│       ├── utils.ts
│       └── constants.ts
│
└── types/
    └── api.d.ts                    # Auto-generated from OpenAPI
```

---

## Правила разделения state

```
React Query  →  всё что приходит с сервера (contacts, deals, etc.)
Zustand      →  только UI state:
                  - selectedRows: string[]
                  - sidebarOpen: boolean
                  - activeFilters: FilterState
                  - modals: { createContact: boolean, ... }
```

---

## Event → Listener карта

```
ContactCreated      → AuditContactChanges, SendWelcomeEmail (если нужно)
ContactUpdated      → AuditContactChanges
DealCreated         → AuditDealChanges, UpdatePipelineCache
DealStatusChanged   → AuditDealChanges, NotifyAssignee, UpdatePipelineCache
DealAssigned        → NotifyDealAssigned
ActivityLogged      → NotifyMentionedUsers
```

---

## Feature Flags (config/features.php)

```php
return [
    'custom_fields'   => env('FEATURE_CUSTOM_FIELDS', false),
    'import_export'   => env('FEATURE_IMPORT_EXPORT', true),
    'telegram_bot'    => env('FEATURE_TELEGRAM', false),
    'meilisearch'     => env('FEATURE_MEILISEARCH', false),
    'email_tracking'  => env('FEATURE_EMAIL_TRACKING', false),
];
```
