@extends('layouts.admin')

@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')
@section('subheading', 'Gateway, harga, diskon, dan banner promo Premium.')
@section('actions')
    <a href="{{ route('admin.discounts') }}" class="btn-outline"><x-icon name="ticket" class="size-4" /> Atur diskon dengan pratinjau</a>
@endsection

@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $site = app(\App\Services\Settings\SiteSettings::class);
    $periods = ['month' => 'per bulan', 'quarter' => 'per 3 bulan', 'half' => 'per 6 bulan', 'year' => 'per tahun'];
    $midtrans = config('platform.payment.driver') === 'midtrans';
    // Tiap baris: [label, nilai, nada badge (ok/warn/off/null), ikon]
    $payRows = [
        ['Gateway pembayaran', $midtrans ? 'Midtrans ('.(config('platform.payment.midtrans.is_production') ? 'produksi' : 'sandbox').')' : 'Uji coba (fake)', $midtrans ? 'ok' : 'warn', 'card'],
        ['Kunci server Midtrans', $filled(config('platform.payment.midtrans.server_key')) ? 'Terisi' : 'Belum diisi', $filled(config('platform.payment.midtrans.server_key')) ? 'ok' : 'warn', 'lock'],
        ['Harga tiket ujian penuh', $rp(config('platform.exam.pass_price')), null, 'ticket'],
        ['Masa berlaku tiket', config('platform.exam.pass_valid_days') ? config('platform.exam.pass_valid_days').' hari' : 'Tidak kedaluwarsa', null, 'clock'],
        ['Pesanan kedaluwarsa setelah', config('platform.exam.order_expires_hours').' jam', null, 'history'],
    ];
    $toneClass = ['ok' => 'is-success has-dot', 'warn' => 'is-warning has-dot', 'off' => 'has-dot'];
@endphp

