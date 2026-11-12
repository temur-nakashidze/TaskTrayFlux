<?php

namespace App\Modules\Task\Actions\Tray;

use App\Modules\Task\Models\Tray;

class DeleteTray
{
    public function handle(Tray $tray)
    {
        $tray->delete();
    }
}
