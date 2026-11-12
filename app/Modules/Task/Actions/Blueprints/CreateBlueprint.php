<?php

namespace App\Modules\Task\Actions\Blueprints;

use App\Modules\Task\Models\Blueprint;
use App\Modules\Task\Models\Project;

class CreateBlueprint
{
    public function handle(Project $project): Blueprint
    {
        return $project->blueprint()->firstOrCreate([]);
    }
}
