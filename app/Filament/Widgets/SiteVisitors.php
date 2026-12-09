<?php

namespace App\Filament\Widgets;

use App\Enums\Role;
use App\Models\User;
use App\Support\SiteVisits;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

/** Statistics page: the own visitor counter (complete, little detail), clearly apart from Google Analytics. */
class SiteVisitors extends Widget
{
    protected string $view = 'filament.widgets.site-visitors';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isDiscovered = false;

    protected function getViewData(): array
    {
        $since = today()->subDays(29)->toDateString();
        $perDay = DB::table('site_visits')->where('date', '>=', today()->subDays(13)->toDateString())->groupBy('date')->selectRaw('date, sum(visits) as visits')->pluck('visits', 'date');
        $days = collect(range(13, 0))->map(fn ($ago) => today()->subDays($ago))->map(fn ($d) => ['date' => $d, 'visits' => (int) ($perDay[$d->toDateString()] ?? 0)]);

        return [
            'today' => SiteVisits::totals(today()->toDateString()),
            'week' => SiteVisits::totals(today()->subDays(6)->toDateString()),
            'month' => SiteVisits::totals($since),
            'days' => $days,
            'max' => max(1, $days->max('visits')),
            'pages' => DB::table('site_visits')->where('date', '>=', $since)->groupBy('path')->selectRaw('path, sum(views) as views')->orderByDesc('views')->limit(10)->get(),
            'sources' => DB::table('site_visits')->where('date', '>=', $since)->where('source', '!=', 'site')->groupBy('source')->selectRaw('source, sum(visits) as visits')->orderByDesc('visits')->get(),
            'family' => User::where('role', Role::TrustedViewer)->orderByDesc('last_visit_at')
                ->select(['users.name', 'users.site_visits', 'users.last_visit_at'])
                ->addSelect(['week_visits' => DB::table('user_visits')->selectRaw('coalesce(sum(visits), 0)')->whereColumn('user_id', 'users.id')->where('date', '>=', today()->subDays(6)->toDateString()), 'month_visits' => DB::table('user_visits')->selectRaw('coalesce(sum(visits), 0)')->whereColumn('user_id', 'users.id')->where('date', '>=', today()->subDays(29)->toDateString())])
                ->get(),
            'countries' => DB::table('site_visits')->where('date', '>=', $since)->groupBy('country')->selectRaw('country, sum(visits) as visits')->having('visits', '>', 0)->orderByDesc('visits')->limit(15)->get(),
            'countriesToday' => DB::table('site_visits')->where('date', today()->toDateString())->groupBy('country')->selectRaw('country, sum(visits) as visits')->having('visits', '>', 0)->orderByDesc('visits')->get(),
            'devices' => DB::table('site_visits')->where('date', '>=', $since)->groupBy('device')->selectRaw('device, sum(visits) as visits')->pluck('visits', 'device'),
        ];
    }
}
