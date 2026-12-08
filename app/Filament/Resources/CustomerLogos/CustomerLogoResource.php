<?php

namespace App\Filament\Resources\CustomerLogos;

use App\Filament\Resources\CustomerLogos\Pages\CreateCustomerLogo;
use App\Filament\Resources\CustomerLogos\Pages\EditCustomerLogo;
use App\Filament\Resources\CustomerLogos\Pages\ListCustomerLogos;
use App\Filament\Resources\CustomerLogos\Schemas\CustomerLogoForm;
use App\Filament\Resources\CustomerLogos\Tables\CustomerLogosTable;
use App\Models\CustomerLogo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class CustomerLogoResource extends Resource
{
    protected static ?string $model = CustomerLogo::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $recordTitleAttribute = 'name';


    public static function getNavigationGroup(): ?string
    {
        return 'Müştəri idarəetməsi';
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }


    public static function getNavigationLabel(): string
    {
        return 'Müştərilər';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Müştərilər';
    }

    public static function getModelLabel(): string
    {
        return 'Müştəri';
    }

    public static function form(Schema $schema): Schema
    {
        return CustomerLogoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomerLogosTable::configure($table);
    }

    public static function preventDeletingLinkedCustomer(Action $action, bool $hasProjects): void
    {
        if ($hasProjects) {
            Notification::make()->warning()->title('Müştəri layihələrə bağlıdır')
                ->body('Silməzdən əvvəl bağlı layihələr üçün başqa müştəri seçin.')->send();

            $action->halt();
        }
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerLogos::route('/'),
            'create' => CreateCustomerLogo::route('/create'),
            'edit' => EditCustomerLogo::route('/{record}/edit'),
        ];
    }
}
