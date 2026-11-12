<?php

namespace App\Modules\Task\Actions\Tray;

use App\Modules\Task\Contracts\HasTrays;
use App\Modules\Task\Models\Tray;
use Illuminate\Database\Eloquent\Model;

class CreateTray
{
    public function handle(Model&HasTrays $parent): Tray
    {
        return $parent->trays()->create();
    }
}
