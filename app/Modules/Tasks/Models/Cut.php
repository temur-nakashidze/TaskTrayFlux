<?php

namespace App\Modules\Tasks\Models;

use App\Modules\Tasks\Concerns\HasPosition;
use App\Modules\Tasks\Database\Factories\CutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('cuts')]
#[Fillable(['task_id', 'title', 'completed_at', 'position'])]
#[UseFactory(CutFactory::class)]
class Cut extends Model
{
    use HasFactory;
    use HasPosition;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'completed_at' => 'date',
            'position' => 'integer',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
