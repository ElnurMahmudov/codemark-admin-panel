<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\LogoutResponse;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class AdminLogoutResponse extends LogoutResponse
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        if (Filament::getCurrentPanel()?->getId() === 'admin') {
            return redirect()->route('filament.admin.auth.login');
        }

        return parent::toResponse($request);
    }
}
