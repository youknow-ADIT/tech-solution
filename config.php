<?php
/**
 * Konfigurasi Koneksi Database XAMPP (MySQL)
 * Project: Website Jasa Servis Komputer & Jaringan
 */

// Konfigurasi error reporting & zona waktu Indonesia Barat (WIB)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Matikan display warning mentah agar UI tetap bersih
date_default_timezone_set('Asia/Jakarta');

// 0. Ambil konfigurasi (Prioritaskan Environment Variables Vercel/Cloud, lalu .env lokal, lalu default XAMPP)
$env_file = __DIR__ . '/.env';
$env_data = [];
if (file_exists($env_file)) {
    $env_lines = @file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($env_lines) {
        foreach ($env_lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($env_key, $env_val) = explode('=', $line, 2);
                $env_data[trim($env_key)] = trim($env_val);
            }
        }
    }
}

function getEnvVal($key, $default = '', $env_data = []) {
    $val = getenv($key);
    if ($val !== false && $val !== '') return $val;
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') return $_ENV[$key];
    if (isset($env_data[$key]) && $env_data[$key] !== '') return $env_data[$key];
    return $default;
}

$db_host = getEnvVal('DB_HOST', '127.0.0.1', $env_data);
$db_port = intval(getEnvVal('DB_PORT', '3306', $env_data));
$db_user = getEnvVal('DB_USER', 'root', $env_data);
$db_pass = getEnvVal('DB_PASS', '', $env_data);
$db_name_raw = getEnvVal('DB_NAME', 'servis_it_db', $env_data);
$db_name = preg_replace('/[^a-zA-Z0-9_]/', '', $db_name_raw) ?: 'servis_it_db';
$db_ssl  = getEnvVal('DB_SSL', '', $env_data);

// Deteksi apakah koneksi memerlukan enkripsi TLS/SSL (TiDB Cloud atau flag DB_SSL=true)
$use_ssl = ($db_ssl === 'true') || ($db_port === 4000) || (strpos($db_host, 'tidbcloud.com') !== false);

function getDbConnection($host, $user, $pass, $db, $port, $use_ssl) {
    if ($use_ssl) {
        $c = mysqli_init();
        if ($c) {
            $c->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
            $c->ssl_set(NULL, NULL, NULL, NULL, NULL);
            @$c->real_connect($host, $user, $pass, $db, $port, NULL, MYSQLI_CLIENT_SSL);
            return $c;
        }
    }
    return @new mysqli($host, $user, $pass, $db, $port);
}

try {
    // 1. Coba hubungkan ke database
    mysqli_report(MYSQLI_REPORT_OFF); // Nonaktifkan exception crash agar error terhandle dengan ramah
    $conn = getDbConnection($db_host, $db_user, $db_pass, $db_name, $db_port, $use_ssl);

    // 2. Jika database belum ada (error 1049), buat database otomatis
    if ($conn->connect_errno == 1049) {
        $init_conn = getDbConnection($db_host, $db_user, $db_pass, '', $db_port, $use_ssl);
        if ($init_conn->connect_error) {
            tampilkanErrorKoneksi($init_conn->connect_error);
        }

        // Buat database
        $init_conn->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $init_conn->close();

        // Hubungkan kembali
        $conn = getDbConnection($db_host, $db_user, $db_pass, $db_name, $db_port, $use_ssl);
    } elseif ($conn->connect_error) {
        tampilkanErrorKoneksi($conn->connect_error);
    }

    $conn->set_charset("utf8mb4");

    // 3. Inisialisasi tabel jika belum ada
    initDatabaseTables($conn);

    // 4. Muat pengaturan kontak & identitas workshop dari database
    $site_cfg = loadSiteSettingsMap($conn);
    if (!defined('TECH_BRAND_NAME')) define('TECH_BRAND_NAME', $site_cfg['brand_name'] ?? 'TECH SOLUTION');
    if (!defined('TECH_ADDRESS')) define('TECH_ADDRESS', $site_cfg['alamat'] ?? 'Tanjung Morawa - Sumatera Utara');
    if (!defined('TECH_PHONE_DISPLAY')) define('TECH_PHONE_DISPLAY', $site_cfg['telepon'] ?? '0813 6030 6866');
    if (!defined('TECH_WHATSAPP_NUMBER')) define('TECH_WHATSAPP_NUMBER', $site_cfg['whatsapp'] ?? '6281360306866');
    if (!defined('TECH_EMAIL')) define('TECH_EMAIL', $site_cfg['email'] ?? 'aditya.pratama@pelitanusantara.ac.id');
    if (!defined('TECH_HOURS')) define('TECH_HOURS', $site_cfg['jam_buka'] ?? 'Senin - Sabtu: 08:30 - 20:00 WIB');
    if (!defined('TECH_MAPS_LINK')) define('TECH_MAPS_LINK', $site_cfg['maps_link'] ?? 'https://maps.google.com/?q=Tanjung+Morawa,+Sumatera+Utara');
    if (!defined('TECH_MAPS_EMBED')) define('TECH_MAPS_EMBED', $site_cfg['maps_embed'] ?? 'https://maps.google.com/maps?q=Tanjung+Morawa,+Sumatera+Utara&t=&z=14&ie=UTF8&iwloc=&output=embed');

} catch (Exception $e) {
    tampilkanErrorKoneksi($e->getMessage());
}

/**
 * Tampilan pesan error yang informatif dan ramah jika MySQL belum aktif
 */
