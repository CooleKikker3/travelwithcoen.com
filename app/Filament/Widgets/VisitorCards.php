<?php

namespace App\Filament\Widgets;

use App\Support\SiteVisits;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard: two cards with today's and this week's visitors (own counter; details on the Statistieken page). */
class VisitorCards extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 2;
    }

    protected function getStats(): array
    {
        $today = SiteVisits::totals(today()->toDateString());
        $week = SiteVisits::totals(today()->subDays(6)->toDateString());

        return [
            Stat::make('Bezoekers vandaag', number_format($today['visits'], 0, ',', '.'))->description("{$today['views']} pagina's · eigen teller")->icon('heroicon-o-users'),
            Stat::make('Bezoekers laatste 7 dagen', number_format($week['visits'], 0, ',', '.'))->description("{$week['views']} pagina's · eigen teller")->icon('heroicon-o-calendar-days'),
        ];
    }
}
