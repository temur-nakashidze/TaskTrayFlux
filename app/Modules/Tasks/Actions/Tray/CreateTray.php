<?php

namespace App\Modules\Tasks\Actions\Tray;

use App\Modules\Tasks\Contracts\HasTrays;
use App\Modules\Tasks\Models\Tray;
use Illuminate\Database\Eloquent\Model;

class CreateTray
{
    public function handle(Model&HasTrays $parent): Tray
    {
        return $parent->trays()->create();
    }
}
