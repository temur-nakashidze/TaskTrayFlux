<?php

namespace App\Modules\Tasks\Actions\Blueprint;

use App\Modules\Tasks\Models\Blueprint;
use App\Modules\Tasks\Models\Project;

class CreateBlueprint
{
    public function handle(Project $project): Blueprint
    {
        return $project->blueprint()->firstOrCreate([]);
    }
}
