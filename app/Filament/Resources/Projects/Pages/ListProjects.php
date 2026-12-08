<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Observers\ContentRevalidationObserver;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function reorderTable(array $order, int | string | null $draggedRecordKey = null): void
    {
        if ($order === [] || ! $this->getTable()->isReorderable()) {
            return;
        }

        parent::reorderTable($order, $draggedRecordKey);

        app(ContentRevalidationObserver::class)->revalidate('projects');
    }
}
