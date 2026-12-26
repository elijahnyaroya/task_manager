<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_project_and_tasks(): void
    {
        $project = Project::create(['name' => 'Demo project']);

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'First task',
        ])->assertRedirect(route('tasks.index', ['project' => $project->id]));

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'name' => 'First task',
            'priority' => 1,
        ]);
    }

    public function test_reordering_assigns_contiguous_priorities(): void
    {
        $project = Project::create(['name' => 'Reorder project']);
        $first = $project->tasks()->create(['name' => 'First', 'priority' => 1]);
        $second = $project->tasks()->create(['name' => 'Second', 'priority' => 2]);

        $this->postJson(route('tasks.reorder'), [
            'project_id' => $project->id,
            'task_ids' => [$second->id, $first->id],
        ])->assertOk();

        $this->assertDatabaseHas('tasks', ['id' => $second->id, 'priority' => 1]);
        $this->assertDatabaseHas('tasks', ['id' => $first->id, 'priority' => 2]);
    }

    public function test_reordering_rejects_tasks_from_another_project(): void
    {
        $project = Project::create(['name' => 'Project A']);
        $otherProject = Project::create(['name' => 'Project B']);
        $taskA = $project->tasks()->create(['name' => 'A', 'priority' => 1]);
        $taskB = $otherProject->tasks()->create(['name' => 'B', 'priority' => 1]);

        $this->postJson(route('tasks.reorder'), [
            'project_id' => $project->id,
            'task_ids' => [$taskA->id, $taskB->id],
        ])->assertStatus(422);
    }
}
