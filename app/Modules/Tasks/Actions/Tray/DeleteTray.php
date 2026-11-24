<?php

namespace App\Modules\Tasks\Actions\Tray;

use App\Modules\Tasks\Models\Tray;

class DeleteTray
{
    public function handle(Tray $tray)
    {
        $tray->delete();
    }
}
