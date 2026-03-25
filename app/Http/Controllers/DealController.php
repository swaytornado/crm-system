<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DealController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 20);
        $search = $request->input('search');
        $status = $request->input('status');
        $pipelineId = $request->input('pipeline_id');
        $stageId = $request->input('stage_id');
        $ownerId = $request->input('owner_id');
        $contactId = $request->input('contact_id');
        $companyId = $request->input('company_id');

        $query = Deal::query()
            ->with([
                'owner:id,first_name,last_name',
                'contact:id,first_name,last_name',
                'company:id,name',
                'pipeline:id,name',
                'stage:id,name,color',
            ])
            ->when($search, fn($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($pipelineId, fn($q) => $q->where('pipeline_id', $pipelineId))
            ->when($stageId, fn($q) => $q->where('pipeline_stage_id', $stageId))
            ->when($ownerId, fn($q) => $q->where('owner_id', $ownerId))
            ->when($contactId, fn($q) => $q->where('contact_id', $contactId))
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->where('tenant_id', Auth::user()->tenant_id ?? null)
            ->orderBy('created_at', 'desc');

        $deals = $query->paginate($perPage);

        return response()->json($deals);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'contact_id' => 'nullable|exists:contacts,id',
            'company_id' => 'nullable|exists:companies,id',
            'pipeline_id' => 'required|exists:pipelines,id',
            'pipeline_stage_id' => 'required|exists:pipeline_stages,id',
            'probability' => 'required|integer|min:0|max:100',
            'status' => 'required|string|in:open,won,lost,on_hold,cancelled',
            'expected_close_date' => 'nullable|date',
            'source' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array',
        ]);

        $validated['owner_id'] = Auth::id();
        $validated['tenant_id'] = Auth::user()->tenant_id ?? null;

        // Ensure stage belongs to pipeline
        $stage = PipelineStage::findOrFail($validated['pipeline_stage_id']);
        if ($stage->pipeline_id != $validated['pipeline_id']) {
            throw ValidationException::withMessages([
                'pipeline_stage_id' => ['Selected stage does not belong to the pipeline.'],
            ]);
        }

        $deal = Deal::create($validated);

        return response()->json($deal->load(['owner', 'contact', 'company', 'pipeline', 'stage']), 201);
    }

    public function show(Request $request, Deal $deal)
    {
        $this->authorize('view', $deal);

        $deal->load([
            'owner:id,first_name,last_name',
            'contact',
            'company',
            'pipeline',
            'stage',
            'tasks',
            'documents',
            'activities',
            'notes',
            'tags',
        ]);

        return response()->json($deal);
    }

    public function update(Request $request, Deal $deal)
    {
        $this->authorize('update', $deal);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'amount' => 'sometimes|required|numeric|min:0',
            'currency' => 'sometimes|required|string|size:3',
            'contact_id' => 'nullable|exists:contacts,id',
            'company_id' => 'nullable|exists:companies,id',
            'pipeline_id' => 'sometimes|required|exists:pipelines,id',
            'pipeline_stage_id' => 'sometimes|required|exists:pipeline_stages,id',
            'probability' => 'sometimes|required|integer|min:0|max:100',
            'status' => 'sometimes|required|string|in:open,won,lost,on_hold,cancelled',
            'expected_close_date' => 'nullable|date',
            'actual_close_date' => 'nullable|date',
            'source' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array',
        ]);

        // If stage changed, set probability based on stage
        if (isset($validated['pipeline_stage_id'])) {
            $stage = PipelineStage::findOrFail($validated['pipeline_stage_id']);
            if ($validated['pipeline_id'] ?? $deal->pipeline_id != $stage->pipeline_id) {
                throw ValidationException::withMessages([
                    'pipeline_stage_id' => ['Selected stage does not belong to the pipeline.'],
                ]);
            }
            // Auto-set probability from stage if not explicitly provided
            if (!array_key_exists('probability', $validated)) {
                $validated['probability'] = $stage->probability;
            }
            // Auto-set status if won/lost stage
            if ($stage->is_won_stage && !array_key_exists('status', $validated)) {
                $validated['status'] = 'won';
                $validated['actual_close_date'] = now();
            } elseif ($stage->is_lost_stage && !array_key_exists('status', $validated)) {
                $validated['status'] = 'lost';
            }
        }

        $deal->update($validated);

        return response()->json($deal->fresh(['owner', 'contact', 'company', 'pipeline', 'stage']));
    }

    public function destroy(Request $request, Deal $deal)
    {
        $this->authorize('delete', $deal);

        $deal->delete();

        return response()->json(['message' => 'Deal deleted successfully']);
    }

    public function changeStage(Request $request, Deal $deal)
    {
        $this->authorize('update', $deal);

        $validated = $request->validate([
            'stage_id' => 'required|exists:pipeline_stages,id',
            'force' => 'boolean',
        ]);

        $stage = PipelineStage::findOrFail($validated['stage_id']);

        // Validate stage belongs to same pipeline
        if ($stage->pipeline_id !== $deal->pipeline_id) {
            throw ValidationException::withMessages([
                'stage_id' => ['Stage does not belong to deal pipeline.'],
            ]);
        }

        $oldStage = $deal->stage;

        DB::transaction(function () use ($deal, $stage, $oldStage, $request) {
            $deal->pipeline_stage_id = $stage->id;
            $deal->probability = $stage->probability;

            // Auto update status based on stage
            if ($stage->is_won_stage) {
                $deal->status = 'won';
                $deal->actual_close_date = now();
            } elseif ($stage->is_lost_stage) {
                $deal->status = 'lost';
            }

            $deal->save();

            // Log activity
            activity()
                ->causedBy($request->user())
                ->performedOn($deal)
                ->log('changed_stage', [
                    'from' => $oldStage->name,
                    'to' => $stage->name,
                    'old_probability' => $oldStage->probability,
                    'new_probability' => $stage->probability,
                ]);
        });

        return response()->json([
            'message' => 'Deal stage changed successfully',
            'deal' => $deal->fresh(['stage']),
        ]);
    }

    public function stages(Request $request, Pipeline $pipeline = null)
    {
        if (!$pipeline) {
            // Return all active pipelines with stages
            $pipelines = Pipeline::where('is_active', true)
                ->with(['stages' => fn($q) => $q->orderBy('sort_order')])
                ->get();

            return response()->json($pipelines);
        }

        return response()->json($pipeline->stages()->orderBy('sort_order')->get());
    }
}
