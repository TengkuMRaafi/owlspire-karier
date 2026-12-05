@props(['variant' => 'dark'])
{{-- Saklar bahasa di navbar: Indonesia / English / Otomatis (mengikuti wilayah pengunjung). Gaya ditulis inline supaya langsung jalan tanpa build ulang. --}}
@php
    $en = \App\Support\UiLang::isEn();
    $manual = \App\Support\UiLang::manual();
    $opts = [
        ['id', 'Bahasa Indonesia', 'ID'],
        ['en', 'English', 'EN'],
        ['auto', $en ? 'Automatic (by region)' : 'Otomatis (sesuai wilayah)', null],
    ];
@endphp
<details @class(['ls', 'ls-light' => $variant === 'light']) data-lang-switch>
    <summary class="ls-btn" aria-label="{{ $en ? 'Language' : 'Bahasa' }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/></svg>
        <span>{{ $en ? 'EN' : 'ID' }}</span>
        <svg class="ls-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="ls-menu" role="menu">
        @foreach ($opts as [$code, $label, $short])
            @php $on = $code === 'auto' ? $manual === null : $manual === $code; @endphp
            <a href="{{ route('lang.set', $code) }}" role="menuitem" rel="nofollow" @class(['ls-it', 'is-on' => $on])>
                <span>{{ $label }}</span>
                @if ($on)<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>@endif
            </a>
        @endforeach
    </div>
</details>
@once
    <style>
        .ls { position: relative; }
        .ls > summary { list-style: none; cursor: pointer; }
        .ls > summary::-webkit-details-marker { display: none; }
        .ls-btn { display: inline-flex; align-items: center; gap: .35rem; padding: .4rem .6rem; border: 1px solid rgb(255 255 255 / .22); border-radius: .6rem; font-size: .78rem; font-weight: 800; letter-spacing: .02em; color: #fff; transition: background .15s, border-color .15s; }
        .ls-btn:hover, .ls[open] .ls-btn { background: rgb(255 255 255 / .1); border-color: rgb(255 255 255 / .4); }
        .ls-btn svg { width: 1rem; height: 1rem; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .ls-btn .ls-chev { width: .8rem; height: .8rem; transition: transform .2s; }
        .ls[open] .ls-chev { transform: rotate(180deg); }
        .ls-menu { position: absolute; right: 0; top: calc(100% + .5rem); z-index: 60; min-width: 13.5rem; padding: .35rem; border: 1px solid var(--color-graphite-200, #e2e6ec); border-radius: .9rem; background: #fff; box-shadow: 0 18px 34px -18px rgb(27 38 56 / .55); }
        .ls-it { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .6rem .75rem; border-radius: .6rem; font-size: .86rem; font-weight: 700; color: var(--color-graphite-700, #33415a); }
        .ls-it:hover { background: var(--color-surface, #f3f5f8); }
        .ls-it.is-on { color: var(--color-accent-700, #2f58b3); background: var(--color-accent-50, #eef4fd); }
        .nav-cta { white-space: nowrap; flex-shrink: 0; }
        .nav-burger { flex-shrink: 0; }
        @media (max-width: 480px) {
            .ls-btn { padding: .4rem .5rem; gap: .25rem; }
            .ls-btn .ls-chev { display: none; }
            .nav-cta { padding: .5rem .8rem; font-size: .82rem; }
        }
        .ls-light .ls-btn { color: var(--color-graphite-700, #33415a); border-color: var(--color-graphite-200, #e2e6ec); }
        .ls-light .ls-btn:hover, .ls-light[open] .ls-btn { background: var(--color-surface, #f3f5f8); border-color: var(--color-graphite-300, #c5cfde); }
        .ls-it svg { width: 1rem; height: 1rem; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
    </style>
    <script>
        (function () {
            document.addEventListener('click', function (e) {
                document.querySelectorAll('[data-lang-switch][open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') document.querySelectorAll('[data-lang-switch][open]').forEach(function (d) { d.open = false; });
            });
        })();
    </script>
@endonce
