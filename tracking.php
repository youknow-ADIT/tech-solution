<?php
require_once 'config.php';
require_once 'auth.php';

$page_title = 'Cek Status Servis - Tech Solution';
$active_menu = 'tracking';

$search = trim($_GET['q'] ?? $_GET['tiket'] ?? '');
$tiket_data = null;
$list_tiket = [];
$error_search = '';
$review_msg_type = '';
$review_msg = '';

// Proses submit ulasan pelanggan langsung dari halaman Cek Servis (hanya tiket status Selesai)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'kirim_ulasan') {
    $tiket_post = trim($_POST['kode_tiket'] ?? '');
    $search = $tiket_post;
    $csrf_post = $_POST['csrf_token'] ?? '';
    $csrf_sess = $_SESSION['csrf_token'] ?? '';

    if (empty($csrf_post) || empty($csrf_sess) || !hash_equals($csrf_sess, $csrf_post)) {
        $review_msg_type = 'danger';
        $review_msg = 'Sesi formulir telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $nama_ulasan = trim($_POST['nama_pelanggan'] ?? '');
        $rating_ulasan = max(1, min(5, intval($_POST['rating'] ?? 5)));
        $komentar_ulasan = trim($_POST['komentar'] ?? '');

        $cek_stmt = $conn->prepare("SELECT `kode_tiket`, `nama_pelanggan`, `tipe_perangkat`, `status` FROM `laporan_servis` WHERE `kode_tiket` = ? LIMIT 1");
        $cek_stmt->bind_param("s", $tiket_post);
        $cek_stmt->execute();
        $tiket_valid = $cek_stmt->get_result()->fetch_assoc();
        $cek_stmt->close();

        if (!$tiket_valid || $tiket_valid['status'] !== 'Selesai') {
            $review_msg_type = 'danger';
            $review_msg = 'Ulasan hanya dapat dikirim untuk nomor tiket yang statusnya sudah Selesai.';
        } elseif (empty($komentar_ulasan)) {
            $review_msg_type = 'danger';
            $review_msg = 'Mohon tuliskan komentar pengalaman servis Anda.';
        } else {
            $dup_stmt = $conn->prepare("SELECT `id` FROM `ulasan_pelanggan` WHERE `kode_tiket` = ? LIMIT 1");
            $dup_stmt->bind_param("s", $tiket_post);
            $dup_stmt->execute();
            $already_reviewed = $dup_stmt->get_result()->num_rows > 0;
            $dup_stmt->close();

            if ($already_reviewed) {
                $review_msg_type = 'info';
                $review_msg = 'Ulasan untuk tiket ini sudah pernah dikirim sebelumnya.';
            } else {
                $nama_final = $nama_ulasan !== '' ? $nama_ulasan : $tiket_valid['nama_pelanggan'];
                $layanan_final = $tiket_valid['tipe_perangkat'];
                $tgl_tampil = date('d M Y');
                $aktif_awal = 0; // Menunggu persetujuan Admin

                $ins = $conn->prepare("INSERT INTO `ulasan_pelanggan` (`kode_tiket`, `nama_pelanggan`, `perangkat_layanan`, `rating`, `komentar`, `tanggal_tampil`, `aktif`) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins->bind_param("sssissi", $tiket_post, $nama_final, $layanan_final, $rating_ulasan, $komentar_ulasan, $tgl_tampil, $aktif_awal);
                if ($ins->execute()) {
                    $review_msg_type = 'success';
                    $review_msg = 'Terima kasih! Ulasan Anda sudah tersimpan dan menunggu persetujuan Admin untuk tampil di Beranda.';
                } else {
                    $review_msg_type = 'danger';
                    $review_msg = 'Gagal menyimpan ulasan. Silakan coba beberapa saat lagi.';
                }
                $ins->close();
            }
        }
    }
}

