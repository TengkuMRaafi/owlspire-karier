<?php

namespace App\Support;

/**
 * Bahasa tampilan situs (id/en). Sengaja TERPISAH dari locale aplikasi Laravel (tetap "id" untuk pesan validasi, tanggal, dll),
 * karena lang/en belum punya berkas validasi. Diisi oleh middleware SetLocale.
 */
class UiLang
{
    public const LANGS = ['id', 'en'];

    public static function current(): string
    {
        $lang = request()->attributes->get('ui_lang');

        return in_array($lang, self::LANGS, true) ? $lang : 'id';
    }

    public static function isEn(): bool
    {
        return self::current() === 'en';
    }

    /** Pilihan manual pengunjung (cookie), atau null bila memakai deteksi otomatis. */
    public static function manual(): ?string
    {
        $c = request()->attributes->get('ui_lang_manual');

        return in_array($c, self::LANGS, true) ? $c : null;
    }
}
