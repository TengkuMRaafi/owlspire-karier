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
            'visitor' => hash_hmac('sha1', $ip, (string) config('app.key')), // satu IP = satu pengunjung (browser berbeda di IP yang sama tetap dihitung satu)
            'city' => $geo['city'] ?? null,
            'region' => $geo['region'] ?? null,
            'country' => $geo['country'] ?? null,
            'ip' => $this->keepIp($ip, $geo['country'] ?? null),
            'source' => $this->source($request),
            'device' => $this->device((string) $request->userAgent()),
            'platform' => $this->platform((string) $request->userAgent()),
        ]);
    }

    /** IP asli hanya disimpan untuk pengunjung yang terdeteksi di luar Indonesia (untuk dilihat admin); dari Indonesia cukup hash. */
    private function keepIp(string $ip, ?string $country): ?string
    {
        return $country !== null && $country !== 'ID' && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }

    /** Asal pengunjung: ?utm_source=... lebih dulu (mis. tautan yang kamu bagikan), lalu situs perujuk (Referer); kosong = Langsung. */
    private function source(Request $request): string
    {
        $utm = strtolower(trim((string) $request->query('utm_source', $request->query('ref', ''))));
        if ($utm !== '' && preg_match('/^[a-z0-9._\- ]{1,30}$/', $utm)) {
            return $this->sourceName($utm);
        }

        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.|l\.|lm\.|mobile\.)/', '', $host);
        if ($host === '' || $host === strtolower(preg_replace('/^www\./', '', (string) $request->getHost()))) {
            return 'Langsung'; // tanpa perujuk, atau pindah halaman di web sendiri
        }

        return $this->sourceName($host);
    }

    private function sourceName(string $key): string
    {
        $map = [
            'google' => 'Google', 'bing' => 'Bing', 'duckduckgo' => 'DuckDuckGo', 'yahoo' => 'Yahoo',
            'instagram' => 'Instagram', 'facebook' => 'Facebook', 'fb' => 'Facebook', 'tiktok' => 'TikTok',
            'whatsapp' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'telegram' => 'Telegram', 't.me' => 'Telegram',
            'twitter' => 'X (Twitter)', 't.co' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 'linkedin' => 'LinkedIn',
            'youtube' => 'YouTube', 'youtu.be' => 'YouTube', 'threads' => 'Threads', 'line.me' => 'LINE',
        ];
        foreach ($map as $needle => $name) {
            if (str_contains($key, $needle)) {
                return $name;
            }
        }

        return mb_substr($key, 0, 40);
    }

    private function device(string $agent): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|(android(?!.*mobile))/i', $agent)) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|windows phone/i', $agent) ? 'mobile' : 'desktop';
    }

    /** Perangkat yang mudah dibaca: iPhone, iPad, Android (HP), Tablet Android, Windows, Mac, Linux, Chromebook. */
    private function platform(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad/i', $agent) => 'iPad',
            (bool) preg_match('/iphone|ipod/i', $agent) => 'iPhone',
            (bool) preg_match('/android/i', $agent) => preg_match('/mobile/i', $agent) ? 'Android (HP)' : 'Tablet Android',
            (bool) preg_match('/cros/i', $agent) => 'Chromebook',
            (bool) preg_match('/windows nt/i', $agent) => 'Windows (laptop/PC)',
            (bool) preg_match('/macintosh|mac os x/i', $agent) => 'Mac (laptop/PC)',
            (bool) preg_match('/linux|x11/i', $agent) => 'Linux (laptop/PC)',
            default => 'Lainnya',
        };
    }
}
