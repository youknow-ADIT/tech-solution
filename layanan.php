<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'includes/site_data.php';

$page_title = 'Booking Servis Komputer & Jaringan - Tech Solution';
$active_menu = 'layanan';

$packages = getServicePackages($conn);
$faqs = getWorkshopFaqs($conn);

$selected_paket_id = trim($_GET['paket'] ?? '');
$prefill_layanan = 'Komputer';
$prefill_perangkat = '';
foreach ($packages as $pkg) {
    if ($pkg['id'] === $selected_paket_id) {
        $prefill_layanan = $pkg['jenis_layanan'];
        $prefill_perangkat = $pkg['perangkat_default'];
        break;
    }
}

$booking_success = false;
$booking_error = '';
$tiket_baru = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'booking_servis') {
    $csrf_post = $_POST['csrf_token'] ?? '';
    $csrf_sess = $_SESSION['csrf_token'] ?? '';
    if (empty($csrf_post) || empty($csrf_sess) || !hash_equals($csrf_sess, $csrf_post)) {
        $booking_error = 'Sesi formulir sudah kedaluwarsa. Silakan kirim ulang form pendaftaran Anda.';
    } else {
        $nama = trim($_POST['nama_pelanggan'] ?? '');
        $hp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $layanan = normalizeJenisLayanan($_POST['jenis_layanan'] ?? 'Komputer');
        $perangkat = trim($_POST['tipe_perangkat'] ?? '');
        $keluhan = trim($_POST['keluhan'] ?? '');

        if (empty($nama) || empty($hp) || empty($perangkat) || empty($keluhan)) {
            $booking_error = 'Harap isi nama, nomor WhatsApp/HP, jenis perangkat, dan keluhannya.';
        } else {
            $upload_err = '';
            $foto_unit = handleServicePhotoUpload('foto_unit', $upload_err);
            if ($upload_err !== '') {
                $booking_error = $upload_err;
            } else {
                $tiket_baru = generateUniqueTicketCode($conn);
                $status_awal = 'Diserahkan';
                $teknisi_default = 'Belum Ditentukan';
                $biaya_default = 0;
                $foto_val = $foto_unit ?? '';

                $stmt = $conn->prepare("INSERT INTO `laporan_servis` 
                    (`kode_tiket`, `nama_pelanggan`, `no_hp`, `alamat`, `jenis_layanan`, `tipe_perangkat`, `keluhan`, `biaya`, `status`, `teknisi_nama`, `foto_unit`, `tanggal_masuk`) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssssssdsss", $tiket_baru, $nama, $hp, $alamat, $layanan, $perangkat, $keluhan, $biaya_default, $status_awal, $teknisi_default, $foto_val);

                if ($stmt->execute()) {
                    $booking_success = true;
                } else {
                    if ($foto_val !== '') deleteServicePhotoFile($foto_val);
                    $booking_error = 'Gagal menyimpan tiket ke database. Silakan coba lagi atau chat WhatsApp kami.';
                }
                $stmt->close();
            }
        }
    }
}

require 'partials/public_header.php';
?>
    <main>
        <section class="hero-nordic py-5 border-bottom border-theme">
            <div class="container py-2" data-stagger="hero" data-stagger-step="65">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2 stagger-item">BOOKING SERVIS &amp; ON-SITE</span>
                        <h1 class="hero-title fw-extrabold mb-2 stagger-item">Daftarkan Perangkat atau Jadwal Pasang Jaringan</h1>
                        <p class="text-muted-theme mb-0 stagger-item">
                            Begitu dikirim, data langsung masuk ke antrian teknisi dan Anda mendapatkan kode tiket untuk memantau proses perbaikan.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end stagger-item">
                        <a href="tracking.php" class="btn btn-outline-theme rounded-pill px-4 fw-semibold">
                            Sudah punya tiket? Cek di sini
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section id="form-booking" class="py-5" data-stagger="immediate" data-stagger-step="70">
            <div class="container">
                <?php if ($booking_success): ?>
                    <div class="alert alert-success rounded-4 p-4 shadow-sm mb-4 stagger-item" role="alert">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div>
                                <h2 class="h5 fw-bold mb-1"><i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>Pendaftaran Berhasil Dikirim</h2>
                                <p class="mb-2 small">Simpan nomor tiket servis Anda: <strong class="badge pill-token border border-theme fs-6 font-monospace px-3 py-2"><?= htmlspecialchars($tiket_baru); ?></strong></p>
                                <p class="small mb-0">Data sudah masuk ke sistem teknisi. Gunakan kode tiket tersebut di menu Cek Servis atau konfirmasi lewat WhatsApp.</p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="tracking.php?q=<?= urlencode($tiket_baru); ?>" class="btn btn-primary rounded-pill px-3 fw-semibold">Pantau Tiket Ini</a>
                                <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20sudah%20daftar%20servis%20dengan%20nomor%20tiket%20<?= urlencode($tiket_baru); ?>" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Konfirmasi WA
                                </a>
                            </div>
                        </div>
                    </div>
                <?php elseif (!empty($booking_error)): ?>
                    <div class="alert alert-danger rounded-4 p-4 shadow-sm mb-4 stagger-item" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?= htmlspecialchars($booking_error); ?>
                    </div>
                <?php endif; ?>

                <div class="row g-5">
                    <!-- Kolom Kiri: Form Booking Asli -->
                    <div class="col-lg-7 stagger-item">
                        <div class="surface-card border rounded-4 p-4 p-md-5">
                            <h2 class="h4 fw-extrabold mb-1">Form Pendaftaran Servis</h2>
                            <p class="text-muted-theme small mb-4">Tanda (*) wajib diisi agar teknisi mudah menghubungi Anda.</p>

                            <form method="POST" action="layanan.php#form-booking" enctype="multipart/form-data" data-loading-text="Mengirim Tiket...">
                                <?= csrfField(); ?>
                                <input type="hidden" name="action" value="booking_servis">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="book_nama" class="form-label small fw-bold">Nama Lengkap / Kantor *</label>
                                        <input type="text" id="book_nama" name="nama_pelanggan" class="form-control" placeholder="Nama lengkap Anda" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="book_hp" class="form-label small fw-bold">Nomor WhatsApp / HP *</label>
                                        <input type="tel" id="book_hp" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="book_layanan" class="form-label small fw-bold">Kategori Layanan *</label>
                                        <select id="book_layanan" name="jenis_layanan" class="form-select" required>
                                            <option value="Komputer" <?= $prefill_layanan === 'Komputer' ? 'selected' : ''; ?>>Servis Komputer / Laptop</option>
                                            <option value="Jaringan" <?= $prefill_layanan === 'Jaringan' ? 'selected' : ''; ?>>Pasang / Perbaiki Jaringan WiFi &amp; LAN</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="book_perangkat" class="form-label small fw-bold">Merk &amp; Tipe Perangkat *</label>
                                        <input type="text" id="book_perangkat" name="tipe_perangkat" value="<?= htmlspecialchars($prefill_perangkat); ?>" class="form-control" placeholder="Misal: Laptop Asus / Router MikroTik" required>
                                    </div>
                                    <div class="col-12">
                                        <label for="book_keluhan" class="form-label small fw-bold">Keluhan atau Permintaan Pekerjaan *</label>
                                        <textarea id="book_keluhan" name="keluhan" class="form-control" rows="4" placeholder="Jelaskan kendala perangkat atau kebutuhan pemasangan jaringan..." required></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label for="book_alamat" class="form-label small fw-bold">Alamat / Lokasi (Opsional untuk panggilan)</label>
                                        <input type="text" id="book_alamat" name="alamat" class="form-control" placeholder="Isi alamat jika teknisi perlu datang ke lokasi">
                                    </div>
                                    <div class="col-12">
                                        <label for="book_foto" class="form-label small fw-bold">Foto Kondisi Perangkat / Masalah (Opsional)</label>
                                        <input type="file" id="book_foto" name="foto_unit" class="form-control" accept=".png,.jpg,.jpeg,.webp">
                                        <small class="text-muted-theme d-block mt-1">Format PNG, JPG, atau WEBP maks 3 MB agar teknisi mendapat gambaran awal.</small>
                                    </div>
                                    <div class="col-12 pt-2">
                                        <button type="submit" class="btn btn-primary btn-lg rounded-pill w-100 fw-bold">
                                            <i class="bi bi-send-check me-2" aria-hidden="true"></i> Kirim &amp; Dapatkan Nomor Tiket
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Alur & FAQ Singkat -->
                    <div class="col-lg-5 stagger-item">
                        <div class="surface-card border rounded-4 p-4 mb-4">
                            <h2 class="h5 fw-bold mb-3">Alur Pengerjaan di Tech Solution</h2>
                            <ol class="ps-3 small text-muted-theme mb-0 space-y-2">
                                <li class="mb-2"><strong>Daftar &amp; Terima Tiket:</strong> Keluhan dicatat dan Anda mendapat kode tiket unik.</li>
                                <li class="mb-2"><strong>Pengecekan Awal:</strong> Teknisi memeriksa sumber masalah dan mengabari perkiraan biayanya.</li>
                                <li class="mb-2"><strong>Pengerjaan &amp; Uji Coba:</strong> Perbaikan dijalankan setelah Anda setuju, lalu dites kestabilannya.</li>
                                <li><strong>Selesai &amp; Garansi Nota:</strong> Unit siap diambil atau diserahterimakan lengkap dengan catatan garansi.</li>
                            </ol>
                        </div>

                        <div class="d-grid gap-3">
                            <?php foreach ($faqs as $idx => $faq): ?>
                                <div class="faq-row rounded-4 <?= $idx === 0 ? 'is-open' : ''; ?>">
                                    <button type="button" class="faq-toggle px-4 py-3 d-flex align-items-center justify-content-between gap-2 fw-bold small" aria-expanded="<?= $idx === 0 ? 'true' : 'false'; ?>">
                                        <span><?= htmlspecialchars($faq['q']); ?></span>
                                        <i class="bi bi-chevron-down faq-chevron flex-shrink-0" aria-hidden="true"></i>
                                    </button>
                                    <div class="faq-body">
                                        <div class="faq-inner">
                                            <p class="px-4 pb-3 pt-0 mb-0 small text-muted-theme"><?= htmlspecialchars($faq['a']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

<?php require 'partials/public_footer.php'; ?>
