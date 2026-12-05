<?php

namespace App\Http\Middleware;

use App\Services\Traffic\IpLocator;
use App\Support\PhraseTranslator;
use App\Support\UiLang;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa tampilan: pilihan manual (cookie "ui_lang") menang; kalau belum memilih, ditebak dari negara pengunjung
 * (header Cloudflare CF-IPCountry, lalu IpLocator, lalu Accept-Language) dan diingat di sesi.
 * Indonesia -> id; di luar Indonesia -> en. Locale Laravel sendiri tidak diubah.
 */
class SetLocale
{
    private const BOT = '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|uptime|pingdom|lighthouse|headless|curl|wget|python|httpclient|go-http|java\//i';

    public function handle(Request $request, Closure $next): Response
    {
        $manual = $request->cookie('ui_lang');
        $manual = in_array($manual, UiLang::LANGS, true) ? $manual : null;
        $lang = $manual ?? $this->auto($request);

        $request->attributes->set('ui_lang', $lang);
        $request->attributes->set('ui_lang_manual', $manual);
        View::share('uiLang', $lang);
        // Mode Inggris: pesan validasi, tanggal, dan teks bawaan framework ikut berbahasa Inggris (lang/en bawaan framework).
        if ($lang === 'en') {
            app()->setLocale('en');
        }

        $response = $next($request);

        if ($lang === 'en' && $this->translatable($request, $response)) {
            $response->setContent(PhraseTranslator::translate((string) $response->getContent()));
        }

        return $response;
    }

    private function auto(Request $request): string
    {
        if (! $request->hasSession()) {
            return 'id';
        }
        $saved = $request->session()->get('ui_lang_auto');
        if (in_array($saved, UiLang::LANGS, true)) {
            return $saved;
        }
        // Hanya GET halaman biasa yang menebak; bot, AJAX, dan POST memakai Indonesia tanpa menyimpan apa pun.
        if (! $request->isMethod('GET') || $request->ajax() || preg_match(self::BOT, (string) $request->userAgent())) {
            return 'id';
        }

        $lang = $this->detect($request);
        $request->session()->put('ui_lang_auto', $lang);

        return $lang;
    }

    private function detect(Request $request): string
    {
        $cc = strtoupper(trim((string) ($request->header('CF-IPCountry') ?: $request->header('X-Vercel-IP-Country') ?: $request->header('X-Country-Code'))));
        if (! preg_match('/^[A-Z]{2}$/', $cc) || in_array($cc, ['XX', 'T1'], true)) {
            try {
                $cc = (string) (app(IpLocator::class)->locate($request->ip())['country'] ?? '');
            } catch (\Throwable) {
                $cc = '';
            }
        }
        if ($cc !== '') {
            return $cc === 'ID' ? 'id' : 'en';
        }

        // Negara tidak diketahui (mis. uji lokal): lihat bahasa browser.
        $al = strtolower((string) $request->header('Accept-Language'));

        return ($al === '' || str_contains($al, 'id')) ? 'id' : 'en';
    }

    private function translatable(Request $request, Response $response): bool
    {
        return $response->getStatusCode() === 200
            && ! $request->is('api/*', 'up')
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
            && ! $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse;
    }
}
