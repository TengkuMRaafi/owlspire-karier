<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu Pembayaran di sidebar admin (di bawah Broadcast): harga, diskon, dan banner promo. */
class PaymentsMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_membuka_menu_pembayaran_berisi_harga_diskon_dan_banner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.payments'))->assertOk()
            ->assertSee('Atur harga dan diskon')->assertSee('Banner promo')->assertSee('Simpan harga dan diskon');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Pembayaran')->assertSee(route('admin.payments'), false);
    }

    public function test_pengaturan_tidak_lagi_memuat_bagian_pembayaran_dan_staf_tidak_bisa_membukanya(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk()->assertDontSee('Atur harga dan diskon');

        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->get(route('admin.payments'))->assertForbidden();
    }
}
