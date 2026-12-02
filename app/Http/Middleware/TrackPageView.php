<?php

namespace App\Http\Middleware;

use App\Models\Career;
use App\Models\PageView;
use App\Services\Traffic\IpLocator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat kunjungan halaman publik untuk statistik di dashboard admin. Berjalan SESUDAH respons terkirim (terminate),
 * jadi tidak memperlambat halaman, dan kegagalan pencatatan tidak pernah mengganggu pengunjung.
 */
class TrackPageView
{
    private const BOT = '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|uptime|pingdom|lighthouse|headless|curl|wget|python|httpclient|go-http|java\//i';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($this->shouldRecord($request, $response)) {
                $this->record($request);
            }
        } catch (\Throwable $e) {
            Log::debug('Pencatatan traffic gagal: '.$e->getMessage());
        }
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        if (! config('traffic.enabled') || ! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }
        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }
        if ($request->is('admin', 'admin/*', 'api/*', 'up')) {
            return false;
        }
        if (str_contains(strtolower((string) ($request->header('Purpose').$request->header('Sec-Purpose'))), 'prefetch')) {
            return false;
        }
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOT, $agent)) {
            return false;
        }
        // Kunjungan admin/staf (termasuk saat masuk sebagai pengguna) tidak dihitung.
        if (in_array($request->user()?->role, ['admin', 'staff'], true) || ($request->hasSession() && $request->session()->has('impersonator_id'))) {
            return false;
        }

        return true;
    }

    private function record(Request $request): void
    {
        $ip = (string) $request->ip();
        $geo = app(IpLocator::class)->locate($ip);
        $career = $request->routeIs('careers.show') ? $request->route('career') : null;

        PageView::create([
            'visited_at' => now(),
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 190),
            'career_id' => $career instanceof Career ? $career->id : null,
            'visitor' => hash_hmac('sha1', $ip.'|'.$request->userAgent(), (string) config('app.key')),
            'city' => $geo['city'] ?? null,
            'region' => $geo['region'] ?? null,
            'country' => $geo['country'] ?? null,
        ]);
    }
}
