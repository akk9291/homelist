<?php

namespace App\Filament\Widgets;

use App\Support\VisitorStats;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Unique visitors (one per person per day, India time). Bots, admin pages,
 * redirects and errors are not counted.
 */
class VisitorStatsWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected static ?string $pollingInterval = '60s';

    protected ?string $heading = 'Website visitors';

    protected ?string $description = 'Unique people, counted once per day (India time). Bots and admin pages are excluded.';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $s = VisitorStats::summary();
        $daily = array_values(VisitorStats::daily(14));
        $yesterday = $daily[count($daily) - 2] ?? 0;

        $todayDesc = $s['online'] . ' online now, ' . number_format($s['views_today']) . ' page views';
        $trend = $s['today'] >= $yesterday ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';

        return [
            Stat::make('Today', number_format($s['today']))
                ->description($todayDesc)
                ->descriptionIcon($trend)
                ->chart($daily)
                ->color('warning'),

            Stat::make('This week', number_format($s['week']))
                ->description('Since Monday')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),

            Stat::make('This month', number_format($s['month']))
                ->description(now(VisitorStats::TZ)->format('F Y'))
                ->descriptionIcon('heroicon-m-calendar')
                ->color('primary'),

            Stat::make('All time', number_format($s['all_time']))
                ->description(number_format($s['views_all_time']) . ' page views in total')
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color('success'),
        ];
    }
}
