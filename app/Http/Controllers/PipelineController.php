<?php

namespace App\Http\Controllers;

use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PipelineController extends Controller
{
    public function index(Request $request)
    {
        $pipelines = Pipeline::where('tenant_id', Auth::user()->tenant_id ?? null)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return response()->json($pipelines);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'stages' => 'required|array|min:1',
            'stages.*.name' => 'required|string|max:150',
            'stages.*.description' => 'nullable|string',
            'stages.*.is_won_stage' => 'boolean',
            'stages.*.is_lost_stage' => 'boolean',
            'stages.*.settings' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $pipeline = Pipeline::create([
            'tenant_id' => Auth::user()->tenant_id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => 0,
        ]);

        // Create stages
        foreach ($validated['stages'] as $index => $stageData) {
            $pipeline->stages()->create([
                'name' => $stageData['name'],
                'slug' => \Illuminate\Support\Str::slug($stageData['name']),
                'description' => $stageData['description'] ?? null,
                'sort_order' => $index,
                'is_won_stage' => $stageData['is_won_stage'] ?? false,
                'is_lost_stage' => $stageData['is_lost_stage'] ?? false,
                'settings' => $stageData['settings'] ?? [],
            ]);
        }

        return response()->json($pipeline->load('stages'), 201);
    }

    public function show(Request $request, Pipeline $pipeline)
    {
        $this->authorize('view', $pipeline);

        $pipeline->load(['stages' => fn($q) => $q->orderBy('sort_order')]);

        return response()->json($pipeline);
    }

    public function update(Request $request, Pipeline $pipeline)
    {
        $this->authorize('update', $pipeline);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'stages' => 'sometimes|array',
            'stages.*.id' => 'nullable|exists:pipeline_stages,id',
            'stages.*.name' => 'required|string|max:150',
            'stages.*.description' => 'nullable|string',
            'stages.*.is_won_stage' => 'boolean',
            'stages.*.is_lost_stage' => 'boolean',
            'stages.*.settings' => 'nullable|array',
        ]);

        $pipeline->update([
            'name' => $validated['name'] ?? $pipeline->name,
            'description' => $validated['description'] ?? $pipeline->description,
            'is_active' => $validated['is_active'] ?? $pipeline->is_active,
        ]);

        // Update stages if provided
        if (isset($validated['stages'])) {
            DB::transaction(function () use ($pipeline, $validated) {
                // Delete stages not in the update
                $stageIds = collect($validated['stages'])->pluck('id')->filter()->toArray();
                $pipeline->stages()->whereNotIn('id', $stageIds)->delete();

                // Update or create stages
                foreach ($validated['stages'] as $index => $stageData) {
                    if (isset($stageData['id'])) {
                        $stage = $pipeline->stages()->find($stageData['id']);
                        if ($stage) {
                            $stage->update([
                                'name' => $stageData['name'],
                                'slug' => \Illuminate\Support\Str::slug($stageData['name']),
                                'description' => $stageData['description'] ?? null,
                                'sort_order' => $index,
                                'is_won_stage' => $stageData['is_won_stage'] ?? false,
                                'is_lost_stage' => $stageData['is_lost_stage'] ?? false,
                                'settings' => $stageData['settings'] ?? [],
                            ]);
                        }
                    } else {
                        $pipeline->stages()->create([
                            'name' => $stageData['name'],
                            'slug' => \Illuminate\Support\Str::slug($stageData['name']),
                            'description' => $stageData['description'] ?? null,
                            'sort_order' => $index,
                            'is_won_stage' => $stageData['is_won_stage'] ?? false,
                            'is_lost_stage' => $stageData['is_lost_stage'] ?? false,
                            'settings' => $stageData['settings'] ?? [],
                        ]);
                    }
                }
            });
        }

        return response()->json($pipeline->fresh(['stages']));
    }

    public function destroy(Request $request, Pipeline $pipeline)
    {
        $this->authorize('delete', $pipeline);

        // Check if pipeline has deals
        if ($pipeline->deals()->exists()) {
            return response()->json([
                'message' => 'Cannot delete pipeline with associated deals.',
            ], 422);
        }

        $pipeline->delete();

        return response()->json(['message' => 'Pipeline deleted successfully']);
    }

    public function stages(Pipeline $pipeline)
    {
        $stages = $pipeline->stages()->orderBy('sort_order')->get();

        return response()->json($stages);
    }
}
