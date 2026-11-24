<?php

namespace App\Modules\Tasks\Actions\Shelf;

use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Shelf;

class CreateShelf
{
    public function handle(Project $project): Shelf
    {

        $shelf = $project->shelves()->create();

        return $shelf;

    }
}
