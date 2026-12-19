<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Unique-visitor numbers for the footer counter and the admin dashboard.
 * Cached for a minute so the footer doesn't query on every page.
 */
class VisitorStats
{
    public const TZ = 'Asia/Kolkata';

    public static function today(): Carbon
    {
        return Carbon::now(self::TZ)->startOfDay();
    }

    public static function summary(): array
    {
        return Cache::remember('visitor_stats_summary', 60, function () {
            $empty = ['yesterday' => 0, 'today' => 0, 'week' => 0, 'month' => 0, 'all_time' => 0, 'online' => 0, 'views_today' => 0, 'views_all_time' => 0];
            if (!Schema::hasTable('site_visits')) {
                return $empty;
            }

            $today = self::today();
            $t = DB::table('site_visits');

            // Visitors and views counted by the old WordPress site before this one went live
            $settings = \App\Models\Setting::current();
            $baseTotal = (int) ($settings->visitor_base_total ?? 0);
            $baseViews = (int) ($settings->visitor_base_views ?? 0);

            return [
                'today' => (clone $t)->where('visit_date', $today->toDateString())->count(),
                // Week starts Monday
                'week' => (clone $t)->where('visit_date', '>=', $today->copy()->startOfWeek()->toDateString())->distinct()->count('visitor_key'),
                'month' => (clone $t)->where('visit_date', '>=', $today->copy()->startOfMonth()->toDateString())->distinct()->count('visitor_key'),
                'all_time' => $baseTotal + (clone $t)->distinct()->count('visitor_key'),
                // Anyone who loaded a page in the last 5 minutes
                'online' => (clone $t)->where('last_seen_at', '>=', now()->subMinutes(5))->count(),
                'views_today' => (int) (clone $t)->where('visit_date', $today->toDateString())->sum('page_views'),
                'views_all_time' => $baseViews + (int) (clone $t)->sum('page_views'),
                'yesterday' => (clone $t)->where('visit_date', $today->copy()->subDay()->toDateString())->count(),
            ];
        });
    }

    /** Unique visitors per day for the last $days days (oldest first), for charts. */
    public static function daily(int $days = 14): array
    {
        return Cache::remember("visitor_stats_daily_{$days}", 300, function () use ($days) {
            if (!Schema::hasTable('site_visits')) {
                return array_fill(0, $days, 0);
            }
            $start = self::today()->subDays($days - 1);
            $rows = DB::table('site_visits')
                ->where('visit_date', '>=', $start->toDateString())
                ->selectRaw('visit_date, COUNT(*) as c')
                ->groupBy('visit_date')
                ->pluck('c', 'visit_date');

            $out = [];
            for ($i = 0; $i < $days; $i++) {
                $d = $start->copy()->addDays($i)->toDateString();
                $out[$d] = (int) ($rows[$d] ?? 0);
            }
            return $out;
        });
    }

    /** Top pages people land on, last 30 days. */
    public static function topEntryPages(int $limit = 5): array
    {
        if (!Schema::hasTable('site_visits')) {
            return [];
        }
        return DB::table('site_visits')
            ->where('visit_date', '>=', self::today()->subDays(29)->toDateString())
            ->whereNotNull('first_path')
            ->selectRaw('first_path, COUNT(*) as c')
            ->groupBy('first_path')
            ->orderByDesc('c')
            ->limit($limit)
            ->pluck('c', 'first_path')
            ->all();
    }
}
