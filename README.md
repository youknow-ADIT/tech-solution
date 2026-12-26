# Tech Solution - Website Servis Komputer, Laptop & Pasang Jaringan IT

Sistem web profil layanan servis IT, pelacakan status tiket pelanggan, serta dashboard manajemen servis dan konten (CMS) berbasis **PHP Native**, **Bootstrap 5.3**, dan **MySQL / MariaDB** untuk **XAMPP** maupun deployment cloud (`vercel-php`).

**Pembuat / Developer:** **Aditya Pratama** (`250121156-TIF B202`)  
**Repository:** [https://github.com/youknow-ADIT/tech-solution](https://github.com/youknow-ADIT/tech-solution)

---

## Fitur Utama Website & Sistem

### 1. Halaman Publik & Pengalaman Pengguna (`index.php` & lainnya)
- **7 Menu Utama Jelas + Tombol Login**: Beranda (`index.php`), Daftar Paket (`katalog.php`), Booking Servis (`layanan.php`), Cek Servis (`tracking.php`), Cek Garansi (`garansi.php`), Tips & Artikel (`blog.php`), dan Kontak (`kontak.php`).
- **Dual Mode (Light & Dark Mode)**: Mendukung mode terang dan mode gelap Nordic Mineral Teal secara menyeluruh di halaman publik, halaman login, maupun seluruh panel admin (tersimpan di browser dan sinkron otomatis dengan atribut tema Bootstrap 5.3).
- **Katalog & Estimasi Biaya (`katalog.php`)**: Filter kategori interaktif (*Laptop & PC, Upgrade SSD / RAM, Jaringan & WiFi*) beserta pencarian layanan secara langsung.
- **Booking Servis Online + Foto Kondisi Unit (`layanan.php`)**: Pelanggan dapat mendaftarkan perbaikan atau jadwal pemasangan jaringan, memilih paket otomatis, mengunggah foto kondisi perangkat (`PNG`, `JPG`, `WEBP` maks 3 MB), dan langsung memperoleh nomor tiket unik (`SRV-YYYYMM-XXXX`).
- **Cek Status Servis 5 Tahap + Form Ulasan (`tracking.php`)**:
  - Lacak menggunakan Kode Tiket atau Nomor WhatsApp (mendukung variasi awalan `08xx` / `628xx` / `+628xx`).
  - Menampilkan progress 5 tahap (*Masuk, Dicek, Dikerjakan, Diuji, Selesai*), tindakan teknisi, perkiraan biaya, foto unit, dan tombol **Cetak Nota Tanda Terima**.
  - Jika status servis sudah **Selesai**, tersedia form **Pilih 5 Bintang klik langsung** dan komentar pelanggan yang masuk ke antrian moderasi admin.
- **Cek Masa Garansi (`garansi.php`)**: Memeriksa status garansi servis 30 hari dari tanggal selesai dan mencetak ulang nota resmi.
- **Tips & Artikel Edukasi Berfoto (`blog.php`)**: Daftar artikel dan detail bacaan dengan foto bukti/cover (mendukung upload file maupun link gambar eksternal) serta tombol filter topik dinamis sesuai isi database.
- **Mitra Kerja Sama & Rating Pelanggan (`index.php#mitra`, `index.php#ulasan`)**: Menampilkan daftar instansi/perusahaan mitra lengkap dengan logo perusahaan serta ringkasan rating & ulasan pelanggan di atas footer.
- **Kontak, WhatsApp & Peta Google Maps (`kontak.php`)**: Informasi alamat workshop, jam buka, jalur chat WhatsApp terpisah (Servis PC/Laptop vs Pasang WiFi/LAN), floating WhatsApp popover, dan sematan **Google Maps** interaktif.

### 2. Dashboard Petugas IT & Admin CMS
- **Keamanan Login & Sesi (`login.php`, `auth.php`)**: Verifikasi password hash **Bcrypt**, regenerasi ID sesi saat login (`session_regenerate_id(true)`), kontrol akses berbasis role (`admin` dan `teknisi`), prepared statements MySQL, serta proteksi **CSRF Token** di seluruh formulir `POST`.
- **Menu Laporan Servis IT (`laporan.php`)**:
  - Statistik KPI dashboard (total servis masuk, kategori komputer, proyek jaringan, servis selesai, dan total biaya selesai).
  - Filter berdasarkan kata kunci, kategori, status pengerjaan, dan rentang tanggal (`Dari Tgl` - `Sampai Tgl`).
  - CRUD servis masuk lengkap dengan upload/pratinjau foto kondisi perangkat.
  - Tombol aksi modern (`.action-dock`): Lihat Tracking Pelanggan, **Kabari Pelanggan via WhatsApp** (template pesan otomatis berisi kode tiket, perangkat, status, dan biaya), Update Progres, Cetak Nota/Rekap A4 (`cetak_laporan.php`), dan Hapus Data.
  - **Export Excel (CSV)** sesuai filter aktif dengan UTF-8 BOM.
- **Isi Konten Website / CMS (`kelola_konten.php` - Khusus Admin)**:
  1. **Daftar Paket**: Tambah, edit, sembunyikan, dan hapus paket servis & harga.
  2. **Tips & Artikel**: Tulis dan kelola artikel edukasi lengkap dengan upload foto atau URL gambar + pratinjau thumbnail.
  3. **Rating & Ulasan**: Kelola ulasan menggunakan pemilih 5 bintang klik langsung dan tombol 1-klik **Setujui / Sembunyikan** untuk ulasan kiriman pelanggan dari halaman Cek Servis.
  4. **Mitra Kerja Sama**: Tambah/edit instansi mitra lengkap dengan upload logo (`PNG`, `JPG`, `WEBP`, `SVG`) atau URL logo.
  5. **Tanya Jawab (FAQ)**: Kelola pertanyaan yang sering diajukan untuk Beranda dan halaman Booking.
  6. **Kontak & Jam Buka**: Ubah nama workshop, nomor WhatsApp/telepon, email, alamat, link Google Maps, dan URL embed peta secara terpusat.
- **Kelola Akun Petugas (`users.php` - Khusus Admin)**: Manajemen akun Administrator IT dan Teknisi IT.

---

## Akun Login Default

| Role | Username | Password |
|---|---|---|
| **Administrator IT** | `admin` | `admin123` |
| **Teknisi IT** | `teknisi` | `teknisi123` |

---

## Cara Menjalankan di XAMPP

1. Buka **XAMPP Control Panel** lalu klik **Start** pada modul **Apache** dan **MySQL**.
2. Pastikan folder proyek berada di `C:\xampp\htdocs\Tech Solution`.
3. Buka browser dan akses:
   - Website Utama: `http://localhost/Tech%20Solution/`
   - Daftar Paket & Harga: `http://localhost/Tech%20Solution/katalog.php`
   - Booking Servis Online: `http://localhost/Tech%20Solution/layanan.php`
   - Cek Status Servis: `http://localhost/Tech%20Solution/tracking.php`
   - Cek Masa Garansi: `http://localhost/Tech%20Solution/garansi.php`
   - Tips & Artikel: `http://localhost/Tech%20Solution/blog.php`
   - Kontak Workshop: `http://localhost/Tech%20Solution/kontak.php`
   - Login Petugas / Admin: `http://localhost/Tech%20Solution/login.php`
4. **Auto-Installer & Auto-Migrasi Database**: Saat pertama kali dibuka dengan MySQL aktif, sistem otomatis membuat database `servis_it_db`, seluruh tabel, data contoh servis, paket, artikel berfoto, mitra berlogo, FAQ, dan ulasan. File [database.sql](database.sql) juga tersedia jika ingin import manual lewat phpMyAdmin.

---

&copy; 2026 Tech Solution. Aditya Pratama - 250121156-TIF B202.
