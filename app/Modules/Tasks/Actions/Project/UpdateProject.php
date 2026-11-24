<?php

namespace App\Modules\Tasks\Actions\Project;

use App\Modules\Tasks\Models\Project;

class UpdateProject
{
    /**
     * Create a new class instance.
     */
    public function handle(Project $project, string $name, ?string $color): bool
    {
        return $project->update(['name' => $name, 'color' => $color]);
    }
}
