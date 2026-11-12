<?php

namespace App\Modules\Task\Contracts;

use App\Modules\Task\Models\Project;
use Illuminate\Database\Eloquent\Relations\MorphMany;

interface HasTrays
{
    public function trays(): MorphMany;

    public function owningProject(): Project;
}
