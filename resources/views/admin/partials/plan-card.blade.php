{{-- Komposisi pengguna: Gratis, Tiket simulasi, Premium --}}
@php
    $pTotal = $plan['free'] + $plan['ticket'] + $plan['premium'];
    $pct = fn (int $n) => $pTotal > 0 ? round($n / $pTotal * 100) : 0;
    $rows = [
        ['free', 'Gratis', 'belum punya paket', $plan['free']],
        ['ticket', 'Tiket', 'punya tiket simulasi aktif', $plan['ticket']],
        ['premium', 'Premium', 'langganan aktif', $plan['premium']],
    ];
@endphp
<div class="pn-card pl">
    <div class="pn-card-h"><h2>Gratis, Tiket &amp; Premium</h2><span class="tf-sub">{{ number_format($pTotal) }} pengguna</span></div>

    @if ($pTotal === 0)
        <p class="tf-empty">Belum ada pengguna.</p>
    @else
        <div class="pl-bar" role="img" aria-label="Komposisi pengguna: {{ $pct($plan['free']) }}% Gratis, {{ $pct($plan['ticket']) }}% Tiket, {{ $pct($plan['premium']) }}% Premium">
            @foreach ($rows as [$k, $label, $hint, $n])
                @if ($n > 0)<i class="is-{{ $k }}" style="flex-grow: {{ $n }}" title="{{ $label }}: {{ $n }}"></i>@endif
            @endforeach
        </div>

        <ul class="pl-list">
            @foreach ($rows as [$k, $label, $hint, $n])
                <li>
                    <span class="dot is-{{ $k }}"></span>
                    <span class="nm"><b>{{ $label }}</b><small>{{ $hint }}</small></span>
                    <span class="n">{{ number_format($n) }}<small>{{ $pct($n) }}%</small></span>
                </li>
            @endforeach
        </ul>

        <div class="pl-tix">
            <div class="pl-tix-h"><b>Tiket aktif per simulasi</b><span>{{ number_format($plan['left']) }} jatah ujian tersisa</span></div>
            @forelse ($plan['by_type'] as $t)
                <div class="pl-tix-r"><span class="nm" title="{{ $t['name'] }}">{{ $t['name'] }}</span><span>{{ $t['users'] }} orang</span><span>{{ $t['left'] }} jatah</span></div>
            @empty
                <p class="tf-note">Belum ada tiket aktif.</p>
            @endforelse
        </div>
    @endif
</div>
