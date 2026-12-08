<?php

namespace App\Filament\Resources\Testimonials\Tables;

use App\Models\Testimonial;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table->reorderable('order_column')
            ->defaultSort('order_column')
            ->columns([
                TextColumn::make('order_column')->label('Sıra'),
                TextColumn::make('author_name')->label('Adı')->searchable(),
                TextColumn::make('company.name')->label('Şirkət'),
                TextColumn::make('project.title')->label('Layihə')
                    ->formatStateUsing(fn (Testimonial $record) => $record->project?->getTranslation('title', 'az')),
                TextColumn::make('rating')->label('Reytinq')->formatStateUsing(fn ($state) => "{$state} / 5"),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
