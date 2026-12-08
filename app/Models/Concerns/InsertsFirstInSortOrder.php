<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Spatie\EloquentSortable\SortableTrait;

trait InsertsFirstInSortOrder
{
    use SortableTrait;

    public function shouldSortWhenCreating(): bool
    {
        return false;
    }

    protected function performInsert(Builder $query): bool
    {
        return $this->getConnection()->transaction(function () use ($query): bool {
            $orderColumn = $this->determineOrderColumnName();
            $keyName = $this->getKeyName();
            $records = $this->buildSortQuery()->orderBy($keyName)->lockForUpdate()
                ->get([$keyName, $orderColumn])
                ->sortBy([[$orderColumn, 'asc'], [$keyName, 'asc']])
                ->values();

            $this->setAttribute($orderColumn, 1);

            if (! parent::performInsert($query)) {
                return false;
            }

            $positions = [];
            foreach ($records as $index => $record) {
                $position = $index + 2;

                if ((int) $record->getAttribute($orderColumn) !== $position) {
                    $positions[(int) $record->getKey()] = $position;
                }
            }

            $key = $query->getQuery()->getGrammar()->wrap($keyName);

            foreach (array_chunk($positions, 500, preserve_keys: true) as $batch) {
                $cases = [];
                foreach ($batch as $id => $position) {
                    $cases[] = "when {$id} then {$position}";
                }

                $this->buildSortQuery()->toBase()->whereIntegerInRaw($keyName, array_keys($batch))
                    ->update([$orderColumn => new Expression("case {$key} ".implode(' ', $cases).' end')]);
            }

            return true;
        });
    }
}
