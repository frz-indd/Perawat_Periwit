# Status Online/Offline Pengguna

Fitur ini menampilkan status pengguna di Admin > Pengguna berdasarkan sesi login aktif.

- Saat login email/nomor telepon atau Google berhasil, sesi perangkat dicatat.
- Halaman pengguna mengirim heartbeat setiap 30 detik.
- Status dianggap online jika heartbeat terakhir berumur maksimal 90 detik.
- Logout menghapus kehadiran sesi/perangkat yang logout saja.
- Jika browser ditutup mendadak atau jaringan terputus, sesi akan dianggap offline otomatis setelah 90 detik.
- Admin memperbarui tampilan status setiap 15 detik.
- Status dihitung per sesi/perangkat; perangkat lain yang masih aktif tidak ikut offline.

## Database

Jalankan sekali SQL `database/user_presence_migration.sql` melalui phpMyAdmin pada database aplikasi. Login email/nomor telepon dan Google juga mencoba memastikan tabel tersedia, tetapi migrasi manual diperlukan agar sesi pengguna yang sudah login sebelum pembaruan langsung dapat mulai mengirim heartbeat. Jika pembuatan tabel otomatis gagal karena izin database, migrasi manual wajib dilakukan.

## File yang diubah

- `api/user_presence.php` (baru)
- `api/admin_users.php`
- `api/fungsi_login.php`
- `api/google_callback.php`
- `api/logout.php`
- `../FrontEnd/pages/navbar-profile-session.php`
- `../FrontEnd/admin/admin-resource.php`
- `../FrontEnd/CSS/admin-pengguna.css`
