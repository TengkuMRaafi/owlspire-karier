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

        // Pesan dinamis yang memuat nama/nomor (dikerjakan setelah kamus, jadi pesan statis sudah terterjemah).
        $n = '([^<>\n]{1,80}?)';
        $g = '([^<>\n.]{1,60}?)';
        $rules = [
            "/Akun $n ditangguhkan dan dikeluarkan dari semua perangkat\\./u" => 'Account $1 suspended and logged out of all devices.',
            "/Akun $n dihapus\\./u" => 'Account $1 deleted.',
            "/Akun $n diperbarui\\./u" => 'Account $1 updated.',
            "/Penangguhan $n dicabut\\./u" => 'Suspension of $1 lifted.',
            "/Karier $n dihapus\\./u" => 'Career $1 deleted.',
            "/Skill $n dihapus\\./u" => 'Skill $1 deleted.',
            "/Skill $n diperbarui\\./u" => 'Skill $1 updated.',
            "/Skill $n ditambahkan\\./u" => 'Skill $1 added.',
            "/Pesanan $n dilunasi dan tiket sudah diberikan\\./u" => 'Order $1 paid and the ticket has been given.',
            "/Pesanan $n ditolak\\./u" => 'Order $1 rejected.',
            "/Tiket simulasi diberikan kepada $n\\./u" => 'Simulation ticket given to $1.',
            "/Kamu masuk sebagai $n\\. Pakai tombol di atas halaman untuk kembali\\./u" => 'You are logged in as $1. Use the button at the top of the page to go back.',
            "/$n dijadikan karier targetmu\\. Skor kesiapan muncul di dashboard\\./u" => '$1 is now your target career. The readiness score appears on the dashboard.',
            "/Email tes dikirim ke $n\\. Cek inbox \\(dan folder spam\\)\\./u" => 'Test email sent to $1. Check your inbox (and spam folder).',
            '/Aksi diterapkan ke (\\d+) akun/u' => 'Action applied to $1 accounts',
            '/Broadcast masuk antrean: (\\d+) email dikirim bertahap\\./u' => 'Broadcast queued: $1 emails are sent gradually.',
            "/Paket $n diperbarui\\. Harga baru berlaku untuk pesanan berikutnya\\./u" => 'Plan $1 updated. The new price applies to the next orders.',
            "/Pemakaian harian $n direset\\. Jatah Asisten AI, Wawancara AI, dan Analisis CV terisi penuh lagi\\./u" => 'Daily usage of $1 reset. AI Assistant, AI Interview, and CV Analysis quotas are full again.',
            "/Link verifikasi baru sudah dikirim ke $n\\./u" => 'A new verification link has been sent to $1.',
            "/$g dihapus\\./u" => '$1 deleted.',
            "/$g diperbarui\\./u" => '$1 updated.',
        ];
        $html = preg_replace(array_keys($rules), array_values($rules), $html) ?? $html;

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
