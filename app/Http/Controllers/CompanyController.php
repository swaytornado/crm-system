<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 20);
        $search = $request->input('search');
        $status = $request->input('status');
        $ownerId = $request->input('owner_id');
        $industry = $request->input('industry');

        $query = Company::query()
            ->with(['owner:id,first_name,last_name', 'primaryContact'])
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('inn', 'like', "%{$search}%");
            }))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($ownerId, fn($q) => $q->where('owner_id', $ownerId))
            ->when($industry, fn($q) => $q->where('industry', $industry))
            ->where('tenant_id', Auth::user()->tenant_id ?? null) // if multitenant, adjust
            ->orderBy('created_at', 'desc');

        $companies = $query->paginate($perPage);

        return response()->json($companies);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'inn' => 'nullable|string|max:20|unique:companies,inn',
            'kpp' => 'nullable|string|max:20',
            'ogrn' => 'nullable|string|max:20|unique:companies,ogrn',
            'website' => 'nullable|url|max:500',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'fax' => 'nullable|string|max:50',
            'employees_count' => 'nullable|integer|min:0',
            'industry' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:100',
            'status' => 'required|string|in:lead,prospect,customer,partner,inactive',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array',
            'location' => 'nullable|array',
        ]);

        $validated['owner_id'] = Auth::id();
        $validated['tenant_id'] = Auth::user()->tenant_id ?? null;

        $company = Company::create($validated);

        return response()->json($company->load(['owner', 'primaryContact']), 201);
    }

    public function show(Request $request, Company $company)
    {
        $this->authorize('view', $company);

        $company->load([
            'owner:id,first_name,last_name',
            'contacts',
            'deals',
            'tasks',
            'documents',
            'activities',
            'notes',
            'tags',
        ]);

        return response()->json($company);
    }

    public function update(Request $request, Company $company)
    {
        $this->authorize('update', $company);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'inn' => 'nullable|string|max:20|unique:companies,inn,' . $company->id,
            'kpp' => 'nullable|string|max:20',
            'ogrn' => 'nullable|string|max:20|unique:companies,ogrn,' . $company->id,
            'website' => 'nullable|url|max:500',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'fax' => 'nullable|string|max:50',
            'employees_count' => 'nullable|integer|min:0',
            'industry' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:100',
            'status' => 'sometimes|required|string|in:lead,prospect,customer,partner,inactive',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array',
            'location' => 'nullable|array',
        ]);

        $company->update($validated);

        return response()->json($company->fresh(['owner', 'primaryContact']));
    }

    public function destroy(Request $request, Company $company)
    {
        $this->authorize('delete', $company);

        $company->delete();

        return response()->json(['message' => 'Company deleted successfully']);
    }
}
