<?php

namespace App\Services\Traffic;

use App\Models\Career;
use App\Models\PageView;
use Illuminate\Support\Facades\Cache;

/**
 * Ringkasan traffic untuk dashboard admin: kunjungan per hari dan jam, kota/kabupaten, asal pengunjung,
 * menu yang paling banyak dibuka, perangkat, dan klik terbanyak per profesi.
 */
class TrafficReport
{
    public const RANGES = [7, 14, 30];

    /** Awalan alamat (tanpa garis miring depan) -> nama menu. Yang lebih spesifik ditulis lebih dulu. */
    private const MENUS = [
        'dashboard/asisten' => 'Asisten AI',
        'dashboard/wawancara' => 'Simulasi wawancara',
        'dashboard/lamaran' => 'Lamaran & alert',
        'dashboard/rencana' => 'Rencana belajar',
        'dashboard/belajar' => 'Belajar (akun)',
        'dashboard/simulasi' => 'Simulasi (akun)',
        'dashboard/riwayat' => 'Riwayat ujian',
        'dashboard/seleksi' => 'Seleksi saya',
        'dashboard/karier' => 'Karier saya',
        'dashboard/langganan' => 'Langganan',
        'dashboard/pengaturan' => 'Pengaturan',
        'dashboard' => 'Dashboard akun',
        'karier' => 'Detail profesi',
        'arah-karier' => 'Tes arah karier',
        'simulasi' => 'Simulasi ujian',
        'belajar' => 'Belajar',
        'lowongan' => 'Lowongan',
        'cv' => 'CV & surat lamaran',
        'harga' => 'Harga & paket',
        'info-seleksi' => 'Info seleksi',
        'bagikan' => 'Hasil dibagikan',
        'masuk' => 'Masuk / daftar',
        'daftar' => 'Masuk / daftar',
        'lupa-sandi' => 'Masuk / daftar',
    ];

    public function summary(int $days): array
    {
        $days = in_array($days, self::RANGES, true) ? $days : self::RANGES[0];

        // Cache singkat: dashboard sering dibuka, tetapi angkanya tidak perlu detik-demi-detik.
        return Cache::remember("admin.traffic.v2.{$days}", 60, fn () => $this->build($days));
    }

    private function build(int $days): array
    {
        $tz = (string) config('traffic.timezone', 'Asia/Jakarta');
        $today = now($tz)->startOfDay();
        $first = $today->copy()->subDays($days - 1);

        $views = PageView::where('visited_at', '>=', $first->copy()->utc())
            ->orderBy('visited_at')
            ->get(['visited_at', 'path', 'visitor', 'career_id', 'city', 'region', 'country', 'source', 'device']);

        // Periode sebelumnya (panjang sama) hanya untuk pembanding naik/turun.
        $prevTotal = PageView::where('visited_at', '>=', $first->copy()->subDays($days)->utc())
            ->where('visited_at', '<', $first->copy()->utc())
            ->count();

        $dayViews = [];
        $dayVisitors = [];
        $hourTotals = array_fill(0, 24, 0);
        $all = [];
        $careerClicks = [];
        $careerVisitors = [];
        $cityVisitors = [];
        $unknown = [];
        $menuViews = [];
        $menuVisitors = [];
        $entrySource = [];   // [visitor|hari] => sumber pada kunjungan pertama hari itu
        $deviceOf = [];      // [visitor] => perangkat

        foreach ($views as $v) {
            $t = $v->visited_at->copy()->setTimezone($tz);
            $d = $t->format('Y-m-d');
            $h = (int) $t->format('G');
            $dayViews[$d] = ($dayViews[$d] ?? 0) + 1;
            $dayVisitors[$d][$v->visitor] = true;
            $hourTotals[$h]++;
            $all[$v->visitor] = true;

            if ($v->career_id) {
                $careerClicks[$v->career_id] = ($careerClicks[$v->career_id] ?? 0) + 1;
                $careerVisitors[$v->career_id][$v->visitor] = true;
            }

            $place = $this->placeName($v->city, $v->region, $v->country);
            if ($place === null) {
                $unknown[$v->visitor] = true;
            } else {
                $cityVisitors[$place][$v->visitor] = true;
            }

            $menu = $this->menuName((string) $v->path);
            $menuViews[$menu] = ($menuViews[$menu] ?? 0) + 1;
            $menuVisitors[$menu][$v->visitor] = true;

            // Asal dihitung sekali per pengunjung per hari (kunjungan pertama), supaya pindah-pindah halaman tidak menggembungkan "Langsung".
            if ($v->source) {
                $entrySource[$v->visitor.'|'.$d] ??= $v->source;
            }
            if ($v->device) {
                $deviceOf[$v->visitor] ??= $v->device;
            }
        }

        $daily = [];
        $maxDay = 0;
        for ($i = $days - 1; $i >= 0; $i--) { // terlama -> hari ini
            $d = $today->copy()->subDays($i);
            $key = $d->format('Y-m-d');
            $n = $dayViews[$key] ?? 0;
            $maxDay = max($maxDay, $n);
            $daily[] = [
                'date' => $key,
                'dow' => $d->copy()->locale('id')->isoFormat('ddd'),
                'day' => $d->format('j'),
                'label' => $d->copy()->locale('id')->isoFormat('ddd D/M'),
                'is_today' => $i === 0,
                'views' => $n,
                'visitors' => count($dayVisitors[$key] ?? []),
            ];
        }

        $total = array_sum($hourTotals);
        $peakHour = $total > 0 ? array_search(max($hourTotals), $hourTotals, true) : null;
        $busiest = collect($daily)->sortByDesc('views')->first();
        $visitors = count($all);

        return [
            'days' => $days,
            'tz' => $today->format('T'),
            'total' => $total,
            'visitors' => $visitors,
            'per_visitor' => $visitors > 0 ? round($total / $visitors, 1) : 0,
            'prev_total' => $prevTotal,
            'delta' => $prevTotal > 0 ? (int) round(($total - $prevTotal) / $prevTotal * 100) : null,
            'daily' => $daily,
            'max_day' => $maxDay,
            'hour_totals' => $hourTotals,
            'max_hour' => max($hourTotals),
            'peak_hour' => $peakHour,
            'peak_views' => $peakHour === null ? 0 : $hourTotals[$peakHour],
            'busiest' => $busiest && $busiest['views'] > 0 ? ['label' => $busiest['label'], 'views' => $busiest['views']] : null,
            'careers' => $this->topCareers($careerClicks, $careerVisitors),
            'cities' => $this->ranked(array_map('count', $cityVisitors), 8),
            'city_known' => array_sum(array_map('count', $cityVisitors)),
            'city_unknown' => count($unknown),
            'sources' => $this->ranked(array_count_values($entrySource), 8),
            'source_total' => count($entrySource),
            'menus' => $this->ranked($menuViews, 8, $menuVisitors),
            'devices' => $this->ranked(array_count_values($deviceOf), 3),
            'device_total' => count($deviceOf),
        ];
    }

