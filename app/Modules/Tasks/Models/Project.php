<?php

namespace App\Modules\Tasks\Models;

use App\Models\User;
use App\Modules\Tasks\Concerns\HasPosition;
use App\Modules\Tasks\Contracts\HasTrays;
use App\Modules\Tasks\Database\Factories\ProjectFactory;
use App\Modules\Shared\Enums\PaletteColor;
use App\Modules\Tasks\Observers\ProjectObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'name', 'icon', 'color', 'position', 'show_shelves', 'show_workbench'])]
#[ObservedBy([ProjectObserver::class])]
#[UseFactory(ProjectFactory::class)]
class Project extends Model implements HasTrays
{
    protected $attributes = [
        'show_shelves' => true,
        'show_workbench' => true,
    ];

    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use HasPosition;
    use SoftDeletes;

    public function positionGroupColumns(): array
    {
        return ['user_id'];
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'color' => PaletteColor::class,
            'show_shelves' => 'boolean',
            'show_workbench' => 'boolean',
        ];
    }

    /** @return HasOne<Blueprint, $this> */
    public function blueprint(): HasOne
    {
        return $this->hasOne(Blueprint::class);
    }

    public function owningProject(): Project
    {
        return $this;
    }

    public function shelves(): HasMany
    {
        return $this->hasMany(Shelf::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Trays that sit directly under this Project, skipping Shelf.
     */
    public function trays(): MorphMany
    {
        return $this->morphMany(Tray::class, 'trayable');
    }

    /**
     * All tasks belonging to this project, regardless of shelf/tray placement.
     * Denormalized project_id on Task makes this a single indexed query.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function workbench(): HasOne
    {
        return $this->hasOne(Workbench::class);
    }

    public function workbenchTasks(): HasManyThrough
    {
        return $this->hasManyThrough(WorkbenchTask::class, Workbench::class);
    }

}
