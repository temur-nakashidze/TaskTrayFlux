<?php

namespace App\Modules\Tasks\Models;

use App\Models\User;
use App\Modules\Shared\Tagging\Concerns\HasTags;
use App\Modules\Shared\Tagging\Contracts\Taggable;
use App\Modules\Tasks\Concerns\HasPosition;
use App\Modules\Tasks\Database\Factories\TaskFactory;
use App\Modules\Tasks\Observers\TaskObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Table('tasks')]
#[
    Fillable([
        'user_id',
        'project_id',
        'tray_id',
        'title',
        'note',
        'completed_at',
        'position',
        'duration',
    ]),
]
#[ObservedBy([TaskObserver::class])]
#[UseFactory(TaskFactory::class)]
class Task extends Model implements Taggable
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    use HasPosition;
    use HasTags;
    use SoftDeletes;

    public function positionGroupColumns(): array
    {
        return ['tray_id'];
    }

    public function moveToTray(Tray $tray, int $position = 0): void
    {
        DB::transaction(function () use ($tray, $position) {
            if ((int) $this->tray_id !== $tray->id) {
                $this->tray()->associate($tray)->save();
            }
            $this->moveToPosition($position);   // same tray = plain reorder
        });
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'blocked_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tray(): BelongsTo
    {
        return $this->belongsTo(Tray::class);
    }

    public function cuts(): HasMany
    {
        return $this->hasMany(Cut::class)->orderBy('position');
    }

    public function tagModule(): string
    {
        return 'task';
    }

    public function tagOwnerId(): int
    {
        return (int) $this->user_id;
    }

    public function workbenchReference(): HasOne
    {
        return $this->hasOne(WorkbenchTask::class);
    }

    #[Scope]
    protected function notOnWorkbench(Builder $query): void
    {
        $query->whereDoesntHave('workbenchReference');
    }

    #[Scope]
    protected function onWorkbench(Builder $query, Workbench $workbench): void
    {
        $query->whereRelation('workbenchReference', 'workbench_id', $workbench->id);
    }

    public function inWorkbench(): bool
    {
        return $this->workbenchReference()->exists();
    }

    /**
     * Tasks with no project at all - the Dropzone view.
     */
    #[Scope]
    protected function inDropzone(Builder $query): void
    {
        $query->whereNull('project_id');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('completed_at');
    }

    #[Scope]
    protected function scopeCompleted(Builder $query): void
    {
        $query->whereNotNull('completed_at');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function runningTimeEntry(): HasOne
    {
        return $this->hasOne(TimeEntry::class)->whereNull('ended_at');
    }
}
