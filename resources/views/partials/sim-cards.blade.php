{{-- Pilih simulasi: 3 seleksi resmi + 1 jalur karier. Dipakai di landing dan menu Simulasi. Butuh $types, $careerPick, $careerTotal. --}}
@if ($types->isNotEmpty() || $careerPick->isNotEmpty())
    {{-- Lambang dipakai ulang lewat <use> --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="sc-l-cpns" viewBox="0 0 32 32"><path d="M16 3 3 9v2h26V9zM6 13v10M12 13v10M20 13v10M26 13v10M3 26h26" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><path d="m16 5.6.9 1.9 2.1.3-1.5 1.5.4 2.1-1.9-1-1.9 1 .4-2.1L13 7.8l2.1-.3z" fill="currentColor"/></symbol>
            <symbol id="sc-l-bumn" viewBox="0 0 32 32"><path d="M5 28V12l8-4v20M13 28V4l14 6v18M3 28h26M17 12h6M17 17h6M17 22h6M8 15v2M8 20v2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
            <symbol id="sc-l-polri" viewBox="0 0 32 32"><path d="M16 3 5 7v8c0 7 4.6 11.6 11 14 6.4-2.4 11-7 11-14V7z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><path d="m16 9.5 1.9 4 4.4.5-3.2 3 .9 4.3-4-2.2-4 2.2.9-4.3-3.2-3 4.4-.5z" fill="currentColor"/></symbol>
            <symbol id="sc-l-tni" viewBox="0 0 32 32"><path d="m16 4 2.5 5.2 5.7.8-4.1 4 1 5.7L16 17l-5.1 2.7 1-5.7-4.1-4 5.7-.8z" fill="currentColor"/><path d="M2 20c4 0 7 1.4 9 4M30 20c-4 0-7 1.4-9 4M9 28h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
            <symbol id="sc-l-compass" viewBox="0 0 32 32"><circle cx="16" cy="16" r="12" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="m21.5 10.5-3.3 7.7-7.7 3.3 3.3-7.7z" fill="currentColor"/></symbol>
        </defs>
    </svg>

    @php $scEn = \App\Support\UiLang::isEn(); @endphp
    <div id="seleksi" class="sx-head">
        @if ($scEn)
            <p class="eyebrow">Career simulation</p>
            <h2 class="font-display">Practice for the career you want</h2>
            <p>Pick a role and get timed questions for it, graded on the server like a real assessment. Indonesia-specific civil service exams are listed below.</p>
        @else
            <p class="eyebrow">Pilih simulasi</p>
            <h2 class="font-display">Mau latihan yang mana?</h2>
            <p>Tiap simulasi dikerjakan dengan timer dan penilaian di server, seperti ujian sebenarnya.</p>
        @endif
    </div>

    @php
        $scFacts = [
            'soal' => '<path d="M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2"/>',
            'menit' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M9 2h6"/>',
            'server' => '<path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        ];
    @endphp

    @php ob_start(); @endphp
        {{-- Kartu keempat: Simulasi Jalur Karier. Peran dipilih bebas; keahlian hanya menyarankan urutan. --}}
        <article class="sc-card sc-card-career" style="--i: {{ $scEn ? 0 : $types->count() }}" data-reveal>
            <span class="sc-ic" aria-hidden="true"><svg viewBox="0 0 32 32"><use href="#sc-l-compass"/></svg></span>
            <h3 class="font-display">{{ $scEn ? 'Career Path Simulation' : 'Simulasi Jalur Karier' }}</h3>
            <p class="sc-desc">{{ $scEn ? 'Choose the role you are aiming for from the career list. The simulation questions follow that role.' : 'Pilih peran yang kamu tuju dari daftar karier. Soal simulasinya mengikuti peran itu.' }}</p>
            <ul class="sc-facts">
                <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $scFacts['soal'] !!}</svg>{{ $careerTotal }} {{ $scEn ? 'career roles to choose' : 'pilihan peran' }}</li>
                <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $scFacts['menit'] !!}</svg>{{ $scEn ? 'Questions matched to the role' : 'Soal sesuai peran' }}</li>
                <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $scFacts['server'] !!}</svg>{{ $scEn ? 'Graded on the server' : 'Dinilai di server' }}</li>
            </ul>
            <a href="{{ route('exam.index') }}#karier" class="btn-primary sc-btn">{{ $scEn ? 'Choose a role' : 'Pilih peran' }}</a>
        </article>
    @php $scCareerCard = ob_get_clean(); @endphp

    <div @class(['sc-grid', 'is-intl' => $scEn])>
        @if ($scEn)
            {!! $scCareerCard !!}
            <p class="sc-intl-note">Indonesia-only exams <span>(civil service, state-owned enterprises, police &amp; military)</span></p>
        @endif
        @foreach ($types as $i => $type)
            @php
                $key = strtolower($type->code.' '.$type->name);
                $icon = str_contains($key, 'cpns') ? 'cpns' : (str_contains($key, 'bumn') ? 'bumn' : (str_contains($key, 'polri') ? 'polri' : (str_contains($key, 'tni') ? 'tni' : 'cpns')));
                $trialQ = (int) $type->segments->sum(fn ($s) => min($s->question_count_trial, $s->questions_count));
            @endphp
            <article @class(['sc-card', 'sc-local' => $scEn]) style="--i: {{ $scEn ? $i + 1 : $i }}" data-reveal>
                @if ($scEn)<span class="sc-only">Indonesia only</span>@endif
                <span class="sc-ic" aria-hidden="true"><svg viewBox="0 0 32 32"><use href="#sc-l-{{ $icon }}"/></svg></span>
                <h3 class="font-display">{{ $type->name }}</h3>
                <p class="sc-desc">{{ $type->description }}</p>
                <ul class="sc-facts">
                    <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $scFacts['soal'] !!}</svg>{{ $trialQ }} {{ $scEn ? 'questions' : 'soal' }}</li>
                    <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $scFacts['menit'] !!}</svg>{{ (int) ($type->trial_duration_seconds / 60) }} {{ $scEn ? 'minutes' : 'menit' }}</li>
                    <li><svg viewBox="0 0 24 24" aria-hidden="true">{!! $scFacts['server'] !!}</svg>{{ $scEn ? 'Graded on the server' : 'Dinilai di server' }}</li>
                </ul>
                @if ($trialQ > 0)
                    <a href="{{ route('exam.show', $type) }}" @class(['sc-btn', 'btn-primary' => ! $scEn, 'btn-outline' => $scEn])>{{ $scEn ? 'Try simulation' : 'Coba simulasi' }}</a>
                @else
                    <span class="btn-outline sc-btn is-off" aria-disabled="true">{{ $scEn ? 'Questions coming soon' : 'Soal sedang disiapkan' }}</span>
                @endif
            </article>
        @endforeach

        @unless ($scEn)
            {!! $scCareerCard !!}
        @endunless
    </div>

    @if ($scEn)
        <style>
            /* Pengunjung luar Indonesia: Jalur Karier jadi sorotan utama; seleksi khusus Indonesia dikecilkan. */
            .sc-grid.is-intl { margin-top: 1.8rem; }
            .sc-grid.is-intl .sc-card-career { box-shadow: 0 24px 40px -26px rgb(27 38 56 / .7); }
            .sc-intl-note { display: none; margin: .4rem 0 -.2rem; font-size: .8rem; font-weight: 800; letter-spacing: .02em; color: var(--color-graphite-600, #4a5a73); }
            .sc-intl-note span { font-weight: 600; color: var(--color-graphite-500, #667794); }
            .sc-local { position: relative; padding: 1.05rem 1rem 1rem; opacity: .86; }
            .sc-local .sc-ic { width: 2.4rem; height: 2.4rem; }
            .sc-local .sc-ic svg { width: 1.4rem; height: 1.4rem; }
            .sc-local h3 { margin-top: .7rem; font-size: 1.05rem; }
            .sc-local .sc-desc { -webkit-line-clamp: 2 !important; font-size: .8rem; }
            .sc-local .sc-facts { margin: .8rem 0 1rem; padding-top: .8rem; font-size: .78rem; }
            .sc-local .sc-btn { padding: .6rem .9rem; font-size: .85rem; }
            .sc-only { position: absolute; top: .8rem; right: .8rem; padding: .15rem .55rem; border-radius: 99px; background: var(--color-surface, #f3f5f8); font-size: .66rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; color: var(--color-graphite-500, #667794); }
            @media (min-width: 640px) {
                .sc-grid.is-intl { grid-template-columns: repeat(3, minmax(0, 1fr)); }
                .sc-grid.is-intl .sc-card-career, .sc-grid.is-intl .sc-intl-note { grid-column: 1 / -1; }
                .sc-grid.is-intl .sc-intl-note { display: block; }
            }
            @media (min-width: 1100px) {
                .sc-grid.is-intl { grid-template-columns: repeat(3, minmax(0, 1fr)); }
                .sc-grid.is-intl .sc-card-career { display: grid; grid-template-columns: auto 1fr minmax(15rem, 18rem); grid-template-areas: "ic h3 facts" "ic desc facts" "ic btn facts"; align-items: center; column-gap: 1.8rem; padding: 1.8rem 2rem; }
                .sc-grid.is-intl .sc-card-career .sc-ic { grid-area: ic; width: 4.2rem; height: 4.2rem; }
                .sc-grid.is-intl .sc-card-career .sc-ic svg { width: 2.4rem; height: 2.4rem; }
                .sc-grid.is-intl .sc-card-career h3 { grid-area: h3; margin-top: 0; font-size: 1.75rem; }
                .sc-grid.is-intl .sc-card-career .sc-desc { grid-area: desc; max-width: 34rem; font-size: .98rem; }
                .sc-grid.is-intl .sc-card-career .sc-facts { grid-area: facts; margin: 0; padding: 0 0 0 1.8rem; border-top: 0; border-left: 1px dashed rgb(255 255 255 / .25); }
                .sc-grid.is-intl .sc-card-career .sc-btn { grid-area: btn; width: auto; justify-self: start; margin-top: .9rem; padding: .9rem 2rem; }
            }
            @media (max-width: 639px) { .sc-local { opacity: 1; } }
        </style>
    @endif
@endif

