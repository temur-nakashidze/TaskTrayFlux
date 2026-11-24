<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Models\User;
use App\Modules\Shared\Tagging\Actions\AttachTags;
use App\Modules\Tasks\Contracts\HasTrays;
use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\Tray;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateTask
{
    public function __construct(private AttachTags $attachTags) {}

    /**
     * Creates a task for the given user.
     *
     * A tray and project must belong to the given user and refer to the same
     * project. When a tray is provided, its project is inferred if omitted.
     *
     * @param  array<int, array{id: ?int, name: string}>  $tags
     */
    public function handle(
        User $user,
        string $title,
        ?Tray $tray = null,
        ?Project $project = null,
        array $tags = [],
    ): ?Task {
        $title = mb_substr(trim($title), 0, 255);
        if ($title === '') {
            return null;
        }

        $trayProject = null;

        if ($tray !== null) {
            $trayOwner = $tray->trayable;

            if (! $trayOwner instanceof HasTrays) {
                throw new InvalidArgumentException('The task tray must belong to a project or shelf.');
            }

            if ($tray->trashed() || (method_exists($trayOwner, 'trashed') && $trayOwner->trashed())) {
                throw new InvalidArgumentException('Tasks cannot be created in deleted containers.');
            }

            $trayProject = $trayOwner->owningProject();

            if ($project !== null && $project->getKey() !== $trayProject->getKey()) {
                throw new InvalidArgumentException('The tray and project must belong to the same project.');
            }

            $project ??= $trayProject;
        }

        if ($project !== null && ((int) $project->user_id !== (int) $user->getKey() || $project->trashed())) {
            throw new AuthorizationException('You may not create tasks in this project.');
        }

        return DB::transaction(function () use ($user, $title, $tray, $project, $tags) {
            $attributes = [
                'title' => $title,
                'user_id' => $user->id,
                'project_id' => $project?->id,
            ];

            $task = $tray
                ? $tray->tasks()->create($attributes)
                : Task::create($attributes);

            if ($tags !== []) {
                $this->attachTags->handle($task, $user, $tags);
            }

            return $task;
        });
    }
}
