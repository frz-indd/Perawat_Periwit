# Catatan Validasi Error Backend – Explore Majaku

Dokumen ini mencatat validasi yang perlu dijalankan di **backend** agar aturan, pesan, dan penempatan error konsisten dengan validasi yang sudah ditampilkan oleh frontend. Validasi frontend hanya untuk kenyamanan pengguna; backend tetap wajib mengulang seluruh validasi karena request dapat dikirim tanpa melalui JavaScript.

## 1. Standar respons error API

Gunakan bentuk JSON yang konsisten untuk seluruh endpoint:

```json
{
  "status": "validation_error",
  "field": "identity",
  "message": "Email/No telepon wajib di isi.",
  "errors": {
    "identity": "Email/No telepon wajib di isi."
  }
}
```

Ketentuan:
- `status`: kode stabil untuk dibaca JavaScript, misalnya `validation_error`, `email_exists`, `phone_exists`, `account_not_found`, `wrong_password`, `rate_limited`, atau `server_error`.
- `field`: nama field frontend yang harus diberi tanda invalid. Gunakan nama yang sama dengan `id`/field yang ditangani JavaScript.
- `message`: pesan yang bisa ditampilkan langsung.
- `errors`: opsional, berisi pesan per field. Jika ada lebih dari satu error, kirim semuanya sekaligus.
- HTTP `422` untuk input tidak valid, `409` untuk data duplikat, `401` untuk kredensial salah/tidak terautentikasi, `404` untuk data/akun tidak ditemukan, `429` untuk pembatasan percobaan, dan `500` untuk kegagalan server.
- Jangan mengirim detail SQL, stack trace, kredensial, atau pesan exception internal ke frontend. Simpan detail teknis melalui `error_log()`.

## 2. Validasi autentikasi pengguna

### A. Registrasi
**Frontend:** `FrontEnd/Js/register.js`, `FrontEnd/Js/auth.js`, form `FrontEnd/auth/Register.php`  
**Backend:** `Backend/api/fungsi_register.php`

| Field/kondisi | Validasi yang tampak di frontend | Validasi backend yang harus dipastikan | Pesan yang disarankan |
|---|---|---|---|
| `identity` kosong | Wajib diisi | `trim()` lalu tolak jika kosong | Email/No telepon wajib di isi. |
| Email | Format email | Validasi `FILTER_VALIDATE_EMAIL`; batasi panjang maksimal 255 karakter | Masukkan alamat email / no telepon yang valid. |
| Nomor telepon | Nomor telepon valid; frontend menormalkan `0...` dan `62...` menjadi `+62...` | Normalisasi spasi, tanda kurung, dan tanda hubung; setelah normalisasi validasi pola `+628...` | Masukkan alamat email / no telepon yang valid. |
| Email sudah digunakan | Ditampilkan pada field identitas | Periksa tabel `user` dan akun OAuth yang terkait; tangani juga unique constraint saat insert | Email sudah terdaftar. Silakan gunakan email lain. |
| Nomor telepon sudah digunakan | Ditampilkan pada field identitas | Periksa `No_telepon`; tangani juga unique constraint saat insert | Nomor telepon sudah terdaftar. Silakan gunakan nomor lain. |
| `password` kosong | Wajib diisi | Tolak string kosong/whitespace | Password wajib di isi. |
| Password kurang dari 8 karakter | Minimal 8 karakter | Periksa panjang minimal 8 karakter | Password harus terdiri dari minimal 8 karakter. |
| `confirmPassword` kosong | Wajib diisi | Tolak jika kosong | Verifikasi password wajib di isi. |
| Konfirmasi berbeda | Harus sama dengan password | Bandingkan secara identik dengan password | Konfirmasi password tidak sesuai. |

**Status pada kode saat diperiksa:** sebagian besar aturan sudah ada di `fungsi_register.php`, termasuk email/telepon duplikat dan konfirmasi password. Pastikan email juga dibatasi maksimal 255 karakter (frontend tidak menetapkan batas ini secara eksplisit) dan konflik unique database dipetakan ke `email_exists` atau `phone_exists`, bukan selalu menjadi `duplicate_conflict` generik.

### B. Login pengguna
**Frontend:** `FrontEnd/Js/login.js`, `FrontEnd/Js/auth.js`, form `FrontEnd/auth/Login.php`  
**Backend:** `Backend/api/fungsi_login.php`

| Field/kondisi | Validasi frontend | Validasi backend yang harus selaras | Pesan yang disarankan |
|---|---|---|---|
| `identity` kosong | Email/No telepon wajib diisi | Tolak jika kosong | Email/No telepon wajib di isi. |
| Identitas berupa email | Format email valid | `FILTER_VALIDATE_EMAIL`, batas panjang yang wajar | Masukkan alamat email yang valid. |
| Identitas berupa telepon | Nomor telepon valid | Normalisasi dan validasi pola `+628...` | Masukkan nomor telepon yang valid. |
| Password kosong | Password wajib diisi | Tolak jika kosong | Password wajib di isi. |
| Akun tidak ditemukan | Tampilkan error pada identitas | Cari berdasarkan email atau nomor telepon | Akun tidak ditemukan. Silakan daftar terlebih dahulu. |
| Password salah | Tampilkan error pada password | Verifikasi hash password | Password yang kamu masukkan salah, silahkan coba lagi. |

