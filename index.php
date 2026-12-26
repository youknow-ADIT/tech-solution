<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'includes/site_data.php';

$page_title = 'Tech Solution - Servis Komputer, Laptop & Pasang Jaringan IT';
$active_menu = 'beranda';

$packages = getServicePackages($conn);
$faqs = getWorkshopFaqs($conn);
$articles = array_slice(getBlogArticles($conn), 0, 3);
$partners = getPartnersList($conn);
$reviews = getCustomerReviews($conn);

$review_total = count($reviews);
$review_avg = 0;
if ($review_total > 0) {
    $sum = 0;
    foreach ($reviews as $rv) {
        $sum += $rv['rating'];
    }
    $review_avg = $sum / $review_total;
}

require 'partials/public_header.php';
?>
    <!-- ================= HERO SPLIT + MASCOT SHOWCASE ================= -->
    <section class="hero-nordic py-5 border-bottom border-theme">
        <div class="container py-lg-3" data-stagger="hero" data-stagger-step="65">
            <div class="row align-items-center g-4 g-lg-5 mb-4">
                <!-- Kolom Kiri -->
                <div class="col-lg-7 d-flex flex-column justify-content-between">
                    <div>
                        <div class="stagger-item d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill border surface-card small fw-semibold mb-3">
                            <i class="bi bi-geo-alt-fill text-accent" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(TECH_ADDRESS); ?></span>
                        </div>

                        <h1 class="hero-title fw-extrabold mb-3 stagger-item">
                            Butuh <span class="text-primary">servis laptop &amp; PC</span> atau <span class="text-primary">pasang WiFi kantor</span>?
                        </h1>

                        <p class="lead text-muted-theme mb-4 stagger-item" style="font-size: 1.05rem;">
                            Kami cek kerusakan dulu sebelum dikerjakan, jelaskan biayanya di awal, dan setiap pengerjaan bisa Anda pantau lewat nomor tiket dari HP.
                        </p>

                        <div class="d-flex flex-wrap gap-3 mb-4 stagger-item">
                            <a href="layanan.php#form-booking" class="btn btn-primary btn-lg rounded-3 px-4 fw-bold">
                                <i class="bi bi-calendar-check me-2" aria-hidden="true"></i> Booking Servis
                            </a>
                            <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20servis%20atau%20jaringan" target="_blank" rel="noopener" class="btn btn-outline-theme btn-lg rounded-3 px-4 fw-semibold">
                                <i class="bi bi-whatsapp text-success me-2" aria-hidden="true"></i> Tanya via WhatsApp
                            </a>
                        </div>
                    </div>

                    <!-- 3 Kartu Keunggulan Operasional Nyata -->
                    <div class="row g-3 pt-2 stagger-item" data-stagger-dir="pop">
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-4 border surface-card bento-card h-100 d-flex flex-column justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-clipboard-check text-primary" aria-hidden="true"></i>
                                    <span class="fw-bold small">Dicek Dulu</span>
                                </div>
                                <div class="text-muted-theme small lh-sm">Biaya jelas sebelum dikerjakan</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-4 border surface-card bento-card h-100 d-flex flex-column justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-phone text-primary" aria-hidden="true"></i>
                                    <span class="fw-bold small">Pantau HP</span>
                                </div>
                                <div class="text-muted-theme small lh-sm">Lacak 5 tahap lewat kode tiket</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-4 border surface-card bento-card h-100 d-flex flex-column justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-shield-check text-primary" aria-hidden="true"></i>
                                    <span class="fw-bold small">Garansi Nota</span>
                                </div>
                                <div class="text-muted-theme small lh-sm">Masa berlaku bisa cek online</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Karakter Teknisi Besar + Kartu Jam Buka Menempel -->
                <div class="col-lg-5" data-stagger="hero" data-stagger-dir="pop" data-stagger-offset="2" data-stagger-step="90">
                    <div class="hero-mascot-stage stagger-item">
                        <button type="button" class="hero-mascot-trigger" aria-label="Sapa teknisi Tech Solution" title="Klik untuk menyapa teknisi">
                            <img src="assets/img/mascot-teknisi.png"
                                 alt="Ilustrasi Teknisi Tech Solution membawa laptop dan kotak perkakas"
                                 width="1500"
                                 height="2000"
                                 fetchpriority="high"
                                 class="hero-mascot-img">
                        </button>

                        <!-- Kartu Jam Operasional Tersemat Rapi -->
                        <div class="hero-hours-dock surface-card bento-card border rounded-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2 stagger-item">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-clock"></i></span>
                                <div class="min-w-0">
                                    <div class="fw-bold small">Jam Buka Workshop</div>
                                    <div class="text-muted-theme small"><?= htmlspecialchars(TECH_HOURS); ?></div>
                                </div>
                            </div>
                            <a href="kontak.php" class="btn btn-sm pill-token rounded-pill px-3 fw-semibold text-nowrap">Lokasi</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bento Strip Full-Width: Yang Kami Kerjakan + Cek Kode Tiket -->
            <div class="hero-workshop-panel bento-card rounded-4 p-4 shadow-sm" data-stagger="immediate" data-stagger-step="70">
                <div class="row align-items-center g-3 pb-3 mb-3 border-bottom border-white border-opacity-15 stagger-item">
                    <div class="col-md-6">
                        <span class="fw-bold"><i class="bi bi-tools me-2" aria-hidden="true"></i>Yang Kami Kerjakan</span>
                    </div>
                    <div class="col-md-6">
                        <form action="tracking.php" method="GET">
                            <label for="hero_track_q" class="visually-hidden">Cek kode tiket servis Anda</label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="hero_track_q" name="q" class="form-control hero-track-input" placeholder="Cek kode tiket Anda (mis. SRV-202610-001)" required>
                                <button type="submit" class="btn btn-accent fw-bold px-3">Cek Tiket</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4 stagger-item">
                        <a href="katalog.php?kategori=komputer" class="hero-panel-row p-3 rounded-3 text-decoration-none text-white d-flex align-items-center gap-3 h-100">
                            <span class="pillar-icon bg-white bg-opacity-10 text-white" aria-hidden="true"><i class="bi bi-laptop"></i></span>
                            <div class="min-w-0">
                                <div class="fw-bold small mb-1">Servis Laptop &amp; PC</div>
                                <div class="opacity-75 small lh-sm">Mati total, ganti LCD, keyboard &amp; install ulang OS</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 stagger-item">
                        <a href="katalog.php?kategori=upgrade" class="hero-panel-row p-3 rounded-3 text-decoration-none text-white d-flex align-items-center gap-3 h-100">
                            <span class="pillar-icon bg-white bg-opacity-10 text-white" aria-hidden="true"><i class="bi bi-lightning-charge"></i></span>
                            <div class="min-w-0">
                                <div class="fw-bold small mb-1">Upgrade SSD &amp; Tambah RAM</div>
                                <div class="opacity-75 small lh-sm">Laptop lebih cepat tanpa menghapus data kerja</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 stagger-item">
                        <a href="katalog.php?kategori=jaringan" class="hero-panel-row p-3 rounded-3 text-decoration-none text-white d-flex align-items-center gap-3 h-100">
                            <span class="pillar-icon bg-white bg-opacity-10 text-white" aria-hidden="true"><i class="bi bi-router"></i></span>
                            <div class="min-w-0">
                                <div class="fw-bold small mb-1">Pasang Kabel LAN &amp; WiFi Kantor</div>
                                <div class="opacity-75 small lh-sm">Setting MikroTik, Access Point &amp; kabel Cat6</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main>
        <!-- ================= 3 PILAR AKSES CEPAT ================= -->
        <section class="py-4 border-bottom border-theme" data-stagger="immediate" data-stagger-dir="pop" data-stagger-step="85">
            <div class="container py-2">
                <div class="row g-3">
                    <div class="col-md-4 stagger-item">
                        <a href="katalog.php" class="surface-card bento-card border rounded-4 p-4 h-100 d-flex align-items-start gap-3 text-decoration-none hover-card">
                            <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-grid"></i></span>
                            <div class="min-w-0">
                                <h2 class="h6 fw-bold mb-1">Lihat Daftar Paket &amp; Harga</h2>
                                <p class="text-muted-theme small mb-0">Cek perkiraan biaya servis laptop, upgrade SSD/RAM, dan pemasangan jaringan.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 stagger-item">
                        <a href="layanan.php#form-booking" class="surface-card bento-card border rounded-4 p-4 h-100 d-flex align-items-start gap-3 text-decoration-none hover-card">
                            <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-wrench-adjustable"></i></span>
                            <div class="min-w-0">
                                <h2 class="h6 fw-bold mb-1">Daftar Servis atau Panggil Teknisi</h2>
                                <p class="text-muted-theme small mb-0">Isi keluhan perangkat atau jadwal pasang WiFi kantor, kode tiket langsung keluar.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 stagger-item">
                        <a href="garansi.php" class="surface-card bento-card border rounded-4 p-4 h-100 d-flex align-items-start gap-3 text-decoration-none hover-card">
                            <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                            <div class="min-w-0">
                                <h2 class="h6 fw-bold mb-1">Cek Proses &amp; Masa Garansi</h2>
                                <p class="text-muted-theme small mb-0">Pantau status pengerjaan perangkat dan periksa masa garansi nota servis Anda.</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= KATALOG PILIHAN + FILTER STAGGER ================= -->
        <section class="py-5" data-stagger="scroll" data-stagger-step="80">
            <div class="container py-2">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 stagger-item">
                    <div>
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2">DAFTAR PAKET POPULER</span>
                        <h2 class="fw-extrabold mb-1">Pilih Paket Servis atau Pasang Jaringan</h2>
                        <p class="text-muted-theme small mb-0">Klik kategori untuk menyaring layanan, lalu lanjutkan ke form booking bila cocok.</p>
                    </div>
                    <a href="katalog.php" class="btn btn-outline-theme rounded-pill px-4 fw-semibold">
                        Lihat Semua Paket <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- Bar Filter Interaktif -->
                <div class="d-flex flex-wrap gap-2 mb-4 stagger-item" data-filter-group data-filter-target="#homePackageGrid" role="group" aria-label="Filter kategori paket">
                    <button type="button" class="filter-pill is-active" data-filter="semua">Semua</button>
                    <button type="button" class="filter-pill" data-filter="komputer">Laptop &amp; PC</button>
                    <button type="button" class="filter-pill" data-filter="upgrade">Upgrade SSD / RAM</button>
                    <button type="button" class="filter-pill" data-filter="jaringan">Jaringan &amp; WiFi</button>
                </div>

                <!-- Grid Kartu Paket -->
                <div id="homePackageGrid" class="row g-4">
                    <?php foreach (array_slice($packages, 0, 6) as $pkg): ?>
                        <div class="col-md-6 col-lg-4 stagger-item filter-card" data-cat="<?= htmlspecialchars($pkg['kategori']); ?>">
                            <article class="surface-card bento-card border rounded-4 p-4 h-100 d-flex flex-column justify-content-between hover-card">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($pkg['kategori_label']); ?></span>
                                        <span class="small text-muted-theme fw-semibold"><?= htmlspecialchars($pkg['garansi']); ?></span>
                                    </div>
                                    <h3 class="h5 fw-bold mb-2"><?= htmlspecialchars($pkg['judul']); ?></h3>
                                    <p class="text-muted-theme small mb-3"><?= htmlspecialchars($pkg['ringkasan']); ?></p>
                                    <ul class="list-unstyled small text-muted-theme mb-3">
                                        <?php foreach ($pkg['spesifikasi'] as $sp): ?>
                                            <li class="mb-1"><i class="bi bi-check2 text-primary me-2" aria-hidden="true"></i><?= htmlspecialchars($sp); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="pt-3 border-top border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <span class="fw-bold small tabular-nums"><?= htmlspecialchars($pkg['harga']); ?></span>
                                    <a href="layanan.php?paket=<?= urlencode($pkg['id']); ?>#form-booking" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold text-nowrap">
                                        Booking Paket
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ================= LAYANAN TEKNISI ================= -->
        <section class="py-5 border-top border-bottom border-theme surface-alt" data-stagger="scroll" data-stagger-step="75">
            <div class="container py-2">
                <div class="mb-4 stagger-item" style="max-width: 620px;">
                    <span class="badge pill-token rounded-pill px-3 py-2 mb-2">LAYANAN TEKNISI</span>
                    <h2 class="fw-extrabold mb-2">Semua Dikerjakan Rapi dan Bisa Dipantau</h2>
                    <p class="text-muted-theme small mb-0">
                        Baik untuk unit pribadi maupun kantor, setiap pekerjaan dicatat di sistem agar riwayat perbaikan dan garansi tetap jelas.
                    </p>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-4 stagger-item">
                        <div class="surface-card border rounded-4 p-4 h-100">
                            <span class="pillar-icon pill-token mb-3" aria-hidden="true"><i class="bi bi-cpu"></i></span>
                            <h3 class="h5 fw-bold mb-2">Perbaikan Komputer &amp; Laptop</h3>
                            <p class="text-muted-theme small mb-0">Mati total, layar pecah, keyboard bermasalah, panas berlebih, hingga ganti SSD &amp; RAM tanpa format data.</p>
                        </div>
                    </div>
                    <div class="col-md-4 stagger-item">
                        <div class="surface-card border rounded-4 p-4 h-100">
                            <span class="pillar-icon pill-token mb-3" aria-hidden="true"><i class="bi bi-diagram-3"></i></span>
                            <h3 class="h5 fw-bold mb-2">Pemasangan Jaringan Kantor</h3>
                            <p class="text-muted-theme small mb-0">Penarikan kabel LAN Cat6, penataan server rack, setting MikroTik agar internet stabil, dan pemasangan Access Point WiFi.</p>
                        </div>
                    </div>
                    <div class="col-md-4 stagger-item">
                        <div class="surface-card border rounded-4 p-4 h-100">
                            <span class="pillar-icon pill-token mb-3" aria-hidden="true"><i class="bi bi-database-check"></i></span>
                            <h3 class="h5 fw-bold mb-2">Selamatkan Data &amp; Install Ulang</h3>
                            <p class="text-muted-theme small mb-0">Penyelamatan file dari harddisk/flashdisk yang terbaca error, serta install ulang Windows lengkap dengan driver resmi.</p>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 stagger-item">
                    <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20ingin%20konsultasi%20servis" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill px-4 fw-semibold">
                        <i class="bi bi-whatsapp me-2" aria-hidden="true"></i> Tanya Teknisi via WhatsApp
                    </a>
                    <a href="tracking.php" class="btn btn-outline-theme rounded-pill px-4 fw-semibold">Cek Status Servis</a>
                    <a href="garansi.php" class="btn btn-outline-theme rounded-pill px-4 fw-semibold">Cek Masa Garansi</a>
                </div>
            </div>
        </section>

        <!-- ================= DUA KOLOM: FAQ & TIPS ARTIKEL ================= -->
        <section class="py-5" data-stagger="scroll" data-stagger-step="70">
            <div class="container py-2">
                <div class="row g-5">
                    <!-- Kolom Kiri: FAQ Akordion -->
                    <div class="col-lg-6 stagger-item">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <span class="badge pill-token rounded-pill px-3 py-1 mb-1">TANYA JAWAB</span>
                                <h2 class="h4 fw-extrabold mb-0">Pertanyaan yang Sering Ditanyakan</h2>
                            </div>
                        </div>
                        <div class="d-grid gap-3">
                            <?php foreach ($faqs as $idx => $faq): ?>
                                <div class="faq-row rounded-4 <?= $idx === 0 ? 'is-open' : ''; ?>">
                                    <button type="button" class="faq-toggle px-4 py-3 d-flex align-items-center justify-content-between gap-3 fw-bold small" aria-expanded="<?= $idx === 0 ? 'true' : 'false'; ?>">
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

                    <!-- Kolom Kanan: Tips & Artikel -->
                    <div class="col-lg-6 stagger-item">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <span class="badge pill-token rounded-pill px-3 py-1 mb-1">TIPS &amp; ARTIKEL</span>
                                <h2 class="h4 fw-extrabold mb-0">Panduan Singkat Seputar Laptop &amp; WiFi</h2>
                            </div>
                            <a href="blog.php" class="small fw-bold text-primary text-decoration-none text-nowrap">Semua Artikel &rarr;</a>
                        </div>
                        <div class="d-grid gap-3">
                            <?php foreach ($articles as $art): ?>
                                <?php
                                    $art_img = trim($art['gambar'] ?? '');
                                    $has_safe_art_img = $art_img !== '' && !preg_match('/^\s*(javascript|data|vbscript):/i', $art_img);
                                ?>
                                <a href="blog.php?baca=<?= urlencode($art['slug']); ?>" class="surface-card bento-card border rounded-4 p-4 text-decoration-none hover-card d-flex align-items-start justify-content-between gap-3">
                                    <?php if ($has_safe_art_img): ?>
                                        <img src="<?= htmlspecialchars($art_img); ?>" alt="<?= htmlspecialchars($art['judul']); ?>" width="92" height="76" class="home-article-thumb" loading="lazy">
                                    <?php endif; ?>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                            <span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($art['kategori']); ?></span>
                                            <span class="text-muted-theme small"><?= htmlspecialchars($art['tanggal']); ?></span>
                                        </div>
                                        <h3 class="h6 fw-bold mb-2 lh-sm"><?= htmlspecialchars($art['judul']); ?></h3>
                                        <p class="text-muted-theme small mb-0 lh-base"><?= htmlspecialchars($art['ringkasan']); ?></p>
                                    </div>
                                    <span class="pillar-icon pill-token rounded-circle flex-shrink-0" style="width: 34px; height: 34px; font-size: 0.95rem;" aria-hidden="true">
                                        <i class="bi bi-arrow-up-right"></i>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if (!empty($partners)): ?>
        <!-- ================= MITRA KERJA SAMA ================= -->
        <section id="mitra" class="py-5 border-top border-theme surface-alt" data-stagger="scroll" data-stagger-dir="pop" data-stagger-step="70">
            <div class="container py-2">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 stagger-item">
                    <div>
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2">KERJA SAMA</span>
                        <h2 class="fw-extrabold mb-1">Instansi &amp; Usaha yang Sudah Bekerja Sama</h2>
                        <p class="text-muted-theme small mb-0">Dikelola langsung dari menu Admin &rarr; Isi Konten Web &rarr; Mitra Kerja Sama.</p>
                    </div>
                    <a href="kontak.php" class="btn btn-outline-theme rounded-pill px-4 fw-semibold">Ajukan Kerja Sama</a>
                </div>

                <div class="row g-3">
                    <?php foreach ($partners as $mt): ?>
                        <?php
                            $clean_name = trim(preg_replace('/^\[Contoh\]\s*/i', '', $mt['nama']));
                            $words = preg_split('/\s+/', $clean_name);
                            $initials = strtoupper(substr($words[0] ?? 'TS', 0, 1) . substr($words[1] ?? '', 0, 1));
                            $logo_src = trim($mt['logo'] ?? '');
                            $has_safe_logo = $logo_src !== '' && !preg_match('/^\s*(javascript|data|vbscript):/i', $logo_src);
                        ?>
                        <div class="col-sm-6 col-lg-3 stagger-item">
                            <div class="surface-card bento-card border rounded-4 p-4 h-100 d-flex flex-column justify-content-between hover-card">
                                <div>
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <?php if ($has_safe_logo): ?>
                                            <span class="partner-logo-box flex-shrink-0">
                                                <img src="<?= htmlspecialchars($logo_src); ?>" alt="Logo <?= htmlspecialchars($clean_name); ?>" width="40" height="40" class="partner-logo-img" loading="lazy">
                                            </span>
                                        <?php else: ?>
                                            <span class="pillar-icon pill-token fw-extrabold small flex-shrink-0" aria-hidden="true"><?= htmlspecialchars($initials); ?></span>
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <h3 class="h6 fw-bold mb-0"><?= htmlspecialchars($mt['nama']); ?></h3>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($mt['bidang']); ?></span>
                                    </div>
                                    <?php if (!empty($mt['keterangan'])): ?>
                                        <p class="text-muted-theme small mb-0"><?= htmlspecialchars($mt['keterangan']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if (!empty($reviews)): ?>
        <!-- ================= RATING & KOMENTAR PELANGGAN (DI ATAS FOOTER) ================= -->
        <section id="ulasan" class="py-5 border-top border-theme" data-stagger="scroll" data-stagger-step="70">
            <div class="container py-2">
                <div class="row align-items-end justify-content-between g-3 mb-4 stagger-item">
                    <div class="col-lg-7">
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2">RATING &amp; KOMENTAR</span>
                        <h2 class="fw-extrabold mb-1">Kata Pelanggan Setelah Servis di Tech Solution</h2>
                        <p class="text-muted-theme small mb-0">Data ulasan dikelola lewat Admin agar sesuai pengalaman pelanggan nyata.</p>
                    </div>
                    <div class="col-lg-5 d-flex justify-content-lg-end">
                        <div class="surface-card border rounded-4 px-4 py-3 d-inline-flex align-items-center gap-3">
                            <div class="h3 fw-extrabold mb-0 text-primary tabular-nums"><?= number_format($review_avg, 1); ?></div>
                            <div>
                                <div class="d-flex align-items-center gap-1 star-rating-icon small" aria-label="Rata-rata <?= number_format($review_avg, 1); ?> dari 5 bintang">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="bi <?= $s <= round($review_avg) ? 'bi-star-fill' : 'bi-star'; ?>" aria-hidden="true"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="small text-muted-theme fw-semibold"><?= $review_total; ?> Ulasan Tercatat</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="col-md-6 col-lg-4 stagger-item">
                            <article class="surface-card bento-card border rounded-4 p-4 h-100 d-flex flex-column justify-content-between hover-card">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div class="d-flex align-items-center gap-1 star-rating-icon small" aria-label="Rating <?= $rv['rating']; ?> dari 5 bintang">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="bi <?= $s <= $rv['rating'] ? 'bi-star-fill' : 'bi-star'; ?>" aria-hidden="true"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="badge pill-token rounded-pill px-2 py-1 tabular-nums"><?= $rv['rating']; ?> / 5</span>
                                    </div>
                                    <p class="small mb-3 lh-base">&ldquo;<?= htmlspecialchars($rv['komentar']); ?>&rdquo;</p>
                                </div>
                                <div class="pt-3 border-top border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-bold small"><?= htmlspecialchars($rv['nama']); ?></div>
                                        <div class="text-muted-theme" style="font-size: 0.78rem;"><?= htmlspecialchars($rv['layanan']); ?></div>
                                    </div>
                                    <span class="text-muted-theme small text-nowrap"><?= htmlspecialchars($rv['tanggal']); ?></span>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= BANNER KONVERSI GELAP ================= -->
        <section class="pb-4" data-stagger="scroll">
            <div class="container">
                <div class="surface-banner rounded-4 p-4 p-lg-5 stagger-item">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-7">
                            <span class="badge btn-accent rounded-pill px-3 py-2 mb-2">Workshop Tanjung Morawa</span>
                            <h2 class="fw-extrabold mb-2">Perangkat bermasalah atau mau rapikan jaringan kantor?</h2>
                            <p class="opacity-75 small mb-0">
                                Kirim keluhan lewat form booking untuk langsung mendapat nomor tiket, atau chat WhatsApp teknisi kami untuk tanya perkiraan biaya.
                            </p>
                        </div>
                        <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
                            <a href="layanan.php#form-booking" class="btn btn-accent rounded-pill px-4 fw-bold">
                                Isi Form Booking
                            </a>
                            <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20konsultasi%20servis" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill px-4 fw-semibold">
                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Chat WhatsApp
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

<?php require 'partials/public_footer.php'; ?>
