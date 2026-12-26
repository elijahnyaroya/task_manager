<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Show tasks for the selected project. With no project selected,
     * the first project is selected to keep the screen focused.
     */
    public function index(Request $request): View
    {
        $projects = Project::query()->orderBy('name')->get();
        $selectedProjectId = $request->integer('project');

        if (!$selectedProjectId && $projects->isNotEmpty()) {
            $selectedProjectId = $projects->first()->id;
        }

        $selectedProject = $selectedProjectId
            ? $projects->firstWhere('id', $selectedProjectId)
            : null;

        if ($selectedProjectId && !$selectedProject) {
            abort(404, 'Project not found.');
        }

        $tasks = $selectedProject
            ? $selectedProject->tasks()->orderBy('priority')->orderBy('id')->get()
            : collect();

        return view('tasks.index', compact(
            'projects',
            'selectedProject',
            'selectedProjectId',
            'tasks'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated): void {
            // Lock the project task set while calculating the next position.
            $project = Project::query()->lockForUpdate()->findOrFail($validated['project_id']);
            $nextPriority = (int) $project->tasks()->max('priority') + 1;

            $project->tasks()->create([
                'name' => $validated['name'],
                'priority' => $nextPriority,
            ]);
        });

        return redirect()->route('tasks.index', ['project' => $validated['project_id']])
            ->with('success', 'Task created successfully.');
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $task->update(['name' => $validated['name']]);

        return redirect()->route('tasks.index', ['project' => $task->project_id])
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $projectId = $task->project_id;

        DB::transaction(function () use ($task, $projectId): void {
            $task->delete();
            $this->normalizePriorities($projectId);
        });

        return redirect()->route('tasks.index', ['project' => $projectId])
            ->with('success', 'Task deleted successfully.');
    }

    /**
     * Persist the order sent by SortableJS.
     *
     * The submitted IDs must be exactly the task IDs belonging to the
     * selected project. This prevents moving or reordering another
     * project's tasks by tampering with the request.
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['required', 'integer', 'distinct', 'exists:tasks,id'],
        ]);

        $projectId = (int) $validated['project_id'];
        $taskIds = array_map('intval', $validated['task_ids']);

        DB::transaction(function () use ($projectId, $taskIds): void {
            Project::query()->lockForUpdate()->findOrFail($projectId);

            $actualIds = Task::query()
                ->where('project_id', $projectId)
                ->lockForUpdate()
                ->orderBy('priority')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // Require a complete permutation: no omissions, extras or duplicates.
            $submittedSorted = $taskIds;
            $actualSorted = $actualIds;
            sort($submittedSorted);
            sort($actualSorted);

            abort_unless($submittedSorted === $actualSorted, 422, 'Invalid task order.');

            // Assign contiguous priorities beginning at 1.
            foreach ($taskIds as $index => $taskId) {
                Task::query()
                    ->where('project_id', $projectId)
                    ->whereKey($taskId)
                    ->update([
                        'priority' => $index + 1,
                        'updated_at' => now(),
                    ]);
            }
        });

        return response()->json([
            'message' => 'Task order saved.',
            'task_ids' => $taskIds,
        ]);
    }

    /** Close priority gaps after a task is removed. */
    private function normalizePriorities(int $projectId): void
    {
        $tasks = Task::query()
            ->where('project_id', $projectId)
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        foreach ($tasks as $index => $task) {
            $task->update(['priority' => $index + 1]);
        }
    }
}
