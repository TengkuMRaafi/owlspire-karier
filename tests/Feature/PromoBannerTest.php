<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Banner promo melengkung di bawah navbar: angka dan teks bisa diatur admin. */
class PromoBannerTest extends TestCase
{
    use RefreshDatabase;

    /** Form harga dan diskon (bagian Pembayaran): semua paket + bagian banner. */
    private function payload(array $extra = [], ?callable $plans = null): array
    {
        $rows = \App\Models\Plan::all()->mapWithKeys(fn ($p) => [$p->id => ['price' => $p->price, 'is_active' => 1]])->all();
        if ($plans) {
            $rows = $plans($rows);
        }

        return array_merge(['plans' => $rows, 'promo_present' => '1'], $extra);
    }

    public function test_tanpa_diskon_dan_tanpa_pengaturan_manual_banner_tidak_tampil(): void
    {
        $this->get('/')->assertOk()->assertDontSee('pb-bar', false);
    }

    public function test_admin_mengisi_angka_dan_teks_banner_lalu_tampil_di_situs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.plans.prices'), $this->payload([
            'promo_enabled' => '1', 'promo_prefix' => 'Hingga', 'promo_number' => '75%', 'promo_suffix' => 'OFF',
            'promo_headline' => 'Diskon Kilat', 'promo_eyebrow' => 'Penawaran terbaik', 'promo_cta' => 'Beli sekarang', 'promo_tone' => 'violet',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('75%', app(SiteSettings::class)->promoBanner()['number']);

        auth()->logout();
        $this->get('/')->assertOk()
            ->assertSee('pb-bar', false)->assertSee('data-tone="violet"', false)
            ->assertSee('Diskon Kilat')->assertSee('75%')->assertSee('Beli sekarang');
    }

    public function test_banner_manual_dimatikan_kembali_ke_otomatis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.plans.prices'), $this->payload(['promo_number' => '75%']))->assertSessionHasNoErrors();

        // Kolom terisi tetapi kotak centang mati: tidak ada diskon paket, jadi tidak ada banner.
        auth()->logout();
        $this->get('/')->assertOk()->assertDontSee('pb-bar', false);
    }

    public function test_banner_manual_yang_sudah_lewat_waktunya_tidak_tampil_dan_tanpa_tombol_tutup(): void
    {
        $site = app(SiteSettings::class);
        $site->put('promo_banner', ['enabled' => true, 'tone' => 'sunset', 'headline' => 'Diskon Kilat', 'number' => '75%', 'ends_at' => now()->addDay()->toIso8601String()]);
        $this->get('/')->assertOk()->assertSee('pb-bar', false)->assertSee('data-promo-countdown', false)->assertDontSee('data-promo-close', false);

        $site->put('promo_banner', ['enabled' => true, 'tone' => 'sunset', 'headline' => 'Diskon Kilat', 'number' => '75%', 'ends_at' => now()->subHour()->toIso8601String()]);
        $this->get('/')->assertOk()->assertDontSee('pb-bar', false);
    }

    public function test_simpan_diskon_langsung_menampilkan_banner_dengan_angka_yang_sama(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $plan = \App\Models\Plan::where('is_active', true)->where('price', '>', 0)->firstOrFail();

        $res = $this->actingAs($admin)->put(route('admin.plans.prices'), $this->payload([], function (array $rows) use ($plan) {
            $rows[$plan->id] += ['discount_type' => 'percent', 'discount_value' => 35, 'discount_label' => 'Promo Akhir Tahun'];

            return $rows;
        }))->assertSessionHasNoErrors();
        $res->assertSessionHas('status', fn ($m) => str_contains($m, 'Banner promo sudah tampil'));

        auth()->logout();
        $this->get('/')->assertOk()->assertSee('pb-bar', false)->assertSee('Promo Akhir Tahun')->assertSee('35%');
    }

    public function test_banner_tidak_tampil_di_halaman_harga(): void
    {
        $plan = \App\Models\Plan::where('is_active', true)->where('price', '>', 0)->firstOrFail();
        $plan->update(['discount_type' => 'percent', 'discount_value' => 20]);

        $this->get('/')->assertOk()->assertSee('pb-bar', false);
        $this->get(route('billing.index'))->assertOk()->assertDontSee('data-promo-bar', false);
    }

    public function test_form_diskon_tanpa_bagian_banner_tidak_menghapus_banner_manual(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        app(SiteSettings::class)->put('promo_banner', ['enabled' => true, 'tone' => 'violet', 'headline' => 'Diskon Kilat', 'number' => '75%']);

        $rows = \App\Models\Plan::all()->mapWithKeys(fn ($p) => [$p->id => ['price' => $p->price, 'is_active' => 1]])->all();
        $this->actingAs($admin)->put(route('admin.plans.prices'), ['plans' => $rows])->assertSessionHasNoErrors();

        $this->assertSame('75%', app(SiteSettings::class)->promoBanner()['number']);
    }

    public function test_popup_pembuka_dan_pita_tampil_di_landing_page_saat_ada_diskon(): void
    {
        $plan = \App\Models\Plan::where('is_active', true)->where('price', '>', 0)->firstOrFail();
        $plan->update(['discount_type' => 'percent', 'discount_value' => 25, 'discount_label' => 'Promo Kilat']);

        $this->get('/')->assertOk()->assertSee('data-pb-pop', false)->assertSee('data-promo-bar', false)->assertSee('Promo Kilat')->assertSee('25%');
    }

    public function test_diskon_paket_berbeda_banner_menampilkan_yang_terbesar(): void
    {
        $plans = \App\Models\Plan::where('is_active', true)->where('price', '>', 0)->orderBy('id')->take(2)->get();
        $this->assertCount(2, $plans);
        $plans[0]->update(['discount_type' => 'percent', 'discount_value' => 10, 'discount_label' => 'Diskon Kecil']);
        $plans[1]->update(['discount_type' => 'percent', 'discount_value' => 40, 'discount_label' => 'Diskon Besar']);

        $b = app(\App\Services\Billing\Promo::class)->banner();
        $this->assertSame('40%', $b['number']);
        $this->assertSame('Diskon Besar', $b['headline']);
        $this->assertSame('Hingga', $b['prefix']);
    }
}
