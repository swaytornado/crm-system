<?php

// ============================================================
// DOMAIN LAYER — чистая бизнес-логика
// ============================================================

// app/Domain/Contact/ContactStatus.php
namespace App\Domain\Contact;

enum ContactStatus: string
{
    case Lead     = 'lead';
    case Active   = 'active';
    case Inactive = 'inactive';
    case Blocked  = 'blocked';

    public function label(): string
    {
        return match($this) {
            self::Lead     => 'Лид',
            self::Active   => 'Активный',
            self::Inactive => 'Неактивный',
            self::Blocked  => 'Заблокирован',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Lead     => 'blue',
            self::Active   => 'green',
            self::Inactive => 'gray',
            self::Blocked  => 'red',
        };
    }
}

// ============================================================

// app/Domain/Contact/ContactDTO.php
namespace App\Domain\Contact;

use App\Domain\Contact\ContactStatus;

readonly class ContactDTO
{
    public function __construct(
        public string        $firstName,
        public string        $lastName,
        public ?string       $middleName,
        public ?string       $email,
        public ?string       $phone,
        public ?string       $position,
        public ?string       $telegram,
        public ContactStatus $status,
        public ?int          $companyId,
        public ?int          $assignedTo,
        public ?array        $customFields,
        public ?array        $tags,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            firstName:    $data['first_name'],
            lastName:     $data['last_name'],
            middleName:   $data['middle_name'] ?? null,
            email:        $data['email'] ?? null,
            phone:        $data['phone'] ?? null,
            position:     $data['position'] ?? null,
            telegram:     $data['telegram'] ?? null,
            status:       ContactStatus::from($data['status'] ?? 'lead'),
            companyId:    $data['company_id'] ?? null,
            assignedTo:   $data['assigned_to'] ?? null,
            customFields: $data['custom_fields'] ?? null,
            tags:         $data['tags'] ?? null,
        );
    }
}

// ============================================================

// app/Domain/Contact/Contact.php
namespace App\Domain\Contact;

use App\Domain\Activity\Activity;
use App\Domain\Company\Company;
use App\Domain\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class Contact extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'first_name', 'last_name', 'middle_name',
        'email', 'phone', 'position', 'telegram',
        'status', 'birthdate', 'description',
        'custom_fields', 'tags',
        'company_id', 'assigned_to', 'created_by',
    ];

    protected $casts = [
        'status'        => ContactStatus::class,
        'custom_fields' => 'array',
        'tags'          => 'array',
        'birthdate'     => 'date',
    ];

    // Computed attribute
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    // Relations
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}

// ============================================================

// app/Domain/Contact/ContactRepository.php (Interface)
namespace App\Domain\Contact;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ContactRepository
{
    public function findById(int $id): ?Contact;

    public function findByEmail(string $email): ?Contact;

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function create(ContactDTO $dto): Contact;

    public function update(Contact $contact, ContactDTO $dto): Contact;

    public function delete(Contact $contact): void;

    public function search(string $query, int $limit = 10): Collection;
}

// ============================================================

// app/Domain/Deal/DealStatus.php
namespace App\Domain\Deal;

enum DealStatus: string
{
    case New        = 'new';
    case InProgress = 'in_progress';
    case Won        = 'won';
    case Lost       = 'lost';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Won, self::Lost]);
    }
}

// ============================================================

// app/Domain/Deal/Deal.php
namespace App\Domain\Deal;

class Deal extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $casts = [
        'status'              => DealStatus::class,
        'amount'              => 'decimal:2',
        'expected_close_date' => 'date',
        'closed_at'           => 'date',
        'custom_fields'       => 'array',
    ];

    // Scope для воронки
    public function scopeInPipeline($query, int $pipelineId)
    {
        return $query->where('pipeline_id', $pipelineId);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [DealStatus::Won, DealStatus::Lost]);
    }
}

// ============================================================
// APPLICATION LAYER — Use Cases
// ============================================================

// app/Application/Contact/CreateContactAction.php
namespace App\Application\Contact;

use App\Domain\Contact\Contact;
use App\Domain\Contact\ContactDTO;
use App\Domain\Contact\ContactRepository;
use App\Domain\Contact\Events\ContactCreated;
use Illuminate\Support\Facades\DB;

class CreateContactAction
{
    public function __construct(
        private ContactRepository $contacts,
    ) {}

    public function execute(ContactDTO $dto, int $createdBy): Contact
    {
        return DB::transaction(function () use ($dto, $createdBy) {
            $contact = $this->contacts->create($dto);

            event(new ContactCreated($contact, $createdBy));

            return $contact;
        });
    }
}

