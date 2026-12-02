@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('heading', 'Pengaturan')
@section('subheading', $system ? 'Akun, peran dan akses, fitur, dan sistem.' : 'Akun dan kata sandimu.')

@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $nav = ['Akun' => [['akun', 'Akun', 'user']]];
    if ($system) {
        $nav['Sistem'] = [['peran', 'Peran dan akses', 'shield'], ['fitur', 'Fitur dan kuota', 'sparkle'], ['platform', 'Platform', 'layers'], ['sistem', 'Info sistem', 'sliders']];
    }
    $roles = config('roles.roles');
    $site = app(\App\Services\Settings\SiteSettings::class);
    $grantable = config('roles.staff_grantable');
    $staffNow = $site->staffAreas();
    $mnt = $site->maintenance();
    $periods = ['month' => 'per bulan', 'quarter' => 'per 3 bulan', 'half' => 'per 6 bulan', 'year' => 'per tahun'];
    if ($system) {
        // Tiap baris: [label, nilai, nada badge (ok/warn/off/null), ikon]
        $midtrans = config('platform.payment.driver') === 'midtrans';
        $platformRows = [
            'Fitur' => [
                ['Menu Belajar', config('platform.learning_open') ? 'Terbuka' : 'Segera Hadir', config('platform.learning_open') ? 'ok' : 'off', 'book'],
                ['Rating di papan skor', config('platform.scoreboard.rating') !== null ? config('platform.scoreboard.rating') : 'Tidak ditampilkan', null, 'star'],
            ],
            'Kuota dan simulasi' => [
                ['Asisten AI per hari (Gratis)', config('platform.chatbot.free_daily').' pesan', null, 'sparkle'],
                ['Asisten AI per hari (Premium)', config('platform.chatbot.premium_daily').' pesan', null, 'crown'],
                ['Soal mode coba per segmen', config('platform.exam.trial_questions_per_segment').' soal', null, 'list'],
                ['Durasi simulasi karier', (int) (config('platform.career_exam.duration_seconds') / 60).' menit', null, 'clock'],
            ],
            'Sumber data eksternal' => [
                ['Bot Telegram lowongan', $filled(config('platform.telegram.bot')) ? 'Terhubung' : 'Belum diisi', $filled(config('platform.telegram.bot')) ? 'ok' : 'warn', 'bell'],
                ['Sumber lowongan (LinkedIn, Jobicy, RemoteOK, Arbeitnow)', 'Aktif, tanpa kunci', 'ok', 'briefcase'],
            ],
        ];
    }
    $toneClass = ['ok' => 'is-success has-dot', 'warn' => 'is-warning has-dot', 'off' => 'has-dot'];
@endphp

