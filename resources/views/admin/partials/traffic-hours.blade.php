{{-- Traffic per hari dan jam: peta panas (baris = hari, kolom = jam) --}}
@php
    $lvl = fn (int $v) => $v <= 0 ? 0 : min(4, max(1, (int) ceil($v / max(1, $traffic['max_cell']) * 4)));
    $maxDay = max(1, collect($traffic['rows'])->max('total'));
    $hh = fn (int $h) => sprintf('%02d.00-%02d.59', $h, $h);
@endphp
<div class="pn-card">
    <div class="pn-card-h">
        <h2>Traffic per hari &amp; jam</h2>
        <nav class="tf-range" aria-label="Rentang hari">
            @foreach (\App\Services\Traffic\TrafficReport::RANGES as $r)
                <a href="{{ route('admin.dashboard', ['traffic' => $r]) }}" @class(['is-on' => $traffic['days'] === $r]) @if ($traffic['days'] === $r) aria-current="true" @endif>{{ $r }} hari</a>
            @endforeach
        </nav>
    </div>
    <p class="tf-note">Jumlah halaman yang dibuka pengunjung, per jam ({{ $traffic['tz'] }}). Kunjungan bot, admin, dan staf tidak dihitung.</p>

    <div class="tf-sum">
        <div><small>Kunjungan</small><b>{{ number_format($traffic['total']) }}</b><em>{{ $traffic['days'] }} hari terakhir</em></div>
        <div><small>Pengunjung unik</small><b>{{ number_format($traffic['visitors']) }}</b><em>perkiraan per browser</em></div>
        <div><small>Jam tersibuk</small><b>{{ $traffic['peak_hour'] === null ? '-' : $hh($traffic['peak_hour']) }}</b><em>{{ $traffic['peak_hour'] === null ? 'belum ada data' : number_format($traffic['peak_views']).' kunjungan' }}</em></div>
        <div><small>Hari tersibuk</small><b>{{ $traffic['busiest']['label'] ?? '-' }}</b><em>{{ $traffic['busiest'] ? number_format($traffic['busiest']['views']).' kunjungan' : 'belum ada data' }}</em></div>
    </div>

    @if ($traffic['total'] === 0)
        <p class="tf-empty">Belum ada kunjungan terekam pada rentang ini. Pencatatan berjalan otomatis sejak fitur ini aktif, jadi angka akan terisi seiring web dibuka.</p>
    @else
        <div class="tf-scroll">
            <div class="tf-hm" role="table" aria-label="Kunjungan per hari dan jam">
                <span class="tf-h"></span>
                @foreach (range(0, 23) as $h)<span class="tf-h">{{ sprintf('%02d', $h) }}</span>@endforeach
                <span class="tf-h">Total</span>

                @foreach ($traffic['rows'] as $row)
                    <span @class(['tf-d', 'is-today' => $row['is_today']])>{{ $row['label'] }}</span>
                    @foreach ($row['hours'] as $h => $v)
                        <i class="tf-c l{{ $lvl($v) }}" title="{{ $row['label'] }}, {{ $hh($h) }}: {{ $v }} kunjungan">{{ $v > 0 ? $v : '' }}</i>
                    @endforeach
                    <span class="tf-t" title="{{ $row['label'] }}: {{ $row['total'] }} kunjungan, {{ $row['visitors'] }} pengunjung"><i style="--w: {{ round($row['total'] / $maxDay * 100) }}%"></i><b>{{ $row['total'] }}</b></span>
                @endforeach

                <span class="tf-fl">Jam</span>
                @foreach ($traffic['hour_totals'] as $h => $v)
                    <span @class(['tf-f', 'is-peak' => $h === $traffic['peak_hour']]) title="{{ $hh($h) }}: {{ $v }} kunjungan">{{ $v }}</span>
                @endforeach
                <span class="tf-f">{{ number_format($traffic['total']) }}</span>
            </div>
        </div>
    @endif
</div>
