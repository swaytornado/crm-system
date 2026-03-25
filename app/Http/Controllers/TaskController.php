<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 20);
        $status = $request->input('status');
        $type = $request->input('type');
        $priority = $request->input('priority');
        $assigneeId = $request->input('assignee_id');
        $creatorId = $request->input('creator_id');
        $dueBefore = $request->input('due_before');
        $dueAfter = $request->input('due_after');
        $overdue = $request->input('overdue', false);

        $query = Task::query()
            ->with(['assignee:id,first_name,last_name', 'creator:id,first_name,last_name'])
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($type, fn($q) => $q->where('type', $type))
            ->when($priority, fn($q) => $q->where('priority', $priority))
            ->when($assigneeId, fn($q) => $q->where('assignee_id', $assigneeId))
            ->when($creatorId, fn($q) => $q->where('creator_id', $creatorId))
            ->when($overdue, fn($q) => $q->overdue())
            ->when($dueBefore, fn($q) => $q->where('due_date', '<=', $dueBefore))
            ->when($dueAfter, fn($q) => $q->where('due_date', '>=', $dueAfter))
            ->where('tenant_id', Auth::user()->tenant_id ?? null)
            ->orderBy('due_date')
            ->orderBy('priority');

        $tasks = $query->paginate($perPage);

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|string|in:call,email,meeting,task,follow_up,reminder,other',
            'priority' => 'required|string|in:low,normal,high,urgent',
            'assignee_id' => 'nullable|exists:users,id',
            'deal_id' => 'nullable|exists:deals,id',
            'contact_id' => 'nullable|exists:contacts,id',
            'company_id' => 'nullable|exists:companies,id',
            'due_date' => 'nullable|date',
            'estimated_duration_minutes' => 'nullable|integer|min:1',
            'is_recurring' => 'boolean',
            'recurrence_rule' => 'nullable|array',
            'custom_fields' => 'nullable|array',
        ]);

        $validated['creator_id'] = Auth::id();
        $validated['tenant_id'] = Auth::user()->tenant_id ?? null;
        $validated['status'] = 'pending';

        $task = Task::create($validated);

        return response()->json($task->load(['assignee', 'creator']), 201);
    }

    public function show(Request $request, Task $task)
    {
        $this->authorize('view', $task);

        $task->load(['assignee', 'creator', 'deal', 'contact', 'company', 'activities']);

        return response()->json($task);
    }

    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'sometimes|required|string|in:call,email,meeting,task,follow_up,reminder,other',
            'priority' => 'sometimes|required|string|in:low,normal,high,urgent',
            'assignee_id' => 'nullable|exists:users,id',
            'deal_id' => 'nullable|exists:deals,id',
            'contact_id' => 'nullable|exists:contacts,id',
            'company_id' => 'nullable|exists:companies,id',
            'due_date' => 'nullable|date',
            'estimated_duration_minutes' => 'nullable|integer|min:1',
            'actual_duration_minutes' => 'nullable|integer|min:0',
            'is_recurring' => 'boolean',
            'recurrence_rule' => 'nullable|array',
            'custom_fields' => 'nullable|array',
        ]);

        $task->update($validated);

        return response()->json($task->fresh(['assignee', 'creator']));
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->json(['message' => 'Task deleted successfully']);
    }

    public function complete(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $task->complete();

        return response()->json([
            'message' => 'Task completed successfully',
            'task' => $task->fresh(),
        ]);
    }
}
