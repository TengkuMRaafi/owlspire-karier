<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Saklar bahasa: /bahasa/id, /bahasa/en (manual, diingat 1 tahun) atau /bahasa/auto (kembali mengikuti wilayah). */
class LanguageController extends Controller
{
    public function __invoke(Request $request, string $lang)
    {
        $response = redirect()->to($this->back($request));

        if ($lang === 'auto') {
            $request->session()->forget('ui_lang_auto'); // tebak ulang di kunjungan berikutnya
            $request->session()->save();

            return $response->withCookie(Cookie::forget('ui_lang'));
        }

        return $response->withCookie(cookie('ui_lang', $lang, 60 * 24 * 365, '/', null, null, true, false, 'lax'));
    }

    /** Kembali ke halaman asal (beserta query string-nya) selama masih di situs ini; selain itu ke beranda. */
    private function back(Request $request): string
    {
        $prev = url()->previous(route('home'));
        $p = parse_url($prev);
        if (($p['host'] ?? null) !== $request->getHost() || str_starts_with($p['path'] ?? '/', '/bahasa/')) {
            return route('home');
        }

        return ($p['path'] ?? '/').(isset($p['query']) ? '?'.$p['query'] : '');
    }
}
