{{-- Kota/kabupaten pengunjung, diperkirakan dari alamat IP --}}
<div class="pn-card">
    <div class="pn-card-h"><h2>Kota / Kabupaten</h2><span class="tf-sub">{{ $traffic['days'] }} hari terakhir</span></div>
    @if ($traffic['cities'])
        <ol class="tf-rank">
            @foreach ($traffic['cities'] as $c)
                <li>
                    <span class="no">{{ $loop->iteration }}</span>
                    <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                    <span class="n">{{ number_format($c['visitors']) }}<small>{{ $c['pct'] }}%</small></span>
                    <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                </li>
            @endforeach
        </ol>
    @else
        <p class="tf-empty">Belum ada lokasi pengunjung yang terdeteksi.</p>
    @endif
    <p class="tf-note tf-card-note">
        Pengunjung unik, diperkirakan dari alamat IP (di jaringan seluler kadang menunjuk kota terdekat operator).
        @if ($traffic['city_unknown'] > 0) Lokasi belum terdeteksi: {{ number_format($traffic['city_unknown']) }} pengunjung. @endif
    </p>
</div>
