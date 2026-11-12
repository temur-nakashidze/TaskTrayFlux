<?php

namespace App\Modules\Task\Actions\Project;

use App\Modules\Task\Models\Project;

class UpdateProject
{
    /**
     * Create a new class instance.
     */
    public function handle(Project $project, string $name, ?string $color)
    {
        return $project->update(['name' => $name, 'color' => $color]);
    }
}
