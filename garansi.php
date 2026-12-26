<?php
require_once 'config.php';
require_once 'auth.php';

$page_title = 'Cek Masa Garansi Servis - Tech Solution';
$active_menu = 'garansi';

$search = trim($_GET['q'] ?? $_GET['tiket'] ?? '');
$tiket_data = null;
$list_tiket = [];
$error_search = '';

if (!empty($search)) {
    $phone_variants = getPhoneVariants($search);

    if (!empty($phone_variants)) {
        $placeholders = implode(',', array_fill(0, count($phone_variants), '?'));
        $sql = "SELECT * FROM `laporan_servis` WHERE `kode_tiket` = ? OR `no_hp` IN ($placeholders) ORDER BY `tanggal_masuk` DESC";
        $stmt = $conn->prepare($sql);
        $types = str_repeat('s', 1 + count($phone_variants));
        $params = array_merge([$search], $phone_variants);
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `laporan_servis` WHERE `kode_tiket` = ? ORDER BY `tanggal_masuk` DESC");
        $stmt->bind_param("s", $search);
    }

    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $tiket_data = $res->fetch_assoc();
    } elseif ($res->num_rows > 1) {
        while ($row = $res->fetch_assoc()) {
            $list_tiket[] = $row;
        }
    } else {
        $error_search = "Nomor tiket atau nomor WhatsApp '<strong>" . htmlspecialchars($search) . "</strong>' tidak ditemukan. Pastikan memasukkan kode tiket lengkap (contoh: SRV-202610-001) atau nomor WA lengkap minimal 8 angka.";
    }
    $stmt->close();
}

/**
 * Hitung masa berlaku garansi dari catatan teknisi atau default 30 hari untuk servis Selesai
 */
function evaluateWarrantyInfo($row) {
    if ($row['status'] === 'Dibatalkan') {
        return [
            'status_label' => 'Servis Dibatalkan',
            'badge_class' => 'bg-danger text-white',
            'detail' => 'Tiket ini dibatalkan sehingga tidak memiliki masa garansi pengerjaan.',
            'aktif' => false,
            'berlaku_hingga' => '-'
        ];
    }

    if ($row['status'] !== 'Selesai' || empty($row['tanggal_selesai'])) {
        return [
            'status_label' => 'Masih Dalam Proses',
            'badge_class' => 'pill-token',
            'detail' => 'Garansi mulai dihitung otomatis setelah unit berstatus Selesai.',
            'aktif' => false,
            'berlaku_hingga' => 'Menunggu selesai'
        ];
    }

    $days = 30;
    if (!empty($row['catatan']) && preg_match('/(\d+)\s*hari/i', $row['catatan'], $m)) {
        $days = max(1, intval($m[1]));
    }

    $end_ts = strtotime($row['tanggal_selesai'] . " +{$days} days");
    $is_active = time() <= $end_ts;

    return [
        'status_label' => $is_active ? "Garansi Aktif ({$days} Hari)" : "Masa Garansi Habis",
        'badge_class' => $is_active ? 'bg-success text-white' : 'bg-secondary text-white',
        'detail' => $is_active
            ? 'Garansi berlaku untuk keluhan atau tindakan yang sama sesuai catatan nota teknisi.'
            : 'Masa garansi standar telah berakhir. Anda tetap dapat konsultasi pengecekan ulang bersama teknisi.',
        'aktif' => $is_active,
        'berlaku_hingga' => date('d F Y', $end_ts)
    ];
}