**Perbedaan yang perlu diperhatikan:** backend `fungsi_login.php` saat ini menolak password di bawah 8 karakter, sedangkan `login.js` hanya memeriksa apakah password kosong. Tentukan satu aturan yang sama. Jika aturan minimal 8 karakter memang dikehendaki, tambahkan validasi minimal 8 karakter di frontend login; jika tidak, hapus aturan minimal tersebut dari backend login. Jangan sampai pengguna mendapat error backend yang tidak pernah diinformasikan frontend.

### C. Login admin
**Frontend:** `FrontEnd/Js/login.js`/form login admin (periksa form admin yang aktif)  
**Backend:** `Backend/api/admin_login.php`

Validasi backend yang sudah terlihat:
- Metode request harus `POST`.
- `username` dan `password` wajib diisi (HTTP 422).
- Username/password salah dikembalikan sebagai error autentikasi.
- Percobaan berulang dibatasi (HTTP 429).

Catatan penyelarasan:
- Pastikan form admin menampilkan pesan kosong untuk masing-masing field sebelum request dikirim.
- Pesan `rate_limited` harus ditampilkan sebagai pemberitahuan umum, bukan sebagai kesalahan format username/password.
- Jangan membocorkan apakah username tertentu terdaftar ketika autentikasi gagal.

## 3. Lupa password dan ubah password

### A. Lupa password pengguna/admin
**Frontend:** `FrontEnd/Js/user-lupa_password.js`, `FrontEnd/Js/admin-lupa_password.js`  
**Backend:** `Backend/api/admin_forgot_password.php` dan endpoint lupa password pengguna yang dipanggil dari form terkait.

Pesan frontend yang perlu dipertahankan:
- Email kosong atau format tidak valid/tidak terdaftar: `Email tidak valid/tidak terdaftar`.
- Terlalu banyak permintaan: `Terlalu banyak permintaan, coba beberapa saat lagi`.

Backend perlu memvalidasi email, mengembalikan `422` untuk input tidak valid, `404`/respons generik sesuai kebijakan keamanan akun untuk email yang tidak ditemukan, dan `429` untuk rate limit. Jangan mengungkap keberadaan akun jika kebijakan aplikasi mengharuskan respons yang tidak membedakan email terdaftar dan tidak terdaftar.

### B. Ubah password pengguna
**Frontend:** `FrontEnd/pages/edit-password.php`  
**Backend:** `Backend/api/change_password.php`

Validasi yang terlihat di frontend/backend:
- Password lama wajib diisi.
- Password baru wajib diisi.
- Password baru maksimal 255 karakter pada halaman PHP; endpoint API juga harus memiliki batas yang aman dan konsisten.
- Password baru harus memenuhi aturan kompleksitas yang ditampilkan: minimal 8 karakter, huruf besar, huruf kecil, angka, dan karakter khusus.
- Password baru harus berbeda dari password lama.
- Konfirmasi password wajib diisi dan harus sama.
- Password lama harus cocok dengan password tersimpan.
- Batasi percobaan berulang jika mekanisme tersebut digunakan.

**Catatan penting:** `change_password.php` yang diperiksa menerima `currentPassword` dan `newPassword`, tetapi validasi konfirmasi harus dipastikan dilakukan oleh backend juga apabila form mengirim field konfirmasi. Samakan nama field request antara JavaScript dan endpoint.

### C. Ubah password admin
**Frontend:** `FrontEnd/Js/admin-ubah_password.js`  
**Backend:** `Backend/api/admin_change_password.php`

Validasi frontend:
- Password baru wajib diisi.
- Minimal 8 karakter.
- Maksimal 72 byte.
- Konfirmasi password harus sama.

Backend yang diperiksa sudah memiliki pemeriksaan minimal 8 karakter, maksimal 72 byte, kompleksitas huruf besar/kecil/angka/karakter khusus, dan password baru berbeda dari password saat ini. **Pastikan endpoint juga memvalidasi field konfirmasi password** bila dikirim oleh form. Pesan field disarankan menggunakan key `new_password` dan `confirm_password` sesuai kontrak JavaScript.

## 4. Profil pengguna

**Frontend:** `FrontEnd/pages/edit-profil.php`  
**Backend:** endpoint profil yang ditunjuk oleh atribut `data-api-url`/`data-api`.

Validasi frontend yang terlihat:
- Nama lengkap wajib diisi.
- Nama lengkap maksimal 100 karakter.
- Foto hanya JPG/JPEG/PNG.
- Ukuran foto maksimal 10 MB.
- Jika foto tidak sesuai format dan/atau ukuran, tampilkan error pada komponen foto.

