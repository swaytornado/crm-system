<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Company;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 20);
        $search = $request->input('search');
        $companyId = $request->input('company_id');
        $ownerId = $request->input('owner_id');
        $tags = $request->input('tags');

        $query = Contact::query()
            ->with(['owner:id,first_name,last_name', 'company:id,name'])
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when($ownerId, fn($q) => $q->where('owner_id', $ownerId))
            ->when($tags, fn($q) => $q->whereHas('tags', fn($tq) => $tq->whereIn('slug', (array)$tags)))
            ->where('tenant_id', Auth::user()->tenant_id ?? null)
            ->orderBy('last_name')
            ->orderBy('first_name');

        $contacts = $query->paginate($perPage);

        return response()->json($contacts);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'nullable|email|max:255|unique:contacts,email',
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|string|in:male,female,other',
            'position' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',
            'region' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country_code' => 'nullable|string|size:2',
            'social_links' => 'nullable|array',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array',
            'company_id' => 'nullable|exists:companies,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:tags,id',
        ]);

        $validated['owner_id'] = Auth::id();
        $validated['tenant_id'] = Auth::user()->tenant_id ?? null;

        $contact = Contact::create($validated);

        // Attach tags if provided
        if (isset($validated['tag_ids'])) {
            $contact->tags()->attach($validated['tag_ids']);
        }

        return response()->json($contact->load(['owner', 'company', 'tags']), 201);
    }

    public function show(Request $request, Contact $contact)
    {
        $this->authorize('view', $contact);

        $contact->load([
            'owner:id,first_name,last_name',
            'company',
            'deals',
            'tasks',
            'documents',
            'activities',
            'notes',
            'tags',
        ]);

        return response()->json($contact);
    }

    public function update(Request $request, Contact $contact)
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'first_name' => 'sometimes|required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',
            'email' => 'nullable|email|max:255|unique:contacts,email,' . $contact->id,
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|string|in:male,female,other',
            'position' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',
            'region' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country_code' => 'nullable|string|size:2',
            'social_links' => 'nullable|array',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array',
            'company_id' => 'nullable|exists:companies,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:tags,id',
        ]);

        // Sync tags if provided
        if (isset($validated['tag_ids'])) {
            $contact->tags()->sync($validated['tag_ids']);
            unset($validated['tag_ids']);
        }

        $contact->update($validated);

        return response()->json($contact->fresh(['owner', 'company', 'tags']));
    }

    public function destroy(Request $request, Contact $contact)
    {
        $this->authorize('delete', $contact);

        $contact->delete();

        return response()->json(['message' => 'Contact deleted successfully']);
    }

    public function activities(Request $request, Contact $contact)
    {
        $this->authorize('view', $contact);

        $perPage = $request->input('per_page', 20);

        $activities = $contact->activities()
            ->with(['user:id,first_name,last_name'])
            ->orderBy('occurred_at', 'desc')
            ->paginate($perPage);

        return response()->json($activities);
    }

    public function deals(Request $request, Contact $contact)
    {
        $this->authorize('view', $contact);

        $perPage = $request->input('per_page', 20);

        $deals = $contact->deals()
            ->with(['owner:id,first_name,last_name', 'pipeline', 'stage'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($deals);
    }
}
