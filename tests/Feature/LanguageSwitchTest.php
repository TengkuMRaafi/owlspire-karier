<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_adalah_indonesia(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="id"', false)->assertSee('Mau latihan yang mana?');
    }

    public function test_pengunjung_luar_indonesia_otomatis_inggris_dan_karier_menonjol(): void
    {
        $this->withHeader('CF-IPCountry', 'US')->get('/')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Practice for the career you want')
            ->assertSee('Indonesia only')
            ->assertSee('sc-grid is-intl', false)
            ->assertDontSee('Mau latihan yang mana?');
    }

    public function test_pengunjung_indonesia_tetap_indonesia(): void
    {
        $this->withHeader('CF-IPCountry', 'ID')->get('/')->assertOk()->assertSee('lang="id"', false)->assertDontSee('is-intl', false);
    }

    public function test_pilihan_manual_menang_atas_deteksi_wilayah(): void
    {
        $this->withHeader('CF-IPCountry', 'US')->withCookie('ui_lang', 'id')->get('/')->assertOk()->assertSee('Mau latihan yang mana?');
        $this->withHeader('CF-IPCountry', 'ID')->withCookie('ui_lang', 'en')->get('/')->assertOk()->assertSee('Practice for the career you want');
    }

    public function test_saklar_menyimpan_cookie_dan_kembali_ke_halaman_asal_beserta_query(): void
    {
        $this->from('http://localhost/simulasi?x=1')->get('/bahasa/en')
            ->assertRedirect('/simulasi?x=1')->assertCookie('ui_lang', 'en');
        $this->get('/bahasa/auto')->assertRedirect('/')->assertCookieExpired('ui_lang');
        $this->get('/bahasa/fr')->assertNotFound();
    }

    public function test_redirect_tidak_keluar_dari_situs(): void
    {
        $this->from('https://contoh-lain.test/jahat')->get('/bahasa/en')->assertRedirect('/');
    }

    public function test_navbar_punya_saklar_dan_footer_diterjemahkan(): void
    {
        $this->withCookie('ui_lang', 'en')->get('/')->assertOk()->assertSee('data-lang-switch', false)->assertSee('Automatic (by region)')->assertSee('Sign up')->assertSee('Frequently asked questions');
    }
}
