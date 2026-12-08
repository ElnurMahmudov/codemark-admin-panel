<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasDateRangeFilter;
use App\Models\SiteVisit;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseTableWidget;
use Illuminate\Contracts\Support\Htmlable;

class TopPagesWidget extends BaseTableWidget
{
    use HasDateRangeFilter;

    protected static ?int $sort = 6;
    protected int | string | array $columnSpan = 'full';

    private array $pageInfo = [];

    public function getTableHeading(): string | Htmlable | null
    {
        return 'Ən Çox Ziyarət Edilən Səhifələr (' . $this->getPeriodLabel() . ')';
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultKeySort(false)
            ->heading(fn () => 'Ən Çox Ziyarət Edilən Səhifələr (' . $this->getPeriodLabel() . ')')
            ->description('Sayt üzrə avtomatik aşkar edilən ən populyar daxili səhifələr')
            ->query(
                fn () => SiteVisit::query()
                    ->where(function ($q) {
                        [$start, $end] = $this->getDateRange();
                        $q->whereBetween('created_at', [$start, $end]);
                    })
                    ->selectRaw('MIN(id) as id, MIN(url) as url, visitable_type, visitable_id, COUNT(*) as visits_count, COUNT(DISTINCT ip_hash) as unique_count')
                    ->groupBy('visitable_type', 'visitable_id')
                    ->groupByRaw('CASE WHEN visitable_type IS NULL OR visitable_id IS NULL THEN url ELSE NULL END')
                    ->with('visitable')
                    ->orderByDesc('visits_count')
                    ->orderBy('id')
            )
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('page_title')
                    ->label('Səhifə')
                    ->state(fn (SiteVisit $record) => $this->pageInfo($record)['name'])
                    ->icon('heroicon-m-globe-alt')
                    ->iconColor('primary')
                    ->tooltip(fn (SiteVisit $record) => $this->pageInfo($record)['path'])
                    ->wrap()
                    ->weight('medium'),

                TextColumn::make('page_type')
                    ->label('Növ')
                    ->state(fn (SiteVisit $record) => $this->pageInfo($record)['type'])
                    ->badge()
                    ->color(fn (SiteVisit $record) => $this->pageInfo($record)['color']),

                TextColumn::make('visits_count')
                    ->label('Baxış')
                    ->badge()
                    ->color('primary')
                    ->icon('heroicon-m-eye'),

                TextColumn::make('unique_count')
                    ->label('Unikal İP')
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-m-user'),
            ]);
    }

    private function pageInfo(SiteVisit $record): array
    {
        return $this->pageInfo[$record->getKey()] ??= SiteVisit::resolvePageInfo($record->url, $record->visitable);
    }
}
