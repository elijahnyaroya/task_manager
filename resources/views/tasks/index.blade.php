@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="eyebrow mb-2">WORKSPACE</div>
        <h1 class="page-title mb-1">Your tasks, in order.</h1>
        <p class="text-secondary mb-0">Drag tasks to change their priority. Your changes are saved automatically.</p>
    </div>
    <button class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#newProjectModal">
        + New project
    </button>
</div>

@if ($projects->isEmpty())
    <section class="empty-state text-center">
        <div class="empty-icon">＋</div>
        <h2 class="h4 fw-bold">Create your first project</h2>
        <p class="text-secondary">Projects keep related tasks together.</p>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newProjectModal">Create a project</button>
    </section>
@else
    <section class="panel mb-4">
        <div class="row align-items-end g-3">
            <div class="col-md-7">
                <label for="projectFilter" class="form-label fw-semibold">Current project</label>
                <select id="projectFilter" class="form-select" onchange="window.location.href='{{ route('tasks.index') }}?project='+this.value">
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected($selectedProjectId === $project->id)>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5 text-md-end">
                <span class="task-count">{{ $tasks->count() }} {{ Str::plural('task', $tasks->count()) }}</span>
            </div>
        </div>
        @if ($selectedProject?->description)
            <p class="text-secondary small mt-3 mb-0">{{ $selectedProject->description }}</p>
        @endif
    </section>

    @if ($selectedProject)
        <section class="panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $selectedProject->name }}</h2>
                    <p class="text-secondary small mb-0">Priority 1 is the highest priority.</p>
                </div>
                <span class="drag-hint">⠿ Drag to reorder</span>
            </div>

            <form method="POST" action="{{ route('tasks.store') }}" class="add-task-form mb-4">
                @csrf
                <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                <div class="input-group">
                    <input type="text" name="name" class="form-control" placeholder="What needs to be done?" maxlength="255" required>
                    <button class="btn btn-primary px-4" type="submit">Add task</button>
                </div>
            </form>

            <div id="taskList"
                 data-project-id="{{ $selectedProject->id }}"
                 data-reorder-url="{{ route('tasks.reorder') }}">
                @forelse ($tasks as $task)
                    <article class="task-row" data-id="{{ $task->id }}">
                        <span class="drag-handle" title="Drag to reorder" aria-label="Drag to reorder">⠿</span>
                        <span class="priority-number">{{ $task->priority }}</span>
                        <div class="task-name flex-grow-1">{{ $task->name }}</div>
                        <div class="task-actions d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-light edit-task"
                                    data-bs-toggle="modal" data-bs-target="#editTaskModal"
                                    data-id="{{ $task->id }}" data-name="{{ $task->name }}">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                                  onsubmit="return confirm('Delete this task?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="text-center py-5 text-secondary" id="emptyTasks">
                        <div class="empty-icon">✓</div>
                        <p class="mb-0">No tasks yet. Add your first task above.</p>
                    </div>
                @endforelse
            </div>
            <div id="saveStatus" class="small text-secondary mt-3" role="status" aria-live="polite"></div>
        </section>
    @endif
@endif

{{-- Create project modal --}}
<div class="modal fade" id="newProjectModal" tabindex="-1" aria-labelledby="newProjectLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('projects.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="newProjectLabel">Create a project</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="projectName">Project name</label>
                <input id="projectName" name="name" class="form-control mb-3" maxlength="120" required>
                <label class="form-label" for="projectDescription">Description <span class="text-secondary">(optional)</span></label>
                <textarea id="projectDescription" name="description" class="form-control" rows="3" maxlength="1000"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create project</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit task modal --}}
<div class="modal fade" id="editTaskModal" tabindex="-1" aria-labelledby="editTaskLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editTaskForm" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="editTaskLabel">Edit task</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="editTaskName">Task name</label>
                <input id="editTaskName" name="name" class="form-control" maxlength="255" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Populate the edit dialog using the selected task's data attributes.
    document.querySelectorAll('.edit-task').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('editTaskName').value = button.dataset.name;
            document.getElementById('editTaskForm').action = `/tasks/${button.dataset.id}`;
        });
    });

    const list = document.getElementById('taskList');
    if (!list || !window.Sortable) return;

    const status = document.getElementById('saveStatus');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    new Sortable(list, {
        handle: '.drag-handle',
        animation: 160,
        ghostClass: 'task-ghost',
        onEnd: async () => {
            const taskIds = [...list.querySelectorAll('.task-row')].map(row => Number(row.dataset.id));

            // Update the visible numbers immediately; revert by reloading on failure.
            list.querySelectorAll('.task-row').forEach((row, index) => {
                row.querySelector('.priority-number').textContent = index + 1;
            });

            status.textContent = 'Saving new order…';

            try {
                const response = await fetch(list.dataset.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        project_id: Number(list.dataset.projectId),
                        task_ids: taskIds,
                    }),
                });

                if (!response.ok) throw new Error('The server could not save this order.');
                status.textContent = '✓ Order saved';
            } catch (error) {
                status.textContent = error.message + ' Reloading…';
                window.setTimeout(() => window.location.reload(), 900);
            }
        },
    });
});
</script>
@endpush
