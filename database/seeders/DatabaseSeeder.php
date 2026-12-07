<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'demo@cadence.test'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        $user->projects()->delete();

        $projects = [
            ['Website rebuild', 'Marketing site on a new stack, five templates.', 'active', null, [
                ['Audit the current templates', 'doing', 'high'],
                ['Design the new homepage', 'todo', 'normal'],
                ['Set up the CMS', 'done', 'normal'],
            ]],
            ['Client portal', 'Invoices and documents for the top twenty clients.', 'active', '+21 days', [
                ['Model the document permissions', 'doing', 'high'],
                ['Invite the pilot clients', 'todo', 'low'],
            ]],
            ['Internal tools cleanup', 'Retire the spreadsheets nobody trusts.', 'paused', null, [
                ['List the spreadsheets in use', 'done', 'low'],
            ]],
        ];

        foreach ($projects as [$name, $description, $status, $due, $tasks]) {
            $project = $user->projects()->create([
                'name' => $name,
                'description' => $description,
                'status' => $status,
                'due_date' => $due ? now()->parse($due)->toDateString() : null,
            ]);

            foreach ($tasks as [$title, $taskStatus, $priority]) {
                $project->tasks()->create([
                    'title' => $title,
                    'status' => $taskStatus,
                    'priority' => $priority,
                    'completed_at' => $taskStatus === 'done' ? now() : null,
                ]);
            }
        }
    }
}
