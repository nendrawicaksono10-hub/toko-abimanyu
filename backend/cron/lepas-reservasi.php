<?php
// OPSIONAL - dijalankan cron setiap 5 menit bila hosting menyediakannya, contoh baris crontab:
//   */5 * * * * php /path/ke/toko-abimanyu/backend/cron/lepas-reservasi.php
//
// Melepas reservasi keranjang yang waktu simpannya habis (stok dikembalikan tepat satu kali).
// Tanpa cron pun aman: pelepasan juga dijalankan di awal setiap permintaan halaman (bootstrap.php).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';

$n = (new App\Controller\KeranjangController())->lepasReservasiKedaluwarsa();
echo date('Y-m-d H:i:s') . " - {$n} item keranjang kedaluwarsa dilepas\n";