@section('content')
    {{-- Pola sama dengan Pengaturan akun pengguna: sidebar bagian + satu panel tampil sekaligus. --}}
    <div class="ac-set" data-set>
        <aside class="ac-set-side">
            <nav class="ac-set-nav" aria-label="Bagian pengaturan">
                @foreach ($nav as $label => $items)
                    @if (count($items) === 1)
                        @foreach ($items as [$id, $text, $icon])
                            <div class="ac-set-col is-single"><a href="#{{ $id }}" data-set-tab="{{ $id }}" class="ac-set-colbtn"><x-icon :name="$icon" /><span class="ac-set-colt"><small>{{ $label }}</small><b>{{ $text }}</b></span></a></div>
                        @endforeach
                    @else
                        <div class="ac-set-col" data-set-col>
                            <button type="button" class="ac-set-colbtn" aria-haspopup="true" aria-expanded="false" data-set-colbtn>
                                <x-icon :name="$items[0][2]" />
                                <span class="ac-set-colt"><small>{{ $label }}</small><b data-set-cur data-set-def="Pilih bagian">Pilih bagian</b></span>
                                <svg class="ac-set-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="ac-set-menu" hidden>
                                @foreach ($items as [$id, $text, $icon])
                                    <a href="#{{ $id }}" data-set-tab="{{ $id }}"><x-icon :name="$icon" /><span>{{ $text }}</span></a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>
        </aside>

        <div class="ac-set-body">
            {{-- ===== Akun ===== --}}
            <section id="akun" class="pn-card ac-set-sec" aria-labelledby="h-akun">
                <header class="ac-set-h">
                    <span class="ac-set-ic" aria-hidden="true"><x-icon name="user" /></span>
                    <div><h2 id="h-akun">Akun</h2><p>Identitas dan kata sandi akun {{ mb_strtolower($user->roleLabel()) }} ini.</p></div>
                </header>

                <div class="ad-st-me">
                    <span class="ad-st-av" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div class="ad-st-me-t">
                        <b>{{ $user->name }}</b>
                        <small>{{ $user->email }}</small>
                    </div>
                    <span class="ui-badge {{ $user->isAdmin() ? 'is-accent' : 'is-dark' }}">@if ($user->isAdmin())<x-icon name="lock" class="size-3" /> @endif{{ $user->roleLabel() }}</span>
                    @if (! empty($roles[$user->role]['desc']))<p class="ad-st-me-d">{{ $roles[$user->role]['desc'] }}</p>@endif
                </div>

                <form method="POST" action="{{ route('admin.settings.password') }}" class="ac-set-form">
                    @csrf @method('PUT')
                    <h3 class="ac-set-sub">Ganti kata sandi</h3>
                    <div class="ui-field"><label for="current_password">Kata sandi saat ini</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" class="ui-input" required></div>
                    <div class="ui-form-grid">
                        <div class="ui-field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" autocomplete="new-password" class="ui-input" required><small>Minimal 8 karakter.</small></div>
                        <div class="ui-field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="ui-input" required></div>
                    </div>
                    <div class="ac-set-foot"><button class="btn-primary" type="submit">Simpan kata sandi</button></div>
                </form>
            </section>

            @if ($system)
                {{-- ===== Peran dan akses ===== --}}
                <section id="peran" class="pn-card ac-set-sec" aria-labelledby="h-peran">
                    <header class="ac-set-h">
                        <span class="ac-set-ic" aria-hidden="true"><x-icon name="shield" /></span>
                        <div><h2 id="h-peran">Peran dan akses</h2><p>Siapa boleh membuka apa. Paket Gratis dan Premium hanya berlaku untuk pengguna biasa.</p></div>
                    </header>

                    <div class="ad-st-roles">
                        @foreach ($roles as $key => $r)
                            <div class="ad-st-role {{ $key === 'admin' ? 'is-lock' : '' }}">
                                <span class="ad-st-role-n">{{ number_format($roleCounts[$key] ?? 0) }}</span>
                                <div>
                                    <b>{{ $r['label'] }}@if ($key === 'admin') <x-icon name="lock" class="size-3" />@endif</b>
                                    <small>{{ $r['desc'] }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('admin.settings.staff') }}" class="ac-set-staff">
                        @csrf @method('PUT')
                        <div class="ui-table-wrap">
                            <div class="ui-table-scroll">
                                <table class="ui-table no-stack ac-cmp">
                                    <thead><tr><th>Area panel</th><th class="is-num" style="text-align:center">Admin</th><th class="is-num" style="text-align:center">Staf</th></tr></thead>
                                    <tbody>
                                        @foreach (config('roles.areas') as $area => $allowed)
                                            @php $isAdm = in_array('admin', $allowed, true); $canGrant = in_array($area, $grantable, true); @endphp
                                            <tr>
                                                <td><span class="ui-cell"><b>{{ config("roles.area_labels.{$area}") }}</b></span></td>
                                                <td style="text-align:center">@if ($isAdm)<span class="ac-yes" role="img" aria-label="Boleh"><x-icon name="check" /></span>@else<span class="ac-no" role="img" aria-label="Tidak"><x-icon name="x" /></span>@endif</td>
                                                <td style="text-align:center">
                                                    @if ($area === 'dashboard')
                                                        <span class="ac-yes" role="img" aria-label="Selalu boleh"><x-icon name="check" /></span>
                                                    @elseif ($canGrant)
                                                        <label class="ac-cmp-chk"><input type="checkbox" name="areas[]" value="{{ $area }}" @checked(in_array($area, $staffNow, true))> <span class="sr-only">Izinkan staf membuka {{ config("roles.area_labels.{$area}") }}</span></label>
                                                    @else
                                                        <span class="ac-no" role="img" aria-label="Tidak"><x-icon name="x" /></span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <td><span class="ui-cell"><b>Fitur pengguna</b><small>Simulasi, belajar, CV, Asisten AI</small></span></td>
                                            <td style="text-align:center"><span class="ac-yes" role="img" aria-label="Akses penuh"><x-icon name="check" /></span></td>
                                            <td style="text-align:center"><span class="ac-yes" role="img" aria-label="Akses penuh"><x-icon name="check" /></span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <p class="ad-hint">Centang area yang boleh dibuka staf. Pengguna, Log aktivitas, dan pengaturan sistem selalu khusus admin.</p>
                        <div class="ac-set-foot"><button class="btn-primary" type="submit">Simpan akses staf</button></div>
                    </form>
                </section>

                {{-- ===== Fitur dan kuota ===== --}}
                <section id="fitur" class="pn-card ac-set-sec" aria-labelledby="h-fitur">
                    <header class="ac-set-h">
                        <span class="ac-set-ic" aria-hidden="true"><x-icon name="sparkle" /></span>
                        <div><h2 id="h-fitur">Fitur dan kuota</h2><p>Buka-tutup fitur, kuota AI, harga tiket, dan mode pemeliharaan. Berlaku langsung tanpa deploy.</p></div>
                    </header>
                    <form method="POST" action="{{ route('admin.settings.features') }}" class="ac-set-form">
                        @csrf @method('PUT')
                        <h3 class="ac-set-sub">Fitur</h3>
                        <div style="display:grid;gap:.5rem">
                            <label class="au-remember"><input type="checkbox" name="learning_open" value="1" @checked(config('platform.learning_open'))> Menu Belajar dibuka (mati = tampil "Segera Hadir")</label>
                            <label class="au-remember"><input type="checkbox" name="registration_open" value="1" @checked($site->registrationOpen())> Pendaftaran akun baru dibuka</label>
                        </div>

                        <h3 class="ac-set-sub">Kuota harian</h3>
                        <div class="qt" role="group" aria-label="Kuota harian per fitur">
                            <div class="qt-row qt-head" aria-hidden="true"><span>Fitur</span><span class="qt-free">Gratis</span><span class="qt-prem">Premium</span></div>
                            @foreach ([['chatbot', 'Asisten AI', 'pesan'], ['interview', 'Wawancara AI', 'sesi']] as [$k, $lbl, $unit])
                                <div class="qt-row">
                                    <span class="qt-name">{{ $lbl }} <small>{{ $unit }}/hari</small></span>
                                    <label class="qt-f qt-free"><span class="qt-fl">Gratis</span><input id="{{ $k }}_free_daily" type="number" min="0" name="{{ $k }}_free_daily" value="{{ old($k.'_free_daily', config($k === 'chatbot' ? 'platform.chatbot.free_daily' : "platform.ai_tools.{$k}.free_daily")) }}" class="ui-input" aria-label="{{ $lbl }}: kuota Gratis" required></label>
                                    <label class="qt-f qt-prem"><span class="qt-fl">Premium</span><input id="{{ $k }}_premium_daily" type="number" min="0" name="{{ $k }}_premium_daily" value="{{ old($k.'_premium_daily', config($k === 'chatbot' ? 'platform.chatbot.premium_daily' : "platform.ai_tools.{$k}.premium_daily")) }}" class="ui-input" aria-label="{{ $lbl }}: kuota Premium" required></label>
                                </div>
                            @endforeach
                        </div>

                        <h3 class="ac-set-sub">Simulasi</h3>
                        <div class="qt-grid">
                            <div class="ui-field is-wide"><label for="exam_pass_price">Harga tiket ujian penuh (Rp)</label><input id="exam_pass_price" type="number" min="0" name="exam_pass_price" value="{{ old('exam_pass_price', config('platform.exam.pass_price')) }}" class="ui-input" required></div>
                            <div class="ui-field"><label for="exam_pass_valid_days">Masa berlaku tiket (hari)</label><input id="exam_pass_valid_days" type="number" min="0" name="exam_pass_valid_days" value="{{ old('exam_pass_valid_days', config('platform.exam.pass_valid_days')) }}" class="ui-input" placeholder="kosong = selamanya"></div>
                            <div class="ui-field"><label for="exam_trial_questions">Soal coba per segmen</label><input id="exam_trial_questions" type="number" min="1" max="50" name="exam_trial_questions" value="{{ old('exam_trial_questions', config('platform.exam.trial_questions_per_segment')) }}" class="ui-input" required></div>
                        </div>

                        <h3 class="ac-set-sub">Mode pemeliharaan</h3>
                        <label class="au-remember"><input type="checkbox" name="maintenance_enabled" value="1" @checked($mnt['enabled'])> Aktifkan: pengunjung biasa melihat halaman pemeliharaan, admin dan staf tetap bisa bekerja</label>
                        <div class="ui-field"><label for="maintenance_message">Pesan untuk pengunjung</label><input id="maintenance_message" name="maintenance_message" maxlength="300" value="{{ old('maintenance_message', $mnt['message']) }}" class="ui-input"></div>

                        <p><a href="{{ route('admin.maintenance.preview') }}" target="_blank" rel="noopener" class="btn-outline btn-sm">Lihat halaman pemeliharaan</a></p>

                        <div class="pv-stage mt-pv" data-mtpv>
                            <div class="mt-pv-card">
                                <b class="mt-pv-h">Sedang pemeliharaan</b>
                                <p class="mt-pv-m" data-mp-msg></p>
                                <small class="mt-pv-a">Admin atau staf? <u>Masuk</u></small>
                            </div>
                            <p class="pv-cap" data-mp-cap></p>
                        </div>

                        <script>(function () {
                            var form = document.currentScript.closest('form'); if (!form) return;
                            var q = function (s) { return form.querySelector(s); };
                            var f = function (n) { return q('[name=' + n + ']'); };
                            var v = function (n) { var e = f(n); return e ? e.value.trim() : ''; };
                            var on = function (n) { var e = f(n); return !!(e && e.checked); };
                            function mnt() {
                                var root = q('[data-mtpv]'); if (!root) return;
                                root.querySelector('[data-mp-msg]').textContent = v('maintenance_message') || 'Pesan untuk pengunjung akan tampil di sini.';
                                root.classList.toggle('is-off', !on('maintenance_enabled'));
                                root.querySelector('[data-mp-cap]').textContent = on('maintenance_enabled')
                                    ? 'Pratinjau langsung: ini yang dilihat pengunjung biasa. Admin dan staf tetap bisa bekerja.'
                                    : 'Pratinjau langsung. Mode pemeliharaan belum aktif, pengunjung masih melihat situs seperti biasa.';
                            }
                            function all() { mnt(); }
                            form.addEventListener('input', all); form.addEventListener('change', all);
                            form.addEventListener('click', function () { setTimeout(all, 0); });
                            all();
                        })();</script>

                        <div class="ac-set-foot"><button class="btn-primary" type="submit">Simpan pengaturan</button></div>
                    </form>
                </section>

                @php
                    $isProd = app()->environment('production');
                    $gb = fn ($b) => number_format($b / 1073741824, 1, ',', '.').' GB';
                    $diskTotal = @disk_free_space(base_path()) !== false ? (float) @disk_total_space(base_path()) : 0;
                    $diskFree = $diskTotal > 0 ? (float) @disk_free_space(base_path()) : 0;
                    $diskUsedPct = $diskTotal > 0 ? (int) round(($diskTotal - $diskFree) / $diskTotal * 100) : null;
                    $learningOpen = (bool) config('platform.learning_open');
                    $tgOk = $filled(config('platform.telegram.bot'));
                    $groupIcons = ['Fitur' => 'sparkle', 'Kuota dan simulasi' => 'chart', 'Sumber data eksternal' => 'layers'];
                    $sysCards = [
                        ['Basis data', config('database.default'), 'layers', null],
                        ['Penyimpanan sesi', config('session.driver'), 'lock', null],
                        ['Cache', config('cache.default'), 'history', null],
                        ['Antrean', config('queue.default'), 'list', config('queue.default') === 'sync' ? 'Email broadcast berjalan langsung, tanpa antrean' : null],
                        ['Zona waktu', config('app.timezone'), 'clock', null],
                        ['Memori PHP', ini_get('memory_limit') ?: '-', 'bars', null],
                    ];
                @endphp
                <style>
                    .pf-hero, .sy-hero { position: relative; display: grid; gap: 1.1rem; padding: 1.3rem 1.4rem; overflow: hidden; border-radius: 1.2rem; color: #fff; background: linear-gradient(135deg, #14213d 0%, #1f3a7a 55%, #2f58b3 100%); isolation: isolate; }
                    .pf-hero::after, .sy-hero::after { content: ""; position: absolute; z-index: -1; right: -3rem; top: -4rem; width: 14rem; height: 14rem; border-radius: 50%; background: radial-gradient(circle, rgb(255 255 255 / .18), transparent 68%); }
                    .pf-hero-t, .sy-hero-t { display: grid; gap: .15rem; }
                    .pf-hero-t small, .sy-hero-t small { font-size: .68rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: rgb(255 255 255 / .65); }
                    .pf-hero-t b, .sy-hero-t b { font-size: 1.25rem; font-weight: 800; letter-spacing: -.01em; }
                    .pf-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: .7rem; }
                    .pf-stat { display: grid; gap: .2rem; padding: .75rem .9rem; border-radius: .9rem; background: rgb(255 255 255 / .1); box-shadow: inset 0 0 0 1px rgb(255 255 255 / .14); backdrop-filter: blur(4px); }
                    .pf-stat small { font-size: .68rem; font-weight: 700; color: rgb(255 255 255 / .7); }
                    .pf-stat b { display: flex; align-items: center; gap: .45rem; font-size: 1.05rem; font-weight: 800; font-variant-numeric: tabular-nums; }
                    .pf-stat em { font-style: normal; font-size: .68rem; color: rgb(255 255 255 / .65); }
                    .pf-dot { width: .55rem; height: .55rem; border-radius: 50%; background: #94a3b8; box-shadow: 0 0 0 3px rgb(148 163 184 / .25); }
                    .pf-dot.is-ok { background: #34d399; box-shadow: 0 0 0 3px rgb(52 211 153 / .25); }
                    .pf-dot.is-warn { background: #fbbf24; box-shadow: 0 0 0 3px rgb(251 191 36 / .25); }

                    .pf-groups { display: grid; gap: 1rem; margin-top: 1.2rem; }
                    @media (min-width: 900px) { .pf-groups { grid-template-columns: repeat(2, minmax(0, 1fr)); } .pf-groups .is-wide { grid-column: 1 / -1; } }
                    .pf-card { min-width: 0; border: 1px solid var(--color-graphite-200, #e2e6ec); border-radius: 1.1rem; background: var(--pn-card, #fff); overflow: hidden; }
                    .pf-card-h { display: flex; align-items: center; gap: .7rem; padding: .85rem 1.05rem; border-bottom: 1px solid var(--color-graphite-100, #edf0f5); background: linear-gradient(180deg, var(--color-graphite-50, #f7f9fc), transparent); }
                    .pf-ic { flex: none; display: grid; place-items: center; width: 2.1rem; height: 2.1rem; border-radius: .65rem; background: linear-gradient(135deg, var(--color-accent-500, #5b86e0), var(--color-accent-700, #2f58b0)); color: #fff; box-shadow: 0 6px 14px -8px var(--color-accent-700, #2f58b0); }
                    .pf-ic svg { width: 1.05rem; height: 1.05rem; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
                    .pf-card-h h3 { margin: 0; font-size: .9rem; font-weight: 800; color: var(--color-graphite-800, #1f2a3d); }
                    .pf-card-h span.n { margin-left: auto; padding: .1rem .55rem; border-radius: 999px; background: var(--color-graphite-100, #edf0f5); font-size: .68rem; font-weight: 800; color: var(--color-graphite-600, #4a5a73); }
                    .pf-rows { margin: 0; padding: 0; list-style: none; }
                    .pf-row { display: flex; align-items: center; gap: .8rem; padding: .7rem 1.05rem; border-bottom: 1px solid var(--color-graphite-100, #edf0f5); }
                    .pf-row:last-child { border-bottom: 0; }
                    .pf-row-i { flex: none; display: grid; place-items: center; width: 1.9rem; height: 1.9rem; border-radius: .55rem; background: var(--color-graphite-100, #edf0f5); color: var(--color-graphite-600, #4a5a73); }
                    .pf-row-i svg { width: .95rem; height: .95rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
                    .pf-row-l { flex: 1; min-width: 0; font-size: .82rem; font-weight: 600; line-height: 1.35; color: var(--color-graphite-600, #4a5a73); }
                    .pf-row-v { flex: none; max-width: 55%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .85rem; font-weight: 800; color: var(--color-graphite-800, #1f2a3d); }
                    .pf-pill { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .7rem; border-radius: 999px; background: var(--color-graphite-100, #edf0f5); font-size: .74rem; font-weight: 800; color: var(--color-graphite-600, #4a5a73); }
                    .pf-pill i { width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; }
                    .pf-pill.is-ok { background: #d1fae5; color: #047857; }
                    .pf-pill.is-warn { background: #fef3c7; color: #92400e; }
                    .pf-note { display: flex; gap: .6rem; align-items: flex-start; margin: 1.1rem 0 0; padding: .8rem 1rem; border-radius: .9rem; background: var(--color-graphite-50, #f7f9fc); font-size: .78rem; line-height: 1.5; color: var(--color-graphite-500, #667794); }
                    .pf-note code { padding: .05rem .35rem; border-radius: .35rem; background: var(--color-graphite-100, #edf0f5); font-size: .95em; }

                    .sy-hero { grid-template-columns: minmax(0, 1fr); align-items: center; }
                    @media (min-width: 720px) { .sy-hero { grid-template-columns: minmax(0, 1fr) auto; } }
                    .sy-hero-t .sy-app { display: flex; align-items: center; flex-wrap: wrap; gap: .6rem; }
                    .sy-env { padding: .2rem .7rem; border-radius: 999px; background: rgb(255 255 255 / .16); font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
                    .sy-env.is-ok { background: #34d399; color: #052e22; }
                    .sy-env.is-warn { background: #fbbf24; color: #3b2503; }
                    .sy-ver { display: flex; flex-wrap: wrap; gap: .5rem; }
                    .sy-ver span { padding: .35rem .75rem; border-radius: .7rem; background: rgb(255 255 255 / .1); box-shadow: inset 0 0 0 1px rgb(255 255 255 / .16); font-size: .74rem; font-weight: 700; }
                    .sy-ver span b { font-weight: 800; }
                    .sy-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr)); gap: .8rem; margin-top: 1.2rem; }
                    .sy-card { display: grid; gap: .55rem; min-width: 0; padding: 1rem 1.05rem; border: 1px solid var(--color-graphite-200, #e2e6ec); border-radius: 1.1rem; background: var(--pn-card, #fff); transition: border-color .2s, transform .2s, box-shadow .2s; }
                    .sy-card:hover { border-color: var(--color-accent-300, #a9c0ee); transform: translateY(-2px); box-shadow: 0 14px 26px -18px var(--color-accent-700, #2f58b0); }
                    .sy-card-h { display: flex; align-items: center; gap: .6rem; }
                    .sy-card-h small { font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--color-graphite-500, #667794); }
                    .sy-card b { font-size: 1.1rem; font-weight: 800; color: var(--color-graphite-800, #1f2a3d); overflow-wrap: anywhere; }
                    .sy-card p { margin: 0; font-size: .72rem; line-height: 1.4; color: var(--color-graphite-500, #667794); }
                    .sy-meter { height: .45rem; overflow: hidden; border-radius: 999px; background: var(--color-graphite-100, #edf0f5); }
                    .sy-meter i { display: block; height: 100%; width: var(--w, 0%); border-radius: inherit; background: linear-gradient(90deg, var(--color-accent-500, #5b86e0), var(--color-accent-700, #2f58b0)); }
                    .sy-meter.is-hot i { background: linear-gradient(90deg, #f59e0b, #dc2626); }
                    @media (prefers-reduced-motion: reduce) { .sy-card { transition: none; } .sy-card:hover { transform: none; } }
                </style>

                {{-- ===== Platform ===== --}}
                <section id="platform" class="pn-card ac-set-sec" aria-labelledby="h-platform">
                    <header class="ac-set-h">
                        <span class="ac-set-ic" aria-hidden="true"><x-icon name="layers" /></span>
                        <div><h2 id="h-platform">Platform</h2><p>Ringkasan fitur yang terbuka, kuota, dan sumber data eksternal.</p></div>
                    </header>

                    <div class="pf-hero">
                        <div class="pf-hero-t"><small>Status platform</small><b>{{ config('platform.brand.name') }}</b></div>
                        <div class="pf-stats">
                            <div class="pf-stat"><small>Menu Belajar</small><b><i class="pf-dot {{ $learningOpen ? 'is-ok' : '' }}"></i>{{ $learningOpen ? 'Terbuka' : 'Segera Hadir' }}</b></div>
                            <div class="pf-stat"><small>Asisten AI per hari</small><b>{{ config('platform.chatbot.free_daily') }} <span style="opacity:.6;font-weight:600">/</span> {{ config('platform.chatbot.premium_daily') }}</b><em>Gratis / Premium</em></div>
                            <div class="pf-stat"><small>Durasi simulasi karier</small><b>{{ (int) (config('platform.career_exam.duration_seconds') / 60) }} menit</b></div>
                            <div class="pf-stat"><small>Bot Telegram lowongan</small><b><i class="pf-dot {{ $tgOk ? 'is-ok' : 'is-warn' }}"></i>{{ $tgOk ? 'Terhubung' : 'Belum diisi' }}</b></div>
                        </div>
                    </div>

                    <div class="pf-groups">
                        @foreach ($platformRows as $group => $rows)
                            <div class="pf-card {{ $loop->last ? 'is-wide' : '' }}">
                                <div class="pf-card-h">
                                    <span class="pf-ic" aria-hidden="true"><x-icon :name="$groupIcons[$group] ?? 'layers'" /></span>
                                    <h3>{{ $group }}</h3>
                                    <span class="n">{{ count($rows) }}</span>
                                </div>
                                <ul class="pf-rows">
                                    @foreach ($rows as [$k, $v, $t, $ic])
                                        <li class="pf-row">
                                            <span class="pf-row-i" aria-hidden="true"><x-icon :name="$ic" /></span>
                                            <span class="pf-row-l">{{ $k }}</span>
                                            @if ($t)
                                                <span class="pf-pill {{ $t === 'ok' ? 'is-ok' : ($t === 'warn' ? 'is-warn' : '') }}"><i></i>{{ $v }}</span>
                                            @else
                                                <b class="pf-row-v" title="{{ $v }}">{{ $v }}</b>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                    <p class="pf-note"><x-icon name="info" class="size-4" /><span>Diatur lewat <code>.env</code> atau <code>config/platform.php</code>; perubahan berlaku setelah deploy ulang. Buka-tutup fitur dan kuota harian ada di bagian Fitur dan kuota.</span></p>
                </section>

                {{-- ===== Info sistem ===== --}}
                <section id="sistem" class="pn-card ac-set-sec" aria-labelledby="h-sistem">
                    <header class="ac-set-h">
                        <span class="ac-set-ic" aria-hidden="true"><x-icon name="sliders" /></span>
                        <div><h2 id="h-sistem">Info sistem</h2><p>Lingkungan tempat aplikasi berjalan.</p></div>
                    </header>

                    <div class="sy-hero">
                        <div class="sy-hero-t">
                            <small>Aplikasi</small>
                            <div class="sy-app">
                                <b>{{ config('platform.brand.name') }}</b>
                                <span class="sy-env {{ $isProd ? 'is-ok' : 'is-warn' }}">{{ $isProd ? 'Produksi' : app()->environment() }}</span>
                                @if (config('app.debug'))<span class="sy-env is-warn">Debug aktif</span>@endif
                            </div>
                        </div>
                        <div class="sy-ver"><span>Laravel <b>{{ app()->version() }}</b></span><span>PHP <b>{{ PHP_VERSION }}</b></span></div>
                    </div>

                    <div class="sy-grid">
                        @foreach ($sysCards as [$k, $v, $ic, $hint])
                            <div class="sy-card">
                                <div class="sy-card-h"><span class="pf-row-i" aria-hidden="true"><x-icon :name="$ic" /></span><small>{{ $k }}</small></div>
                                <b>{{ $v }}</b>
                                @if ($hint)<p>{{ $hint }}</p>@endif
                            </div>
                        @endforeach
                        @if ($diskUsedPct !== null)
                            <div class="sy-card">
                                <div class="sy-card-h"><span class="pf-row-i" aria-hidden="true"><x-icon name="download" /></span><small>Ruang disk</small></div>
                                <b>{{ $gb($diskFree) }} <span style="font-size:.75rem;font-weight:600;opacity:.6">tersisa</span></b>
                                <div class="sy-meter {{ $diskUsedPct >= 85 ? 'is-hot' : '' }}" role="img" aria-label="Terpakai {{ $diskUsedPct }} persen"><i style="--w: {{ $diskUsedPct }}%"></i></div>
                                <p>{{ $diskUsedPct }}% dari {{ $gb($diskTotal) }} terpakai</p>
                            </div>
                        @endif
                    </div>
                    @if ($isProd && config('app.debug'))
                        <p class="pf-note" style="background:#fef3c7;color:#92400e"><x-icon name="alert" class="size-4" /><span>Mode debug menyala di produksi. Matikan (<code>APP_DEBUG=false</code>) supaya detail error tidak terlihat pengunjung.</span></p>
                    @endif
                </section>
            @endif
        </div>
    </div>
    <script>(function (s) { var r = s.previousElementSibling, e = null; try { e = document.getElementById(decodeURIComponent(location.hash.slice(1))); } catch (x) {} if (!e || !e.classList.contains('ac-set-sec')) e = r.querySelector('.ac-set-sec'); r.classList.add('is-tabs'); e.classList.add('is-on'); })(document.currentScript);</script>
@endsection
