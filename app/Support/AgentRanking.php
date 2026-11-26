<?php

namespace App\Support;

use App\Models\Agent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Best agents this month": ranks agents by what they did in the current
 * calendar month (India time). Points:
 *   site visit booked on their listing   4
 *   buyer inquiry on their listing       3
 *   new listing published                2
 *   approved client testimonial naming them   5
 *   property review on their listing     1 (+ the star rating)
 */
class AgentRanking
{
    public const POINTS = ['bookings' => 4, 'inquiries' => 3, 'listings' => 2, 'testimonials' => 5, 'reviews' => 1];

    public static function monthStart(): Carbon
    {
        return Carbon::now('Asia/Kolkata')->startOfMonth()->setTimezone(config('app.timezone'));
    }

    /**
     * @return Collection<int, array{agent: Agent, score: int, inquiries: int, bookings: int, listings: int, reviews: int, testimonials: int, rating: ?float}>
     */
    public static function thisMonth(int $limit = 3): Collection
    {
        $key = 'agent_ranking_' . Carbon::now('Asia/Kolkata')->format('Y-m') . "_{$limit}";

        return Cache::remember($key, 900, function () use ($limit) {
            $from = self::monthStart();
            $stats = [];
            $add = function ($rows, string $metric) use (&$stats) {
                foreach ($rows as $userId => $count) {
                    if ($userId) {
                        $stats[$userId][$metric] = (int) $count;
                    }
                }
            };

            // Inquiries on the agent's listings (plus direct messages to the agent)
            $add(DB::table('property_inquiries as i')
                ->leftJoin('properties as p', 'p.id', '=', 'i.property_id')
                ->where('i.created_at', '>=', $from)
                ->selectRaw('COALESCE(p.agent_id, i.agent_id) as uid, COUNT(*) as c')
                ->groupBy('uid')->pluck('c', 'uid'), 'inquiries');

            if (Schema::hasTable('property_bookings')) {
                $add(DB::table('property_bookings as b')
                    ->join('properties as p', 'p.id', '=', 'b.property_id')
                    ->where('b.created_at', '>=', $from)
                    ->where('b.status', '!=', 'cancelled')
                    ->selectRaw('p.agent_id as uid, COUNT(*) as c')
                    ->groupBy('uid')->pluck('c', 'uid'), 'bookings');
            }

            $add(DB::table('properties')
                ->where('published', true)
                ->whereNull('deleted_at')
                ->where('published_at', '>=', $from)
                ->selectRaw('agent_id as uid, COUNT(*) as c')
                ->groupBy('uid')->pluck('c', 'uid'), 'listings');

            $ratings = [];
            if (Schema::hasTable('reviews')) {
                $rows = DB::table('reviews as r')
                    ->join('properties as p', 'p.id', '=', 'r.property_id')
                    ->where('r.created_at', '>=', $from)
                    ->selectRaw('p.agent_id as uid, COUNT(*) as c, AVG(r.rating) as avg_rating')
                    ->groupBy('uid')->get();
                foreach ($rows as $r) {
                    if ($r->uid) {
                        $stats[$r->uid]['reviews'] = (int) $r->c;
                        $ratings[$r->uid] = round((float) $r->avg_rating, 1);
                    }
                }
            }

            if (Schema::hasTable('testimonials')) {
                $add(DB::table('testimonials')
                    ->where('is_approved', true)
                    ->whereNotNull('agent_id')
                    ->where('approved_at', '>=', $from)
                    ->selectRaw('agent_id as uid, COUNT(*) as c')
                    ->groupBy('uid')->pluck('c', 'uid'), 'testimonials');
            }

            $scored = collect($stats)->map(function ($s, $uid) use ($ratings) {
                $s = array_merge(['inquiries' => 0, 'bookings' => 0, 'listings' => 0, 'reviews' => 0, 'testimonials' => 0], $s);
                $score = 0;
                foreach (self::POINTS as $metric => $points) {
                    $score += $s[$metric] * $points;
                }
                $score += (int) round(($ratings[$uid] ?? 0));

                return $s + ['user_id' => (int) $uid, 'score' => $score, 'rating' => $ratings[$uid] ?? null];
            })->filter(fn ($s) => $s['score'] > 0);

            if ($scored->isEmpty()) {
                return collect();
            }

            $agents = self::publicAgents()
                ->whereIn('user_id', $scored->keys())
                ->get()
                ->keyBy('user_id');

            return $scored
                ->filter(fn ($s) => $agents->has($s['user_id']))
                ->sortByDesc('score')
                ->take($limit)
                ->map(fn ($s) => $s + ['agent' => $agents[$s['user_id']]])
                ->values();
        });
    }

    /** Agents visitors should see (admin and staff accounts excluded). */
    public static function publicAgents()
    {
        return Agent::with('user')
            ->withCount(['properties' => fn ($q) => $q->where('published', true)])
            ->whereHas('user', function ($q) {
                $q->where(fn ($r) => $r->whereNull('role')->orWhere('role', '!=', 'admin'))
                    ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['Super Admin', 'Admin', 'Content Manager']));
            });
    }
}
