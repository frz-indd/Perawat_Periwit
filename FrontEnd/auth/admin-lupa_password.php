<?php
// Halaman lupa password admin menggunakan tampilan form Buat Password Baru,
// dengan Username sebagai identitas akun (bukan Email).
// Halaman user tidak diubah.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require __DIR__ . '/admin-ubah_password.php';
