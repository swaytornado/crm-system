<?php

// ============================================================
// HTTP LAYER — Controllers, Requests, Resources
// ============================================================

// app/Http/Controllers/Api/V1/ContactController.php
namespace App\Http\Controllers\Api\V1;

use App\Application\Contact\CreateContactAction;
use App\Application\Contact\UpdateContactAction;
use App\Domain\Contact\ContactDTO;
use App\Domain\Contact\ContactRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\CreateContactRequest;
use App\Http\Requests\Contact\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * @tags Contacts
 */
class ContactController extends Controller
{
    public function __construct(
        private ContactRepository    $contacts,
        private CreateContactAction  $createContact,
        private UpdateContactAction  $updateContact,
    ) {}

    /**
     * Список контактов с фильтрами и пагинацией
     *
     * @queryParam search string Поиск по имени, email, телефону. Example: Иван
     * @queryParam status string Статус: lead|active|inactive|blocked
     * @queryParam company_id integer ID компании
     * @queryParam assigned_to integer ID ответственного
     * @queryParam per_page integer Записей на страницу. Example: 25
     */
    public function index(Request $request): ResourceCollection
    {
        $this->authorize('viewAny', Contact::class);

        $contacts = $this->contacts->paginate(
            filters: $request->only(['search', 'status', 'company_id', 'assigned_to', 'tags', 'sort_by', 'sort_dir']),
            perPage: $request->integer('per_page', 25),
        );

        return ContactResource::collection($contacts);
    }

    /**
     * Создать контакт
     */
    public function store(CreateContactRequest $request): ContactResource
    {
        $this->authorize('create', Contact::class);

        $contact = $this->createContact->execute(
            dto:       ContactDTO::fromArray($request->validated()),
            createdBy: $request->user()->id,
        );

        return new ContactResource($contact);
    }

    /**
     * Получить контакт
     */
    public function show(int $id): ContactResource
    {
        $contact = $this->contacts->findById($id);

        abort_if(!$contact, 404, 'Контакт не найден');
        $this->authorize('view', $contact);

        return new ContactResource($contact);
    }

    /**
     * Обновить контакт
     */
    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $this->authorize('update', $contact);

        $contact = $this->updateContact->execute(
            contact: $contact,
            dto:     ContactDTO::fromArray($request->validated()),
        );

        return new ContactResource($contact);
    }

    /**
     * Удалить контакт (soft delete)
     */
    public function destroy(Contact $contact): JsonResponse
    {
        $this->authorize('delete', $contact);

        $this->contacts->delete($contact);

        return response()->json(['message' => 'Контакт удалён'], 200);
    }
}

// ============================================================

// app/Http/Requests/Contact/CreateContactRequest.php
namespace App\Http\Requests\Contact;

use App\Domain\Contact\ContactStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreateContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Проверка в Policy
    }

    public function rules(): array
    {
        return [
            'first_name'    => ['required', 'string', 'max:100'],
            'last_name'     => ['required', 'string', 'max:100'],
            'middle_name'   => ['nullable', 'string', 'max:100'],
            'email'         => ['nullable', 'email', 'max:255', 'unique:contacts,email'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'position'      => ['nullable', 'string', 'max:255'],
            'telegram'      => ['nullable', 'string', 'max:255'],
            'status'        => ['nullable', new Enum(ContactStatus::class)],
            'birthdate'     => ['nullable', 'date'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'company_id'    => ['nullable', 'integer', 'exists:companies,id'],
            'assigned_to'   => ['nullable', 'integer', 'exists:users,id'],
            'custom_fields' => ['nullable', 'array'],
            'tags'          => ['nullable', 'array'],
            'tags.*'        => ['string', 'max:50'],
        ];
    }
}

// ============================================================

// app/Http/Resources/ContactResource.php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ContactResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'full_name'     => $this->full_name,
            'first_name'    => $this->first_name,
            'last_name'     => $this->last_name,
            'middle_name'   => $this->middle_name,
            'email'         => $this->email,
            'phone'         => $this->phone,
            'position'      => $this->position,
            'telegram'      => $this->telegram,
            'status'        => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'birthdate'     => $this->birthdate?->format('Y-m-d'),
            'description'   => $this->description,
            'custom_fields' => $this->custom_fields ?? [],
            'tags'          => $this->tags ?? [],

            // Связи — загружаются только если были eager-loaded
            'company'  => new CompanyResource($this->whenLoaded('company')),
            'assignee' => new UserResource($this->whenLoaded('assignee')),
            'deals'    => DealResource::collection($this->whenLoaded('deals')),

            // Мета
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),

            // Разрешения текущего пользователя на этот ресурс
            'can' => [
                'update' => $request->user()?->can('update', $this->resource),
                'delete' => $request->user()?->can('delete', $this->resource),
            ],
        ];
    }
}

// ============================================================
// ROUTES — routes/api.php
// ============================================================

Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {

    // Auth
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Contacts
    Route::apiResource('contacts', ContactController::class);
    Route::get('contacts/{contact}/activities', [ContactController::class, 'activities']);
    Route::get('contacts/{contact}/deals', [ContactController::class, 'deals']);

    // Companies
    Route::apiResource('companies', CompanyController::class);

    // Deals
    Route::apiResource('deals', DealController::class);
    Route::patch('deals/{deal}/move', [DealController::class, 'move']);  // Переместить в воронке
    Route::patch('deals/{deal}/assign', [DealController::class, 'assign']);

    // Activities
    Route::apiResource('activities', ActivityController::class);

    // Pipelines
    Route::apiResource('pipelines', PipelineController::class);
    Route::get('pipelines/{pipeline}/board', [PipelineController::class, 'board']); // Kanban view

    // Users & Permissions
    Route::apiResource('users', UserController::class);
    Route::get('roles', [RoleController::class, 'index']);

    // Search (быстрый глобальный поиск)
    Route::get('search', [SearchController::class, 'index']);

    // Import/Export (за feature flag)
    Route::middleware('feature:import_export')->group(function () {
        Route::post('contacts/import', [ImportController::class, 'contacts']);
        Route::get('contacts/export', [ExportController::class, 'contacts']);
    });
});
