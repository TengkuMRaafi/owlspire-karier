{{-- Klik terbanyak per profesi: jumlah kunjungan ke halaman detail karier dalam rentang yang dipilih di kartu Traffic --}}
<div class="pn-card">
    <div class="pn-card-h"><h2>Klik terbanyak per profesi</h2><span class="tf-sub">{{ $traffic['days'] }} hari terakhir</span></div>
    @if ($traffic['careers'])
        <ol class="tf-rank">
            @foreach ($traffic['careers'] as $c)
                <li>
                    <span class="no">{{ $loop->iteration }}</span>
                    <a href="{{ route('careers.show', $c['slug']) }}" class="nm" target="_blank" rel="noopener" title="{{ $c['name'] }}">{{ $c['name'] }}</a>
                    <span class="n">{{ number_format($c['clicks']) }}<small>{{ $c['visitors'] }} orang</small></span>
                    <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                </li>
            @endforeach
        </ol>
    @else
        <p class="tf-empty">Belum ada yang membuka halaman karier pada rentang ini.</p>
    @endif
</div>
