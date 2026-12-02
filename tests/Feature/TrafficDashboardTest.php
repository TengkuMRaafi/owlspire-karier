<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Statistik traffic di dashboard admin: pencatatan kunjungan, klik per profesi, kota/kabupaten dari IP, dan tampilannya. */
class TrafficDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['traffic.timezone' => 'Asia/Jakarta']);
    }

    public function test_kunjungan_publik_dicatat_dan_klik_karier_menyimpan_profesinya(): void
    {
        $career = Career::listed()->firstOrFail();

        $this->get('/')->assertOk();
        $this->get(route('careers.show', $career->slug))->assertOk();

        $this->assertSame(2, PageView::count());
        $this->assertSame($career->id, PageView::whereNotNull('career_id')->value('career_id'));
        $this->assertSame(1, PageView::whereNull('career_id')->count());
        $this->assertNull(PageView::first()->city); // IP lokal tidak punya lokasi
    }

    public function test_bot_admin_dan_halaman_admin_tidak_dicatat(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk();
        $this->assertSame(0, PageView::count());

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/')->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(0, PageView::count());
    }

    public function test_kota_diambil_dari_ip_lalu_disimpan_di_cache(): void
    {
        config(['traffic.geo_url' => 'https://geo.test/{ip}']);
        Http::fake(['geo.test/*' => Http::response(['success' => true, 'city' => 'Pekanbaru', 'region' => 'Riau', 'country_code' => 'ID'])]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/')->assertOk();

        $this->assertSame(2, PageView::where('city', 'Pekanbaru')->where('region', 'Riau')->count());
        Http::assertSentCount(1); // IP yang sama tidak ditanyakan dua kali
    }

    public function test_layanan_lokasi_gagal_tidak_mengganggu_halaman(): void
    {
        config(['traffic.geo_url' => 'https://geo.test/{ip}']);
        Http::fake(['geo.test/*' => Http::response('error', 500)]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/')->assertOk();

        $this->assertSame(1, PageView::count());
        $this->assertNull(PageView::first()->city);
    }

    public function test_perangkat_dicatat_dari_referer_utm_dan_user_agent(): void
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';
        $windows = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36';

        $this->withHeaders(['User-Agent' => $iphone, 'Referer' => 'https://www.google.com/'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => $windows])->get('/?utm_source=whatsapp')->assertOk();
        $this->withHeaders(['User-Agent' => $windows, 'Referer' => 'https://l.instagram.com/?u=x'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => $windows, 'Referer' => ''])->get('/')->assertOk(); // header Referer dari request sebelumnya terbawa, jadi dikosongkan

        $this->assertSame(['Google', 'WhatsApp', 'Instagram', 'Langsung'], PageView::orderBy('id')->pluck('source')->all());
        $this->assertSame(['mobile', 'desktop', 'desktop', 'desktop'], PageView::orderBy('id')->pluck('device')->all());
        $this->assertSame(['iPhone', 'Windows (laptop/PC)', 'Windows (laptop/PC)', 'Windows (laptop/PC)'], PageView::orderBy('id')->pluck('platform')->all());
    }

    public function test_dashboard_menampilkan_satu_kartu_traffic_dengan_kota_menu_dan_perangkat(): void
    {
        $career = Career::listed()->firstOrFail();
        // 14.30 WIB = 07.30 UTC
        foreach (range(1, 3) as $i) {
            PageView::create(['visited_at' => now('Asia/Jakarta')->setTime(14, 30)->utc(), 'path' => '/karier/x', 'career_id' => $career->id, 'visitor' => str_repeat((string) $i, 40), 'city' => 'Kota Pekanbaru', 'region' => 'Riau', 'country' => 'ID', 'source' => 'Instagram', 'device' => 'mobile', 'platform' => 'iPhone']);
        }
        PageView::create(['visited_at' => now('Asia/Jakarta')->setTime(14, 5)->utc(), 'path' => '/simulasi/cpns', 'visitor' => str_repeat('9', 40), 'city' => 'Jepara', 'region' => 'Central Java', 'country' => 'ID', 'source' => 'Google', 'device' => 'desktop', 'platform' => 'Windows (laptop/PC)']);

        $admin = User::factory()->create(['role' => 'admin']);
        $res = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $res->assertSee('Traffic pengunjung')->assertSee('Jam ramai')->assertSee('Gratis, Tiket')
            ->assertDontSee('Klik terbanyak per profesi')->assertDontSee('Kunjungan per hari')
            ->assertSee('Pekanbaru, Riau')->assertSee('Jepara, Central Java')
            ->assertSee('14.00')                  // jam tersibuk menurut WIB, bukan UTC
            ->assertDontSee('Asal')->assertDontSee('utm_source')
            ->assertSee('Detail profesi')->assertSee('Simulasi ujian')
            ->assertSee('iPhone')->assertSee('Windows (laptop/PC)')
            ->assertDontSee('Traffic per hari')->assertDontSee('Komposisi paket');
    }

    public function test_tab_dan_rentang_dari_alamat_dipakai_dan_yang_tidak_valid_diabaikan(): void
    {
        PageView::create(['visited_at' => now(), 'path' => '/', 'visitor' => 'a', 'source' => 'Google', 'device' => 'mobile']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.dashboard', ['traffic' => 30, 'tab' => 'menu']))->assertOk()
            ->assertSee('id="tf-t-menu" class="tf-r" value="menu" checked', false);
        $this->actingAs($admin)->get(route('admin.dashboard', ['tab' => 'ngawur']))->assertOk()
            ->assertSee('id="tf-t-kota" class="tf-r" value="kota" checked', false);
    }

    public function test_kartu_gratis_tiket_premium_menghitung_komposisi_pengguna(): void
    {
        $svc = app(\App\Services\Billing\EntitlementService::class);
        $type = \App\Models\ExamType::firstOrFail();
        $base = User::where('role', 'member')->count();

        $premium = User::factory()->create(['role' => 'member']);
        $svc->grantPremium($premium->id, 30);
        $ticket = User::factory()->create(['role' => 'member']);
        $svc->grantExamPass($ticket->id, $type->id);
        $both = User::factory()->create(['role' => 'member']); // Premium + tiket dihitung Premium saja
        $svc->grantPremium($both->id, 30);
        $svc->grantExamPass($both->id, $type->id);
        User::factory()->create(['role' => 'member']);

        $admin = User::factory()->create(['role' => 'admin']);
        $res = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $res->assertSee('Gratis, Tiket')->assertSee('Tiket aktif per simulasi')->assertSee($type->name)
            ->assertSee(($base + 4).' pengguna')
            ->assertSee('4 jatah ujian tersisa'); // 2 tiket x 2 jatah
    }

    public function test_kartu_gratis_tiket_premium_tampil_di_samping_grafik_aktivitas_untuk_staf_juga(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Gratis, Tiket')->assertSee('Tiket aktif per simulasi');
    }

    public function test_satu_ip_dihitung_satu_pengunjung_walau_beda_browser_dan_banyak_halaman(): void
    {
        $ip = ['REMOTE_ADDR' => '203.0.113.50'];
        $this->withServerVariables($ip)->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120')->get('/')->assertOk();
        $this->withServerVariables($ip)->withHeader('User-Agent', 'Mozilla/5.0 (iPhone) Mobile Safari')->get('/harga')->assertOk();
        $this->withServerVariables($ip)->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120')->get('/lowongan')->assertOk();

        $this->assertSame(1, PageView::distinct()->count('visitor'));

        $report = app(\App\Services\Traffic\TrafficReport::class)->summary(7);
        $this->assertSame(1, $report['visitors']);
        $this->assertSame(PageView::count(), $report['views']);
        $this->assertSame(1, $report['peak_visitors']); // jam ramai menghitung orang, bukan jumlah halaman
        $this->assertSame([1, 1, 1], array_column($report['menus'], 'count')); // tiap menu dibuka 1 orang
    }

    public function test_dashboard_tanpa_data_dan_rentang_tidak_valid_tetap_aman(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk()->assertSee('Belum ada kunjungan terekam');
        $this->actingAs($staff)->get(route('admin.dashboard', ['traffic' => 999]))->assertOk();
        $this->actingAs($staff)->get(route('admin.dashboard', ['traffic' => 30]))->assertOk();
    }

    public function test_perintah_prune_menghapus_catatan_lama(): void
    {
        PageView::create(['visited_at' => now()->subDays(120), 'path' => '/', 'visitor' => 'a']);
        PageView::create(['visited_at' => now()->subDays(2), 'path' => '/', 'visitor' => 'b']);

        $this->artisan('traffic:prune')->assertSuccessful();

        $this->assertSame(1, PageView::count());
    }
}
