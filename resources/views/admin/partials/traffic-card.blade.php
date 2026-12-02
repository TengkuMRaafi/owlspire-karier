{{-- Traffic: satu kartu berisi ringkasan, grafik per hari, jam ramai, dan daftar kota / menu / perangkat (tab tanpa JS) --}}
@php
    $hh = fn (int $h) => sprintf('%02d.00-%02d.59', $h, $h);
    $tabs = ['kota' => 'Kota', 'menu' => 'Menu', 'perangkat' => 'Perangkat'];
    $delta = $traffic['delta'];
    $yMax = $traffic['y_max'];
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
                    {{-- Kota / kabupaten di Indonesia (perkiraan dari IP) + pengunjung dari luar Indonesia --}}
                    <div class="tf-p tf-p-kota">
                        @if ($traffic['cities'])
                            <p class="tf-cap">Kota / kabupaten di Indonesia tempat web dibuka{!! count($traffic['cities']) > 4 ? ' <b>('.count($traffic['cities']).' lokasi, gulir untuk melihat semua)</b>' : '' !!}.</p>
                            <ol class="tf-rank tf-scroll" tabindex="0" aria-label="Daftar kota dan kabupaten">
                                @foreach ($traffic['cities'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['pct'] }}%</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="tf-empty">Belum ada lokasi pengunjung dari Indonesia yang terdeteksi.</p>
                        @endif

                        @if ($traffic['foreign'])
                            <h4 class="tf-h4">Dari luar Indonesia <span class="tf-pill">{{ count($traffic['foreign']) }} pengunjung</span></h4>
                            <ul class="tf-fx tf-scroll" tabindex="0" aria-label="Pengunjung dari luar Indonesia">
                                @foreach ($traffic['foreign'] as $i => $f)
                                    <li>
                                        <span class="cc">{{ $f['cc'] }}</span>
                                        <span class="nm" title="{{ $f['place'] }}, {{ $f['country'] }}">{{ $f['place'] }}<small>{{ $f['country'] }} &middot; {{ $f['views'] }}x dibuka</small></span>
                                        <button type="button" class="tf-view" data-fx="{{ $i }}">Lihat</button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="tf-note">Pengunjung unik, perkiraan dari IP (jaringan seluler kadang menunjuk kota terdekat operator). Dari luar Indonesia, IP disimpan supaya bisa dilihat.@if ($traffic['city_unknown'] > 0) Belum terdeteksi: {{ number_format($traffic['city_unknown']) }} pengunjung.@endif</p>
                    </div>

                    {{-- Menu / halaman --}}
                    <div class="tf-p tf-p-menu">
                        @if ($traffic['menus'])
                            <p class="tf-cap">Menu yang paling banyak dibuka (jumlah orang, 1 IP dihitung 1).</p>
                            <div class="tf-fill"><ol class="tf-rank tf-scroll" tabindex="0" aria-label="Daftar menu yang dibuka">
                                @foreach ($traffic['menus'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm" title="{{ $c['name'] }}">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['views'] }}x dibuka</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['share'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol></div>
                        @else
                            <p class="tf-empty">Belum ada halaman yang dibuka.</p>
                        @endif
                    </div>

                    {{-- Perangkat --}}
                    <div class="tf-p tf-p-perangkat">
                        @if ($traffic['devices'])
                            <p class="tf-cap">Pengunjung membuka lewat perangkat apa (1 IP dihitung 1 orang).</p>
                            <ol class="tf-rank tf-scroll" tabindex="0" aria-label="Daftar perangkat pengunjung">
                                @foreach ($traffic['devices'] as $c)
                                    <li>
                                        <span class="no">{{ $loop->iteration }}</span>
                                        <span class="nm">{{ $c['name'] }}</span>
                                        <span class="n">{{ number_format($c['count']) }}<small>{{ $c['pct'] }}%</small></span>
                                        <span class="bar" aria-hidden="true"><i style="--w: {{ $c['pct'] }}%"></i></span>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="tf-note">Dibaca dari browser pengunjung. Windows/Mac mencakup laptop dan komputer meja; iPad yang membuka mode situs desktop terbaca sebagai Mac.</p>
                        @else
                            <p class="tf-empty">Data perangkat baru terekam sejak pembaruan ini.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($traffic['foreign'])
            <dialog class="tf-dlg" id="tf-fx-dlg" aria-labelledby="tf-fx-title">
                <div class="tf-dlg-h"><h3 id="tf-fx-title">Detail pengunjung</h3><button type="button" class="tf-dlg-x" data-fx-close aria-label="Tutup">&times;</button></div>
                <dl class="tf-dlg-dl" id="tf-fx-dl"></dl>
                <h4 class="tf-h4">Halaman yang dibuka</h4>
                <ol class="tf-dlg-pages" id="tf-fx-pages"></ol>
            </dialog>
            <script type="application/json" id="tf-fx-data">{!! json_encode($traffic['foreign'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
            <script>
                (function () {
                    var data = JSON.parse(document.getElementById('tf-fx-data').textContent || '[]');
                    var dlg = document.getElementById('tf-fx-dlg'), dl = document.getElementById('tf-fx-dl'), pages = document.getElementById('tf-fx-pages');
                    function row(k, v) {
                        var dt = document.createElement('dt'), dd = document.createElement('dd');
                        dt.textContent = k; dd.textContent = v || '-'; dl.append(dt, dd); return dd;
                    }
                    document.querySelectorAll('#traffic [data-fx]').forEach(function (b) {
                        b.addEventListener('click', function () {
                            var f = data[Number(b.dataset.fx)]; if (!f) return;
                            dl.textContent = ''; pages.textContent = '';
                            var ip = row('Alamat IP', f.ip || 'Tidak tersimpan (kunjungan lama, sebelum IP dicatat)'); if (f.ip) ip.className = 'is-mono';
                            row('Lokasi (perkiraan)', f.place + ', ' + f.country);
                            row('Perangkat', f.platform);
                            row('Pertama dibuka', f.first); row('Terakhir dibuka', f.last);
                            row('Halaman dibuka', f.views + 'x');
                            f.pages.forEach(function (p) {
                                var li = document.createElement('li'), m = document.createElement('b'), pa = document.createElement('code'), t = document.createElement('small');
                                m.textContent = p.menu; pa.textContent = p.path; t.textContent = p.at; li.append(m, pa, t); pages.append(li);
                            });
                            if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
                        });
                    });
                    dlg.querySelector('[data-fx-close]').addEventListener('click', function () { dlg.close(); });
                    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
                })();
            </script>
        @endif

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
