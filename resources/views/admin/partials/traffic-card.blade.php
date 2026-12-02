{{-- Traffic: satu kartu berisi ringkasan, grafik per hari, jam ramai, dan daftar kota / asal / menu / perangkat (tab tanpa JS) --}}
@php
    $hh = fn (int $h) => sprintf('%02d.00-%02d.59', $h, $h);
    $tabs = ['kota' => 'Kota', 'asal' => 'Asal', 'menu' => 'Menu', 'perangkat' => 'Perangkat'];
    $deviceName = ['mobile' => 'HP', 'tablet' => 'Tablet', 'desktop' => 'Komputer'];
    $showNum = $traffic['days'] <= 14;
    $labelEvery = $traffic['days'] > 14 ? 5 : 1;
    $delta = $traffic['delta'];
@endphp
<section class="pn-card tf" id="traffic">
    <div class="pn-card-h">
        <h2>Traffic pengunjung</h2>
        <nav class="tf-range" aria-label="Rentang hari">
            @foreach (\App\Services\Traffic\TrafficReport::RANGES as $r)
                <a href="{{ route('admin.dashboard', ['traffic' => $r, 'tab' => $tab]) }}#traffic" @class(['is-on' => $traffic['days'] === $r]) @if ($traffic['days'] === $r) aria-current="true" @endif>{{ $r }} hari</a>
            @endforeach
        </nav>
    </div>

    <div class="tf-sum">
        <div>
            <small>Kunjungan</small>
            <b>{{ number_format($traffic['total']) }}</b>
            @if ($delta === null)
                <em>{{ $traffic['days'] }} hari terakhir</em>
            @else
                <em class="{{ $delta >= 0 ? 'is-up' : 'is-down' }}">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% vs periode lalu</em>
            @endif
        </div>
        <div><small>Pengunjung unik</small><b>{{ number_format($traffic['visitors']) }}</b><em>{{ $traffic['per_visitor'] }} halaman / orang</em></div>
        <div><small>Jam tersibuk</small><b>{{ $traffic['peak_hour'] === null ? '-' : sprintf('%02d.00', $traffic['peak_hour']) }}</b><em>{{ $traffic['peak_hour'] === null ? 'belum ada data' : number_format($traffic['peak_views']).' kunjungan ('.$traffic['tz'].')' }}</em></div>
        <div><small>Hari tersibuk</small><b>{{ $traffic['busiest']['label'] ?? '-' }}</b><em>{{ $traffic['busiest'] ? number_format($traffic['busiest']['views']).' kunjungan' : 'belum ada data' }}</em></div>
    </div>

    @if ($traffic['total'] === 0)
        <p class="tf-empty">Belum ada kunjungan terekam pada rentang ini. Pencatatan berjalan otomatis sejak fitur ini aktif, jadi angka akan terisi seiring web dibuka. Kunjungan bot, admin, dan staf tidak dihitung.</p>
    @else
        <div class="tf-body">
            <div class="tf-left">
                <h3 class="tf-h3">Kunjungan per hari</h3>
                <div class="tf-bars" style="--n: {{ count($traffic['daily']) }}" role="img" aria-label="Grafik kunjungan per hari, {{ $traffic['days'] }} hari terakhir">
                    @foreach ($traffic['daily'] as $d)
                        <span @class(['tf-bar', 'is-today' => $d['is_today'], 'is-zero' => $d['views'] === 0]) title="{{ $d['label'] }}: {{ $d['views'] }} kunjungan, {{ $d['visitors'] }} pengunjung">
                            @if ($showNum && $d['views'] > 0)<em>{{ $d['views'] }}</em>@endif
                            <i style="height: {{ $traffic['max_day'] > 0 ? max(3, round($d['views'] / $traffic['max_day'] * 100)) : 3 }}%"></i>
                        </span>
                    @endforeach
                </div>
                <div class="tf-xs" style="--n: {{ count($traffic['daily']) }}" aria-hidden="true">
                    @foreach ($traffic['daily'] as $i => $d)
                        <small @class(['is-today' => $d['is_today']])>
                            @if ($traffic['days'] <= 7)<b>{{ $d['dow'] }}</b>@endif
                            @if ($i % $labelEvery === ($traffic['days'] - 1) % $labelEvery || $d['is_today'])<span>{{ $d['day'] }}</span>@endif
                        </small>
                    @endforeach
                </div>

                <h3 class="tf-h3">Jam ramai <small>({{ $traffic['tz'] }}, total {{ $traffic['days'] }} hari)</small></h3>
                <div class="tf-hrs" role="img" aria-label="Grafik kunjungan per jam">
                    @foreach ($traffic['hour_totals'] as $h => $v)
                        <span @class(['tf-hr', 'is-peak' => $h === $traffic['peak_hour']]) title="{{ $hh($h) }}: {{ $v }} kunjungan"><i style="height: {{ $traffic['max_hour'] > 0 && $v > 0 ? max(6, round($v / $traffic['max_hour'] * 100)) : 3 }}%"></i></span>
                    @endforeach
                </div>
                <div class="tf-hx" aria-hidden="true"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
            </div>

            <div class="tf-right">
                @foreach ($tabs as $key => $label)
                    <input type="radio" name="tf-tab" id="tf-t-{{ $key }}" class="tf-r" value="{{ $key }}" @checked($tab === $key)>
                @endforeach
                <div class="tf-tabs" role="tablist">
                    @foreach ($tabs as $key => $label)
                        <label for="tf-t-{{ $key }}" role="tab">{{ $label }}</label>
                    @endforeach
                </div>

                <div class="tf-panels">
                    {{-- Kota / kabupaten (perkiraan dari IP) --}}
                    <div class="tf-p tf-p-kota">
                        @if ($traffic['cities'])
                            <p class="tf-cap">Dari kota / kabupaten mana pengunjung membuka web.</p>
                            <ol class="tf-rank">
                                @foreach ($traffic['cities'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['pct'] }}%</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="tf-note">Pengunjung unik, perkiraan dari IP (jaringan seluler kadang menunjuk kota terdekat operator).@if ($traffic['city_unknown'] > 0) Belum terdeteksi: {{ number_format($traffic['city_unknown']) }} pengunjung.@endif</p>
                        @else
                            <p class="tf-empty">Belum ada lokasi pengunjung yang terdeteksi.</p>
                        @endif
                    </div>

                    {{-- Asal pengunjung --}}
                    <div class="tf-p tf-p-asal">
                        @if ($traffic['sources'])
                            <p class="tf-cap">Pengunjung masuk lewat mana (kunjungan pertama tiap orang per hari).</p>
                            <ol class="tf-rank">
                                @foreach ($traffic['sources'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['pct'] }}%</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="tf-note">Langsung = mengetik alamat, bookmark, atau aplikasi yang tidak mengirim asal. Tambahkan <code>?utm_source=whatsapp</code> di akhir tautan yang kamu bagikan supaya asalnya tercatat jelas.</p>
                        @else
                            <p class="tf-empty">Asal pengunjung baru terekam sejak pembaruan ini, jadi angka akan terisi seiring web dibuka.</p>
                        @endif
                    </div>

                    {{-- Menu / halaman --}}
                    <div class="tf-p tf-p-menu">
                        @if ($traffic['menus'])
                            <p class="tf-cap">Menu yang paling banyak dibuka (jumlah halaman dibuka).</p>
                            <ol class="tf-rank">
                                @foreach ($traffic['menus'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['visitors'] }} orang</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="tf-empty">Belum ada halaman yang dibuka.</p>
                        @endif
                    </div>

                    {{-- Perangkat --}}
                    <div class="tf-p tf-p-perangkat">
                        @if ($traffic['devices'])
                            <p class="tf-cap">Pengunjung membuka lewat perangkat apa.</p>
                            <ol class="tf-rank">
                                @foreach ($traffic['devices'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm">{{ $deviceName[$c['name']] ?? $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['pct'] }}%</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['pct'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="tf-empty">Data perangkat baru terekam sejak pembaruan ini.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Ganti tab tidak memuat ulang halaman; tautan 7/14/30 hari ikut membawa tab yang sedang dipilih.
            document.querySelectorAll('#traffic .tf-r').forEach(function (r) {
                r.addEventListener('change', function () {
                    document.querySelectorAll('#traffic .tf-range a').forEach(function (a) {
                        try { var u = new URL(a.href); u.searchParams.set('tab', r.value); a.href = u.toString(); } catch (e) {}
                    });
                });
            });
        </script>
    @endif
</section>