@section('content')
    <div class="pn-stack">
        {{-- ===== Pembayaran ===== --}}
        <section id="pembayaran" class="pn-card ac-set-sec" aria-labelledby="h-pembayaran">
            <header class="ac-set-h">
                <span class="ac-set-ic" aria-hidden="true"><x-icon name="card" /></span>
                <div><h2 id="h-pembayaran">Pembayaran</h2><p>Gateway, harga, dan paket Premium. Nilai dibaca dari konfigurasi.</p></div>
            </header>

            <div class="ad-st-tiles">
                @foreach ($payRows as [$k, $v, $t, $ic])
                    @include('admin.partials.setting-tile', ['label' => $k, 'value' => $v, 'tone' => $t, 'icon' => $ic, 'tones' => $toneClass])
                @endforeach
            </div>

            <div class="ac-set-form">
                <h3 class="ac-set-sub"><x-icon name="crown" /> Paket Premium</h3>
                <div class="ad-st-plans">
                    @forelse ($plans as $p)
                        <div class="ad-st-plan {{ $p->is_active ? '' : 'is-off' }}">
                            <span class="ad-st-plan-n">{{ $p->name }}</span>
                            @if ($p->isDiscounted())
                                <b>{{ $rp($p->finalPrice()) }} <s class="ad-st-plan-old">{{ $rp($p->price) }}</s></b>
                            @else
                                <b>{{ $rp($p->price) }}</b>
                            @endif
                            <small>{{ $periods[$p->interval] ?? $p->interval }}</small>
                            @if ($p->follow_quarter)<span class="ui-badge is-accent">Ikut harga 3 bulan</span>@endif
                            @if ($p->isDiscounted())<span class="ui-badge is-success">Diskon {{ $p->discountPercent() }}%</span>@elseif ($p->isDiscountScheduled())<span class="ui-badge is-warning">Diskon terjadwal</span>@endif
                            @unless ($p->is_active)<span class="ui-badge">nonaktif</span>@endunless
                        </div>
                    @empty
                        <div class="ui-empty is-sm" style="grid-column:1/-1">Belum ada paket. Jalankan PlanSeeder.</div>
                    @endforelse
                </div>
                <form method="POST" action="{{ route('admin.plans.prices') }}" class="ad-st-prices">
                    @csrf @method('PUT')
                    <h3 class="ac-set-sub">Atur harga dan diskon</h3>
                    <p class="ad-hint">Pilih jenis diskon di bawah tiap paket untuk mengaktifkannya. Selama rentang waktunya, harga coret dan harga baru muncul di halaman Harga, dan banner promo otomatis tampil di situs.</p>
                    @php $fmtAt = fn ($d) => $d?->copy()->timezone(config('platform.promo.timezone', 'Asia/Jakarta'))->format('Y-m-d\TH:i'); @endphp
                    @foreach ($plans as $p)
                        @php $k = "plans.{$p->id}."; @endphp
                        <div class="ad-st-pg" data-disc-form>
                            <div class="ad-st-price">
                                <label for="price-{{ $p->id }}">{{ $p->name }} <small>({{ $periods[$p->interval] ?? $p->interval }})</small></label>
                                @php $canFollow = $p->code !== \App\Models\Plan::QUARTER_CODE && in_array($p->interval, ['half', 'year'], true); $isFollow = $canFollow && (bool) (old('plans') ? old("plans.{$p->id}.follow_quarter") : $p->follow_quarter); @endphp
                                <span class="ad-st-price-f">Rp <input id="price-{{ $p->id }}" type="number" min="0" name="plans[{{ $p->id }}][price]" value="{{ old("plans.{$p->id}.price", $p->price) }}" class="ui-input" required data-disc-price @readonly($isFollow)></span>
                                <label class="au-remember"><input type="checkbox" name="plans[{{ $p->id }}][is_active]" value="1" @checked(old('plans') ? old("plans.{$p->id}.is_active") : $p->is_active)> Aktif</label>
                                @if ($canFollow)
                                    <label class="au-remember"><input type="checkbox" name="plans[{{ $p->id }}][follow_quarter]" value="1" @checked($isFollow) onchange="var f=this.closest('[data-disc-form]');f.querySelector('[data-disc-price]').readOnly=this.checked;f.querySelector('.ad-st-disc').style.opacity=this.checked?.5:1;f.querySelector('.ad-st-disc').style.pointerEvents=this.checked?'none':''"> Ikuti harga 3 bulan <small>(otomatis {{ intdiv($p->interval === 'year' ? 12 : 6, 3) }}x harga dan diskon paket 3 bulan)</small></label>
                                @endif
                            </div>
                            <div class="ad-st-disc" @if ($isFollow) style="opacity:.5;pointer-events:none" @endif>
                                <p class="ad-st-disc-h"><x-icon name="ticket" /> Diskon
                                    @if ($p->isDiscounted())<span class="ui-badge is-success">Sedang berjalan</span>
                                    @elseif ($p->isDiscountScheduled())<span class="ui-badge is-warning">Terjadwal</span>
                                    @elseif ($p->discount_type)<span class="ui-badge">Sudah berakhir</span>@endif
                                </p>
                                <div class="ad-st-disc-g">
                                    <div class="ui-field">
                                        <label for="dt-{{ $p->id }}">Jenis</label>
                                        <x-dropdown :name="'plans['.$p->id.'][discount_type]'" :id="'dt-'.$p->id" block all="Tanpa diskon" aria="Jenis diskon" :options="['percent' => 'Persen (%)', 'amount' => 'Potongan rupiah (Rp)']" :value="old($k.'discount_type', $p->discount_type)" />
                                        @error($k.'discount_type')<small class="text-red-700">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="ui-field">
                                        <label for="dv-{{ $p->id }}">Besar diskon</label>
                                        <input id="dv-{{ $p->id }}" type="number" min="1" inputmode="numeric" name="plans[{{ $p->id }}][discount_value]" value="{{ old($k.'discount_value', $p->discount_value) }}" class="ui-input" placeholder="mis. 30" data-disc-value>
                                        @error($k.'discount_value')<small class="text-red-700">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="ui-field">
                                        <label for="dl-{{ $p->id }}">Nama promo</label>
                                        <input id="dl-{{ $p->id }}" maxlength="60" name="plans[{{ $p->id }}][discount_label]" value="{{ old($k.'discount_label', $p->discount_label) }}" class="ui-input" placeholder="mis. Promo Akhir Tahun">
                                    </div>
                                    <div class="ui-field">
                                        <label for="ds-{{ $p->id }}">Mulai</label>
                                        <input id="ds-{{ $p->id }}" type="datetime-local" name="plans[{{ $p->id }}][discount_starts_at]" value="{{ old($k.'discount_starts_at', $fmtAt($p->discount_starts_at)) }}" class="ui-input">
                                        @error($k.'discount_starts_at')<small class="text-red-700">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="ui-field">
                                        <label for="de-{{ $p->id }}">Berakhir</label>
                                        <input id="de-{{ $p->id }}" type="datetime-local" name="plans[{{ $p->id }}][discount_ends_at]" value="{{ old($k.'discount_ends_at', $fmtAt($p->discount_ends_at)) }}" class="ui-input">
                                        @error($k.'discount_ends_at')<small class="text-red-700">{{ $message }}</small>@enderror
                                    </div>
                                </div>
                                <div class="ad-disc-sum" data-disc-preview aria-live="polite" hidden>
                                    <span>Harga normal <s data-disc-from></s></span>
                                    <b data-disc-to></b>
                                    <em data-disc-save></em>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    <h3 class="ac-set-sub">Banner promo</h3>
                        <p class="ad-hint">Banner otomatis mengikuti diskon di atas: begitu kamu menyimpan dan diskonnya berjalan, banner langsung tampil di situs dengan angka yang sama. Centang kotak di bawah hanya bila ingin mengubah teks, warna, atau tautannya sendiri.</p>
                        <input type="hidden" name="promo_present" value="1">
                    @php
                        $pbn = $site->promoBanner();
                        $autoP = app(\App\Services\Billing\Promo::class)->current();
                        $pbOn = (bool) (session()->hasOldInput() ? old('promo_enabled') : $pbn['enabled']);
                        $pbTone = old('promo_tone', $pbn['tone']);
                        $pbFb = [
                            'eyebrow' => 'Penawaran terbaik', 'headline' => $autoP['label'] ?? 'Diskon spesial',
                            'prefix' => ($autoP['multiple'] ?? false) ? 'Hingga' : '', 'number' => $autoP ? $autoP['percent'].'%' : '50%',
                            'suffix' => 'OFF', 'cta' => 'Ambil diskon',
                        ];
                        $pbVal = fn (string $k) => (string) old('promo_'.$k, $pbn[$k]);
                        $pbShow = fn (string $k) => ($pbOn && $pbVal($k) !== '') ? $pbVal($k) : $pbFb[$k];
                        // warna: [nama, dasar, warna 1, warna 2] (sama dengan warna banner di situs)
                        $pbTones = [
                            'sunset' => ['Sunset', '#1b1038', '#ff9f1c', '#ff3d77'],
                            'violet' => ['Violet', '#0d1236', '#8b5cf6', '#ec4899'],
                            'emerald' => ['Emerald', '#04231f', '#14b8a6', '#84cc16'],
                            'ocean' => ['Ocean', '#06182f', '#38bdf8', '#6366f1'],
                            'gold' => ['Gold', '#1c1206', '#fbbf24', '#f97316'],
                            'crimson' => ['Crimson', '#2b0711', '#f87171', '#be123c'],
                        ];
                    @endphp
                    <div class="pv @unless ($pbOn) is-auto @endunless" data-pvroot
                         data-fb-eyebrow="{{ $pbFb['eyebrow'] }}" data-fb-headline="{{ $pbFb['headline'] }}" data-fb-prefix="{{ $pbFb['prefix'] }}"
                         data-fb-number="{{ $pbFb['number'] }}" data-fb-suffix="{{ $pbFb['suffix'] }}" data-fb-cta="{{ $pbFb['cta'] }}" data-has-auto="{{ $autoP ? 1 : 0 }}">
                        <div class="pv-top">
                            <label class="au-remember"><input type="checkbox" name="promo_enabled" value="1" @checked($pbOn)> Ubah isi banner sendiri (opsional)</label>
                            <span class="pv-state" data-pv-state></span>
                        </div>

                        <div class="pv-stage">
                            @include('partials.promo-bar', ['inset' => true, 'promoPreview' => [
                                'tone' => $pbOn ? $pbTone : 'sunset', 'key' => 'preview', 'url' => '#',
                                'eyebrow' => $pbShow('eyebrow'), 'headline' => $pbShow('headline'), 'prefix' => $pbShow('prefix'),
                                'number' => $pbShow('number'), 'suffix' => $pbShow('suffix'), 'cta' => $pbShow('cta'), 'ends_at' => null,
                            ]])
                            <p class="pv-cap">Pratinjau langsung, ikut berubah saat kamu mengetik. Di layar HP banner lebih ringkas.</p>
                        </div>

                        <div class="pv-fields">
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

                            <div>
                                <p class="pv-grp">Teks</p>
                                <div class="pv-grid">
                                    <div class="ui-field is-wide"><label for="promo_headline">Teks utama</label><input id="promo_headline" name="promo_headline" maxlength="40" value="{{ old('promo_headline', $pbn['headline']) }}" class="ui-input" placeholder="{{ $pbFb['headline'] }}"></div>
                                    <div class="ui-field"><label for="promo_cta">Label tombol</label><input id="promo_cta" name="promo_cta" maxlength="24" value="{{ old('promo_cta', $pbn['cta']) }}" class="ui-input" placeholder="{{ $pbFb['cta'] }}"></div>
                                    <div class="ui-field is-full"><label for="promo_eyebrow">Teks kecil di atas judul</label><input id="promo_eyebrow" name="promo_eyebrow" maxlength="30" value="{{ old('promo_eyebrow', $pbn['eyebrow']) }}" class="ui-input" placeholder="{{ $pbFb['eyebrow'] }}"></div>
                                </div>
                            </div>

                            <div>
                                <p class="pv-grp">Angka besar</p>
                                <div class="pv-grid">
                                    <div class="ui-field"><label for="promo_prefix">Awalan</label><input id="promo_prefix" name="promo_prefix" maxlength="12" value="{{ old('promo_prefix', $pbn['prefix']) }}" class="ui-input" placeholder="Hingga"></div>
                                    <div class="ui-field"><label for="promo_number">Angka</label><input id="promo_number" name="promo_number" maxlength="12" value="{{ old('promo_number', $pbn['number']) }}" class="ui-input" placeholder="75%"></div>
                                    <div class="ui-field"><label for="promo_suffix">Akhiran</label><input id="promo_suffix" name="promo_suffix" maxlength="12" value="{{ old('promo_suffix', $pbn['suffix']) }}" class="ui-input" placeholder="OFF"></div>
                                </div>
                            </div>

                            <div>
                                <p class="pv-grp">Tujuan dan waktu</p>
                                <div class="pv-grid">
                                    <div class="ui-field is-wide"><label for="promo_url">Tautan saat diklik</label><input id="promo_url" type="url" name="promo_url" value="{{ old('promo_url', $pbn['url']) }}" class="ui-input" placeholder="kosong = halaman Harga"></div>
                                    <div class="ui-field"><label for="promo_ends_at">Berakhir pada</label><input id="promo_ends_at" type="datetime-local" name="promo_ends_at" value="{{ old('promo_ends_at', $pbn['ends_at'] ? \Illuminate\Support\Carbon::parse($pbn['ends_at'])->timezone(config('platform.promo.timezone', 'Asia/Jakarta'))->format('Y-m-d\TH:i') : '') }}" class="ui-input"></div>
                                </div>
                            </div>

                            <p class="pv-note">Kolom yang dikosongkan memakai isi otomatis dari diskon paket. Tanpa waktu berakhir, banner tampil sampai kotak "Ubah isi banner sendiri" dimatikan. Pengunjung tidak bisa menutupnya.</p>
                        </div>
                    </div>
                    <script>(function () {
                        var root = document.querySelector('[data-pvroot]'); if (!root) return;
                        var q = function (s) { return root.querySelector(s); };
                        var bar = q('.pb-bar'), on = q('[name=promo_enabled]'), state = q('[data-pv-state]'), fb = root.dataset;
                        var form = root.closest('form');
                        // Angka otomatis dihitung dari isian diskon semua paket di form ini (paket yang ikut harga 3 bulan dilewati, nilainya sama dengan paket 3 bulan).
                        function syncAuto() {
                            var best = null, pcts = {}, now = Date.now();
                            form.querySelectorAll('[data-disc-form]').forEach(function (f) {
                                var fol = f.querySelector('[name$="[follow_quarter]"]');
                                if (fol && fol.checked) return;
                                var t = f.querySelector('[name$="[discount_type]"]'), v = Number((f.querySelector('[data-disc-value]') || {}).value) || 0,
                                    p = Number((f.querySelector('[data-disc-price]') || {}).value) || 0;
                                var st = f.querySelector('[name$="[discount_starts_at]"]'), en = f.querySelector('[name$="[discount_ends_at]"]');
                                if (!t || !t.value || v <= 0 || p <= 0) return;
                                if (st && st.value && new Date(st.value).getTime() > now) return;
                                if (en && en.value && new Date(en.value).getTime() < now) return;
                                var cut = t.value === 'percent' ? Math.floor(p * Math.min(v, 100) / 100) : v;
                                cut = Math.max(0, Math.min(cut, p - 1000));
                                var pct = Math.floor(cut / p * 100);
                                if (pct <= 0) return;
                                pcts[pct] = 1;
                                if (!best || pct > best.pct) { var lb = f.querySelector('[name$="[discount_label]"]'); best = { pct: pct, label: lb ? lb.value.trim() : '' }; }
                            });
                            fb.hasAuto = best ? '1' : '0';
                            fb.fbNumber = best ? best.pct + '%' : '50%';
                            fb.fbHeadline = best ? (best.label || 'Diskon Premium') : 'Diskon spesial';
                            fb.fbPrefix = best && Object.keys(pcts).length > 1 ? 'Hingga' : '';
                        }
                        var val = function (n) { var e = q('[name=promo_' + n + ']'); return e ? e.value.trim() : ''; };
                        var pick = function (n) { return (on.checked && val(n)) || fb['fb' + n.charAt(0).toUpperCase() + n.slice(1)] || ''; };
                        var put = function (k, t) { var e = q('[data-pv=' + k + ']'); if (e) e.textContent = t; };
                        var hide = function (k, h) { var e = q('[data-pv=' + k + ']'); if (e) e.hidden = h; };
                        function left() {
                            var v = on.checked ? val('ends_at') : '', ms = v ? new Date(v).getTime() - Date.now() : 0;
                            if (!(ms > 0)) { hide('left', true); return; }
                            var m = Math.floor(ms / 60000), d = Math.floor(m / 1440), h = Math.floor(m % 1440 / 60);
                            put('left-t', d > 0 ? d + ' hari ' + h + ' jam' : (h > 0 ? h + ' jam ' + (m % 60) + ' menit' : (m % 60) + ' menit'));
                            hide('left', false);
                        }
                        function render() {
                            syncAuto();
                            var manual = on.checked, tone = q('[name=promo_tone]:checked');
                            root.classList.toggle('is-auto', !manual);
                            bar.dataset.tone = manual && tone ? tone.value : 'sunset';
                            ['eyebrow', 'headline', 'cta', 'prefix', 'number', 'suffix'].forEach(function (k) { put(k, pick(k)); });
                            hide('prefix', !pick('prefix')); hide('suffix', !pick('suffix')); hide('off', !pick('number'));
                            left();
                            state.classList.toggle('is-manual', manual);
                            state.textContent = manual ? 'Diubah sendiri: ini yang tampil di situs'
                                : (fb.hasAuto === '1' ? 'Otomatis dari diskon yang kamu atur di atas' : 'Otomatis: belum ada diskon berjalan, banner belum tampil');
                        }
                        ['input', 'change'].forEach(function (ev) { form.addEventListener(ev, render); }); render();
                    })();</script>
                    <div class="ac-set-foot">
                        <button class="btn-primary" type="submit">Simpan harga dan diskon</button>
                        <a href="{{ route('admin.plans.benefits') }}" class="btn-outline">Ubah keuntungan Premium</a>
                    </div>
                </form>
                <p class="ad-hint">Harga tiket ujian ada di Pengaturan > Fitur dan kuota. Gateway pembayaran dan kuncinya tetap lewat <code>.env</code>.</p>
            </div>
        </section>    </div>
@endsection
