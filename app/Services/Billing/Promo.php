<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Services\Settings\SiteSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Promo diskon yang sedang berjalan (paket Premium dan tiket ujian), dipakai spanduk situs, popup, dan halaman Harga. */
class Promo
{
    /** Kunci item tiket di daftar "yang tampil di banner". Paket memakai kodenya (mis. premium-3m). */
    public const TICKET = 'ticket';

    private const SHORT = ['month' => '1 Bulan', 'quarter' => '3 Bulan', 'half' => '6 Bulan', 'year' => '1 Tahun'];

    /** @return Collection<int, Plan> paket aktif yang sedang diskon */
    public function plans(): Collection
    {
        try {
            return Plan::where('is_active', true)->whereNotNull('discount_type')->get()
                ->filter(fn (Plan $p) => $p->isDiscounted())->values();
        } catch (QueryException $e) {
            // Migrasi diskon belum dijalankan (atau tabel belum ada): situs tetap jalan, hanya tanpa promo.
            return collect();
        }
    }

    /**
     * Keadaan diskon tiket ujian (harga satuan). Disimpan di tabel settings, jadi tidak butuh migrasi.
     *
     * @return array{price:int,cut:int,final:int,percent:int,live:bool,scheduled:bool,label:string,starts_at:?Carbon,ends_at:?Carbon}
     */
    public function ticketState(?Carbon $at = null): array
    {
        $at ??= now();
        $d = app(SiteSettings::class)->ticketDiscount();
        $price = max(0, (int) config('platform.exam.pass_price'));
        $raw = match ($d['type']) {
            'percent' => (int) floor($price * min(100, $d['value']) / 100),
            'amount' => $d['value'],
            default => 0,
        };
        $cut = max(0, min($raw, $price - Plan::MIN_PAYABLE));
        $starts = $d['starts_at'] ? Carbon::parse($d['starts_at']) : null;
        $ends = $d['ends_at'] ? Carbon::parse($d['ends_at']) : null;
        $configured = $d['type'] !== null && $cut > 0;
        $scheduled = $configured && $starts && $starts->gt($at);
        $live = $configured && ! $scheduled && ! ($ends && $ends->lt($at));

        return [
            'price' => $price, 'cut' => $cut, 'final' => $price - ($live ? $cut : 0),
            'percent' => $price > 0 ? (int) floor($cut / $price * 100) : 0,
            'live' => $live, 'scheduled' => $scheduled, 'label' => $d['label'], 'starts_at' => $starts, 'ends_at' => $ends,
        ];
    }

    /** Harga bayar tiket (satuan) setelah diskon yang sedang berjalan. */
    public function ticketPrice(): int
    {
        return $this->ticketState()['final'];
    }

    /**
     * Semua item yang sedang diskon: paket Premium dan tiket.
     *
     * @return Collection<int, array<string,mixed>>
     */
    public function items(): Collection
    {
        $tz = config('platform.promo.timezone', 'Asia/Jakarta');
        $items = $this->plans()->map(fn (Plan $p) => [
            'key' => $p->code, 'kind' => 'plan', 'name' => $p->name,
            'short' => self::SHORT[$p->interval] ?? $p->name,
            'percent' => $p->discountPercent(), 'price' => (int) $p->price, 'final' => $p->finalPrice(),
            'label' => (string) $p->discount_label,
            'ends_at' => $p->discount_ends_at?->copy()->timezone($tz),
        ]);

        $t = $this->ticketState();
        if ($t['live']) {
            $items->push([
                'key' => self::TICKET, 'kind' => 'ticket', 'name' => 'Tiket Simulasi', 'short' => 'Tiket',
                'percent' => $t['percent'], 'price' => $t['price'], 'final' => $t['final'],
                'label' => $t['label'], 'ends_at' => $t['ends_at']?->copy()->timezone($tz),
            ]);
        }

        return $items->values();
    }

    /** Promo paket Premium paling besar potongannya, atau null bila tidak ada diskon berjalan. */
    public function current(): ?array
    {
        $plans = $this->plans();
        if ($plans->isEmpty()) {
            return null;
        }

        $best = $plans->sortByDesc(fn (Plan $p) => $p->discountPercent())->first();
        $tz = config('platform.promo.timezone', 'Asia/Jakarta');

        return [
            'plan' => $best,
            'percent' => $best->discountPercent(),
            'saving' => $best->discountAmount(),
            'multiple' => $plans->map(fn (Plan $p) => $p->discountPercent())->unique()->count() > 1,
            'label' => $best->discount_label ?: 'Diskon Premium',
            'starts_at' => $best->discount_starts_at?->copy()->timezone($tz),
            'ends_at' => $best->discount_ends_at?->copy()->timezone($tz),
            'url' => route('billing.index').'#paket',
        ];
    }

