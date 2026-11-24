<?php

namespace App\Modules\Tasks\Livewire\Concerns;

use App\Modules\Tasks\Actions\Task\MoveTaskToTray;
use App\Modules\Tasks\Actions\Tray\CreateTray;
use App\Modules\Tasks\Actions\Tray\DeleteTray;
use App\Modules\Tasks\Contracts\HasTrays;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\Tray;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Renderless;

trait ManagesTrays
{
    /** The model that owns the trays this component shows. */
    abstract protected function trayOwner(): Model&HasTrays;

    public function moveTask(MoveTaskToTray $action, int $id, int $position, int $trayId): void
    {
        $owner = $this->trayOwner();
        $task = Task::query()
            ->whereIn('tray_id', $owner->trays()->select('trays.id'))
            ->findOrFail($id);

        $tray = $owner->trays()->findOrFail($trayId);

        $action->handle(auth()->user(), $task, $tray, $position);
    }

    #[Renderless]
    public function moveTray(int $id, int $position): void
    {
        $this->trayOwner()->trays()->findOrFail($id)->moveToPosition($position, 'asc');
    }

    #[Renderless]
    public function renameTray(int $trayId, string $value): void
    {
        $name = mb_substr(trim($value), 0, 255);

        if ($name !== '') {
            $this->trayOwner()->trays()->findOrFail($trayId)->update(['name' => $name]);
        }
    }

    public function addTray(CreateTray $action): void
    {
        $tray = $action->handle($this->trayOwner());

        $this->dispatch('trays-updated');
        $this->dispatch('tray-added', id: $tray->id);
    }

    public function deleteTray(DeleteTray $action, Tray $tray): void
    {
        $tray = $this->trayOwner()->trays()->findOrFail($tray->getKey());
        $action->handle($tray);
        $this->dispatch('tray-deleted', id: $tray->id);
    }
}