if (!empty($search)) {
    $phone_variants = getPhoneVariants($search);

    if (!empty($phone_variants)) {
        $placeholders = implode(',', array_fill(0, count($phone_variants), '?'));
        $sql_track = "SELECT * FROM `laporan_servis` WHERE `kode_tiket` = ? OR `no_hp` IN ($placeholders) ORDER BY `tanggal_masuk` DESC";
        $stmt = $conn->prepare($sql_track);
        $types = str_repeat('s', 1 + count($phone_variants));
        $params = array_merge([$search], $phone_variants);
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `laporan_servis` WHERE `kode_tiket` = ? ORDER BY `tanggal_masuk` DESC");
        $stmt->bind_param("s", $search);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $tiket_data = $result->fetch_assoc();
    } elseif ($result->num_rows > 1) {
        while ($r = $result->fetch_assoc()) {
            $list_tiket[] = $r;
        }
    } else {
        $error_search = "Data tiket servis '<strong>" . htmlspecialchars($search) . "</strong>' tidak ditemukan. Masukkan kode tiket lengkap (mis. SRV-202610-001) atau nomor WhatsApp lengkap minimal 8 angka.";
    }
    $stmt->close();
}

function getTrackingStep($status) {
    switch ($status) {
        case 'Diserahkan':
        case 'Antrian':
            return 1;
        case 'Pengecekan & Diagnosis':
            return 2;
        case 'Proses Pengerjaan':
        case 'Sedang Dikerjakan':
        case 'Menunggu Sparepart':
            return 3;
        case 'Pengujian (QC)':
            return 4;
        case 'Selesai':
            return 5;
        case 'Dibatalkan':
            return -1;
        default:
            return 1;
    }
}

$current_step = $tiket_data ? getTrackingStep($tiket_data['status']) : 0;

$existing_review = null;
if ($tiket_data && !empty($tiket_data['kode_tiket'])) {
    $rev_q = $conn->prepare("SELECT `rating`, `komentar`, `aktif`, `tanggal_tampil` FROM `ulasan_pelanggan` WHERE `kode_tiket` = ? LIMIT 1");
    if ($rev_q) {
        $rev_q->bind_param("s", $tiket_data['kode_tiket']);
        $rev_q->execute();
        $existing_review = $rev_q->get_result()->fetch_assoc();
        $rev_q->close();
    }
}

