<?php

/*
 * Statistik traffic di dashboard admin: kunjungan per hari dan jam, klik terbanyak per profesi, dan kota/kabupaten pengunjung.
 * Yang disimpan hanya hash pengunjung (bukan IP asli), halaman, dan kota hasil perkiraan IP.
 */
return [
    'enabled' => (bool) env('TRAFFIC_TRACKING', true),

    // Jam di dashboard memakai zona waktu ini (aplikasi sendiri menyimpan waktu dalam UTC).
    'timezone' => env('TRAFFIC_TIMEZONE', 'Asia/Jakarta'),

    // Layanan pencari lokasi dari IP; {ip} diganti alamat IP. Bawaan ipwho.is (HTTPS, tanpa kunci).
    // Alternatif: http://ip-api.com/json/{ip}  (gratis hanya lewat HTTP). Kosongkan untuk mematikan fitur kota/kabupaten.
    'geo_url' => env('TRAFFIC_GEO_URL', 'https://ipwho.is/{ip}'),

    // Catatan kunjungan yang lebih tua dari ini dihapus otomatis (php artisan traffic:prune, dijadwalkan harian).
    'retention_days' => (int) env('TRAFFIC_RETENTION_DAYS', 90),
];