    /**
     * Isi otomatis spanduk dan popup dari item yang dipilih (dipakai juga untuk memeriksa pratinjau admin):
     * - satu item saja: judul, angka, dan tombolnya khusus item itu (mis. "Premium 6 Bulan 30% OFF" atau "Tiket Simulasi");
     * - beberapa item: judul umum, angka terbesar, dan "Hingga" bila persennya berbeda.
     *
     * @param  Collection<int, array<string,mixed>>  $items
     * @return array<string,mixed>
     */
    public function autoContent(Collection $items): array
    {
        $best = $items->sortByDesc('percent')->first();
        $url = route('billing.index');

        if ($items->count() === 1) {
            $it = $best;
            $ticket = $it['kind'] === 'ticket';

            return [
                'mode' => 'single',
                'eyebrow' => $it['label'] !== '' ? $it['label'] : ($ticket ? 'Promo tiket ujian' : 'Promo paket Premium'),
                'headline' => $it['name'],
                'prefix' => '', 'number' => $it['percent'].'%', 'suffix' => 'OFF',
                'cta' => $ticket ? 'Beli tiket' : 'Ambil paket ini',
                'url' => $url.($ticket ? '?pilih=tiket#tiket' : '?paket='.$it['key'].'#paket'),
            ];
        }

        $labels = $items->pluck('label')->unique();
        $onlyPlans = $items->every(fn ($i) => $i['kind'] === 'plan');
        $headline = $labels->count() === 1 && $labels->first() !== ''
            ? $labels->first()
            : ($onlyPlans ? 'Diskon Premium' : 'Diskon Premium & Tiket');

        return [
            'mode' => 'multi',
            'eyebrow' => 'Penawaran terbaik',
            'headline' => $headline,
            'prefix' => $items->pluck('percent')->unique()->count() > 1 ? 'Hingga' : '',
            'number' => $best['percent'].'%', 'suffix' => 'OFF',
            'cta' => 'Ambil diskon',
            'url' => $url.($onlyPlans ? '#paket' : '#bandingkan'),
        ];
    }

    /**
     * Isi spanduk situs. Tanpa pengaturan manual, isinya otomatis dari diskon yang sedang berjalan dan dipilih admin
     * (semua sekaligus, satu saja, atau beberapa). Bila admin mencentang banner manual, kolom yang diisi menggantikan isi otomatis
     * (kolom kosong tetap otomatis), dan banner tetap tampil walau tidak ada diskon sampai waktu berakhir yang diisi admin.
     *
     * @return array<string,mixed>|null
     */
    public function banner(): ?array
    {
        $m = app(SiteSettings::class)->promoBanner();
        $all = $this->items();
        $items = $this->select($all, $m['include']);
        $tz = config('platform.promo.timezone', 'Asia/Jakarta');
        $mEnd = $m['ends_at'] ? Carbon::parse($m['ends_at'])->timezone($tz) : null;
        // Banner manual yang sudah lewat waktunya berhenti tampil sendiri.
        $manual = $m['enabled'] && ! ($mEnd && $mEnd->isPast());
        if (! $manual && $items->isEmpty()) {
            return null;
        }

        $auto = $items->isNotEmpty() ? $this->autoContent($items) : [];
        $pick = fn (string $k, string $fallback): string => ($manual && $m[$k] !== '') ? $m[$k] : (string) ($auto[$k] ?? $fallback);
        $ends = $items->pluck('ends_at')->filter()->sortBy(fn ($d) => $d->timestamp)->first();
        $b = [
            'manual' => $manual,
            'mode' => $auto['mode'] ?? 'multi',
            'tone' => $manual ? $m['tone'] : 'sunset',
            'eyebrow' => $pick('eyebrow', 'Penawaran terbaik'),
            'headline' => $pick('headline', 'Diskon spesial'),
            'prefix' => $pick('prefix', ''),
            'number' => $pick('number', ''),
            'suffix' => $pick('suffix', 'OFF'),
            'cta' => $pick('cta', 'Ambil diskon'),
            'url' => ($manual && $m['url']) ? $m['url'] : ($auto['url'] ?? route('billing.index').'#paket'),
            'ends_at' => $manual ? $mEnd : $ends,
            // Rincian untuk popup: satu item = harga coret dan harga baru; beberapa item = deretan label kecil.
            'items' => $items->map(fn ($i) => [
                'name' => $i['name'], 'short' => $i['short'], 'percent' => $i['percent'], 'price' => $i['price'], 'final' => $i['final'], 'kind' => $i['kind'],
            ])->values()->all(),
        ];
        // Kunci tutup-popup: berubah bila isi berubah, jadi popup muncul lagi untuk yang pernah menutupnya.
        $b['key'] = substr(md5(json_encode([$b['headline'], $b['number'], $b['prefix'], $b['suffix'], $b['cta'], $b['url'], array_column($b['items'], 'name')])), 0, 10)
            .'-'.($b['ends_at']?->timestamp ?? 0);

        return $b;
    }

    /** Saring item sesuai pilihan admin. null = semua item yang sedang diskon; pilihan yang sedang tidak diskon tidak tampil. */
    public function select(Collection $items, ?array $include): Collection
    {
        if ($include === null) {
            return $items;
        }

        return $items->filter(fn ($i) => in_array($i['key'], $include, true))->values();
    }
}
