<?php

namespace App\Modules\Task\Observers;

use App\Modules\Task\Actions\Blueprints\CreateBlueprint;
use App\Modules\Task\Models\Project;

class BlueprintObserver
{
    public function __construct(private CreateBlueprint $createBlueprint) {}

    public function created(Project $project): void
    {
        $this->createBlueprint->handle($project);
    }
}
