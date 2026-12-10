# Explore MajaKu — Platform Informasi & Eksplorasi Wisata Majalengka–Kuningan

**Explore MajaKu** adalah platform web untuk menjelajahi destinasi wisata di Majalengka dan Kuningan. Pengunjung dapat mencari destinasi, melihat detail lengkap beserta peta lokasi, membaca dan menulis ulasan, serta menyimpan destinasi favorit. Pengelolaan konten dilakukan melalui panel admin berbasis hak akses (*Role-Based Access Control*).

 Demo: https://perawatperiwit.site.je

---

## Daftar Isi

1. [Fitur Utama](#fitur-utama)
2. [Teknologi](#teknologi)
3. [Struktur Proyek](#struktur-proyek)
4. [Instalasi & Menjalankan](#instalasi--menjalankan)
5. [Panduan Pengguna](#panduan-pengguna)
6. [Dokumentasi Lanjutan](#dokumentasi-lanjutan)
7. [Deployment](#deployment)
8. [Tim Pengembang](#tim-pengembang)

---

## Fitur Utama

### Pengunjung & Pengguna
- **Akses publik:** Beranda, daftar kategori, detail wisata (deskripsi, jam & hari operasional, harga tiket masuk weekday/weekend, harga parkir, fasilitas, peta), dan halaman Tentang tanpa perlu login.
- **Pencarian & filter:** cari berdasarkan nama, wilayah, atau kategori; filter kategori dan jarak.
- **Akun:** registrasi dan login dengan **email atau nomor telepon**, fitur *Remember Me*, login **Google (OAuth 2.0)**, serta **Lupa Password** via verifikasi email.
- **Interaksi:** beri rating bintang dan ulasan (1–500 karakter, satu ulasan per destinasi), simpan destinasi ke **Favorit**, dan kelola profil (foto, data diri, password).

### Panel Administrator
- **Keamanan:** login admin berbasis **JWT**, proteksi akses RBAC, dan Lupa Password Admin via email.
- **Dashboard:** ringkasan statistik destinasi, kategori, dan ulasan.
- **Data Wisata (CRUD):** tambah, lihat, ubah, hapus destinasi lengkap dengan foto, harga tiket, jam/hari operasional, dan koordinat peta.
- **Master data & moderasi:** kelola Kategori, Fasilitas, moderasi Ulasan, lihat daftar Pengguna, serta Profil Admin.

---

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Frontend | PHP, HTML5, CSS, JavaScript, Bootstrap 5, Bootstrap Icons |
| Backend | PHP Native (MySQLi), REST API, JWT (admin), session + CSRF (pengguna) |
| Database | MySQL / MariaDB |
| Integrasi | Google OAuth 2.0, Google Maps (embed), SMTP email |
| Desain | Figma, Draw.io |
| Manajemen & QA | Trello, Qase.io, Postman, Swagger/OpenAPI |
| Deploy | GitHub Actions → FTP (InfinityFree) |

---

## Struktur Proyek

```text
Perawat_Periwit/
├── index.php                # Beranda (entry point)
├── .htaccess                # Routing API, security headers, proteksi file sensitif
├── FrontEnd/
│   ├── pages/               # Halaman publik & pengguna
│   ├── auth/                # Login, register, lupa/ubah password
│   ├── admin/               # Dashboard & halaman admin
│   ├── CSS/  Js/  assets/   # Styling, skrip, gambar & ikon
├── Backend/
│   ├── api/                 # Endpoint REST API
│   ├── database/            # Koneksi, skema SQL, migrasi, seed
│   ├── middleware/          # Autentikasi & moderasi komentar
│   ├── tests/               # Smoke test keamanan
│   └── openapi.yaml         # Spesifikasi API
├── admin/                   # Pintu masuk /admin (redirect ke login/dashboard)
├── uploads/                 # Foto profil pengguna
├── postman/  swagger/       # Koleksi pengujian & dokumentasi API interaktif
├── docs/DOKUMENTASI-FE.md   # Dokumentasi Frontend
├── kontrak-API.md           # Kontrak API
└── CHANGELOG.md
```

---

## Instalasi & Menjalankan

### Prasyarat
- PHP 8.x dengan ekstensi `mysqli`, `curl`, `openssl`
- MySQL / MariaDB
- Apache dengan `mod_rewrite` dan `mod_headers` (XAMPP atau Laragon)

### Langkah

**1. Clone repository**
```bash
git clone https://github.com/frz-indd/Perawat_Periwit.git
```
Letakkan folder di `htdocs` (XAMPP) atau `www` (Laragon).

**2. Siapkan database**
- Buat database baru di MySQL (contoh: `eksplormajaku`).
- Impor `Backend/database/eksplormajaku_export.sql` (instalasi baru).
- Untuk database lama, jalankan file migrasi yang diperlukan di `Backend/database/` satu kali (contoh: `phone_login_migration.sql`, `destination_reviews_migration.sql`, `google_place_id_migration.sql`, `migrations/20261201_add_harga_tiket_weekend.sql`).
- Buat akun admin awal dengan `Backend/database/setup_admin_login.sql`.

**3. Buat file konfigurasi lokal** (file ini diabaikan Git, jangan di-commit)

| Salin dari | Menjadi | Isi |
|---|---|---|
| `Backend/database/database.local.example.php` | `Backend/database/database.local.php` | host, port, nama database, user, password |
| `Backend/google_oauth.local.example.php` | `Backend/google_oauth.local.php` | `client_id`, `client_secret`, `redirect_uri` Google |
| — | `Backend/jwt.local.php` | secret key JWT untuk login admin |

Alternatif: gunakan environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, dan `GOOGLE_MAPS_API_KEY`. API key Maps hanya untuk server; jangan pernah menaruhnya di frontend atau Git.

Untuk login Google di lokal, daftarkan `http://localhost/Perawat_Periwit/Backend/api/google_callback.php` sebagai *Authorized redirect URI* di Google Cloud Console.

**4. Jalankan**
- Aktifkan Apache dan MySQL.
- Buka `http://localhost/Perawat_Periwit/`
- Panel admin: `http://localhost/Perawat_Periwit/admin/`

Panduan lengkap untuk hosting ada di [`Backend/README-hosting.md`](Backend/README-hosting.md).

---

## Panduan Pengguna

### A. Pengunjung (tanpa login)

| Ingin... | Caranya |
|---|---|
| Melihat destinasi | Buka **Beranda**, lalu klik kartu destinasi untuk membuka halaman detail. |
| Menjelajah per kategori | Klik menu **Kategori** di navbar, pilih salah satu: Wisata Alam & Pegunungan, Wisata Air & Curug, Wisata Buatan & Kuliner, atau Wisata Sejarah & Budaya. |
| Mencari wisata | Ketik kata kunci pada kolom pencarian di Beranda, lalu tekan Enter. Pada halaman hasil, persempit dengan filter kategori dan jarak. |
| Melihat informasi lengkap | Di halaman **Detail Wisata** tersedia deskripsi, jam & hari operasional, harga tiket masuk dan parkir, fasilitas, peta lokasi, serta ulasan pengunjung lain. |
| Mengenal platform | Klik menu **Tentang**. |

> Memberi ulasan dan menyimpan favorit memerlukan akun. Jika belum login, sistem akan menampilkan pop-up untuk masuk terlebih dahulu.

### B. Pengguna Terdaftar

**1. Mendaftar**
1. Klik **Login** di pojok kanan atas, lalu pilih daftar/registrasi.
2. Isi **email atau nomor telepon** (format `08xx…`), password, dan konfirmasi password.
3. Password harus minimal 8 karakter dan memuat huruf besar, huruf kecil, angka, serta karakter khusus.
4. Atau pilih **Masuk dengan Google** untuk mendaftar dan login sekaligus.

**2. Login**
- Masukkan email/nomor telepon dan password, lalu klik **Login**.
- Centang **Ingat saya** agar identitas login terisi otomatis di perangkat yang sama (disimpan di browser Anda, bukan di server).

**3. Lupa password**
1. Di halaman login, klik **Lupa password**.
2. Masukkan email akun, lalu cek email untuk tautan verifikasi.
3. Buka tautan tersebut dan buat password baru.

**4. Memberi rating & ulasan**
1. Buka halaman detail destinasi, lalu klik **Tambah Ulasan dan Rating**.
2. Pilih jumlah bintang dan tulis ulasan (maksimal 500 karakter).
3. Klik **Kirim Ulasan**. Satu akun hanya dapat memberi satu ulasan per destinasi.

**5. Menyimpan favorit**
- Klik ikon **Favorit** (hati/bookmark) pada halaman detail. Klik lagi untuk menghapus.
- Semua favorit dapat dilihat di halaman **Profil**, dan dapat dihapus dari sana.

**6. Mengelola profil**
- Klik ikon profil di navbar untuk membuka halaman **Profil**.
- Pilih **Edit Profil** untuk mengubah data dan foto (maks. 10 MB), atau **Ubah Password** untuk mengganti password.
- Klik **Logout** untuk keluar.

### C. Administrator

**1. Masuk**
- Buka `/admin/` atau halaman **Login Admin**, masukkan username dan password admin.
- Lupa password admin: gunakan tautan **Lupa password** di halaman login admin.

**2. Menu panel admin**

| Menu | Fungsi |
|---|---|
| **Dashboard** | Melihat total destinasi, kategori, dan ulasan, serta aktivitas terbaru. |
| **Data Wisata** | Mengelola destinasi: cari, lihat detail, edit, dan hapus. Klik **Tambah** untuk destinasi baru. |
| **Kategori** | Melihat 4 kategori wisata beserta jumlah destinasi di masing-masing kategori. |
| **Fasilitas** | Menambah, mengubah, dan menghapus master fasilitas (parkir, mushola, dll.). |
| **Ulasan** | Melihat dan memoderasi (menghapus) ulasan pengguna. |
| **Pengguna** | Melihat daftar akun pengguna terdaftar dengan pencarian dan pagination. |
| **Profil admin** | Mengubah nama, username, foto, dan password admin. |

**3. Menambah destinasi wisata**
1. Buka **Data Wisata**, lalu klik **Tambah**.
2. Isi nama, wilayah (Majalengka/Kuningan), dan kategori.
3. Isi harga tiket masuk (weekday dan weekend), harga parkir, hari dan jam operasional, serta deskripsi (maks. 500 karakter).
4. Tempel tautan **Google Maps/Embed URL** dan isi **latitude** serta **longitude**.
5. Unggah foto destinasi (JPEG/PNG), lalu simpan.

> Kolom bertanda **\*** wajib diisi. Untuk keamanan, selalu **Logout** setelah selesai, terutama di perangkat bersama.

### D. Pertanyaan Umum

| Masalah | Solusi |
|---|---|
| Login Google gagal | Pastikan konfigurasi Google OAuth sudah diisi dan redirect URI terdaftar di Google Cloud. |
| Tidak bisa memberi ulasan | Pastikan sudah login dan belum pernah mengulas destinasi yang sama. |
| Admin terlempar ke halaman login | Sesi berakhir; login kembali. |
| Foto profil ditolak | Ukuran file melebihi 10 MB. Kecilkan ukuran foto. |

---

## Deployment

Setiap *push* ke branch `main` men-deploy proyek ke InfinityFree melalui GitHub Actions (`.github/workflows/infinity-free.yml`). Kredensial FTP disimpan di GitHub Secrets (`FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`). File konfigurasi lokal (`*.local.php`) tidak ikut ter-deploy dan harus diunggah manual ke server.

---

## Tim Pengembang (Kelompok Perawat Periwit)

| Nama | Peran |
|---|---|
| Nurkhotimah | Project Manager / Scrum Master |
| Ummu Badriyah Mualifah | UI/UX Designer |
| Rifa'ah Fatihatu Sa'adah | Frontend Developer |
| Tiara Salsabila | Frontend Developer |
| Mohammad Fariz Rachman Pratama | Backend Developer |
| Luthfi Baihaqi | Software Quality Assurance |
