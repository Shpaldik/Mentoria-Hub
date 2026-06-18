<?php

namespace App\Filament\Pages;

class Dashboard extends \Filament\Pages\Dashboard
{
    public static function getNavigationLabel(): string
    {
        return __('messages.admin_dashboard');
    }

    public function getTitle(): string
    {
        return __('messages.admin_dashboard');
    }
}