// ============================================================

// app/Application/Deal/MoveDealAction.php
namespace App\Application\Deal;

use App\Domain\Deal\Deal;
use App\Domain\Deal\DealStatus;
use App\Domain\Deal\Events\DealStatusChanged;
use Illuminate\Support\Facades\DB;

class MoveDealAction
{
    public function execute(Deal $deal, int $stageId, ?DealStatus $status = null): Deal
    {
        return DB::transaction(function () use ($deal, $stageId, $status) {
            $oldStatus = $deal->status;
            $oldStage  = $deal->stage_id;

            $deal->stage_id = $stageId;

            if ($status !== null) {
                $deal->status = $status;

                if ($status->isTerminal()) {
                    $deal->closed_at = now();
                }
            }

            $deal->save();

            if ($oldStatus !== $deal->status || $oldStage !== $deal->stage_id) {
                event(new DealStatusChanged(
                    deal:      $deal,
                    oldStatus: $oldStatus,
                    newStatus: $deal->status,
                    movedBy:   auth()->id(),
                ));
            }

            return $deal->fresh(['stage', 'contact', 'assignee']);
        });
    }
}

// ============================================================
// INFRASTRUCTURE LAYER — Реализации
// ============================================================

// app/Infrastructure/Repositories/EloquentContactRepository.php
namespace App\Infrastructure\Repositories;

use App\Domain\Contact\Contact;
use App\Domain\Contact\ContactDTO;
use App\Domain\Contact\ContactRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentContactRepository implements ContactRepository
{
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Contact::query()
            ->with(['company', 'assignee'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->whereFullText(['first_name', 'last_name', 'email', 'phone'], $search);
            })
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['company_id'] ?? null, fn($q, $v) => $q->where('company_id', $v))
            ->when($filters['assigned_to'] ?? null, fn($q, $v) => $q->where('assigned_to', $v))
            ->when($filters['tags'] ?? null, function ($q, $tags) {
                foreach ($tags as $tag) {
                    $q->whereJsonContains('tags', $tag);
                }
            })
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc')
            ->paginate($perPage);
    }

    public function create(ContactDTO $dto): Contact
    {
        return Contact::create([
            'first_name'    => $dto->firstName,
            'last_name'     => $dto->lastName,
            'middle_name'   => $dto->middleName,
            'email'         => $dto->email,
            'phone'         => $dto->phone,
            'position'      => $dto->position,
            'telegram'      => $dto->telegram,
            'status'        => $dto->status,
            'company_id'    => $dto->companyId,
            'assigned_to'   => $dto->assignedTo,
            'custom_fields' => $dto->customFields,
            'tags'          => $dto->tags,
            'created_by'    => auth()->id(),
        ]);
    }

    public function update(Contact $contact, ContactDTO $dto): Contact
    {
        $contact->update([
            'first_name'    => $dto->firstName,
            'last_name'     => $dto->lastName,
            'middle_name'   => $dto->middleName,
            'email'         => $dto->email,
            'phone'         => $dto->phone,
            'position'      => $dto->position,
            'telegram'      => $dto->telegram,
            'status'        => $dto->status,
            'company_id'    => $dto->companyId,
            'assigned_to'   => $dto->assignedTo,
            'custom_fields' => $dto->customFields,
            'tags'          => $dto->tags,
        ]);

        return $contact->fresh();
    }

    public function findById(int $id): ?Contact
    {
        return Contact::with(['company', 'assignee', 'deals', 'activities'])->find($id);
    }

    public function findByEmail(string $email): ?Contact
    {
        return Contact::where('email', $email)->first();
    }

    public function delete(Contact $contact): void
    {
        $contact->delete(); // SoftDelete
    }

    public function search(string $query, int $limit = 10): Collection
    {
        return Contact::whereFullText(['first_name', 'last_name', 'email', 'phone'], $query)
            ->limit($limit)
            ->get(['id', 'first_name', 'last_name', 'email', 'phone']);
    }
}

// ============================================================

// app/Providers/RepositoryServiceProvider.php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Binding interfaces → implementations
        $this->app->bind(
            \App\Domain\Contact\ContactRepository::class,
            \App\Infrastructure\Repositories\EloquentContactRepository::class,
        );

        $this->app->bind(
            \App\Domain\Deal\DealRepository::class,
            \App\Infrastructure\Repositories\EloquentDealRepository::class,
        );

        $this->app->bind(
            \App\Domain\Company\CompanyRepository::class,
            \App\Infrastructure\Repositories\EloquentCompanyRepository::class,
        );
    }
}