function tampilkanErrorKoneksi($pesan_error) {
    $is_vercel = !empty(getenv('VERCEL')) || !empty($_ENV['VERCEL']);
    
    $solusi = $is_vercel 
        ? "<li>Buka dashboard proyek Anda di <strong>Vercel &rarr; Settings &rarr; Environment Variables</strong>.</li>
           <li>Pastikan Anda telah mengisi variabel database cloud (<strong>DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT</strong>).</li>
           <li>Ingat bahwa Vercel tidak dapat mengakses <code>127.0.0.1</code> laptop Anda, gunakan Cloud MySQL seperti <strong>TiDB Cloud</strong> atau <strong>Aiven</strong>.</li>
           <li>Redeploy proyek setelah menambahkan Environment Variables.</li>"
        : "<li>Buka aplikasi <strong>XAMPP Control Panel</strong>.</li>
           <li>Pastikan modul <strong>MySQL</strong> sudah diklik <strong>Start</strong> (berwarna hijau).</li>
           <li>Jika MySQL sempat crash, pastikan tidak ada port conflict dengan aplikasi lain di port 3306.</li>
           <li>Refresh / muat ulang halaman ini (F5).</li>";

    die("
    <div style='font-family: Arial, sans-serif; max-width: 650px; margin: 60px auto; padding: 25px; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; box-shadow: 0 4px 15px rgba(0,0,0,0.05);'>
        <h3 style='margin-top:0;'>⚠️ Koneksi Database Belum Terhubung</h3>
        <p><strong>Pesan Sistem:</strong> " . htmlspecialchars($pesan_error) . "</p>
        <hr style='border:0; border-top:1px solid #fecdd3; margin: 15px 0;'>
        <p><strong>Panduan Solusi:</strong></p>
        <ol style='padding-left: 20px; line-height: 1.6;'>
            $solusi
        </ol>
    </div>
    ");
}

/**
 * Fungsi untuk inisialisasi tabel otomatis jika belum ada di database
 */
function initDatabaseTables($conn) {
    // Tabel Users
    $table_users = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `nama_lengkap` VARCHAR(100) NOT NULL,
        `role` ENUM('admin', 'teknisi') NOT NULL DEFAULT 'teknisi',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->query($table_users);

    // Tabel Laporan Servis IT
    $table_servis = "CREATE TABLE IF NOT EXISTS `laporan_servis` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `kode_tiket` VARCHAR(30) NOT NULL UNIQUE,
        `nama_pelanggan` VARCHAR(100) NOT NULL,
        `no_hp` VARCHAR(20) NOT NULL,
        `alamat` TEXT NULL,
        `jenis_layanan` ENUM('Komputer', 'Jaringan') NOT NULL,
        `tipe_perangkat` VARCHAR(100) NOT NULL,
        `keluhan` TEXT NOT NULL,
        `tindakan` TEXT NULL,
        `biaya` DECIMAL(12,2) DEFAULT 0,
        `status` VARCHAR(50) NOT NULL DEFAULT 'Diserahkan',
        `teknisi_nama` VARCHAR(100) DEFAULT 'Belum Ditentukan',
        `tanggal_masuk` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `tanggal_selesai` DATETIME NULL,
        `catatan` TEXT NULL,
        `foto_unit` VARCHAR(255) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->query($table_servis);

    // Migrasi otomatis: Pastikan kolom status bertipe VARCHAR dan foto_unit tersedia
    $col_check = $conn->query("SHOW COLUMNS FROM `laporan_servis` LIKE 'status'");
    if ($col_check && $col_info = $col_check->fetch_assoc()) {
        if (stripos($col_info['Type'], 'enum') !== false) {
            $conn->query("ALTER TABLE `laporan_servis` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'Diserahkan'");
        }
    }
    $col_foto = @$conn->query("SHOW COLUMNS FROM `laporan_servis` LIKE 'foto_unit'");
    if ($col_foto && $col_foto->num_rows === 0) {
        @$conn->query("ALTER TABLE `laporan_servis` ADD COLUMN `foto_unit` VARCHAR(255) NULL AFTER `catatan`");
    }

    // Cek apakah user admin default sudah ada
    $check_user = $conn->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
    if ($check_user && $check_user->num_rows == 0) {
        $hash_admin = password_hash('admin123', PASSWORD_BCRYPT);
        $hash_teknisi = password_hash('teknisi123', PASSWORD_BCRYPT);

        $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)");
        
        $u1 = 'admin'; $n1 = 'Administrator IT'; $r1 = 'admin';
        $stmt->bind_param("ssss", $u1, $hash_admin, $n1, $r1);
        $stmt->execute();

        $u2 = 'teknisi'; $n2 = 'Teknisi Jaringan & Komputer'; $r2 = 'teknisi';
        $stmt->bind_param("ssss", $u2, $hash_teknisi, $n2, $r2);
        $stmt->execute();
        $stmt->close();

        // Masukkan data contoh servis awal
        $sample_data = "INSERT INTO `laporan_servis` 
            (`kode_tiket`, `nama_pelanggan`, `no_hp`, `alamat`, `jenis_layanan`, `tipe_perangkat`, `keluhan`, `tindakan`, `biaya`, `status`, `teknisi_nama`, `tanggal_masuk`, `tanggal_selesai`) 
            VALUES
            ('SRV-202610-001', 'Budi Santoso', '081234567890', 'Jl. Merdeka No. 12', 'Komputer', 'PC Desktop Core i7', 'Komputer sering mati mendadak saat render video dan bluescreen error', 'Ganti pasta thermal processor, pembersihan debu heatsink & ganti RAM 16GB', 350000, 'Selesai', 'Teknisi Jaringan & Komputer', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 1 DAY),
            ('SRV-202610-002', 'Klinik Sehat Medika', '085712345678', 'Jl. Sudirman Kav. 5', 'Jaringan', 'Router MikroTik RB750Gr3 + 3 Switch', 'Koneksi internet kantor sering RTO, antar ruangan tidak bisa cetak ke printer sharing', 'Konfigurasi ulang MikroTik, routing subnet LAN, crimping 4 kabel UTP Cat6 baru', 750000, 'Selesai', 'Teknisi Jaringan & Komputer', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY),
            ('SRV-202610-003', 'PT. Maju Logistik', '082198765432', 'Kawasan Industri Blok B', 'Jaringan', 'Access Point Ruijie & Switch PoE', 'Perluasan jaringan WiFi untuk gudang logistik baru area 400m2', 'Penarikan kabel STP outdoor 80 meter, setup 2 unit AP Reyee PoE & manajemen SSID tamu', 1200000, 'Sedang Dikerjakan', 'Teknisi Jaringan & Komputer', NOW() - INTERVAL 1 DAY, NULL),
            ('SRV-202610-004', 'Rina Anggraini', '081377889900', 'Perumahan Griya Indah D-4', 'Komputer', 'Laptop Asus ROG Strix', 'Layar blank hitam setelah booting, kipas berputar kencang', 'Pengecekan chipset VGA dan fleksibel LCD, menunggu persetujuan pergantian sparepart', 150000, 'Menunggu Sparepart', 'Belum Ditentukan', NOW(), NULL),
            ('SRV-202610-005', 'Ahmad Fauzi', '089611223344', 'Jl. Mawar No. 8', 'Komputer', 'Laptop Lenovo ThinkPad', 'Upgrade SSD NVMe 512GB & migrasi OS Windows 11 Original', 'Antrian pengerjaan hari ini', 550000, 'Antrian', 'Belum Ditentukan', NOW(), NULL);";
        $conn->query($sample_data);
    }

    // Tabel CMS 1: Daftar Paket Layanan & Harga
    $conn->query("CREATE TABLE IF NOT EXISTS `paket_layanan` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `kode_paket` VARCHAR(50) NOT NULL UNIQUE,
        `kategori` ENUM('komputer', 'upgrade', 'jaringan') NOT NULL DEFAULT 'komputer',
        `kategori_label` VARCHAR(50) NOT NULL,
        `judul` VARCHAR(150) NOT NULL,
        `ringkasan` TEXT NOT NULL,
        `spesifikasi` TEXT NOT NULL,
        `garansi` VARCHAR(60) NOT NULL DEFAULT 'Garansi 30 hari',
        `harga` VARCHAR(80) NOT NULL,
        `perangkat_default` VARCHAR(120) NOT NULL,
        `jenis_layanan` ENUM('Komputer', 'Jaringan') NOT NULL DEFAULT 'Komputer',
        `urutan` INT NOT NULL DEFAULT 1,
        `aktif` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Tabel CMS 2: Tips & Artikel
    $conn->query("CREATE TABLE IF NOT EXISTS `artikel_tips` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `slug` VARCHAR(120) NOT NULL UNIQUE,
        `kategori` VARCHAR(60) NOT NULL,
        `tanggal_tampil` VARCHAR(40) NOT NULL,
        `waktu_baca` VARCHAR(30) NOT NULL DEFAULT '3 menit baca',
        `judul` VARCHAR(180) NOT NULL,
        `ringkasan` TEXT NOT NULL,
        `isi` TEXT NOT NULL,
        `gambar` VARCHAR(255) NULL,
        `aktif` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $col_art_img = @$conn->query("SHOW COLUMNS FROM `artikel_tips` LIKE 'gambar'");
    if ($col_art_img && $col_art_img->num_rows === 0) {
        @$conn->query("ALTER TABLE `artikel_tips` ADD COLUMN `gambar` VARCHAR(255) NULL AFTER `isi`");
    }

    // Tabel CMS 3: Pengaturan Kontak & Workshop
    $conn->query("CREATE TABLE IF NOT EXISTS `pengaturan_web` (
        `kunci` VARCHAR(60) PRIMARY KEY,
        `nilai` TEXT NOT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Tabel CMS 4: Rating & Komentar Pelanggan
    $conn->query("CREATE TABLE IF NOT EXISTS `ulasan_pelanggan` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `kode_tiket` VARCHAR(40) NULL,
        `nama_pelanggan` VARCHAR(100) NOT NULL,
        `perangkat_layanan` VARCHAR(120) NOT NULL,
        `rating` TINYINT NOT NULL DEFAULT 5,
        `komentar` TEXT NOT NULL,
        `tanggal_tampil` VARCHAR(40) NOT NULL,
        `aktif` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $col_ulasan_tiket = @$conn->query("SHOW COLUMNS FROM `ulasan_pelanggan` LIKE 'kode_tiket'");
    if ($col_ulasan_tiket && $col_ulasan_tiket->num_rows === 0) {
        @$conn->query("ALTER TABLE `ulasan_pelanggan` ADD COLUMN `kode_tiket` VARCHAR(40) NULL AFTER `id`");
    }

    // Tabel CMS 5: Mitra / Klien yang Sudah Bekerja Sama
    $conn->query("CREATE TABLE IF NOT EXISTS `mitra_kerjasama` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nama_mitra` VARCHAR(120) NOT NULL,
        `bidang_kerjasama` VARCHAR(120) NOT NULL,
        `keterangan` VARCHAR(180) NULL,
        `logo` VARCHAR(255) NULL,
        `urutan` INT NOT NULL DEFAULT 1,
        `aktif` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Auto-migrasi kolom logo untuk database lama yang sudah terbuat
    $col_logo = @$conn->query("SHOW COLUMNS FROM `mitra_kerjasama` LIKE 'logo'");
    if ($col_logo && $col_logo->num_rows === 0) {
        @$conn->query("ALTER TABLE `mitra_kerjasama` ADD COLUMN `logo` VARCHAR(255) NULL AFTER `keterangan`");
    }

    // Tabel CMS 6: Tanya Jawab (FAQ) Workshop
    $conn->query("CREATE TABLE IF NOT EXISTS `faq_workshop` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `pertanyaan` VARCHAR(220) NOT NULL,
        `jawaban` TEXT NOT NULL,
        `urutan` INT NOT NULL DEFAULT 1,
        `aktif` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    seedDefaultCmsData($conn);
}

function seedDefaultCmsData($conn) {
    $pkg_count = $conn->query("SELECT COUNT(*) AS c FROM `paket_layanan`")->fetch_assoc()['c'] ?? 0;
    if (intval($pkg_count) === 0) {
        $pkgs = [
            ['tuneup-os', 'komputer', 'Laptop & PC', 'Tune-Up, Bersih Debu & Install Ulang', 'Laptop/PC lemot atau error? Dibersihkan sampai bersih, ganti pasta prosesor, plus install Windows & driver lengkap.', "Cek kesehatan harddisk/SSD & RAM\nPembersihan kipas + ganti thermal paste\nInstall Windows 10/11 & driver resmi", 'Garansi 14 hari', 'Mulai Rp 75.000', 'Laptop / PC - Tune-Up & Install Ulang', 'Komputer', 1],
            ['upgrade-ssd', 'upgrade', 'Upgrade SSD/RAM', 'Upgrade SSD NVMe / SATA + Pindah Sistem', 'Bikin laptop lama ngebut lagi tanpa harus install ulang aplikasi kerja dan kehilangan file penting.', "Cloning sistem & data ke SSD baru\nPemasangan rapi + cek suhu kerja\nOpsi tambah RAM Dual Channel", 'Garansi jasa 30 hari', 'Jasa mulai Rp 100.000', 'Upgrade SSD / RAM + Pindah Data', 'Komputer', 2],
            ['hardware-pc', 'komputer', 'Laptop & PC', 'Servis Mati Total, LCD & Motherboard', 'Penanganan laptop mati total, layar pecah/bergaris, keyboard error, engsel patah, atau PC sering restart.', "Cek kerusakan & konfirmasi biaya di awal\nGanti LCD, keyboard, baterai, atau PSU\nPerbaikan jalur daya / IC motherboard", 'Garansi 30 hari', 'Cek dulu di tempat', 'Servis Hardware / Mati Total / LCD', 'Komputer', 3],
            ['data-recovery', 'komputer', 'Laptop & PC', 'Recovery Data Harddisk & Flashdisk', 'Menyelamatkan file penting yang terhapus, partisi hilang, atau harddisk eksternal tidak terbaca.', "Recovery partisi terformat / corrupt\nBackup file aman ke media baru\nPrivasi file pelanggan terjaga", 'Cek hasil sebelum bayar', 'Mulai Rp 150.000', 'Recovery Data Harddisk / Flashdisk', 'Komputer', 4],
            ['mikrotik-setup', 'jaringan', 'Jaringan & WiFi', 'Setting Router MikroTik & Bagi Bandwidth', 'Internet kantor atau cafe sering rebutan bandwidth? Kami atur pembagian kecepatan biar stabil semua.', "Pembagian bandwidth adil (PCQ / Queue)\nFailover 2 ISP otomatis anti putus\nSetting VPN, hotspot voucher & firewall", 'Bantuan remote 30 hari', 'Mulai Rp 350.000', 'Setup Router MikroTik Kantor', 'Jaringan', 5],
            ['kabel-lan', 'jaringan', 'Jaringan & WiFi', 'Tarik Kabel LAN Cat6 & Rapikan Rack', 'Pemasangan jaringan kabel LAN antar ruangan lengkap dengan pelabelan dan pengetesan koneksi tiap titik.', "Kabel UTP/STP Cat6 indoor & outdoor\nCrimping RJ45, modular jack & switch PoE\nTes koneksi pakai cable tester", 'Garansi jalur 30 hari', 'Mulai Rp 90.000 / titik', 'Penarikan Kabel LAN Cat6', 'Jaringan', 6],
            ['wifi-ap', 'jaringan', 'Jaringan & WiFi', 'Pasang WiFi Access Point Multi-Ruangan', 'Sinyal WiFi tidak putus saat pindah ruangan, cocok untuk kantor, klinik, gudang, atau rumah bertingkat.', "Setup UniFi, Ruijie Reyee, atau Omada\nPisah WiFi karyawan dan WiFi tamu\nPenempatan titik pancar agar merata", 'Support 30 hari', 'Survei & estimasi jelas', 'Pasang WiFi Access Point', 'Jaringan', 7],
        ];
        $stmt = $conn->prepare("INSERT INTO `paket_layanan` (`kode_paket`, `kategori`, `kategori_label`, `judul`, `ringkasan`, `spesifikasi`, `garansi`, `harga`, `perangkat_default`, `jenis_layanan`, `urutan`, `aktif`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        foreach ($pkgs as $p) {
            $stmt->bind_param("ssssssssssi", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9], $p[10]);
            $stmt->execute();
        }
        $stmt->close();
    }

    $art_seed_photos = [
        'tanda-laptop-perlu-ganti-thermal-paste' => 'https://images.unsplash.com/photo-1705494833979-9377fbdee229?auto=format&fit=crop&w=900&q=80',
        'upgrade-ssd-tanpa-install-ulang' => 'https://images.unsplash.com/photo-1672165407836-4c376e7d72c7?auto=format&fit=crop&w=900&q=80',
        'cara-atasi-wifi-kantor-lambat-mikrotik' => 'https://images.unsplash.com/photo-1750711731797-25c3f2551ff8?auto=format&fit=crop&w=900&q=80',
        'tips-aman-bawa-laptop-ke-tempat-servis' => 'https://images.unsplash.com/photo-1548094990-c16ca90f1f0d?auto=format&fit=crop&w=900&q=80',
    ];
    $art_count = $conn->query("SELECT COUNT(*) AS c FROM `artikel_tips`")->fetch_assoc()['c'] ?? 0;
    if (intval($art_count) === 0) {
        $arts = [
            ['tanda-laptop-perlu-ganti-thermal-paste', 'Perawatan Laptop', '20 Des 2026', '3 menit baca', '5 Tanda Laptop Harus Segera Dibersihkan & Ganti Thermal Paste', 'Kipas berisik, bodi panas berlebih, dan laptop tiba-tiba mati saat dipakai kerja berat sering berawal dari debu dan pasta pendingin yang mengering.', "Debu yang menumpuk di kisi-kisi kipas laptop menghambat pembuangan panas prosesor. Akibatnya suhu naik cepat meski hanya membuka browser atau rapat online.\n\nTanda paling umum yang perlu diperhatikan: suara kipas terdengar kencang terus-menerus, bagian keyboard terasa sangat panas, performa mendadak lambat, atau laptop mati sendiri saat render maupun main game.\n\nPembersihan debu heatsink dan penggantian thermal paste idealnya dilakukan setiap 12 sampai 18 bulan sekali agar umur prosesor lebih awet.", $art_seed_photos['tanda-laptop-perlu-ganti-thermal-paste']],
            ['upgrade-ssd-tanpa-install-ulang', 'Upgrade Hardware', '15 Des 2026', '4 menit baca', 'Laptop Masih Pakai Harddisk? Upgrade ke SSD Bisa Tanpa Hapus Data', 'Banyak pengguna ragu ganti ke SSD karena takut aplikasi kantor dan data berantakan. Padahal sistem lama bisa dipindahkan utuh lewat proses cloning.', "Harddisk mekanik (HDD) sering menjadi penyebab utama laptop terasa sangat lambat saat menyalakan Windows atau membuka file besar.\n\nDengan mengganti ke SSD SATA atau NVMe, waktu booting bisa turun menjadi belasan detik. Melalui metode cloning partisi yang sehat, seluruh sistem Windows, aplikasi kerja, hingga tata letak desktop dapat dipindahkan ke SSD baru tanpa format ulang.\n\nSebelum proses cloning, teknisi tetap memeriksa kondisi sektor disk dan memastikan kapasitas data sesuai ukuran SSD tujuan.", $art_seed_photos['upgrade-ssd-tanpa-install-ulang']],
            ['cara-atasi-wifi-kantor-lambat-mikrotik', 'Jaringan & WiFi', '08 Des 2026', '4 menit baca', 'Internet Kantor Lambat Padahal Paket Besar? Ini Penyebab Umumnya', 'Satu perangkat yang mengunduh file besar atau update otomatis bisa menyedot seluruh bandwidth jika router bawaan belum diatur pembagian kecepatannya.', "Banyak kantor berlangganan internet berkecepatan tinggi tetapi tetap mengeluhkan koneksi tersendat saat jam kerja. Masalah ini sering berasal dari tidak adanya pengaturan lalu lintas data.\n\nDengan Router MikroTik, kecepatan dapat dibagi rata otomatis menggunakan Simple Queue atau PCQ, sehingga aktivitas upload/download satu orang tidak mengganggu pengguna lain yang sedang rapat video.\n\nMemisahkan jaringan WiFi tamu dan WiFi internal kantor juga membantu menjaga keamanan perangkat kerja sekaligus kestabilan sinyal.", $art_seed_photos['cara-atasi-wifi-kantor-lambat-mikrotik']],
            ['tips-aman-bawa-laptop-ke-tempat-servis', 'Tips Pengguna', '01 Des 2026', '3 menit baca', 'Hal yang Sebaiknya Dicek Sebelum Menyerahkan Laptop untuk Servis', 'Catat keluhan secara rinci, amankan charger bila tidak bermasalah, dan pastikan Anda menerima nomor tiket serta nota tanda terima resmi.', "Sebelum menyerahkan unit, catat gejala yang sering muncul: kapan error terjadi, apakah muncul layar biru, atau hanya bermasalah saat baterai tidak tercolok.\n\nPastikan tempat servis memberikan nomor tiket pelacakan dan tanda terima yang mencatat kelengkapan unit serta rincian garansi pengerjaan setelah selesai.\n\nDi Tech Solution, setiap perangkat yang masuk langsung tercatat pada sistem tiket agar Anda bisa memantau status pengerjaan maupun masa garansi langsung dari HP.", $art_seed_photos['tips-aman-bawa-laptop-ke-tempat-servis']],
        ];
        $stmt = $conn->prepare("INSERT INTO `artikel_tips` (`slug`, `kategori`, `tanggal_tampil`, `waktu_baca`, `judul`, `ringkasan`, `isi`, `gambar`, `aktif`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        foreach ($arts as $a) {
            $stmt->bind_param("ssssssss", $a[0], $a[1], $a[2], $a[3], $a[4], $a[5], $a[6], $a[7]);
            $stmt->execute();
        }
        $stmt->close();
    } else {
        $up_art = $conn->prepare("UPDATE `artikel_tips` SET `gambar` = ? WHERE `slug` = ? AND (`gambar` IS NULL OR `gambar` = '')");
        if ($up_art) {
            foreach ($art_seed_photos as $slug_k => $img_url) {
                $up_art->bind_param("ss", $img_url, $slug_k);
                $up_art->execute();
            }
            $up_art->close();
        }
    }

    $defaults_cfg = [
        'brand_name' => 'TECH SOLUTION',
        'alamat' => 'Tanjung Morawa - Sumatera Utara',
        'telepon' => '0813 6030 6866',
        'whatsapp' => '6281360306866',
        'email' => 'aditya.pratama@pelitanusantara.ac.id',
        'jam_buka' => 'Senin - Sabtu: 08:30 - 20:00 WIB',
        'maps_link' => 'https://maps.google.com/?q=Tanjung+Morawa,+Sumatera+Utara',
        'maps_embed' => 'https://maps.google.com/maps?q=Tanjung+Morawa,+Sumatera+Utara&t=&z=14&ie=UTF8&iwloc=&output=embed',
    ];
    $stmt_cfg = $conn->prepare("INSERT IGNORE INTO `pengaturan_web` (`kunci`, `nilai`) VALUES (?, ?)");
    if ($stmt_cfg) {
        foreach ($defaults_cfg as $k => $v) {
            $stmt_cfg->bind_param("ss", $k, $v);
            $stmt_cfg->execute();
        }
        $stmt_cfg->close();
    }

    $rev_count = $conn->query("SELECT COUNT(*) AS c FROM `ulasan_pelanggan`")->fetch_assoc()['c'] ?? 0;
    if (intval($rev_count) === 0) {
        $reviews = [
            ['[Contoh] Pelanggan Servis PC', 'Tune-Up & Upgrade SSD', 5, 'Pengerjaan cepat, biaya dijelaskan dulu sebelum dibongkar dan laptop jadi jauh lebih responsif.', '18 Des 2026'],
            ['[Contoh] Klinik / Usaha', 'Setting Router MikroTik', 5, 'Koneksi internet antar ruangan sekarang stabil dan pembagian bandwidth karyawan lebih rapi.', '14 Des 2026'],
            ['[Contoh] Pengguna Laptop', 'Ganti LCD & Thermal Paste', 5, 'Layar kembali normal, suhu laptop lebih adem, dan proses perbaikan bisa dipantau lewat tiket.', '10 Des 2026'],
            ['[Contoh] Kantor / Gudang', 'Penarikan Kabel LAN Cat6', 5, 'Kabel dipasang rapi lengkap dengan label per titik dan semua port sudah dites berfungsi.', '05 Des 2026'],
            ['[Contoh] Pelanggan Recovery', 'Recovery Data Harddisk', 4, 'File kerja penting berhasil diselamatkan dan nota garansi tercatat jelas di sistem.', '01 Des 2026'],
        ];
        $stmt = $conn->prepare("INSERT INTO `ulasan_pelanggan` (`nama_pelanggan`, `perangkat_layanan`, `rating`, `komentar`, `tanggal_tampil`, `aktif`) VALUES (?, ?, ?, ?, ?, 1)");
        foreach ($reviews as $rv) {
            $stmt->bind_param("ssiss", $rv[0], $rv[1], $rv[2], $rv[3], $rv[4]);
            $stmt->execute();
        }
        $stmt->close();
    }

    $mitra_count = $conn->query("SELECT COUNT(*) AS c FROM `mitra_kerjasama`")->fetch_assoc()['c'] ?? 0;
    if (intval($mitra_count) === 0) {
        $mitras = [
            ['Klinik Medika Nusantara', 'Maintenance PC & Jaringan', 'Perawatan komputer & printer sharing', 'assets/img/mitra/klinik-medika.svg', 1],
            ['PT. Maju Logistik Sejahtera', 'Setup MikroTik & WiFi', 'Manajemen bandwidth & failover ISP', 'assets/img/mitra/maju-logistik.svg', 2],
            ['SMK Teknologi Harapan', 'Instalasi Lab & Kabel LAN', 'Penarikan titik UTP Cat6 & switch', 'assets/img/mitra/smk-harapan.svg', 3],
            ['CV. Karya Mandiri Gudang', 'Access Point Multi-Ruang', 'Perluasan jaringan WiFi area kerja', 'assets/img/mitra/karya-mandiri.svg', 4],
        ];
        $stmt = $conn->prepare("INSERT INTO `mitra_kerjasama` (`nama_mitra`, `bidang_kerjasama`, `keterangan`, `logo`, `urutan`, `aktif`) VALUES (?, ?, ?, ?, ?, 1)");
        foreach ($mitras as $mt) {
            $stmt->bind_param("ssssi", $mt[0], $mt[1], $mt[2], $mt[3], $mt[4]);
            $stmt->execute();
        }
        $stmt->close();
    } else {
        // Lengkapi contoh lama (tanpa logo) agar langsung tampil dengan nama perusahaan & logo
        $legacy_upgrades = [
            ['[Contoh] Mitra Klinik / Kesehatan', 'Klinik Medika Nusantara', 'assets/img/mitra/klinik-medika.svg'],
            ['[Contoh] Mitra Kantor / Perusahaan', 'PT. Maju Logistik Sejahtera', 'assets/img/mitra/maju-logistik.svg'],
            ['[Contoh] Mitra Sekolah / Lembaga', 'SMK Teknologi Harapan', 'assets/img/mitra/smk-harapan.svg'],
            ['[Contoh] Mitra Toko / Gudang', 'CV. Karya Mandiri Gudang', 'assets/img/mitra/karya-mandiri.svg'],
        ];
        $up_stmt = $conn->prepare("UPDATE `mitra_kerjasama` SET `nama_mitra` = ?, `logo` = ? WHERE `nama_mitra` = ? AND (`logo` IS NULL OR `logo` = '')");
        if ($up_stmt) {
            foreach ($legacy_upgrades as $up) {
                $up_stmt->bind_param("sss", $up[1], $up[2], $up[0]);
                $up_stmt->execute();
            }
            $up_stmt->close();
        }
    }

    $faq_count = $conn->query("SELECT COUNT(*) AS c FROM `faq_workshop`")->fetch_assoc()['c'] ?? 0;
    if (intval($faq_count) === 0) {
        $faqs_seed = [
            ['Berapa lama waktu pengecekan awal sebelum diperbaiki?', 'Untuk cek kerusakan ringan seperti install ulang, upgrade SSD/RAM, atau cek kabel LAN biasanya selesai di hari yang sama. Untuk kerusakan motherboard/hardware berat, pengecekan awal 1 sampai 2 hari kerja dan kami selalu kabari biaya dulu sebelum lanjut.', 1],
            ['Apakah data di laptop atau PC aman saat diservis?', 'Aman. Sebelum install ulang atau ganti komponen penyimpanan, teknisi memastikan folder data kerja dan dokumen penting Anda dipisahkan atau di-backup terlebih dahulu.', 2],
            ['Bagaimana cara melihat proses pengerjaan dan cek garansi?', 'Setelah mendaftar di web atau di tempat, Anda mendapat kode tiket (contoh: SRV-202610-001). Masukkan kode itu di menu Cek Servis untuk melihat tahap pengerjaan dan nama teknisi, atau di menu Cek Garansi setelah unit selesai.', 3],
            ['Apakah teknisi bisa datang ke kantor atau rumah untuk pasang jaringan?', 'Bisa. Untuk penarikan kabel LAN, setting MikroTik, atau pemasangan Access Point WiFi di area workshop dan sekitarnya, isi alamat di form Booking Servis atau langsung chat WhatsApp kami untuk atur jadwal survei.', 4],
        ];
        $stmt_faq = $conn->prepare("INSERT INTO `faq_workshop` (`pertanyaan`, `jawaban`, `urutan`, `aktif`) VALUES (?, ?, ?, 1)");
        if ($stmt_faq) {
            foreach ($faqs_seed as $fq) {
                $stmt_faq->bind_param("ssi", $fq[0], $fq[1], $fq[2]);
                $stmt_faq->execute();
            }
            $stmt_faq->close();
        }
    }
}

function loadSiteSettingsMap($conn) {
    $map = [];
    $res = @$conn->query("SELECT `kunci`, `nilai` FROM `pengaturan_web`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $map[$row['kunci']] = $row['nilai'];
        }
    }
    return $map;
}

/**
 * Fungsi Deteksi & Pemilihan Logo Otomatis Sesuai Warna Latar Belakang
 * 
 * $variant:
 *  - 'light' : Untuk latar belakang gelap (Navbar Web hitam, Navbar Admin).
 *              Mencari: logo-white.png, logo-light.png, logo.png, logo-color.png, logo-warna.png
 *  - 'dark'  : Untuk latar belakang terang / kertas putih (Cetak Nota/Laporan, Form Login).
 *              Mencari: logo-dark.png, logo-black.png, logo-color.png, logo-warna.png, atau fallback ke logo.png
 */
function getAppLogo($variant = 'light') {
    $fs_dir = __DIR__ . '/assets/img/';
    $web_dir = 'assets/img/';
    
    if ($variant === 'dark') {
        // Cari logo versi gelap atau berwarna untuk latar putih
        $dark_files = ['logo-dark.png', 'logo-black.png', 'logo-color.png', 'logo-warna.png'];
        foreach ($dark_files as $f) {
            if (file_exists($fs_dir . $f)) {
                return [
                    'found' => true,
                    'path' => $web_dir . $f,
                    'is_white_on_light' => false
                ];
            }
        }
        
        // Jika belum ada logo gelap/warna, gunakan logo.png / logo-white.png (ditandai untuk diberi background kontras)
        $white_files = ['logo.png', 'logo-white.png', 'logo-light.png'];
        foreach ($white_files as $f) {
            if (file_exists($fs_dir . $f)) {
                return [
                    'found' => true,
                    'path' => $web_dir . $f,
                    'is_white_on_light' => true
                ];
            }
        }
    } else {
        // Untuk latar gelap (Navbar): prioritaskan logo putih/terang atau logo.png
        $light_files = ['logo-white.png', 'logo-light.png', 'logo.png', 'logo-color.png', 'logo-warna.png', 'logo-dark.png'];
        foreach ($light_files as $f) {
            if (file_exists($fs_dir . $f)) {
                return [
                    'found' => true,
                    'path' => $web_dir . $f,
                    'is_white_on_light' => false
                ];
            }
        }
    }
    
    return [
        'found' => false,
        'path' => '',
        'is_white_on_light' => false
    ];
}

/**
 * Validasi whitelist kategori layanan
 */
function normalizeJenisLayanan($value) {
    return in_array($value, ['Komputer', 'Jaringan'], true) ? $value : 'Komputer';
}

/**
 * Validasi whitelist status pengerjaan servis
 */
function normalizeStatusServis($value) {
    $allowed = [
        'Diserahkan',
        'Antrian',
        'Pengecekan & Diagnosis',
        'Proses Pengerjaan',
        'Sedang Dikerjakan',
        'Menunggu Sparepart',
        'Pengujian (QC)',
        'Selesai',
        'Dibatalkan'
    ];
    return in_array($value, $allowed, true) ? $value : 'Diserahkan';
}

/**
 * Mapping status lama ('Antrian', 'Sedang Dikerjakan') ke label kanonik dropdown
 */
function canonicalStatusOption($status) {
    if ($status === 'Antrian') return 'Diserahkan';
    if ($status === 'Sedang Dikerjakan') return 'Proses Pengerjaan';
    return $status;
}

/**
 * Generate kode tiket unik SRV-YYYYMM-XXXX dan pastikan belum ada di database
 */
function generateUniqueTicketCode($conn) {
    for ($i = 0; $i < 10; $i++) {
        try {
            $suffix = strtoupper(bin2hex(random_bytes(2)));
        } catch (Exception $e) {
            $suffix = strtoupper(substr(uniqid('', true), -4));
        }
        $code = 'SRV-' . date('Ym') . '-' . $suffix;

        $check = $conn->prepare("SELECT id FROM `laporan_servis` WHERE `kode_tiket` = ? LIMIT 1");
        if ($check) {
            $check->bind_param("s", $code);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();
            if (!$exists) return $code;
        } else {
            return $code;
        }
    }
    return 'SRV-' . date('Ym') . '-' . strtoupper(substr(md5(microtime(true)), 0, 4));
}

/**
 * Normalisasi variasi nomor HP Indonesia (08xx / 628xx / +628xx) untuk pencarian persis
 */
function getPhoneVariants($input) {
    $digits = preg_replace('/[^0-9]/', '', $input);
    if (strlen($digits) < 8) {
        return [];
    }
    $variants = [$input, $digits];
    if (strpos($digits, '62') === 0) {
        $variants[] = '0' . substr($digits, 2);
        $variants[] = '+62' . substr($digits, 2);
    } elseif (strpos($digits, '0') === 0) {
        $variants[] = '62' . substr($digits, 1);
        $variants[] = '+62' . substr($digits, 1);
    }
    return array_values(array_unique($variants));
}

/**
 * Validasi & upload gambar raster aman (PNG/JPG/WEBP) ke assets/img/<subdir>/
 */
function handleRasterImageUpload($field, $subdir, $prefix, &$err) {
    $err = '';
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = 'Gagal mengunggah foto (kode error ' . intval($file['error']) . ').';
        return null;
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        $err = 'Ukuran foto maksimal 3 MB.';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
        $err = 'Format foto harus PNG, JPG, atau WEBP.';
        return null;
    }
    if (@getimagesize($file['tmp_name']) === false) {
        $err = 'File yang diunggah bukan gambar valid.';
        return null;
    }
    $subdir = trim($subdir, '/');
    $dir = __DIR__ . '/assets/img/' . $subdir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        $err = 'Folder penyimpanan gambar tidak dapat dibuat.';
        return null;
    }
    $filename = $prefix . bin2hex(random_bytes(5)) . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        $err = 'Gagal menyimpan file gambar ke server.';
        return null;
    }
    return 'assets/img/' . $subdir . '/' . $filename;
}

function handleServicePhotoUpload($field, &$err) {
    return handleRasterImageUpload($field, 'servis', 'unit-', $err);
}

function handleArticlePhotoUpload($field, &$err) {
    return handleRasterImageUpload($field, 'artikel', 'art-', $err);
}

function deleteServicePhotoFile($path) {
    $path = trim((string) $path);
    if ($path === '' || strpos($path, 'assets/img/servis/unit-') !== 0) {
        return;
    }
    $full = __DIR__ . '/' . $path;
    if (is_file($full)) {
        @unlink($full);
    }
}

function deleteArticlePhotoFile($path) {
    $path = trim((string) $path);
    if ($path === '' || strpos($path, 'assets/img/artikel/art-') !== 0) {
        return;
    }
    $full = __DIR__ . '/' . $path;
    if (is_file($full)) {
        @unlink($full);
    }
}

function isValidGoogleMapsEmbed($url) {
    $url = trim((string) $url);
    if ($url === '') return false;
    return (bool) preg_match('#^https://(www\.)?(google\.com/maps|maps\.google\.com/)#i', $url);
}
?>
