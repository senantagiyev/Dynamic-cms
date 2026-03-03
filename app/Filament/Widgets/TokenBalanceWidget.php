<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class TokenBalanceWidget extends Widget
{
    protected static string $view = 'filament.widgets.token-balance-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function getViewData(): array
    {
        return [
            'tokens' => Auth::user()->tokens ?? 0,
        ];
    }
}
