<?php

namespace App\Modules\Task\Actions\Project;

use App\Modules\Task\Models\Project;
use Illuminate\Support\Facades\DB;

final class DeleteProject
{
    public function handle(Project $project): void
    {
        DB::transaction(function () use ($project) {
            $project->delete();
        });
    }
}
