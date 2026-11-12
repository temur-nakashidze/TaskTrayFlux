<?php

namespace App\Modules\Task\Actions\Task;

use App\Modules\Task\Models\Cut;

class DeleteCut
{
    public function handle(Cut $cut)
    {
        $cut->delete();
    }
}
