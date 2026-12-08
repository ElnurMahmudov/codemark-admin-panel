<?php

namespace App\Filament\Resources\BlogPosts\Pages;

use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Observers\ContentRevalidationObserver;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBlogPosts extends ListRecords
{
    protected static string $resource = BlogPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        if ($order === [] || ! $this->getTable()->isReorderable()) {
            return;
        }

        parent::reorderTable($order, $draggedRecordKey);

        app(ContentRevalidationObserver::class)->revalidate('blog');
    }
}
