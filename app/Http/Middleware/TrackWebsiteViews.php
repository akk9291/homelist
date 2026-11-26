<?php

namespace App\Http\Middleware;

use App\Support\VisitorStats;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts unique visitors per day. A visitor is identified by a long-lived
 * cookie; on the very first request (no cookie yet) the key is derived from
 * IP + browser, and that same key is stored in the cookie so the person is
 * not counted twice. Bots, admin, API, Livewire, redirects and errors are skipped.
 */
class TrackWebsiteViews
{
    protected const COOKIE = 'hl_vid';
    protected const BOTS = '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|whatsapp|telegram|skype|preview|curl|wget|python|httpclient|okhttp|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|scan/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldTrack($request, $response)) {
                $this->track($request);
            }
        } catch (\Throwable $e) {
            // Never break a page because of the counter
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET') || $request->ajax() || $request->header('X-Livewire') || $request->header('Purpose') === 'prefetch' || $request->header('Sec-Purpose')) {
            return false;
        }
        if ($request->is('livewire/*', 'admin', 'admin/*', 'api/*', 'sitemap*', 'robots.txt', 'logout', 'auth/*')) {
            return false;
        }
        if ($response->getStatusCode() !== 200 || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }
        $ua = (string) $request->userAgent();

        return $ua !== '' && !preg_match(self::BOTS, $ua);
    }

    protected function track(Request $request): void
    {
        $key = $request->cookie(self::COOKIE);
        if (!is_string($key) || !preg_match('/^[a-f0-9]{40}$/', $key)) {
            $key = sha1($request->ip() . '|' . $request->userAgent() . '|' . config('app.key'));
            Cookie::queue(self::COOKIE, $key, 60 * 24 * 365 * 2, null, null, null, true, false, 'Lax');
        }

        $now = now();
        $ua = (string) $request->userAgent();
        $device = preg_match('/iPad|Tablet/i', $ua) ? 'tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'mobile' : 'desktop');
        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if ($referrer === $request->getHost()) {
            $referrer = null;
        }

        DB::table('site_visits')->upsert(
            [[
                'visit_date' => VisitorStats::today()->toDateString(),
                'visitor_key' => $key,
                'page_views' => 1,
                'first_path' => mb_substr('/' . ltrim($request->path(), '/'), 0, 255),
                'referrer_host' => $referrer ? mb_substr($referrer, 0, 120) : null,
                'device' => $device,
                'last_seen_at' => $now,
                'created_at' => $now,
            ]],
            ['visit_date', 'visitor_key'],
            ['page_views' => DB::raw('page_views + 1'), 'last_seen_at' => $now]
        );
    }
}
