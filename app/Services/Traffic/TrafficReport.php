<?php

namespace App\Services\Traffic;

use App\Models\Career;
use App\Models\PageView;
use Illuminate\Support\Facades\Cache;

/** Ringkasan traffic untuk dashboard admin: kunjungan per hari x jam, klik terbanyak per profesi, dan kota/kabupaten. */
class TrafficReport
{
    public const RANGES = [7, 14, 30];

    public function summary(int $days): array
    {
        $days = in_array($days, self::RANGES, true) ? $days : self::RANGES[0];

        // Cache singkat: dashboard sering dibuka, tetapi angkanya tidak perlu detik-demi-detik.
        return Cache::remember("admin.traffic.{$days}", 60, fn () => $this->build($days));
    }

    private function build(int $days): array
    {
        $tz = (string) config('traffic.timezone', 'Asia/Jakarta');
        $today = now($tz)->startOfDay();
        $first = $today->copy()->subDays($days - 1);

        $views = PageView::where('visited_at', '>=', $first->copy()->utc())
            ->get(['visited_at', 'visitor', 'career_id', 'city', 'region', 'country']);

        $grid = [];       // [Y-m-d][jam] => jumlah kunjungan
        $dayVisitors = []; // [Y-m-d][visitor] => true
        $hourTotals = array_fill(0, 24, 0);
        $all = [];
        $careerClicks = [];
        $careerVisitors = [];
        $cityVisitors = [];
        $unknown = [];

        foreach ($views as $v) {
            $t = $v->visited_at->copy()->setTimezone($tz);
            $d = $t->format('Y-m-d');
            $h = (int) $t->format('G');
            $grid[$d][$h] = ($grid[$d][$h] ?? 0) + 1;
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
        }

        $rows = [];
        $maxCell = 0;
        for ($i = 0; $i < $days; $i++) { // terbaru di atas: baris pertama = hari ini
            $d = $today->copy()->subDays($i);
            $key = $d->format('Y-m-d');
            $hours = [];
            for ($h = 0; $h < 24; $h++) {
                $hours[$h] = $grid[$key][$h] ?? 0;
            }
            $maxCell = max($maxCell, max($hours));
            $rows[] = [
                'date' => $key,
                'dow' => $d->copy()->locale('id')->isoFormat('ddd'),
                'day' => $d->format('j'),
                'label' => $d->copy()->locale('id')->isoFormat('ddd D/M'),
                'is_today' => $i === 0,
                'hours' => $hours,
                'total' => array_sum($hours),
                'visitors' => count($dayVisitors[$key] ?? []),
            ];
        }

        $total = array_sum($hourTotals);
        $peakHour = $total > 0 ? array_search(max($hourTotals), $hourTotals, true) : null;
        $busiest = collect($rows)->sortByDesc('total')->first();

        return [
            'days' => $days,
            'tz' => $today->format('T'),
            'total' => $total,
            'visitors' => count($all),
            'rows' => $rows,
            'hour_totals' => $hourTotals,
            'max_cell' => $maxCell,
            'peak_hour' => $peakHour,
            'peak_views' => $peakHour === null ? 0 : $hourTotals[$peakHour],
            'busiest' => $busiest && $busiest['total'] > 0 ? ['label' => $busiest['label'], 'views' => $busiest['total']] : null,
            'careers' => $this->topCareers($careerClicks, $careerVisitors),
            'cities' => $this->topCities($cityVisitors),
            'city_known' => array_sum(array_map('count', $cityVisitors)),
            'city_unknown' => count($unknown),
        ];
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

    private function topCities(array $cityVisitors): array
    {
        if (! $cityVisitors) {
            return [];
        }
        $counts = array_map('count', $cityVisitors);
        arsort($counts);
        $top = array_slice($counts, 0, 8, true);
        $max = max($top);
        $sum = array_sum($counts);

        $out = [];
        foreach ($top as $name => $n) {
            $out[] = ['name' => (string) $name, 'visitors' => $n, 'share' => round($n / $max * 100), 'pct' => round($n / $sum * 100)];
        }

        return $out;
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
