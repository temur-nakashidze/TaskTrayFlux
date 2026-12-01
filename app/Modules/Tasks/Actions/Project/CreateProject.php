<?php

namespace App\Modules\Tasks\Actions\Project;

use App\Models\User;
use App\Modules\Tasks\Models\Project;
use Illuminate\Support\Facades\DB;

class CreateProject
{
    public function handle(
        User $user,
        string $name,
        ?string $color,
        ?array $trays = null,
        bool $showWorkbench = true,
        bool $showShelves = true,
    ): Project {
        $trays ??= config('projects.templates.default.trays');

        return DB::transaction(function () use ($user, $name, $color, $trays, $showWorkbench, $showShelves) {
            $project = Project::create([
                'name' => $name,
                'user_id' => $user->id,
                'color' => $color,
                'show_workbench' => $showWorkbench,
                'show_shelves' => $showShelves,
            ]);

            foreach ($trays as $trayName) {
                $project->trays()->create(['name' => $trayName]);
            }

            return $project;
        });
    }
}
