<?php

namespace App\Modules\Task\Actions\Shelf;

use App\Modules\Task\Models\Project;
use App\Modules\Task\Models\Shelf;

class CreateShelf
{
    public function handle(Project $project): Shelf
    {

        $shelf = $project->shelves()->create();

        return $shelf;

    }
}
