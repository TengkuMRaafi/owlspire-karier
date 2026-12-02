{{-- Traffic: satu kartu berisi ringkasan, grafik per hari, jam ramai, dan daftar kota / asal / menu / perangkat (tab tanpa JS) --}}
@php
    $hh = fn (int $h) => sprintf('%02d.00-%02d.59', $h, $h);
    $tabs = ['kota' => 'Kota', 'asal' => 'Asal', 'menu' => 'Menu', 'perangkat' => 'Perangkat'];
    $deviceName = ['mobile' => 'HP', 'tablet' => 'Tablet', 'desktop' => 'Komputer'];
    $delta = $traffic['delta'];
    $yMax = $traffic['y_max'];
    $srcLabel = fn (string $n) => $n === 'Langsung' ? 'Langsung (tanpa perujuk)' : $n;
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
            <small>Pengunjung</small>
            <b>{{ number_format($traffic['visitors']) }}</b>
            @if ($delta === null)
                <em>1 IP dihitung 1 orang</em>
            @else
                <em class="{{ $delta >= 0 ? 'is-up' : 'is-down' }}">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% vs periode lalu</em>
            @endif
        </div>
        <div><small>Halaman dibuka</small><b>{{ number_format($traffic['views']) }}</b><em>{{ $traffic['per_visitor'] }} per orang</em></div>
        <div><small>Jam tersibuk</small><b>{{ $traffic['peak_hour'] === null ? '-' : sprintf('%02d.00', $traffic['peak_hour']) }}</b><em>{{ $traffic['peak_hour'] === null ? 'belum ada data' : $traffic['peak_visitors'].' orang ('.$traffic['tz'].')' }}</em></div>
        <div><small>Hari tersibuk</small><b>{{ $traffic['busiest']['label'] ?? '-' }}</b><em>{{ $traffic['busiest'] ? $traffic['busiest']['visitors'].' orang' : 'belum ada data' }}</em></div>
    </div>

    @if ($traffic['views'] === 0)
        <p class="tf-empty">Belum ada kunjungan terekam pada rentang ini. Pencatatan berjalan otomatis sejak fitur ini aktif, jadi angka akan terisi seiring web dibuka. Kunjungan bot, admin, dan staf tidak dihitung.</p>
    @else
        <div class="tf-body">
            <div class="tf-left">
                <h3 class="tf-h3">Jam ramai <small>({{ $traffic['tz'] }}, {{ $traffic['days'] }} hari terakhir)</small></h3>
                <div class="tf-ch" role="img" aria-label="Grafik jumlah pengunjung per jam">
                    <div class="tf-ch-y" aria-hidden="true">
                        @foreach ([2, 1, 0] as $t)<span style="bottom: {{ $t * 50 }}%">{{ (int) ($yMax * $t / 2) }}</span>@endforeach
                    </div>
                    <div class="tf-ch-a">
                        <div class="tf-ch-grid" aria-hidden="true"><i></i><i></i><i></i></div>
                        <svg class="tf-ch-svg" viewBox="0 0 240 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                            <defs>
                                <linearGradient id="tf-grad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0" style="stop-color: var(--color-accent-600, #3b6cd4); stop-opacity: .38"/>
                                    <stop offset="1" style="stop-color: var(--color-accent-600, #3b6cd4); stop-opacity: 0"/>
                                </linearGradient>
                            </defs>
                            <path d="{{ $traffic['curve']['area'] }}" fill="url(#tf-grad)"/>
                            <path d="{{ $traffic['curve']['line'] }}" class="tf-ch-line" fill="none" vector-effect="non-scaling-stroke"/>
                        </svg>
                        <div class="tf-ch-cols">
                            @foreach ($traffic['hour_totals'] as $h => $v)
                                <span @class(['tf-pt', 'is-peak' => $h === $traffic['peak_hour'], 'has-v' => $v > 0]) tabindex="0" data-tip="{{ $hh($h) }} &middot; {{ $v }} orang" style="--y: {{ $traffic['curve']['pct'][$h] }}%">
                                    <i class="dot"></i>
                                    @if ($h === $traffic['peak_hour'])<em>{{ $v }}</em>@endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="tf-ch-x" aria-hidden="true">
                        @foreach (range(0, 23) as $h)<small>@if ($h % 3 === 0){{ sprintf('%02d', $h) }}@endif</small>@endforeach
                    </div>
                </div>
                <p class="tf-note tf-ch-note">Jumlah orang (1 IP dihitung 1) yang membuka web pada tiap jam. Sentuh atau arahkan ke grafik untuk melihat angkanya.</p>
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
                            <p class="tf-cap">Pengunjung datang dari mana (tiap IP dihitung sekali).</p>
                            <ol class="tf-rank">
                                @foreach ($traffic['sources'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $srcLabel($c['name']) }}">{{ $srcLabel($c['name']) }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['pct'] }}%</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="tf-note"><b>Langsung (tanpa perujuk)</b> = pengunjung membuka web tanpa membawa info asal, misalnya mengetik alamat, buka dari bookmark, atau dari aplikasi yang tidak mengirim asal.</p>
                            <p class="tf-note">Supaya asalnya jelas, tambahkan kode di akhir tautan yang kamu bagikan, contoh untuk WhatsApp:</p>
                            <code class="tf-code">?utm_source=whatsapp</code>
                        @else
                            <p class="tf-empty">Asal pengunjung baru terekam sejak pembaruan ini, jadi angka akan terisi seiring web dibuka.</p>
                        @endif
                    </div>

                    {{-- Menu / halaman --}}
                    <div class="tf-p tf-p-menu">
                        @if ($traffic['menus'])
                            <p class="tf-cap">Menu yang paling banyak dibuka (jumlah orang, 1 IP dihitung 1).</p>
                            <ol class="tf-rank">
                                @foreach ($traffic['menus'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['views'] }}x dibuka</small></span>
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
