<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Modules\Tasks\Models\Cut;

class RestoreCut
{
    public function handle(Cut $cut)
    {
        $cut->update(['completed_at' => null]);
    }
}
