<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\User;

class StatsOverview extends BaseWidget
{
    protected ?string $heading = 'Panel Statistikası';

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        return [
            Stat::make('İstifadəçilər', User::count())
                ->description('Ümumi istifadəçi sayı')
                ->color('success')
                ->icon('heroicon-o-user-group'),

            Stat::make('Yeni bu gün', User::whereDate('created_at', today())->count())
                ->description('Bu gün qeydiyyatdan keçənlər')
                ->color('info')
                ->icon('heroicon-o-user-plus'),

            Stat::make('Aktiv istifadəçilər', User::count())
                ->description('Hazırda aktiv hesablar')
                ->color('warning')
                ->icon('heroicon-o-bolt'),
        ];
    }
}