require 'partials/public_header.php';
?>
    <main>
        <section class="hero-nordic py-5 border-bottom border-theme">
            <div class="container py-2" data-stagger="hero" data-stagger-step="65">
                <div class="row justify-content-center text-center">
                    <div class="col-lg-8">
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2 stagger-item">CEK GARANSI NOTA</span>
                        <h1 class="hero-title fw-extrabold mb-2 stagger-item">Periksa Masa Berlaku Garansi Servis</h1>
                        <p class="text-muted-theme mb-4 stagger-item">
                            Masukkan nomor tiket pada nota Anda untuk melihat tanggal selesai pengerjaan dan batas akhir masa garansinya.
                        </p>

                        <form method="GET" action="garansi.php" class="surface-card border rounded-4 p-2 p-md-3 shadow-sm stagger-item">
                            <div class="row g-2">
                                <div class="col-md-9">
                                    <label for="garansi_q" class="visually-hidden">Nomor Tiket atau Nomor WhatsApp</label>
                                    <input type="text" id="garansi_q" name="q" value="<?= htmlspecialchars($search); ?>" class="form-control border-0" placeholder="Masukkan Nomor Tiket (contoh: SRV-202610-001) atau No. WA lengkap" required>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary rounded-pill w-100 fw-bold">
                                        <i class="bi bi-shield-check me-1" aria-hidden="true"></i> Cek Garansi
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5">
            <div class="container" data-stagger="immediate" data-stagger-step="65">
                <?php if (!empty($error_search)): ?>
                    <div class="alert alert-danger rounded-4 p-4 text-center stagger-item">
                        <i class="bi bi-exclamation-triangle-fill fs-2 d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-bold mb-1">Data Tidak Ditemukan</div>
                        <p class="small mb-0"><?= $error_search; ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($list_tiket) && !$tiket_data): ?>
                    <div class="surface-card border rounded-4 p-4 stagger-item">
                        <h2 class="h5 fw-bold mb-2">Ditemukan <?= count($list_tiket); ?> Nota untuk Nomor Tersebut</h2>
                        <p class="text-muted-theme small mb-3">Pilih salah satu perangkat untuk mengecek masa garansinya:</p>
                        <div class="d-grid gap-2">
                            <?php foreach ($list_tiket as $item): ?>
                                <a href="garansi.php?q=<?= urlencode($item['kode_tiket']); ?>" class="surface-alt border rounded-3 p-3 text-decoration-none d-flex justify-content-between align-items-center hover-card">
                                    <div>
                                        <span class="badge pill-token border border-theme font-monospace mb-1"><?= htmlspecialchars($item['kode_tiket']); ?></span>
                                        <div class="fw-bold"><?= htmlspecialchars($item['tipe_perangkat']); ?></div>
                                        <small class="text-muted-theme">Status: <?= htmlspecialchars($item['status']); ?></small>
                                    </div>
                                    <span class="btn btn-sm btn-primary rounded-pill px-3">Lihat Garansi</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tiket_data): ?>
                    <?php $w = evaluateWarrantyInfo($tiket_data); ?>
                    <div class="row justify-content-center">
                        <div class="col-lg-9 stagger-item">
                            <div class="surface-card border rounded-4 p-4 p-md-5">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-4 border-bottom border-theme">
                                    <div>
                                        <small class="text-muted-theme d-block">Nomor Tiket Nota</small>
                                        <h2 class="h4 fw-extrabold font-monospace text-primary mb-0"><?= htmlspecialchars($tiket_data['kode_tiket']); ?></h2>
                                    </div>
                                    <span class="badge <?= $w['badge_class']; ?> rounded-pill px-3 py-2 fs-6">
                                        <?= htmlspecialchars($w['status_label']); ?>
                                    </span>
                                </div>

                                <div class="row g-4 mb-4">
                                    <div class="col-md-6">
                                        <div class="surface-alt border rounded-4 p-3 h-100">
                                            <div class="small text-muted-theme mb-1">Perangkat &amp; Pemilik</div>
                                            <div class="fw-bold mb-1"><?= htmlspecialchars($tiket_data['tipe_perangkat']); ?></div>
                                            <div class="small text-muted-theme">Atas nama: <?= htmlspecialchars($tiket_data['nama_pelanggan']); ?></div>
                                            <div class="small text-muted-theme mt-2">
                                                <strong>Tindakan:</strong> <?= !empty($tiket_data['tindakan']) ? htmlspecialchars($tiket_data['tindakan']) : 'Belum tercatat'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="surface-alt border rounded-4 p-3 h-100">
                                            <div class="small text-muted-theme mb-1">Masa Berlaku Garansi</div>
                                            <div class="fw-bold mb-1">Berlaku sampai: <?= htmlspecialchars($w['berlaku_hingga']); ?></div>
                                            <div class="small text-muted-theme">
                                                Tanggal Selesai: <?= !empty($tiket_data['tanggal_selesai']) ? date('d F Y', strtotime($tiket_data['tanggal_selesai'])) : 'Belum selesai'; ?>
                                            </div>
                                            <?php if (!empty($tiket_data['catatan'])): ?>
                                                <div class="small text-primary mt-2 fw-semibold">Catatan: <?= htmlspecialchars($tiket_data['catatan']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <p class="small text-muted-theme mb-4"><?= htmlspecialchars($w['detail']); ?></p>

                                <div class="d-flex flex-wrap gap-2">
                                    <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20ingin%20klaim%20atau%20tanya%20garansi%20tiket%20<?= urlencode($tiket_data['kode_tiket']); ?>" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill px-4 fw-bold">
                                        <i class="bi bi-whatsapp me-2" aria-hidden="true"></i> Tanya / Klaim Garansi via WhatsApp
                                    </a>
                                    <a href="cetak_laporan.php?id=<?= $tiket_data['id']; ?>&tiket=<?= urlencode($tiket_data['kode_tiket']); ?>" target="_blank" class="btn btn-outline-theme rounded-pill px-4 fw-semibold">
                                        <i class="bi bi-printer me-2" aria-hidden="true"></i> Cetak Ulang Nota
                                    </a>
                                    <a href="tracking.php?q=<?= urlencode($tiket_data['kode_tiket']); ?>" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
                                        Lihat Progres Servis
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php elseif (empty($search)): ?>
                    <div class="text-center py-4 stagger-item">
                        <i class="bi bi-shield-check text-primary opacity-75" style="font-size: 4rem;" aria-hidden="true"></i>
                        <h2 class="h5 fw-bold mt-3">Cara Cek Garansi Servis</h2>
                        <p class="text-muted-theme small mx-auto mb-0" style="max-width: 520px;">
                            Coba masukkan kode tiket contoh <code>SRV-202610-001</code> atau nomor tiket yang tertera pada nota tanda terima Anda.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

<?php require 'partials/public_footer.php'; ?>
