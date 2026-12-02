<?php

namespace App\Services\Traffic;

use App\Models\Career;
use App\Models\PageView;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Ringkasan traffic untuk dashboard admin: kunjungan per hari dan jam, kota/kabupaten,
 * menu yang paling banyak dibuka, perangkat, dan klik terbanyak per profesi.
 */
class TrafficReport
{
    public const RANGES = [7, 14, 30];

    /** Baris lama (sebelum kolom platform ada) hanya punya jenis perangkat. */
    private const OLD_DEVICE = ['mobile' => 'HP', 'tablet' => 'Tablet', 'desktop' => 'Komputer / laptop'];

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
        return Cache::remember("admin.traffic.v5.{$days}", 60, fn () => $this->build($days));
    }

    /**
     * Kolom yang dibaca dari page_views. Kolom tambahan (ip, device, platform) dilewati bila migrasinya belum dijalankan,
     * supaya dashboard admin tidak error 500 (nilainya dianggap kosong sampai `php artisan migrate`).
     *
     * @return list<string>
     */
    private function columns(): array
    {
        $want = ['visited_at', 'path', 'visitor', 'career_id', 'city', 'region', 'country', 'ip', 'device', 'platform'];

        try {
            $have = Schema::getColumnListing('page_views');
        } catch (\Throwable) {
            return $want;
        }

        return array_values(array_intersect($want, $have)) ?: ['visited_at', 'path', 'visitor'];
    }

    private function build(int $days): array
    {
        $tz = (string) config('traffic.timezone', 'Asia/Jakarta');
        $today = now($tz)->startOfDay();
        $first = $today->copy()->subDays($days - 1);

        $views = PageView::where('visited_at', '>=', $first->copy()->utc())
            ->orderBy('visited_at')
            ->get($this->columns());

        // Periode sebelumnya (panjang sama) hanya untuk pembanding naik/turun, dihitung per pengunjung unik (IP).
        $prevVisitors = PageView::where('visited_at', '>=', $first->copy()->subDays($days)->utc())
            ->where('visited_at', '<', $first->copy()->utc())
            ->distinct()->count('visitor');

        $views_total = 0;
        $dayVisitors = [];   // [Y-m-d][visitor]
        $hourVisitors = [];  // [jam][visitor]
        $all = [];
        $careerClicks = [];
        $careerVisitors = [];
        $cityVisitors = [];
        $unknown = [];
        $foreign = [];       // [visitor] => rincian pengunjung dari luar Indonesia
        $menuViews = [];
        $menuVisitors = [];
        $deviceOf = [];      // [visitor] => perangkat (iPhone, Android (HP), Windows, ...)

        foreach ($views as $v) {
            $t = $v->visited_at->copy()->setTimezone($tz);
            $d = $t->format('Y-m-d');
            $h = (int) $t->format('G');
            $views_total++;
            $dayVisitors[$d][$v->visitor] = true;
            $hourVisitors[$h][$v->visitor] = true;
            $all[$v->visitor] = true;

            if ($v->career_id) {
                $careerClicks[$v->career_id] = ($careerClicks[$v->career_id] ?? 0) + 1;
                $careerVisitors[$v->career_id][$v->visitor] = true;
            }


            $place = $this->placeName($v->city, $v->region, $v->country);
            $menu = $this->menuName((string) $v->path);
            if ($place === null) {
                $unknown[$v->visitor] = true;
            } elseif ($v->country && $v->country !== 'ID') {
                // Di luar Indonesia: tidak masuk daftar kota, tetapi bisa dilihat satu per satu (IP, perangkat, halaman yang dibuka).
                $f = &$foreign[$v->visitor];
                $f ??= ['ip' => null, 'place' => $place, 'cc' => $v->country, 'platform' => null, 'views' => 0, 'first' => $t, 'last' => $t, 'pages' => []];
                $f['views']++;
                $f['last'] = $t;
                $f['ip'] ??= $v->ip;
                $f['platform'] ??= $v->platform ?: null;
                $f['pages'][] = ['t' => $t->copy(), 'menu' => $menu, 'path' => (string) $v->path];
                if (count($f['pages']) > 40) {
                    array_shift($f['pages']);
                }
                unset($f);
            } else {
                $cityVisitors[$place][$v->visitor] = true;
            }

            $menuViews[$menu] = ($menuViews[$menu] ?? 0) + 1;
            $menuVisitors[$menu][$v->visitor] = true;

            $device = $v->platform ?: ($v->device ? self::OLD_DEVICE[$v->device] ?? null : null); // data lama hanya punya jenis perangkat
            if ($device) {
                $deviceOf[$v->visitor] ??= $device;
            }
        }

        $hourTotals = [];
        for ($h = 0; $h < 24; $h++) {
            $hourTotals[$h] = count($hourVisitors[$h] ?? []); // orang unik yang aktif pada jam itu
        }

        $busiest = null;
        $todayKey = $today->format('Y-m-d');
        foreach ($dayVisitors as $key => $set) {
            if ($busiest === null || count($set) > $busiest['visitors']) {
                $busiest = ['key' => $key, 'visitors' => count($set)];
            }
        }
        if ($busiest) {
            $busiest['label'] = \Carbon\Carbon::parse($busiest['key'], $tz)->locale('id')->isoFormat('ddd D/M');
        }

        $visitors = count($all);
        $peakHour = $visitors > 0 ? array_search(max($hourTotals), $hourTotals, true) : null;
        $menuUnique = array_map('count', $menuVisitors);
        $yMax = max(4, (int) ceil(max($hourTotals) / 4) * 4);

        return [
            'days' => $days,
            'tz' => $today->format('T'),
            'views' => $views_total,
            'visitors' => $visitors,
            'today_visitors' => count($dayVisitors[$todayKey] ?? []),
            'per_visitor' => $visitors > 0 ? round($views_total / $visitors, 1) : 0,
            'prev_visitors' => $prevVisitors,
            'delta' => $prevVisitors > 0 ? (int) round(($visitors - $prevVisitors) / $prevVisitors * 100) : null,
            'hour_totals' => $hourTotals,
            'max_hour' => max($hourTotals),
            'y_max' => $yMax,
            'curve' => $this->curve($hourTotals, $yMax),
            'peak_hour' => $peakHour,
            'peak_visitors' => $peakHour === null ? 0 : $hourTotals[$peakHour],
            'busiest' => $busiest && $busiest['visitors'] > 0 ? ['label' => $busiest['label'], 'visitors' => $busiest['visitors']] : null,
            'careers' => $this->topCareers($careerClicks, $careerVisitors),
            'cities' => $this->ranked(array_map('count', $cityVisitors), 200), // kota/kabupaten Indonesia; dashboard menampilkan 4 baris lalu digulir
            'foreign' => $this->foreignList($foreign),
            'city_known' => array_sum(array_map('count', $cityVisitors)),
            'city_unknown' => count($unknown),
            'menus' => $this->ranked($menuUnique, 8, null, $menuViews),
            'devices' => $this->ranked(array_count_values($deviceOf), 6),
            'device_total' => count($deviceOf),
        ];
    }

    /**
     * Pengunjung dari luar Indonesia, terbaru dulu (maksimal 50), siap ditampilkan di jendela rincian.
     *
     * @param  array<string,array>  $foreign
     * @return list<array<string,mixed>>
     */
    private function foreignList(array $foreign): array
    {
        uasort($foreign, fn ($a, $b) => $b['last']->getTimestamp() <=> $a['last']->getTimestamp());
        $fmt = fn ($c) => $c->copy()->locale('id')->isoFormat('D MMM YYYY, HH.mm');

        $out = [];
        foreach (array_slice($foreign, 0, 50) as $f) {
            $out[] = [
                'ip' => $f['ip'],
                'place' => $f['place'],
                'cc' => $f['cc'],
                'country' => $this->countryName($f['cc']),
                'platform' => $f['platform'],
                'views' => $f['views'],
                'first' => $fmt($f['first']),
                'last' => $fmt($f['last']),
                'pages' => array_map(fn ($p) => ['at' => $fmt($p['t']), 'menu' => $p['menu'], 'path' => $p['path']], array_reverse($f['pages'])),
            ];
        }

        return $out;
    }

    private function countryName(string $cc): string
    {
        if (class_exists(\Locale::class)) {
            $n = \Locale::getDisplayRegion('-'.$cc, 'id');
            if ($n && $n !== $cc && ! str_starts_with($n, 'Unknown')) {
                return $n;
            }
        }

        return $cc;
    }

    /**
     * Kurva halus (spline monoton, tidak melengkung di bawah nol) untuk grafik jam ramai, dalam ruang gambar 240 x 100.
     * Mengembalikan path garis, path area (untuk isian gradasi), dan tinggi tiap titik dalam persen.
     *
     * @param  array<int,int>  $values  24 nilai (jam 0..23)
     * @return array{line: string, area: string, pct: array<int,float>}
     */
    private function curve(array $values, int $yMax): array
    {
        $x = [0.0];
        $y = [100 - ($values[0] ?? 0) / $yMax * 100];
        $pct = [];
        foreach (array_values($values) as $i => $v) {
            $x[] = ($i + 0.5) * 10;
            $y[] = 100 - $v / $yMax * 100;
            $pct[] = round($v / $yMax * 100, 2);
        }
        $x[] = 240.0;
        $y[] = end($y);

        $n = count($x);
        $d = [];
        for ($k = 0; $k < $n - 1; $k++) {
            $d[$k] = ($y[$k + 1] - $y[$k]) / ($x[$k + 1] - $x[$k]);
        }
        $m = array_fill(0, $n, 0.0);
        $m[0] = $d[0];
        $m[$n - 1] = $d[$n - 2];
        for ($k = 1; $k < $n - 1; $k++) {
            $m[$k] = $d[$k - 1] * $d[$k] <= 0 ? 0.0 : ($d[$k - 1] + $d[$k]) / 2;
        }
        for ($k = 0; $k < $n - 1; $k++) {
            if ($d[$k] == 0.0) {
                $m[$k] = $m[$k + 1] = 0.0;
                continue;
            }
            $a = $m[$k] / $d[$k];
            $b = $m[$k + 1] / $d[$k];
            $sum = $a * $a + $b * $b;
            if ($sum > 9) {
                $t = 3 / sqrt($sum);
                $m[$k] = $t * $a * $d[$k];
                $m[$k + 1] = $t * $b * $d[$k];
            }
        }

        $f = fn (float $n) => number_format($n, 2, '.', '');
        $line = 'M'.$f($x[0]).' '.$f($y[0]);
        for ($k = 0; $k < $n - 1; $k++) {
            $h = ($x[$k + 1] - $x[$k]) / 3;
            $line .= ' C'.$f($x[$k] + $h).' '.$f($y[$k] + $m[$k] * $h).' '.$f($x[$k + 1] - $h).' '.$f($y[$k + 1] - $m[$k + 1] * $h).' '.$f($x[$k + 1]).' '.$f($y[$k + 1]);
        }

        return ['line' => $line, 'area' => $line.' L240 100 L0 100 Z', 'pct' => $pct];
    }

    /**
     * Urutkan jumlah terbanyak dan hitung lebar batang (relatif ke yang teratas) serta persen (dari semua).
     *
     * @param  array<string,int>  $counts
     * @param  array<string,array>|null  $visitors  bila diberikan, ikut menampilkan jumlah pengunjung unik per nama
     */
    private function ranked(array $counts, int $limit, ?array $visitors = null, ?array $views = null): array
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
            if ($views !== null) {
                $row['views'] = $views[$name] ?? 0;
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