    /**
     * Urutkan jumlah terbanyak dan hitung lebar batang (relatif ke yang teratas) serta persen (dari semua).
     *
     * @param  array<string,int>  $counts
     * @param  array<string,array>|null  $visitors  bila diberikan, ikut menampilkan jumlah pengunjung unik per nama
     */
    private function ranked(array $counts, int $limit, ?array $visitors = null): array
    {
        if (! $counts) {
            return [];
        }
        arsort($counts);
        $sum = array_sum($counts);
        $top = array_slice($counts, 0, $limit, true);
        $max = max($top);

        $out = [];
        foreach ($top as $name => $n) {
            $row = ['name' => (string) $name, 'count' => $n, 'share' => $max > 0 ? round($n / $max * 100) : 0, 'pct' => $sum > 0 ? round($n / $sum * 100) : 0];
            if ($visitors !== null) {
                $row['visitors'] = count($visitors[$name] ?? []);
            }
            $out[] = $row;
        }

        return $out;
    }

    private function topCareers(array $clicks, array $visitors): array
    {
        if (! $clicks) {
            return [];
        }
        arsort($clicks);
        $top = array_slice($clicks, 0, 8, true);
        $names = Career::whereIn('id', array_keys($top))->get(['id', 'name', 'slug'])->keyBy('id');
        $max = max($top);
        $sum = array_sum($clicks);

        $out = [];
        foreach ($top as $id => $n) {
            if (! $names->has($id)) {
                continue; // karier sudah dihapus
            }
            $out[] = [
                'name' => $names[$id]->name,
                'slug' => $names[$id]->slug,
                'clicks' => $n,
                'visitors' => count($visitors[$id] ?? []),
                'share' => $max > 0 ? round($n / $max * 100) : 0, // lebar batang relatif terhadap yang teratas
                'pct' => $sum > 0 ? round($n / $sum * 100) : 0,
            ];
        }

        return $out;
    }

    /** "/simulasi/cpns" -> "Simulasi ujian". Alamat yang tidak dikenal masuk "Lainnya". */
    private function menuName(string $path): string
    {
        $p = trim($path, '/');
        if ($p === '') {
            return 'Beranda';
        }
        foreach (self::MENUS as $prefix => $name) {
            if ($p === $prefix || str_starts_with($p, $prefix.'/')) {
                return $name;
            }
        }

        return 'Lainnya';
    }

    /** "Kota Pekanbaru" + "Riau" -> "Pekanbaru, Riau"; di luar Indonesia ditambah kode negara. Kosong bila lokasi tidak diketahui. */
    private function placeName(?string $city, ?string $region, ?string $country): ?string
    {
        $city = trim((string) preg_replace('/^(kota|kabupaten|kab\.?|city of)\s+|\s+(regency|city)$/iu', '', trim((string) $city)));
        $region = trim((string) $region);
        $name = $city !== '' ? $city : $region;
        if ($name === '') {
            return null;
        }
        if ($city !== '' && $region !== '' && strcasecmp($city, $region) !== 0) {
            $name .= ', '.$region;
        }
        if ($country && $country !== 'ID') {
            $name .= ' ('.$country.')';
        }

        return $name;
    }
}
