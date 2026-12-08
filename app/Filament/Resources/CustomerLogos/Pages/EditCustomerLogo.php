<?php

namespace App\Filament\Resources\CustomerLogos\Pages;

use App\Filament\Resources\CustomerLogos\CustomerLogoResource;
use App\Models\CustomerLogo;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomerLogo extends EditRecord
{
    protected static string $resource = CustomerLogoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->before(fn (DeleteAction $action, CustomerLogo $record) => CustomerLogoResource::preventDeletingLinkedCustomer($action, $record->projects()->exists())),
        ];
    }
}
