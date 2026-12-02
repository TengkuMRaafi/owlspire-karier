@extends('layouts.admin')

@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $periods = ['month' => 'per bulan', 'quarter' => 'per 3 bulan', 'half' => 'per 6 bulan', 'year' => 'per tahun'];
    $fmtAt = fn ($d) => $d?->copy()->timezone($tz)->format('Y-m-d\TH:i');
    $factor = ['half' => 2, 'year' => 4];
    $site = app(\App\Services\Settings\SiteSettings::class);
    $pbOn = (bool) (session()->hasOldInput() ? old('promo_enabled') : $banner['enabled']);
    $pbTone = old('promo_tone', $banner['tone']);
    $pbTones = [
        'sunset' => ['Sunset', '#1b1038', '#ff9f1c', '#ff3d77'],
        'violet' => ['Violet', '#0d1236', '#8b5cf6', '#ec4899'],
        'emerald' => ['Emerald', '#04231f', '#14b8a6', '#84cc16'],
        'ocean' => ['Ocean', '#06182f', '#38bdf8', '#6366f1'],
        'gold' => ['Gold', '#1c1206', '#fbbf24', '#f97316'],
        'crimson' => ['Crimson', '#2b0711', '#f87171', '#be123c'],
    ];
    $bv = fn (string $k) => (string) old('promo_'.$k, $banner[$k] ?? '');
    // Diskon tiket ujian (disimpan di settings) dan pilihan item yang tampil di banner (null = semua).
    $tkType = (string) old('ticket_discount_type', $ticket['type'] ?? '');
    $tkAt = fn (?string $v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone($tz)->format('Y-m-d\TH:i') : '';
    $inc = session()->hasOldInput() ? (array) old('promo_include', []) : $banner['include'];
    $incItems = $plans->map(fn ($p) => [$p->code, $p->name.' ('.($periods[$p->interval] ?? $p->interval).')'])->push([\App\Services\Billing\Promo::TICKET, 'Tiket simulasi'])->all();
    $incOn = fn (string $code) => $inc === null || $inc === [] || in_array($code, $inc, true);
    // Isi awal pratinjau (diganti skrip begitu halaman terbuka)
    $sample = ['tone' => 'sunset', 'key' => 'preview', 'url' => '#', 'eyebrow' => 'Penawaran terbaik', 'headline' => 'Diskon Premium', 'prefix' => '', 'number' => '50%', 'suffix' => 'OFF', 'cta' => 'Ambil diskon', 'ends_at' => null];
@endphp
@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')
@section('subheading', 'Harga dan diskon paket Premium di kiri, pratinjau banner atas dan popup di kanan. Diskon yang sudah berakhir otomatis hilang dari situs dan pembayaran.')

@section('content')
<style>
    .dv-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; }
    @media (min-width: 1100px) { .dv-grid { grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); } .dv-side { position: sticky; top: 16px; } }
    .dv-form { display: grid; gap: 20px; min-width: 0; }
    .dv-form > * { min-width: 0; }
    .dv-plan { display: grid; gap: .8rem; padding: 1rem 1.1rem; border: 1px solid var(--color-graphite-200, #dbe2ee); border-radius: 1rem; background: #fff; }
    .dv-plan-h { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .4rem .8rem; }
    .dv-plan-h b { font-size: .95rem; }
    .dv-plan-h small { font-weight: 600; color: var(--color-graphite-500, #667794); }
    .dv-st { padding: .18rem .6rem; border-radius: 999px; background: var(--color-graphite-100, #edf0f5); font-size: .7rem; font-weight: 800; color: var(--color-graphite-600, #4a5a73); }
    .dv-st.is-live { background: #d1fae5; color: #047857; }
    .dv-st.is-soon { background: #fef3c7; color: #92400e; }
    .dv-g { display: grid; gap: .8rem 1rem; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); }
    .dv-g .is-wide { grid-column: 1 / -1; }
    .dv-g .dv-dep.is-off { opacity: .45; }
    .dv-g.is-follow { opacity: .45; pointer-events: none; }
    .dv-follow { margin: 0; font-size: .8rem; color: var(--color-graphite-500, #667794); }
    .dv-sub { margin: 0; font-size: .95rem; font-weight: 800; }
    .dv-note { margin: 0; font-size: .78rem; color: var(--color-graphite-500, #667794); }
    .dv-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; padding-top: 18px; border-top: 1px solid var(--color-graphite-200, #dbe2ee); }
    @media (max-width: 639px) { .dv-actions { flex-direction: column-reverse; } .dv-actions > * { width: 100%; justify-content: center; } }
    .dv-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
    .dv-head h2 { font-size: 15px; font-weight: 600; margin: 0; }
    .dv-tabs { display: inline-flex; border: 1px solid var(--color-graphite-200, #dbe2ee); border-radius: 8px; overflow: hidden; }
    .dv-tabs button { padding: 6px 14px; font-size: 13px; background: transparent; border: 0; cursor: pointer; color: inherit; }
    .dv-tabs button[aria-pressed="true"] { background: #2f58b3; color: #fff; }
    .dv-stage { padding: 14px; border-radius: 12px; background: #eef2f8; overflow: hidden; }
    .dv-stage .pb-bar { margin: 0; position: relative; top: 0; }
    .dv-stage[hidden], .dv-empty[hidden], .dv-pane[hidden] { display: none; }
    .dv-empty { padding: 2rem 1rem; border-radius: 12px; background: var(--color-graphite-50, #f6f8fb); text-align: center; font-size: .85rem; line-height: 1.5; color: var(--color-graphite-500, #667794); }
    .dv-pop.pb-pop { position: relative; inset: auto; z-index: 0; display: block; padding: 0; background: none; }
    .dv-pop .pb-pop-card { opacity: 1; transform: none; margin: 0 auto; animation: pbBg 9s ease-in-out infinite alternate; }
    .dv-pop .pb-pop-cta, .dv-pop .pb-pop-later { cursor: default; }
    .dv-state { margin: 10px 0 0; font-size: .8rem; font-weight: 700; color: var(--color-graphite-600, #4a5a73); }
    .dv-prices { display: grid; gap: .5rem; margin: 16px 0 0; padding: 0; list-style: none; }
    .dv-prices li { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .2rem .8rem; padding: .6rem .8rem; border-radius: .8rem; background: var(--color-graphite-50, #f6f8fb); font-size: .85rem; }
    .dv-prices b { font-size: 1rem; font-variant-numeric: tabular-nums; }
    .dv-prices s { margin-left: .4rem; font-size: .8rem; font-weight: 600; color: var(--color-graphite-500, #667794); }
    .dv-prices em { font-style: normal; font-size: .72rem; font-weight: 800; color: #047857; }
    .dv-prices em.is-muted { color: var(--color-graphite-500, #667794); font-weight: 600; }
    .dv-inc { display: grid; gap: .5rem .9rem; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); }
    .dv-h3 { margin: 16px 0 0; font-size: .8rem; font-weight: 800; color: var(--color-graphite-700, #34435c); }
</style>

<div class="dv-grid">
    <form id="dv-form" method="POST" action="{{ route('admin.plans.prices') }}" class="pn-card ad-block ad-form dv-form" autocomplete="off">
        @csrf @method('PUT')
        <input type="hidden" name="promo_present" value="1">

        @foreach ($plans as $p)
            @php
                $k = "plans.{$p->id}.";
                $canFollow = $p->code !== \App\Models\Plan::QUARTER_CODE && in_array($p->interval, ['half', 'year'], true);
                $isFollow = $canFollow && (bool) (old('plans') ? old("plans.{$p->id}.follow_quarter") : $p->follow_quarter);
                $type = (string) old($k.'discount_type', $p->discount_type);
            @endphp
            <section class="dv-plan" data-dv-plan data-code="{{ $p->code }}" data-name="{{ $p->name }}" data-short="{{ ['month' => '1 Bulan', 'quarter' => '3 Bulan', 'half' => '6 Bulan', 'year' => '1 Tahun'][$p->interval] ?? $p->name }}" data-x="{{ $canFollow ? ($factor[$p->interval] ?? 1) : 0 }}">
                <div class="dv-plan-h">
                    <b>{{ $p->name }} <small>({{ $periods[$p->interval] ?? $p->interval }})</small></b>
                    <span class="dv-st" data-dv-st></span>
                </div>
                @if ($p->is_active) <input type="hidden" name="plans[{{ $p->id }}][is_active]" value="1"> @endif

                <div class="dv-g">
                    <div class="ui-field">
                        <label for="dv-price-{{ $p->id }}">Harga normal (Rp)</label>
                        <input id="dv-price-{{ $p->id }}" type="number" min="0" name="plans[{{ $p->id }}][price]" value="{{ old($k.'price', $p->price) }}" class="ui-input" required data-dv-price @readonly($isFollow)>
                    </div>
                    @if ($canFollow)
                        <div class="ui-field" style="align-self:end">
                            <label class="au-remember"><input type="checkbox" name="plans[{{ $p->id }}][follow_quarter]" value="1" @checked($isFollow) data-dv-follow> Ikuti harga dan diskon paket 3 bulan <small>(otomatis {{ $factor[$p->interval] ?? 1 }}x)</small></label>
                        </div>
                    @endif
                </div>

                <div class="dv-g" data-dv-disc>
                    <div class="ui-field">
                        <label for="dt-{{ $p->id }}">Jenis diskon</label>
                        <x-dropdown :name="'plans['.$p->id.'][discount_type]'" :id="'dt-'.$p->id" block all="Tanpa diskon" aria="Jenis diskon" :options="$discountTypes" :value="$type" />
                        @error($k.'discount_type')<small class="text-red-700">{{ $message }}</small>@enderror
                    </div>
                    <div class="ui-field dv-dep">
                        <label for="dv-val-{{ $p->id }}">Besar diskon</label>
                        <input id="dv-val-{{ $p->id }}" type="number" min="1" inputmode="numeric" name="plans[{{ $p->id }}][discount_value]" value="{{ old($k.'discount_value', $p->discount_value) }}" class="ui-input" placeholder="mis. 30" data-dv-value>
                        @error($k.'discount_value')<small class="text-red-700">{{ $message }}</small>@enderror
                    </div>
                    <div class="ui-field dv-dep">
                        <label for="dv-lb-{{ $p->id }}">Nama promo</label>
                        <input id="dv-lb-{{ $p->id }}" maxlength="60" name="plans[{{ $p->id }}][discount_label]" value="{{ old($k.'discount_label', $p->discount_label) }}" class="ui-input" placeholder="mis. Promo Akhir Tahun" data-dv-label>
                    </div>
                    <div class="ui-field dv-dep">
                        <label for="dv-st-{{ $p->id }}">Mulai</label>
                        <input id="dv-st-{{ $p->id }}" type="datetime-local" name="plans[{{ $p->id }}][discount_starts_at]" value="{{ old($k.'discount_starts_at', $fmtAt($p->discount_starts_at)) }}" class="ui-input" data-dv-start>
                        <small>Kosong = langsung berlaku.</small>
                        @error($k.'discount_starts_at')<small class="text-red-700">{{ $message }}</small>@enderror
                    </div>
                    <div class="ui-field dv-dep">
                        <label for="dv-en-{{ $p->id }}">Berakhir</label>
                        <input id="dv-en-{{ $p->id }}" type="datetime-local" name="plans[{{ $p->id }}][discount_ends_at]" value="{{ old($k.'discount_ends_at', $fmtAt($p->discount_ends_at)) }}" class="ui-input" data-dv-end>
                        <small>Lewat waktu ini diskon hilang sendiri. Zona waktu {{ $tz }}.</small>
                        @error($k.'discount_ends_at')<small class="text-red-700">{{ $message }}</small>@enderror
                    </div>
                </div>
                @if ($canFollow)<p class="dv-follow" data-dv-follownote hidden>Harga dan diskon paket ini mengikuti paket 3 bulan. Hilangkan centang di atas untuk mengatur sendiri.</p>@endif
            </section>
        @endforeach

        <section class="dv-plan" data-dv-ticket data-name="Tiket simulasi" data-code="ticket">
            <input type="hidden" name="ticket_present" value="1">
            <div class="dv-plan-h">
                <b>Tiket simulasi <small>(per tiket)</small></b>
                <span class="dv-st" data-dv-st></span>
            </div>
            <div class="dv-g">
                <div class="ui-field">
                    <label for="tk-price">Harga normal (Rp)</label>
                    <input id="tk-price" type="number" class="ui-input" value="{{ $ticketPrice }}" readonly data-dv-price>
                    <small>Harga tiket diubah di Pengaturan > Fitur dan kuota.</small>
                </div>
                <div class="ui-field">
                    <label for="tk-type">Jenis diskon</label>
                    <x-dropdown name="ticket_discount_type" id="tk-type" block all="Tanpa diskon" aria="Jenis diskon tiket" :options="$discountTypes" :value="$tkType" />
                    @error('ticket_discount_type')<small class="text-red-700">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="dv-g" data-dv-disc>
                <div class="ui-field dv-dep">
                    <label for="tk-val">Besar diskon</label>
                    <input id="tk-val" type="number" min="1" inputmode="numeric" name="ticket_discount_value" value="{{ old('ticket_discount_value', $ticket['value'] ?: '') }}" class="ui-input" placeholder="mis. 30" data-dv-value>
                    @error('ticket_discount_value')<small class="text-red-700">{{ $message }}</small>@enderror
                </div>
                <div class="ui-field dv-dep">
                    <label for="tk-lb">Nama promo</label>
                    <input id="tk-lb" maxlength="60" name="ticket_discount_label" value="{{ old('ticket_discount_label', $ticket['label']) }}" class="ui-input" placeholder="mis. Promo Tiket Akhir Tahun" data-dv-label>
                </div>
                <div class="ui-field dv-dep">
                    <label for="tk-st">Mulai</label>
                    <input id="tk-st" type="datetime-local" name="ticket_discount_starts_at" value="{{ old('ticket_discount_starts_at', $tkAt($ticket['starts_at'])) }}" class="ui-input" data-dv-start>
                    <small>Kosong = langsung berlaku.</small>
                    @error('ticket_discount_starts_at')<small class="text-red-700">{{ $message }}</small>@enderror
                </div>
                <div class="ui-field dv-dep">
                    <label for="tk-en">Berakhir</label>
                    <input id="tk-en" type="datetime-local" name="ticket_discount_ends_at" value="{{ old('ticket_discount_ends_at', $tkAt($ticket['ends_at'])) }}" class="ui-input" data-dv-end>
                    <small>Lewat waktu ini diskon tiket hilang sendiri. Zona waktu {{ $tz }}.</small>
                    @error('ticket_discount_ends_at')<small class="text-red-700">{{ $message }}</small>@enderror
                </div>
            </div>
        </section>

        <section class="dv-plan">
            <h3 class="dv-sub">Yang tampil di banner dan popup</h3>
            <p class="dv-note">Centang item yang mau ditonjolkan. Semua dicentang = banner umum (angka terbesar, "Hingga"). Satu saja = banner khusus item itu (judul, angka, harga, dan tombolnya menyesuaikan). Item yang sedang tidak diskon tidak ikut tampil.</p>
            <div class="dv-inc" data-dv-inc>
                @foreach ($incItems as [$code, $label])
                    <label class="au-remember"><input type="checkbox" name="promo_include[]" value="{{ $code }}" @checked($incOn($code)) data-inc="{{ $code }}"> {{ $label }}</label>
                @endforeach
            </div>
        </section>

        <section class="dv-plan">
            <h3 class="dv-sub">Tampilan banner dan popup</h3>
            <p class="dv-note">Otomatis mengikuti diskon di atas (angka, nama promo, waktu berakhir). Centang kotak di bawah hanya bila ingin mengubah teks, warna, atau tautannya sendiri.</p>
            <label class="au-remember"><input type="checkbox" name="promo_enabled" value="1" @checked($pbOn)> Ubah isi banner dan popup sendiri (opsional)</label>

            <fieldset class="pv-tones">
                <legend>Warna</legend>
                @foreach ($pbTones as $key => [$name, $base, $c1, $c2])
                    <label class="pv-tone">
                        <input type="radio" name="promo_tone" value="{{ $key }}" @checked($pbTone === $key)>
                        <span class="pv-sw" style="--s0: {{ $base }}; --s1: {{ $c1 }}; --s2: {{ $c2 }}" aria-hidden="true"></span>
                        {{ $name }}
                    </label>
                @endforeach
            </fieldset>

            <div class="pv-grid">
                <div class="ui-field is-wide"><label for="promo_headline">Teks utama</label><input id="promo_headline" name="promo_headline" maxlength="40" value="{{ $bv('headline') }}" class="ui-input" placeholder="mis. Promo Akhir Tahun"></div>
                <div class="ui-field"><label for="promo_cta">Label tombol</label><input id="promo_cta" name="promo_cta" maxlength="24" value="{{ $bv('cta') }}" class="ui-input" placeholder="Ambil diskon"></div>
                <div class="ui-field is-full"><label for="promo_eyebrow">Teks kecil di atas judul</label><input id="promo_eyebrow" name="promo_eyebrow" maxlength="30" value="{{ $bv('eyebrow') }}" class="ui-input" placeholder="Penawaran terbaik"></div>
                <div class="ui-field"><label for="promo_prefix">Awalan angka</label><input id="promo_prefix" name="promo_prefix" maxlength="12" value="{{ $bv('prefix') }}" class="ui-input" placeholder="Hingga"></div>
                <div class="ui-field"><label for="promo_number">Angka</label><input id="promo_number" name="promo_number" maxlength="12" value="{{ $bv('number') }}" class="ui-input" placeholder="75%"></div>
                <div class="ui-field"><label for="promo_suffix">Akhiran angka</label><input id="promo_suffix" name="promo_suffix" maxlength="12" value="{{ $bv('suffix') }}" class="ui-input" placeholder="OFF"></div>
                <div class="ui-field is-wide"><label for="promo_url">Tautan saat diklik</label><input id="promo_url" type="url" name="promo_url" value="{{ $bv('url') }}" class="ui-input" placeholder="kosong = halaman Harga"></div>
                <div class="ui-field"><label for="promo_ends_at">Berakhir pada</label><input id="promo_ends_at" type="datetime-local" name="promo_ends_at" value="{{ old('promo_ends_at', $banner['ends_at'] ? \Illuminate\Support\Carbon::parse($banner['ends_at'])->timezone($tz)->format('Y-m-d\TH:i') : '') }}" class="ui-input"></div>
            </div>
            <p class="dv-note">Kolom yang dikosongkan memakai isi otomatis dari diskon. Pengunjung bisa menutup popup, banner atas tetap tampil sampai promo berakhir.</p>
        </section>

        <div class="dv-actions">
            <a href="{{ route('admin.plans.benefits') }}" class="btn-outline">Ubah keuntungan Premium</a>
            <button type="submit" class="btn-primary">Simpan diskon</button>
        </div>
    </form>

    <aside class="pn-card ad-block dv-side" aria-label="Pratinjau diskon">
        <div class="dv-head">
            <h2>Pratinjau</h2>
            <div class="dv-tabs" role="group" aria-label="Jenis tampilan">
                <button type="button" data-tab="banner" aria-pressed="true">Banner atas</button>
                <button type="button" data-tab="popup" aria-pressed="false">Popup</button>
            </div>
        </div>

        <div class="dv-empty" data-dv-empty hidden></div>

        <div class="dv-stage" data-dv-stage>
            <div class="dv-pane" data-pane="banner">
                @include('partials.promo-bar', ['inset' => true, 'promoPreview' => $sample])
            </div>
            <div class="dv-pane" data-pane="popup" hidden>
                <div class="pb-pop dv-pop" data-tone="sunset" data-dv-pop>
                    <div class="pb-pop-card">
                        <i class="pb-pop-rays" aria-hidden="true"></i><i class="pb-pop-beam pb-b1" aria-hidden="true"></i><i class="pb-pop-beam pb-b2" aria-hidden="true"></i><i class="pb-ring" aria-hidden="true"></i><i class="pb-ring" aria-hidden="true" style="animation-delay: 1s"></i>
                        <i class="pb-pop-sweep" aria-hidden="true"></i>
                        @foreach (range(1, 14) as $i)<i class="pb-cf" aria-hidden="true" style="--x: {{ ($i * 31) % 98 }}%; --t: {{ 3.4 + ($i % 5) * .7 }}s; --dl: -{{ ($i * 0.9) % 5 }}s; --c: var(--cf{{ $i % 4 }}); --r: {{ ($i % 2 ? 1 : -1) * (360 + $i * 25) }}deg"></i>@endforeach
                        @foreach (range(1, 4) as $i)<i class="pb-orb" aria-hidden="true" style="--o: {{ $i }}; --d: {{ 5 + $i * 1.7 }}s"></i>@endforeach
                        <span class="pb-pop-x" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></span>
                        <div class="pb-pop-in">
                            <span class="pb-pop-eye" data-pp="eyebrow"></span>
                            <h2 class="pb-pop-head" data-pp="headline"></h2>
                            <div class="pb-pop-off" data-pp="off">
                                <i class="pb-pop-burst" aria-hidden="true"></i>
                                <small data-pp="prefix"></small><strong data-pp="number"></strong><small data-pp="suffix"></small>
                            </div>
                            <div data-pp="detail"></div>
                            <span class="pb-pop-cta" data-pp="cta"></span>
                            <span class="pb-pop-later">Nanti saja</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p class="dv-state" data-dv-state aria-live="polite"></p>

        <h3 class="dv-h3">Harga yang dibayar pembeli sekarang</h3>
        <ul class="dv-prices" data-dv-prices></ul>
        <p class="dv-note" style="margin-top:10px">Harga tiket ujian ada di Pengaturan > Fitur dan kuota. Gateway pembayaran dan kuncinya lewat <code>.env</code>. Pratinjau memakai jam di perangkatmu. Setelah waktu berakhir, diskon otomatis hilang dari banner, popup, halaman Harga, dan tagihan baru (harga kembali normal).</p>
    </aside>
</div>

<script>
(() => {
    const form = document.getElementById('dv-form');
    const side = document.querySelector('.dv-side');
    const q = (r, s) => r.querySelector(s);
    const plans = [...form.querySelectorAll('[data-dv-plan]')];
    const tkBox = form.querySelector('[data-dv-ticket]');
    const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const dayFmt = (d) => d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    const num = (el) => (el && !el.disabled ? Number(el.value) || 0 : 0);
    const txt = (el) => (el && !el.disabled ? el.value.trim() : '');
    const at = (el) => (el && !el.disabled && el.value ? new Date(el.value) : null);
    const tabBtns = [...document.querySelectorAll('[data-tab]')];

    const followOf = (box) => { const c = q(box, '[data-dv-follow]'); return c && c.checked ? Number(box.dataset.x) || 0 : 0; };
    const typeOf = (box) => q(box, '[name$="[discount_type]"], [name="ticket_discount_type"]');

    // Hitung satu item (paket atau tiket): harga normal, potongan, status (none | soon | live | ended), waktu mulai/berakhir.
    function calc(box) {
        const isTicket = box === tkBox;
        const factor = isTicket ? 0 : followOf(box);
        let src = box, mult = 1;
        if (factor) { src = plans.find((b) => b.dataset.code === 'premium-3m') || box; mult = factor; }
        const price = (factor ? num(q(src, '[data-dv-price]')) * mult : num(q(box, '[data-dv-price]')));
        const typeEl = typeOf(src);
        const type = typeEl && !typeEl.disabled ? typeEl.value : '';
        let v = num(q(src, '[data-dv-value]'));
        if (type === 'amount') v *= mult;
        let cut = 0;
        if (type === 'percent') cut = Math.floor(price * Math.min(v, 100) / 100);
        if (type === 'amount') cut = v;
        cut = Math.max(0, Math.min(cut, price - 1000));
        const start = at(q(src, '[data-dv-start]')), end = at(q(src, '[data-dv-end]')), now = new Date();
        let status = 'none';
        if (type && v > 0 && cut > 0) status = (start && start > now) ? 'soon' : ((end && end < now) ? 'ended' : 'live');
        return {
            box, key: box.dataset.code, kind: isTicket ? 'ticket' : 'plan',
            name: isTicket ? 'Tiket Simulasi' : box.dataset.name, short: isTicket ? 'Tiket' : (box.dataset.short || box.dataset.name),
            price, cut, pct: price > 0 ? Math.floor(cut / price * 100) : 0, status, start, end, label: txt(q(src, '[data-dv-label]')),
        };
    }

    // Keadaan isian tiap item dihitung ulang dari nilainya setiap ada perubahan:
    // ikut paket 3 bulan = isian diskon dikunci; "Tanpa diskon" = isian dikosongkan dan dikunci; pilih jenis = isian terbuka.
    function syncState() {
        [...plans, tkBox].forEach((box) => {
            const follow = box === tkBox ? 0 : followOf(box), type = typeOf(box);
            const price = q(box, '[data-dv-price]'), disc = q(box, '[data-dv-disc]'), note = q(box, '[data-dv-follownote]');
            if (price && box !== tkBox) price.readOnly = !!follow;
            if (note) note.hidden = !follow;
            disc.classList.toggle('is-follow', !!follow);
            if (type) type.disabled = !!follow; // paket yang ikut tidak mengirim diskonnya sendiri
            const none = !follow && (!type || type.value === '');
            disc.querySelectorAll('.dv-dep').forEach((f) => {
                f.classList.toggle('is-off', none);
                f.querySelectorAll('input').forEach((i) => { if (none) i.value = ''; i.disabled = none || !!follow; });
            });
        });
    }

    const bar = q(side, '.pb-bar'), pop = q(side, '[data-dv-pop]');
    const put = (root, attr, key, t) => { const e = q(root, '[' + attr + '=' + key + ']'); if (e) e.textContent = t; };
    const hide = (root, attr, key, h) => { const e = q(root, '[' + attr + '=' + key + ']'); if (e) e.hidden = h; };
    const man = (n) => { const e = form.elements['promo_' + n]; return e ? e.value.trim() : ''; };

    // Item yang dicentang untuk banner. Semua atau tidak satu pun dicentang = tanpa saringan (semua yang sedang diskon).
    function included() {
        const boxes = [...form.querySelectorAll('[data-inc]')];
        const on = boxes.filter((b) => b.checked).map((b) => b.dataset.inc);
        return on.length === 0 || on.length === boxes.length ? null : on;
    }

    // Isi otomatis banner/popup: sama dengan Promo::autoContent di server.
    function autoContent(items) {
        const best = [...items].sort((a, b) => b.pct - a.pct)[0];
        if (items.length === 1) {
            const t = best.kind === 'ticket';
            return { mode: 'single', eyebrow: best.label || (t ? 'Promo tiket ujian' : 'Promo paket Premium'), headline: best.name, prefix: '', number: best.pct + '%', suffix: 'OFF', cta: t ? 'Beli tiket' : 'Ambil paket ini' };
        }
        const labels = [...new Set(items.map((i) => i.label))];
        const onlyPlans = items.every((i) => i.kind === 'plan');
        return {
            mode: 'multi', eyebrow: 'Penawaran terbaik',
            headline: labels.length === 1 && labels[0] ? labels[0] : (onlyPlans ? 'Diskon Premium' : 'Diskon Premium & Tiket'),
            prefix: new Set(items.map((i) => i.pct)).size > 1 ? 'Hingga' : '', number: best.pct + '%', suffix: 'OFF', cta: 'Ambil diskon',
        };
    }

    // Rincian di bawah angka popup: satu item = harga coret + harga baru, beberapa = deretan label.
    function renderDetail(items) {
        const box = q(pop, '[data-pp=detail]');
        box.innerHTML = '';
        if (items.length === 1) {
            const p = document.createElement('p'); p.className = 'pb-pop-price';
            const s = document.createElement('s'); s.textContent = rp(items[0].price);
            const b = document.createElement('b'); b.textContent = rp(items[0].price - items[0].cut);
            p.append(s, b); box.append(p);
        } else if (items.length > 1) {
            const ul = document.createElement('ul'); ul.className = 'pb-pop-chips';
            items.forEach((it, i) => {
                const li = document.createElement('li'); li.style.setProperty('--i', i);
                const a = document.createElement('span'); a.textContent = it.short;
                const b = document.createElement('b'); b.textContent = '-' + it.pct + '%';
                li.append(a, b); ul.append(li);
            });
            box.append(ul);
        }
    }
    let lastSig = '';

    function render() {
        syncState();
        const planRows = plans.map(calc);
        const tRow = calc(tkBox);
        const rows = [...planRows, tRow];
        rows.forEach((r) => {
            const st = q(r.box, '[data-dv-st]');
            st.className = 'dv-st' + (r.status === 'live' ? ' is-live' : (r.status === 'soon' ? ' is-soon' : ''));
            st.textContent = { live: 'Diskon berjalan', soon: 'Terjadwal', ended: 'Sudah berakhir', none: 'Tanpa diskon' }[r.status];
        });

        // Daftar harga: yang dibayar pembeli sekarang (diskon hanya bila sedang berjalan).
        const ul = q(side, '[data-dv-prices]');
        ul.innerHTML = '';
        rows.forEach((r) => {
            const li = document.createElement('li');
            const left = document.createElement('span'); left.textContent = r.box.dataset.name;
            const right = document.createElement('span');
            const b = document.createElement('b'); b.textContent = rp(r.status === 'live' ? r.price - r.cut : r.price);
            right.append(b);
            if (r.status === 'live') {
                const s = document.createElement('s'); s.textContent = rp(r.price); right.append(s);
                const em = document.createElement('em'); em.textContent = ' Hemat ' + r.pct + '%'; right.append(em);
            } else {
                const em = document.createElement('em'); em.className = 'is-muted';
                em.textContent = { soon: ' diskon mulai ' + (r.start ? dayFmt(r.start) : ''), ended: ' diskon sudah berakhir, harga normal', none: ' harga normal' }[r.status] || '';
                right.append(em);
            }
            li.append(left, right); ul.append(li);
        });

        // Item yang bisa tampil = diskon berjalan atau terjadwal, lalu disaring pilihan admin.
        const inc = included();
        const avail = rows.filter((r) => r.status === 'live' || r.status === 'soon');
        const items = inc ? avail.filter((r) => inc.includes(r.key)) : avail;
        const manual = form.elements.promo_enabled.checked;
        const tone = form.querySelector('[name=promo_tone]:checked');
        const auto = items.length ? autoContent(items) : { mode: 'multi', eyebrow: 'Penawaran terbaik', headline: 'Diskon spesial', prefix: '', number: '50%', suffix: 'OFF', cta: 'Ambil diskon' };
        const pick = (k) => (manual && man(k)) || auto[k];
        const mEnd = manual && man('ends_at') ? new Date(man('ends_at')) : null;

        const stage = q(side, '[data-dv-stage]'), empty = q(side, '[data-dv-empty]'), state = q(side, '[data-dv-state]');
        const showing = items.length > 0 || (manual && !(mEnd && mEnd < new Date()));
        stage.hidden = !showing; empty.hidden = showing;
        if (!showing) {
            const ended = rows.some((r) => r.status === 'ended');
            empty.textContent = avail.length && inc
                ? 'Item yang dicentang untuk banner sedang tidak diskon, jadi banner dan popup tidak tampil. Centang item lain atau atur diskonnya.'
                : (ended
                    ? 'Diskon sudah berakhir. Banner dan popup otomatis tidak tampil, dan harga di pembayaran kembali normal.'
                    : 'Tanpa diskon. Tidak ada banner atau popup di situs, dan semua harga normal.');
            state.textContent = '';
        } else {
            const soon = items.length && items.every((r) => r.status === 'soon');
            state.textContent = manual ? 'Teks diubah sendiri: ini yang tampil di situs.'
                : (soon ? 'Terjadwal: baru tampil di situs mulai ' + dayFmt(items.map((r) => r.start).sort((a, b) => a - b)[0]) + '.'
                    : (auto.mode === 'single' ? 'Otomatis: banner khusus ' + items[0].name + '.' : 'Otomatis: banner umum untuk ' + items.length + ' item yang diskon.'));
        }

        const t = manual && tone ? tone.value : 'sunset';
        bar.dataset.tone = t; pop.dataset.tone = t;
        ['eyebrow', 'headline', 'cta', 'prefix', 'number', 'suffix'].forEach((k) => { put(bar, 'data-pv', k, pick(k)); put(pop, 'data-pp', k, pick(k)); });
        bar.dataset.hl = pick('headline').length > 22 ? 'long' : 'short';
        hide(bar, 'data-pv', 'prefix', !pick('prefix')); hide(bar, 'data-pv', 'suffix', !pick('suffix')); hide(bar, 'data-pv', 'off', !pick('number'));
        hide(pop, 'data-pp', 'prefix', !pick('prefix')); hide(pop, 'data-pp', 'suffix', !pick('suffix')); hide(pop, 'data-pp', 'off', !pick('number'));
        // Rincian popup hanya dibangun ulang bila isinya berubah (supaya animasinya tidak terulang tiap ketikan).
        const sig = JSON.stringify(items.map((r) => [r.key, r.pct, r.price, r.cut]));
        if (sig !== lastSig) { lastSig = sig; renderDetail(items); }
    }

    form.addEventListener('input', render);
    form.addEventListener('change', () => setTimeout(render, 0));
    form.addEventListener('click', () => setTimeout(render, 0)); // dropdown kustom: pastikan pilihan terbaca
    tabBtns.forEach((b) => b.addEventListener('click', () => {
        tabBtns.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        side.querySelectorAll('[data-pane]').forEach((p) => { p.hidden = p.dataset.pane !== b.dataset.tab; });
    }));
    render();
    setInterval(render, 30000); // status dan hitung mundur ikut berjalan tanpa perlu muat ulang
})();
</script>
@endsection
