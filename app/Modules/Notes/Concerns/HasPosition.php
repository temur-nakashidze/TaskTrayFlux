<?php

namespace App\Modules\Notes\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasPosition
{
    /** @return list<string> */
    abstract protected function positionGroupColumns(): array;

    public function moveToPosition(int $position): static
    {
        $this->getConnection()->transaction(function () use ($position): void {
            $siblings = $this->newPositionQuery()
                ->ordered()
                ->lockForUpdate()
                ->get(['id', 'position']);
            $currentPositions = $siblings->pluck('position', 'id');
            $orderedIds = $siblings->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $orderedIds = array_values(array_filter(
                $orderedIds,
                fn (int $id): bool => $id !== (int) $this->getKey(),
            ));

            $index = max(0, min($position, count($orderedIds)));
            array_splice($orderedIds, $index, 0, [(int) $this->getKey()]);

            foreach ($orderedIds as $newPosition => $id) {
                if ((int) $currentPositions->get($id) !== $newPosition) {
                    $this->newQuery()->whereKey($id)->toBase()->update(['position' => $newPosition]);
                }
            }

            $this->position = $index;
            $this->syncOriginalAttribute('position');
        });

        return $this;
    }

    private function newPositionQuery(): Builder
    {
        $query = $this->newQuery();

        foreach ($this->positionGroupColumns() as $column) {
            $value = $this->getAttribute($column);

            $value === null
                ? $query->whereNull($column)
                : $query->where($column, $value);
        }

        return $query;
    }
}
