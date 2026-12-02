<?php

namespace App\Services\Traffic;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Perkiraan kota/kabupaten dari alamat IP. Hasil disimpan di cache per IP supaya layanan luar tidak dipanggil berulang. */
class IpLocator
{
    /** @return array{found: true, city: string, region: string, country: ?string}|null */
    public function locate(?string $ip): ?array
    {
        // IP lokal/privat (mis. saat uji coba di laptop) tidak punya lokasi.
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        if (blank(config('traffic.geo_url'))) {
            return null;
        }

        $key = 'geoip:'.sha1($ip);
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return ($cached['found'] ?? false) ? $cached : null;
        }

        $geo = $this->lookup($ip);
        // Gagal dicoba lagi 30 menit kemudian (jangan membombardir layanan luar); berhasil disimpan 30 hari.
        Cache::put($key, $geo ?? ['found' => false], $geo ? now()->addDays(30) : now()->addMinutes(30));

        return $geo;
    }

    private function lookup(string $ip): ?array
    {
        try {
            $res = Http::timeout(3)->acceptJson()->get(str_replace('{ip}', $ip, config('traffic.geo_url')));
        } catch (\Throwable) {
            return null;
        }
        if (! $res->successful()) {
            return null;
        }

        $j = $res->json();
        if (! is_array($j) || ($j['success'] ?? true) === false || ($j['status'] ?? 'success') === 'fail') {
            return null;
        }

        $city = trim((string) ($j['city'] ?? ''));
        $region = trim((string) ($j['region'] ?? $j['regionName'] ?? ''));
        if ($city === '' && $region === '') {
            return null;
        }
        $cc = strtoupper(substr((string) ($j['country_code'] ?? $j['countryCode'] ?? ''), 0, 2));

        return ['found' => true, 'city' => mb_substr($city, 0, 80), 'region' => mb_substr($region, 0, 80), 'country' => $cc !== '' ? $cc : null];
    }
}
