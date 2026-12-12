# Menyiapkan Backend di Hosting

Upload isi folder `Backend` ke folder `Backend` di document root hosting. Struktur yang digunakan aplikasi:

```text
Backend/
  api/
  database/
  vendor/                 # dibuat oleh Composer untuk Google OAuth
```

## Database

1. Buat database MySQL/MariaDB dan user database melalui panel hosting, lalu berikan user tersebut akses ke database.
2. Impor `database/eksplormajaku_export.sql` untuk instalasi baru. Untuk database yang sudah berisi data, jangan impor ulang dump ini karena dump membuat ulang tabel.
3. Setelah impor dump, jalankan `database/user_preference_migration.sql` dan `database/user_onboarding_migration.sql`. Keduanya diperlukan untuk onboarding pengguna baru; tabel onboarding juga diperlukan agar pendaftaran manual dan Google tidak gagal.
4. Jalankan `database/google_oauth.sql` jika tabel `user_oauth_account` belum ada atau kolom `user.Password` belum memperbolehkan `NULL`.
5. Untuk database lama, jalankan migration tambahan yang diperlukan satu kali: `database/phone_login_migration.sql` bila kolom `No_telepon` belum ada; `database/phone_only_registration_migration.sql` bila kolom itu sudah ada tetapi `Email` masih `NOT NULL`; dan `database/google_place_id_migration.sql` untuk menambahkan Place ID Google Maps.
6. File onboarding memakai `USE eksplormajaku;`. Jika nama database berbeda, ubah nama database pada baris tersebut sebelum menjalankan migration.
7. Salin `database/database.local.example.php` menjadi `database/database.local.php`, lalu isi host, port, nama database, user, dan password dari panel hosting.
8. Upload `database/database.local.php` secara terpisah. File ini diabaikan Git dan akses web langsung ke file konfigurasi maupun file SQL diblokir oleh `.htaccess`.
9. Jalankan `database/chat_messages_migration.sql` satu kali pada database aplikasi untuk membuat tabel chat.

## Secret login admin

- Login admin memerlukan secret acak minimal 32 byte. Jika panel hosting menyediakan environment variable PHP, atur `JWT_SECRET` di sana. Jika tidak, buat/unggah file `Backend/jwt.local.php` langsung ke server dengan format berikut:

  ```php
  <?php
  return ['jwt_secret' => 'GANTI_DENGAN_SECRET_ACAK_MINIMAL_32_BYTE'];
  ```

- Secret dapat dibuat secara lokal dengan `openssl rand -hex 32` (hasil 64 karakter). Simpan nilai itu hanya di file server; jangan commit atau kirim secret melalui chat.
- Jika memakai FTP Deployment GitHub Actions, file ini tidak ikut terunggah karena dikecualikan. Unggah manual melalui File Manager/FTP ke folder `Backend` yang sama dengan `jwt.php` (contoh: `htdocs/perawat_periwit/Backend/jwt.local.php` jika aplikasi ada di subfolder). Aturan `.htaccess` di `Backend` memblokir akses web langsung ke file ini.
- Jika secret berubah, semua token admin yang sudah diterbitkan menjadi tidak berlaku dan admin perlu login kembali.

## Chat pengguna dan admin

- Tombol chat mengambang otomatis tampil di kanan bawah pada halaman pengguna dan admin setelah sesi/token login terdeteksi. Pengguna juga dapat membuka halaman penuh lewat **Profil → Chat dengan Admin**; admin dapat membuka **Dashboard Admin → Chat**.
- Setiap room diikat ke `Id_user` yang tetap unik meskipun beberapa pengguna memakai nama atau email mirip. Nama dan email akun dipakai sebagai label room di halaman admin; skema standar proyek ini tidak mempunyai kolom username pengguna.
- Pesan disimpan di MySQL. Antarmuka memperbarui percakapan dengan polling berkala, sehingga tidak memerlukan WebSocket atau proses latar belakang yang tidak tersedia di InfinityFree.
- Jika endpoint menyatakan tabel chat belum tersedia, jalankan migration di atas pada database yang sama dengan konfigurasi aplikasi.

Jika hosting mendukung environment variables PHP, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS` dapat dipakai sebagai pengganti nilai dari file konfigurasi. Environment variables akan lebih diprioritaskan.

## Google OAuth

Untuk domain produksi, daftarkan aplikasi OAuth bertipe **Web application** di Google Cloud Console. Masukkan URL berikut pada **Authorized redirect URIs** (harus persis, termasuk HTTPS dan path):

```text
https://perawatperiwit.site.je/Backend/api/google_callback.php
```

Kemudian salin **Client ID** dan **Client Secret** dari Google Cloud ke environment variables `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`, atau unggah file `Backend/google_oauth.local.php` secara manual ke server dengan isi:

```php
<?php
return [
  "client_id" => "CLIENT_ID_DARI_GOOGLE_CLOUD",
  "client_secret" => "CLIENT_SECRET_DARI_GOOGLE_CLOUD",
  "redirect_uri" => "https://perawatperiwit.site.je/Backend/api/google_callback.php"
];
```

Jika menggunakan File Manager/FTP, letakkan file di folder `Backend` yang sama dengan `google_oauth.local.example.php`. File konfigurasi ini diabaikan Git dan dikecualikan dari GitHub Actions; jangan commit atau membagikan Client Secret. Jika layar consent OAuth masih berstatus **Testing**, tambahkan akun Google yang akan mencoba login sebagai **Test user**, atau publikasikan aplikasi sesuai aturan Google. `Backend/vendor` opsional.

## Rating dan ulasan Google Maps

1. Aktifkan **Places API (New)** dan billing pada project Google Cloud.
2. Sediakan `GOOGLE_MAPS_API_KEY` sebagai environment variable server. Batasi key ke Places API dan, jika hosting mendukungnya, ke IP server. Jangan masukkan key ke HTML, JavaScript, atau repositori.
3. Setelah migrasi dijalankan, admin dapat mengisi Google Place ID pada form destinasi. Place ID saja tidak mengaktifkan integrasi; key dan API harus tersedia.
4. Hanya rating dan jumlah penilaian yang diminta ketika halaman detail dibuka. Komentar Google Maps tidak diambil. Respons Google tidak disimpan atau di-cache oleh aplikasi, dan rating ditampilkan terpisah dari ulasan manual situs.

Jika Place ID atau konfigurasi API belum tersedia, halaman detail menampilkan status bahwa data Google belum tersedia.

## Setelah upload

- Pastikan PHP hosting menyediakan ekstensi `mysqli`, `curl`, dan `openssl`.
- Buka halaman utama serta uji registrasi, login, dan endpoint API.
- Jika koneksi database gagal, periksa error log PHP hosting; pesan koneksi tidak ditampilkan kepada pengunjung.
