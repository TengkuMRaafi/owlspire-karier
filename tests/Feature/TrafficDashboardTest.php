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

    public function test_dashboard_menampilkan_traffic_jam_klik_profesi_dan_kota(): void
    {
        $career = Career::listed()->firstOrFail();
        // 14.30 WIB = 07.30 UTC
        foreach (range(1, 3) as $i) {
            PageView::create(['visited_at' => now('Asia/Jakarta')->setTime(14, 30)->utc(), 'path' => '/karier/x', 'career_id' => $career->id, 'visitor' => str_repeat((string) $i, 40), 'city' => 'Kota Pekanbaru', 'region' => 'Riau', 'country' => 'ID']);
        }
        PageView::create(['visited_at' => now('Asia/Jakarta')->setTime(14, 5)->utc(), 'path' => '/', 'visitor' => str_repeat('9', 40), 'city' => 'Jepara', 'region' => 'Central Java', 'country' => 'ID']);

        $admin = User::factory()->create(['role' => 'admin']);
        $res = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $res->assertSee('Traffic per hari', false)->assertSee('Klik terbanyak per profesi')->assertSee('Kota / Kabupaten')
            ->assertSee($career->name)->assertSee('Pekanbaru, Riau')->assertSee('Jepara, Central Java')
            ->assertSee('14.00-14.59')            // jam tersibuk menurut WIB, bukan UTC
            ->assertDontSee('Komposisi paket');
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
