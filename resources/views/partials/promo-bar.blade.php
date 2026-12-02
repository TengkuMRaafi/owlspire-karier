{{-- Banner promo: pita pendek melengkung yang menempel di bawah navbar (ikut saat di-scroll).
     Tidak bisa ditutup: tampil sampai waktu promo habis. Isi otomatis dari diskon paket Premium yang berjalan; admin bisa menimpa angka dan teksnya di Pengaturan > Fitur dan kuota > Banner promo.
     Pakai: @include('partials.promo-bar') (situs) atau @include('partials.promo-bar', ['inset' => true]) (di dalam panel akun). --}}
{{-- Mode pratinjau (Pengaturan admin): kirim ['promoPreview' => [...isi banner...]]. Isi diperbarui oleh skrip formulir, bukan hitung mundur asli. --}}
@php
    // Nama khusus 'promoPreview' (bukan 'preview'): partial mewarisi variabel view induk, dan halaman seperti /cv sudah punya $preview sendiri.
    $pv = $promoPreview ?? null;
    $pbUser = auth()->user();
    $pbHide = ! $pv && (request()->routeIs('billing.*', 'admin.*')
        || ($pbUser && app(\App\Services\Billing\EntitlementService::class)->isPremium($pbUser->id)));
    $pb = $pv ?: ($pbHide ? null : app(\App\Services\Billing\Promo::class)->banner());
