<?php

namespace App\Support;

/**
 * Menerjemahkan teks tetap di halaman publik (Indonesia -> Inggris) memakai kamus lang/en.json.
 * - Frasa (ada spasi/tanda baca): diganti di mana saja, yang terpanjang didahulukan.
 * - Kata tunggal: hanya diganti bila berdiri sendiri sebagai isi elemen (>Kata<), supaya tidak merusak kelas CSS/URL/skrip.
 * Teks dinamis dari database (nama karier, deskripsi, dll) tidak diubah.
 */
class PhraseTranslator
{
    /** @var array{0: array<string,string>, 1: array<string,string>}|null */
    private static ?array $dict = null;

    public static function translate(string $html): string
    {
        [$phrases, $words] = self::dictionary();
        // Kalimat berangka (angkanya dinamis, jadi tidak bisa jadi kunci kamus) diproses lebih dulu.
        $html = preg_replace(
            ['/Soal (\d+) dari (\d+)/u', '/Soal (\d+)\/(\d+)/u', '/Coba simulasi (\d+) menit/u', '/, (\d+) menit saja\./u', '/(\d+) soal\b/u', '/(\d+) menit\b/u', '/(\d+) pilihan peran/u'],
            ['Question $1 of $2', 'Question $1/$2', 'Try the $1-minute simulation', ', just $1 minutes.', '$1 questions', '$1 minutes', '$1 career roles'],
            $html
        ) ?? $html;
        if ($phrases) {
            $html = strtr($html, $phrases);
        }
        if ($words) {
            $alt = implode('|', array_map(fn ($w) => preg_quote($w, '/'), array_keys($words)));
            $html = preg_replace_callback('/(>\s*)('.$alt.')(\s*<)/u', fn ($m) => $m[1].$words[$m[2]].$m[3], $html) ?? $html;
        }

        // Teks berangka (angkanya dinamis, jadi tidak bisa jadi kunci kamus).
        return preg_replace(
            ['/dari ([\d.,]+) penilaian/u', '/\+(\d+) minggu ini/u', '/sisa (\d+) materi/u', '/(\d+) lowongan\b/u'],
            ['from $1 ratings', '+$1 this week', '$1 lessons left', '$1 jobs'],
            $html
        ) ?? $html;
    }

    /** @return array{0: array<string,string>, 1: array<string,string>} */
    private static function dictionary(): array
    {
        if (self::$dict !== null) {
            return self::$dict;
        }
        $path = lang_path('en.json');
        $raw = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
        $phrases = $words = [];
        foreach ((array) $raw as $id => $en) {
            if (! is_string($id) || ! is_string($en) || $id === '') {
                continue;
            }
            if (preg_match('/^[\p{L}\p{N}-]+$/u', $id)) {
                $words[$id] = $en;
            } else {
                $phrases[$id] = $en;
            }
        }
        // Kata terpanjang dulu agar "Simulasi" tidak mendahului kunci yang lebih panjang.
        uksort($words, fn ($a, $b) => strlen($b) <=> strlen($a));

        return self::$dict = [$phrases, $words];
    }
}