Validasi backend wajib:
- Validasi sesi/login sebelum mengubah profil.
- `nama` tidak boleh kosong dan panjang maksimal 100 karakter.
- Periksa MIME sebenarnya (misalnya `finfo`), ekstensi yang diizinkan, ukuran maksimal 10 MB, serta status upload PHP.
- Jangan hanya mempercayai nama file atau `Content-Type` dari browser.
- Simpan file dengan nama yang dibuat server dan cegah path traversal.
- Kembalikan error terstruktur untuk field `nama`, `foto`, atau `api`.

Pesan frontend yang sudah tampak:
- `Nama lengkap wajib diisi.`
- `Nama lengkap maksimal 100 karakter.`
- `Format file ini tidak mendukung, format harus berbentuk JPG, JPEG, PNG`
- `Format file ini tidak mendukung, format harus berbentuk JPG, JPEG, PNG dan batas maksimal ukuran file adalah 10 MB`

## 5. Pencarian dan filter destinasi

**Frontend:** `FrontEnd/pages/kategori.php`, `FrontEnd/pages/hasil_pencarian.php`  
**Backend:** `Backend/api/destinations_search.php`, `Backend/api/wisata_by_category.php` atau endpoint yang dipanggil oleh halaman terkait.

Validasi frontend yang terlihat:
- Kata kunci minimal 2 karakter.
- Budget minimum tidak boleh lebih besar dari budget maksimum.

Backend perlu mengulang validasi:
- Trim kata kunci; jika diisi, minimal 2 karakter.
- Budget harus numerik dan tidak negatif.
- Jika minimum lebih besar dari maksimum, kembalikan `422`.
- Batasi panjang kata kunci dan gunakan prepared statement.
- Pesan: `Masukkan Minimal 2 Karakter` dan `Budget minimum tidak boleh lebih besar dari budget maksimum.`

## 6. Form admin data wisata

**Frontend:** `FrontEnd/Js/admin-form-wisata.js`  
**Backend:** `Backend/api/admin_destinations.php`

Validasi frontend yang terlihat:
- Field wajib pada form harus diisi.
- Nama wisata tidak boleh duplikat.
- Koordinat longitude harus berada pada rentang -180 sampai 180.
- Koordinat latitude harus berada pada rentang -90 sampai 90.
- Validasi peta/koordinat dan foto.
- Harga tiket, harga tiket weekend, dan harga parkir harus numerik serta tidak negatif.
- Foto mengikuti validasi format dan batas ukuran yang diterapkan form.

Backend harus memvalidasi ulang setiap field, termasuk nilai saat update (`PUT`/`_method=PUT`), dan mengembalikan `422` dengan `errors` per field. Nama wisata duplikat dikembalikan sebagai `409` dengan field `nama_wisata`. Koordinat di luar rentang dan harga negatif harus ditolak, bukan disimpan.

## 7. Ulasan destinasi

**Frontend:** `FrontEnd/pages/detail-wisata.php`  
**Backend:** `Backend/api/destination_reviews.php`

Validasi yang tampak pada halaman:
- Sesi pengguna harus valid.
- ID destinasi harus sesuai pola ID proyek (`K`/`M` diikuti minimal lima angka).
- Rating harus berupa nilai yang valid.
- Komentar wajib berisi 1 sampai 500 karakter.

Backend perlu mengulang validasi sesi, ID destinasi, rating (rentang 1–5), dan panjang komentar 1–500 karakter. Jika moderasi kata tidak pantas diterapkan, proses penyensoran dilakukan di backend sebelum komentar disimpan. Kembalikan error dengan field `rating` atau `komentar`.

## 8. Checklist sebelum dianggap selesai

- [ ] Semua validasi frontend yang terkait input juga dijalankan ulang di backend.
- [ ] Nama `field`/key `errors` cocok dengan field yang ditangani JavaScript.
- [ ] Pesan error backend sama atau ekuivalen dengan pesan frontend.
- [ ] Status HTTP dan `status` JSON konsisten.
- [ ] Error duplikat database dipetakan ke field yang benar.
- [ ] Validasi dilakukan sebelum query `INSERT`/`UPDATE`.
- [ ] Semua query menggunakan prepared statement.
- [ ] Error internal hanya masuk log server.
- [ ] Uji request valid, field kosong, format salah, batas minimum/maksimum, duplikat, sesi tidak valid, dan metode HTTP yang salah.

## 9. Catatan ruang lingkup

Dokumen ini adalah catatan audit berdasarkan file frontend/backend yang ada di arsip proyek saat diperiksa. Bagian yang menyebut “perlu dipastikan” atau “perlu diselaraskan” bukan klaim bahwa implementasinya sudah selesai. Sebelum mengubah endpoint, cocokkan kembali URL dan nama field request aktual pada JavaScript yang digunakan halaman tersebut.