$page_head_extra = <<<'CSS'
<style>
    .stepper-wrapper {
        display: flex;
        justify-content: space-between;
        position: relative;
        margin-bottom: 24px;
    }
    .stepper-wrapper::before {
        content: '';
        position: absolute;
        top: 24px;
        left: 30px;
        right: 30px;
        height: 4px;
        background-color: var(--border-color);
        z-index: 1;
    }
    .stepper-progress {
        position: absolute;
        top: 24px;
        left: 30px;
        height: 4px;
        width: 0;
        background: linear-gradient(90deg, var(--primary) 0%, #10b981 100%);
        z-index: 2;
        transition: width 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.15s;
    }
    .stepper-progress.is-filled {
        width: calc(var(--progress-pct, 0%) - 10px);
    }
    .step-item {
        position: relative;
        z-index: 3;
        text-align: center;
        flex: 1;
    }
    .step-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background-color: var(--card-bg);
        border: 3px solid var(--border-color);
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .step-item.completed .step-circle {
        background-color: #059669;
        border-color: #059669;
        color: #fff;
    }
    .step-item.active .step-circle {
        background-color: var(--primary);
        border-color: var(--primary);
        color: var(--primary-fg);
        box-shadow: 0 0 0 6px rgba(15, 118, 110, 0.18);
    }
    .step-title {
        font-weight: 700;
        font-size: 0.85rem;
        color: var(--muted);
    }
    .step-item.completed .step-title { color: #059669; }
    .step-item.active .step-title { color: var(--primary); }
    .step-desc {
        font-size: 0.74rem;
        color: var(--muted);
        max-width: 130px;
        margin: 0 auto;
        line-height: 1.25;
    }
    @media (max-width: 768px) {
        .stepper-wrapper {
            flex-direction: column;
            align-items: flex-start;
            gap: 18px;
        }
        .stepper-wrapper::before, .stepper-progress {
            left: 24px;
            top: 25px;
            bottom: 25px;
            width: 4px;
            height: auto;
        }
        .stepper-progress.is-filled {
            width: 4px;
            height: calc(var(--progress-pct, 0%) - 10px);
        }
        .step-item {
            display: flex;
            align-items: center;
            gap: 14px;
            text-align: left;
        }
        .step-circle { margin-bottom: 0; flex-shrink: 0; }
        .step-desc { margin: 0; max-width: none; }
    }
</style>
CSS;

require 'partials/public_header.php';
?>
    <main>
        <section class="hero-nordic py-5 border-bottom border-theme">
            <div class="container py-2" data-stagger="hero" data-stagger-step="65">
                <div class="row justify-content-center text-center">
                    <div class="col-lg-8">
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2 stagger-item">CEK PROGRES SERVIS</span>
                        <h1 class="hero-title fw-extrabold mb-2 stagger-item">Pantau Proses Perbaikan dari HP</h1>
                        <p class="text-muted-theme mb-4 stagger-item">
                            Lihat sampai tahap mana perangkat Anda dikerjakan lengkap dengan nama teknisi dan biayanya.
                        </p>

                        <form method="GET" action="tracking.php" class="surface-card border rounded-4 p-2 p-md-3 shadow-sm stagger-item">
                            <div class="row g-2">
                                <div class="col-md-9">
                                    <label for="tracking_q" class="visually-hidden">Nomor Tiket atau Nomor WhatsApp</label>
                                    <input type="text" id="tracking_q" name="q" value="<?= htmlspecialchars($search); ?>" class="form-control border-0" placeholder="Masukkan Nomor Tiket (mis. SRV-202610-001) atau No. WA lengkap" required>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary rounded-pill w-100 fw-bold">
                                        <i class="bi bi-search me-1" aria-hidden="true"></i> Cek Status
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5">
            <div class="container" data-stagger="immediate" data-stagger-step="70">
                <?php if (!empty($error_search)): ?>
                    <div class="alert alert-danger p-4 rounded-4 text-center stagger-item">
                        <i class="bi bi-exclamation-triangle-fill fs-2 d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-bold mb-1">Nomor Tiket Tidak Ditemukan</div>
                        <p class="small mb-0"><?= $error_search; ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($list_tiket) && !$tiket_data): ?>
                    <div class="surface-card border rounded-4 p-4 mb-4 stagger-item">
                        <h2 class="h5 fw-bold mb-2">Daftar Perangkat Servis Anda (<?= count($list_tiket); ?> Tiket)</h2>
                        <p class="text-muted-theme small mb-3">Pilih salah satu unit di bawah ini untuk melihat rincian progresnya:</p>
                        <div class="d-grid gap-2">
                            <?php foreach ($list_tiket as $item): ?>
                                <a href="tracking.php?q=<?= urlencode($item['kode_tiket']); ?>" class="surface-alt border rounded-3 p-3 text-decoration-none d-flex justify-content-between align-items-center hover-card">
                                    <div>
                                        <span class="badge pill-token border border-theme font-monospace mb-1"><?= htmlspecialchars($item['kode_tiket']); ?></span>
                                        <div class="fw-bold"><?= htmlspecialchars($item['tipe_perangkat']); ?></div>
                                        <small class="text-muted-theme"><?= htmlspecialchars($item['jenis_layanan']); ?> | Masuk: <?= date('d/m/Y', strtotime($item['tanggal_masuk'])); ?></small>
                                    </div>
                                    <span class="badge pill-token rounded-pill px-3 py-2"><?= htmlspecialchars($item['status']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tiket_data): ?>
                    <div class="row g-4">
                        <div class="col-lg-8 stagger-item">
                            <div class="surface-card border rounded-4 p-4 mb-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 border-bottom border-theme mb-4">
                                    <div>
                                        <small class="text-muted-theme d-block">Nomor Tiket Servis</small>
                                        <h2 class="h4 fw-extrabold font-monospace text-primary mb-0"><?= htmlspecialchars($tiket_data['kode_tiket']); ?></h2>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted-theme d-block">Tanggal Masuk</small>
                                        <span class="fw-semibold"><?= date('d F Y, H:i', strtotime($tiket_data['tanggal_masuk'])); ?> WIB</span>
                                    </div>
                                </div>

                                <?php if ($tiket_data['status'] === 'Dibatalkan'): ?>
                                    <div class="alert alert-danger p-4 rounded-4 mb-4">
                                        <h3 class="h5 fw-bold mb-1">Pengerjaan Servis Dibatalkan</h3>
                                        <p class="mb-0 small">Tiket servis ini dibatalkan atau unit dikembalikan sesuai kesepakatan.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-4" data-stagger="immediate" data-stagger-step="70">
                                        <h3 class="h6 fw-bold mb-4">Tahap Pengerjaan Saat Ini:</h3>
                                        <div class="stepper-wrapper">
                                            <?php
                                                $progress_pct = 0;
                                                if ($current_step == 2) $progress_pct = 25;
                                                elseif ($current_step == 3) $progress_pct = 50;
                                                elseif ($current_step == 4) $progress_pct = 75;
                                                elseif ($current_step == 5) $progress_pct = 100;
                                            ?>
                                            <div class="stepper-progress" data-progress-pct="<?= $progress_pct; ?>"></div>

                                            <div class="step-item stagger-item <?= $current_step > 1 ? 'completed' : ($current_step == 1 ? 'active' : ''); ?>">
                                                <div class="step-circle" aria-hidden="true"><?= $current_step > 1 ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-box-seam"></i>'; ?></div>
                                                <div class="step-title">1. Masuk</div>
                                                <div class="step-desc">Unit &amp; keluhan dicatat</div>
                                            </div>
                                            <div class="step-item stagger-item <?= $current_step > 2 ? 'completed' : ($current_step == 2 ? 'active' : ''); ?>">
                                                <div class="step-circle" aria-hidden="true"><?= $current_step > 2 ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-search"></i>'; ?></div>
                                                <div class="step-title">2. Dicek</div>
                                                <div class="step-desc">Pemeriksaan kerusakan</div>
                                            </div>
                                            <div class="step-item stagger-item <?= $current_step > 3 ? 'completed' : ($current_step == 3 ? 'active' : ''); ?>">
                                                <div class="step-circle" aria-hidden="true"><?= $current_step > 3 ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-tools"></i>'; ?></div>
                                                <div class="step-title">3. Dikerjakan</div>
                                                <div class="step-desc"><?= ($tiket_data['status'] === 'Menunggu Sparepart') ? '<span class="text-accent fw-bold">Tunggu Sparepart</span>' : 'Perbaikan / Setting'; ?></div>
                                            </div>
                                            <div class="step-item stagger-item <?= $current_step > 4 ? 'completed' : ($current_step == 4 ? 'active' : ''); ?>">
                                                <div class="step-circle" aria-hidden="true"><?= $current_step > 4 ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-shield-check"></i>'; ?></div>
                                                <div class="step-title">4. Diuji</div>
                                                <div class="step-desc">Tes kestabilan unit</div>
                                            </div>
                                            <div class="step-item stagger-item <?= $current_step == 5 ? 'completed' : ''; ?>">
                                                <div class="step-circle" aria-hidden="true"><i class="bi bi-check2-all"></i></div>
                                                <div class="step-title">5. Selesai</div>
                                                <div class="step-desc">Siap diambil</div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="surface-alt border rounded-4 p-3 mb-4">
                                    <span class="small text-muted-theme d-block fw-bold">Status Saat Ini:</span>
                                    <h3 class="h5 fw-extrabold mb-0 text-primary"><?= htmlspecialchars($tiket_data['status']); ?></h3>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="surface-alt border rounded-4 p-3 h-100">
                                            <div class="small fw-bold mb-1">Keluhan Awal</div>
                                            <p class="mb-0 small text-muted-theme"><?= nl2br(htmlspecialchars($tiket_data['keluhan'])); ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="surface-alt border rounded-4 p-3 h-100">
                                            <div class="small fw-bold mb-1">Tindakan Teknisi</div>
                                            <p class="mb-0 small text-muted-theme"><?= !empty($tiket_data['tindakan']) ? nl2br(htmlspecialchars($tiket_data['tindakan'])) : 'Masih dalam pemeriksaan awal teknisi.'; ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 stagger-item">
                            <div class="surface-card border rounded-4 p-4 mb-4">
                                <span class="badge pill-token rounded-pill px-3 py-2 mb-3">TEKNISI YANG MENANGANI</span>
                                <h3 class="h5 fw-bold mb-1"><?= htmlspecialchars($tiket_data['teknisi_nama'] ?? 'Belum Ditentukan'); ?></h3>
                                <p class="small text-muted-theme mb-3">Ada pertanyaan soal perbaikan unit ini? Chat langsung ke WhatsApp teknisi kami.</p>
                                <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Teknisi%20<?= urlencode($tiket_data['teknisi_nama']); ?>,%20saya%20<?= urlencode($tiket_data['nama_pelanggan']); ?>%20ingin%20tanya%20tiket%20<?= urlencode($tiket_data['kode_tiket']); ?>" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill w-100 fw-bold">
                                    <i class="bi bi-whatsapp me-2" aria-hidden="true"></i> Chat Teknisi
                                </a>
                            </div>

                            <div class="surface-card border rounded-4 p-4">
                                <h3 class="h6 fw-bold pb-2 border-bottom border-theme mb-3">Rincian Perangkat &amp; Biaya</h3>
                                <table class="table table-sm table-borderless small mb-3">
                                    <tr><td class="text-muted-theme">Pemilik</td><td class="fw-bold">: <?= htmlspecialchars($tiket_data['nama_pelanggan']); ?></td></tr>
                                    <tr><td class="text-muted-theme">Kategori</td><td class="fw-bold">: <?= htmlspecialchars($tiket_data['jenis_layanan']); ?></td></tr>
                                    <tr><td class="text-muted-theme">Perangkat</td><td class="fw-bold">: <?= htmlspecialchars($tiket_data['tipe_perangkat']); ?></td></tr>
                                </table>

                                <div class="surface-alt border rounded-4 p-3 text-center mb-3">
                                    <span class="small text-muted-theme d-block">Perkiraan / Total Biaya</span>
                                    <div class="h3 fw-extrabold text-primary mb-0 tabular-nums">Rp <?= number_format($tiket_data['biaya'], 0, ',', '.'); ?></div>
                                    <?php if (!empty($tiket_data['catatan'])): ?>
                                        <small class="text-muted-theme d-block mt-1"><?= htmlspecialchars($tiket_data['catatan']); ?></small>
                                    <?php endif; ?>
                                </div>

                                <div class="d-grid gap-2">
                                    <a href="cetak_laporan.php?id=<?= $tiket_data['id']; ?>&tiket=<?= urlencode($tiket_data['kode_tiket']); ?>" target="_blank" class="btn btn-outline-theme rounded-pill fw-semibold">
                                        <i class="bi bi-printer me-2" aria-hidden="true"></i> Cetak Nota Tanda Terima
                                    </a>
                                    <a href="garansi.php?q=<?= urlencode($tiket_data['kode_tiket']); ?>" class="btn btn-outline-primary rounded-pill fw-semibold">
                                        <i class="bi bi-shield-check me-2" aria-hidden="true"></i> Cek Masa Garansi
                                    </a>
                                </div>
                            </div>

                            <?php if (!empty($tiket_data['foto_unit'])): ?>
                                <div class="surface-card border rounded-4 p-4 mt-4">
                                    <h3 class="h6 fw-bold mb-3">Foto Kondisi Perangkat</h3>
                                    <a href="<?= htmlspecialchars($tiket_data['foto_unit']); ?>" target="_blank" class="d-block">
                                        <img src="<?= htmlspecialchars($tiket_data['foto_unit']); ?>" alt="Foto unit <?= htmlspecialchars($tiket_data['tipe_perangkat']); ?>" width="360" height="240" class="service-unit-photo">
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($tiket_data['status'] === 'Selesai'): ?>
                            <div class="col-12 stagger-item">
                                <div class="surface-card border rounded-4 p-4 p-md-5 mt-2">
                                    <?php if (!empty($review_msg)): ?>
                                        <div class="alert alert-<?= $review_msg_type; ?> rounded-4 mb-4" role="alert">
                                            <?= htmlspecialchars($review_msg); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($existing_review): ?>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                            <h3 class="h5 fw-bold mb-0">Ulasan Anda untuk Tiket Ini</h3>
                                            <span class="badge <?= intval($existing_review['aktif']) === 1 ? 'bg-success' : 'pill-token'; ?> rounded-pill px-3 py-2">
                                                <?= intval($existing_review['aktif']) === 1 ? 'Sudah Tampil di Beranda' : 'Menunggu Persetujuan Admin'; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 star-rating-icon small mb-2">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="bi <?= $s <= intval($existing_review['rating']) ? 'bi-star-fill' : 'bi-star'; ?>" aria-hidden="true"></i>
                                            <?php endfor; ?>
                                            <span class="ms-2 small text-muted-theme"><?= htmlspecialchars($existing_review['tanggal_tampil']); ?></span>
                                        </div>
                                        <p class="small text-muted-theme mb-0">&ldquo;<?= htmlspecialchars($existing_review['komentar']); ?>&rdquo;</p>
                                    <?php else: ?>
                                        <h3 class="h5 fw-extrabold mb-1">Puas dengan Hasil Servis? Beri Rating &amp; Komentar</h3>
                                        <p class="text-muted-theme small mb-4">Masukan Anda membantu kami menjaga kualitas pengerjaan teknisi.</p>
                                        <form method="POST" action="tracking.php?q=<?= urlencode($tiket_data['kode_tiket']); ?>" data-loading-text="Mengirim Ulasan...">
                                            <?= csrfField(); ?>
                                            <input type="hidden" name="action" value="kirim_ulasan">
                                            <input type="hidden" name="kode_tiket" value="<?= htmlspecialchars($tiket_data['kode_tiket']); ?>">
                                            <div class="row g-3">
                                                <div class="col-md-5">
                                                    <label for="rev_nama" class="form-label small fw-bold">Nama Tampilan</label>
                                                    <input type="text" id="rev_nama" name="nama_pelanggan" value="<?= htmlspecialchars($tiket_data['nama_pelanggan']); ?>" class="form-control" required>
                                                </div>
                                                <div class="col-md-7">
                                                    <span class="form-label small fw-bold d-block">Pilih Bintang Penilaian *</span>
                                                    <div class="star-picker-wrap" data-star-picker>
                                                        <input type="hidden" id="rev_rating" name="rating" value="5" data-star-input>
                                                        <div class="star-picker-stars" role="radiogroup" aria-label="Pilih penilaian bintang 1 sampai 5">
                                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                                <button type="button" class="star-picker-btn is-active" data-value="<?= $s; ?>" role="radio" aria-checked="<?= $s === 5 ? 'true' : 'false'; ?>" aria-label="<?= $s; ?> bintang" title="<?= $s; ?> Bintang">
                                                                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                                                                </button>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <span class="star-picker-label small fw-semibold" data-star-label>5 / 5 - Sangat Puas</span>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label for="rev_komentar" class="form-label small fw-bold">Komentar Pengalaman Servis *</label>
                                                    <textarea id="rev_komentar" name="komentar" class="form-control" rows="3" required placeholder="Ceritakan pengalaman Anda (kecepatan, keramahan, kejelasan biaya, hasil unit)..."></textarea>
                                                </div>
                                                <div class="col-12">
                                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                                                        <i class="bi bi-star-fill me-2" aria-hidden="true"></i> Kirim Ulasan
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif (empty($search)): ?>
                    <div class="text-center py-4 stagger-item">
                        <i class="bi bi-clipboard2-check text-primary opacity-75" style="font-size: 4rem;" aria-hidden="true"></i>
                        <h2 class="h5 fw-bold mt-3">Masukkan Kode Tiket Anda</h2>
                        <p class="text-muted-theme small mx-auto mb-0" style="max-width: 520px;">
                            Cukup ketik kode tiket dari nota (misal <code>SRV-202610-001</code>) atau nomor WhatsApp lengkap yang Anda daftarkan.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

<?php require 'partials/public_footer.php'; ?>