@endphp
@if ($pb)
    @unless ($pv)
        {{-- Banner tidak tampil di halaman Harga (billing.*) dan tertahan selama intro landing page masih terbuka. --}}
        <style>html.intro-lock .pb-bar:not(.is-inset) { display: none; }</style>
    @endunless
    <div @class(['pb-bar', 'is-inset' => ! empty($inset)]) role="region" aria-label="{{ $pv ? 'Pratinjau banner promo' : 'Promo Premium' }}" data-tone="{{ $pb['tone'] }}" data-hl="{{ mb_strlen($pb['headline']) > 22 ? 'long' : 'short' }}" @unless ($pv) data-promo-bar data-promo-key="{{ $pb['key'] }}" @endunless>
        <div class="pb-bg" aria-hidden="true">
            <svg class="pb-wave pb-wave-l" viewBox="0 0 160 100" preserveAspectRatio="none">
                <defs><linearGradient id="pbgl" x1="0" y1="0" x2="1" y2="1"><stop offset="0" style="stop-color:var(--pb-a)"/><stop offset="1" style="stop-color:var(--pb-b)"/></linearGradient></defs>
                <path d="M0 100V36C28 26 58 50 80 72c14 14 36 24 80 28Z" fill="url(#pbgl)"/>
                <path class="pb-w2" d="M0 100V64c24-4 44 12 60 26 10 8 30 10 50 10Z" fill="#fff" fill-opacity=".2"/>
            </svg>
            <svg class="pb-wave pb-wave-r" viewBox="0 0 420 100" preserveAspectRatio="none">
                <defs><linearGradient id="pbgr" x1="0" y1="0" x2="1" y2="1"><stop offset="0" style="stop-color:var(--pb-a)"/><stop offset="1" style="stop-color:var(--pb-b)"/></linearGradient></defs>
                <path class="pb-w3" d="M96 0C66 22 122 46 84 70c-18 12-8 24 8 30h328V0Z" fill="#fff" fill-opacity=".14"/>
                <path d="M62 0C32 22 88 46 50 70c-18 12-8 24 8 30h362V0Z" fill="url(#pbgr)"/>
                <path class="pb-w2" d="M150 0c-22 20 14 42-6 64-10 12-2 28 10 36h266V0Z" fill="#fff" fill-opacity=".12"/>
            </svg>
            <i class="pb-shine"></i>
            <i class="pb-deco pb-d1"></i><i class="pb-deco pb-d3"></i>
            <svg class="pb-deco pb-d2" viewBox="0 0 10 10"><circle cx="5" cy="5" r="3.6" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
            <svg class="pb-deco pb-d4" viewBox="0 0 10 10"><path d="M5 1v8M1 5h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            <svg class="pb-deco pb-d5" viewBox="0 0 10 10"><path d="M5 1.2 9.2 9H.8Z" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
            <svg class="pb-deco pb-d6" viewBox="0 0 10 10"><path d="M5 1v8M1 5h8" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
            @foreach (range(1, 16) as $i)<i class="pb-cf" style="--x: {{ ($i * 29) % 97 }}%; --t: {{ 2.8 + ($i % 5) * .55 }}s; --dl: -{{ ($i * 0.83) % 4 }}s; --c: var(--cf{{ $i % 4 }}); --r: {{ ($i % 2 ? 1 : -1) * (360 + $i * 20) }}deg"></i>@endforeach
            @foreach (range(1, 6) as $i)<i class="pb-st" style="--x: {{ 6 + $i * 15 }}%; --y: {{ 10 + ($i * 23) % 55 }}%; --dl: {{ $i * .45 }}s"></i>@endforeach
        </div>
        <a href="{{ $pv ? '#' : $pb['url'] }}" class="pb-in" @if ($pv) tabindex="-1" onclick="return false" @endif>
            <span class="pb-main">
                <span class="pb-top">
                    <small class="pb-eyebrow" data-pv="eyebrow">{{ $pb['eyebrow'] }}</small>
                </span>
                <span class="pb-row">
                    <b class="pb-head" data-pv="headline">{{ $pb['headline'] }}</b>
                    <span class="pb-tag" data-pv="cta">{{ $pb['cta'] }}</span>
                </span>
            </span>
            @if ($pb['number'] !== '' || $pv)
                <span class="pb-off" data-pv="off" @if ($pb['number'] === '') hidden @endif>
                    @if ($pb['prefix'] !== '' || $pv)<small data-pv="prefix" @if ($pb['prefix'] === '') hidden @endif>{{ $pb['prefix'] }}</small>@endif
                    <strong @unless ($pv) data-pb-count @endunless data-pv="number">{{ $pb['number'] }}</strong>
                    @if ($pb['suffix'] !== '' || $pv)<small data-pv="suffix" @if ($pb['suffix'] === '') hidden @endif>{{ $pb['suffix'] }}</small>@endif
                </span>
            @endif
        </a>
    </div>

    @if (! $pv && empty($inset))
        {{-- Popup pembuka: tampil sekali per sesi (setelah intro landing selesai); saat ditutup, kartunya terbang ke pita di atas. --}}
        @php
            $pbRp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
            $pbItems = $pb['items'] ?? [];
        @endphp
        <div class="pb-pop" data-pb-pop data-tone="{{ $pb['tone'] }}" role="dialog" aria-modal="true" aria-label="Promo Premium" hidden>
            <i class="pb-flash" aria-hidden="true"></i>
            <div class="pb-pop-card" data-pb-card>
                <i class="pb-pop-rays" aria-hidden="true"></i><i class="pb-pop-beam pb-b1" aria-hidden="true"></i><i class="pb-pop-beam pb-b2" aria-hidden="true"></i>
                <i class="pb-ring" aria-hidden="true"></i><i class="pb-ring" aria-hidden="true" style="animation-delay: 1s"></i><i class="pb-ring" aria-hidden="true" style="animation-delay: 2s"></i>
                <i class="pb-pop-sweep" aria-hidden="true"></i>
                @foreach (range(1, 18) as $i)<i class="pb-cf" aria-hidden="true" style="--x: {{ ($i * 31) % 98 }}%; --t: {{ 3.4 + ($i % 5) * .7 }}s; --dl: -{{ ($i * 0.9) % 5 }}s; --c: var(--cf{{ $i % 4 }}); --r: {{ ($i % 2 ? 1 : -1) * (360 + $i * 25) }}deg"></i>@endforeach
                @foreach (range(1, 9) as $i)<i class="pb-st" aria-hidden="true" style="--x: {{ 4 + $i * 10 }}%; --y: {{ 5 + ($i * 29) % 85 }}%; --dl: {{ $i * .35 }}s"></i>@endforeach
                @foreach (range(1, 4) as $i)<i class="pb-orb" aria-hidden="true" style="--o: {{ $i }}; --d: {{ 5 + $i * 1.7 }}s"></i>@endforeach
                <button type="button" class="pb-pop-x" data-pb-close aria-label="Tutup promo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
                <div class="pb-pop-in" data-pb-tilt>
                    <span class="pb-pop-eye">{{ $pb['eyebrow'] }}</span>
                    <h2 class="pb-pop-head">{{ $pb['headline'] }}</h2>
                    @if ($pb['number'] !== '')
                        <div class="pb-pop-off">
                            <i class="pb-pop-burst" aria-hidden="true"></i>
                            @if ($pb['prefix'] !== '')<small>{{ $pb['prefix'] }}</small>@endif
                            <strong data-pb-cnt>{{ $pb['number'] }}</strong>
                            @if ($pb['suffix'] !== '')<small>{{ $pb['suffix'] }}</small>@endif
                        </div>
                    @endif
                    @if (count($pbItems) === 1)
                        {{-- Satu item: tampilkan harga coret dan harga barunya. --}}
                        <p class="pb-pop-price"><s>{{ $pbRp($pbItems[0]['price']) }}</s><b>{{ $pbRp($pbItems[0]['final']) }}</b></p>
                    @elseif (count($pbItems) > 1)
                        <ul class="pb-pop-chips" aria-label="Item yang sedang diskon">
                            @foreach ($pbItems as $i => $it)
                                <li style="--i: {{ $i }}"><span>{{ $it['short'] }}</span><b>-{{ $it['percent'] }}%</b></li>
                            @endforeach
                        </ul>
                    @endif
                    <a href="{{ $pb['url'] }}" class="pb-pop-cta">{{ $pb['cta'] }}</a>
                    <button type="button" class="pb-pop-later" data-pb-close>Nanti saja</button>
                </div>
            </div>
        </div>
    @endif

    @once
        @include('partials.promo-bar-assets')
    @endonce
@endif
