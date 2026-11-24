<?php

namespace App\Modules\Tasks\Contracts;

use App\Modules\Tasks\Models\Project;
use Illuminate\Database\Eloquent\Relations\MorphMany;

interface HasTrays
{
    public function trays(): MorphMany;

    public function owningProject(): Project;
}
