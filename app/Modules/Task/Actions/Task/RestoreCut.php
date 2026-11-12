<?php

namespace App\Modules\Task\Actions\Task;

use App\Modules\Task\Models\Cut;

class RestoreCut
{
    public function handle(Cut $cut)
    {
        $cut->update(['completed_at' => null]);
    }
}
