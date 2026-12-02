{{-- Jumlah pengguna Gratis, Tiket simulasi, dan Premium --}}
@php
    $pTotal = $plan['free'] + $plan['ticket'] + $plan['premium'];
    $pct = fn (int $n) => $pTotal > 0 ? round($n / $pTotal * 100) : 0;
    $rows = [
        ['free', 'Gratis', 'belum punya paket', $plan['free']],
        ['ticket', 'Tiket', 'punya tiket simulasi aktif', $plan['ticket']],
        ['premium', 'Premium', 'langganan aktif', $plan['premium']],
    ];
@endphp
<div class="pn-card pc">
    <div class="pn-card-h"><h2>Gratis, Tiket &amp; Premium</h2><span class="tf-sub">{{ number_format($pTotal) }} pengguna</span></div>

    <div class="pc-tiles">
        @foreach ($rows as [$k, $label, $hint, $n])
            <div class="pc-tile">
                <span class="pc-lb"><i class="dot is-{{ $k }}"></i>{{ $label }}</span>
                <b>{{ number_format($n) }}</b>
                <small>orang &middot; {{ $pct($n) }}%</small>
            </div>
        @endforeach
    </div>

    @if ($pTotal > 0)
        <div class="pc-bar" role="img" aria-label="Komposisi pengguna: {{ $pct($plan['free']) }}% Gratis, {{ $pct($plan['ticket']) }}% Tiket, {{ $pct($plan['premium']) }}% Premium">
            @foreach ($rows as [$k, $label, $hint, $n])
                @if ($n > 0)<i class="is-{{ $k }}" style="flex-grow: {{ $n }}" title="{{ $label }}: {{ $n }}"></i>@endif
            @endforeach
        </div>
    @endif

    <p class="pc-hint"><b>Gratis</b> belum punya paket &middot; <b>Tiket</b> punya tiket simulasi aktif tetapi belum Premium &middot; <b>Premium</b> langganan aktif (yang punya keduanya dihitung Premium).</p>

    <div class="pc-tix">
        <div class="pc-tix-h"><b>Tiket aktif per simulasi</b><span>{{ number_format($plan['left']) }} jatah ujian tersisa</span></div>
        @forelse ($plan['by_type'] as $t)
            <div class="pc-tix-r"><span class="nm" title="{{ $t['name'] }}">{{ $t['name'] }}</span><span>{{ $t['users'] }} orang</span><span>{{ $t['left'] }} jatah</span></div>
        @empty
            <p class="tf-note">Belum ada tiket aktif.</p>
        @endforelse
    </div>
</div>
