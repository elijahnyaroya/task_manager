<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // A small sample project makes the application ready to explore after setup.
        $project = Project::firstOrCreate(
            ['name' => 'Website Redesign'],
            ['description' => 'Example project for organizing tasks.']
        );

        foreach ([
                     'Prepare project requirements',
                     'Create wireframes',
                     'Build the homepage',
                 ] as $index => $name) {
            $project->tasks()->firstOrCreate(
                ['name' => $name],
                ['priority' => $index + 1]
            );
        }
    }
}
