<?php
/**
 * Footer Publik Bersama (3 Kolom + Floating WhatsApp Popover)
 */
?>
    <footer class="site-footer border-top pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4 pb-4 border-bottom border-theme">
                <!-- Kolom 1: Identitas & Workshop -->
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <?php $logo_footer = getAppLogo('dark'); ?>
                        <?php if ($logo_footer['found']): ?>
                            <?php if ($logo_footer['is_white_on_light']): ?>
                                <span class="brand-logo-wrap d-inline-flex align-items-center justify-content-center rounded-3 p-1">
                                    <img src="<?= $logo_footer['path']; ?>" alt="Logo Tech Solution" height="28" style="height: 28px; width: auto; object-fit: contain;">
                                </span>
                            <?php else: ?>
                                <img src="<?= $logo_footer['path']; ?>" alt="Logo Tech Solution" height="34" style="height: 34px; width: auto; object-fit: contain;">
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="brand-icon" aria-hidden="true"><i class="bi bi-hdd-network-fill"></i></span>
                        <?php endif; ?>
                        <span class="brand-wordmark fs-5"><?= htmlspecialchars(TECH_BRAND_NAME); ?></span>
                    </div>
                    <p class="text-muted-theme small mb-3" style="max-width: 380px;">
                        Bengkel servis komputer &amp; laptop serta jasa pasang jaringan kantor (kabel LAN, MikroTik, dan WiFi Access Point) dengan biaya jelas di awal dan garansi tercatat di nota.
                    </p>
                    <ul class="list-unstyled small text-muted-theme mb-0 space-y-1">
                        <li class="mb-1"><i class="bi bi-geo-alt-fill text-accent me-2" aria-hidden="true"></i><?= htmlspecialchars(TECH_ADDRESS); ?></li>
                        <li class="mb-1"><i class="bi bi-clock-fill text-primary me-2" aria-hidden="true"></i><?= htmlspecialchars(TECH_HOURS); ?></li>
                        <li><i class="bi bi-envelope-fill text-primary me-2" aria-hidden="true"></i><?= htmlspecialchars(TECH_EMAIL); ?></li>
                    </ul>
                </div>

                <!-- Kolom 2: 7 Menu Utama + Akses Petugas -->
                <div class="col-lg-4 col-md-6">
                    <h2 class="h6 fw-bold mb-3">Menu Halaman</h2>
                    <div class="row row-cols-2 g-2 small">
                        <div><a href="index.php" class="footer-link">Beranda</a></div>
                        <div><a href="katalog.php" class="footer-link">Daftar Paket</a></div>
                        <div><a href="layanan.php" class="footer-link">Booking Servis</a></div>
                        <div><a href="tracking.php" class="footer-link">Cek Servis</a></div>
                        <div><a href="garansi.php" class="footer-link">Cek Garansi</a></div>
                        <div><a href="blog.php" class="footer-link">Tips &amp; Artikel</a></div>
                        <div><a href="kontak.php" class="footer-link">Kontak</a></div>
                        <div><a href="index.php#mitra" class="footer-link">Mitra Kerja Sama</a></div>
                        <div><a href="index.php#ulasan" class="footer-link">Rating &amp; Ulasan</a></div>
                        <div>
                            <?php if (isLoggedIn()): ?>
                                <a href="laporan.php" class="footer-link fw-semibold">Dashboard Petugas</a>
                            <?php else: ?>
                                <a href="login.php" class="footer-link fw-semibold">Login Petugas</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Kolom 3: Hubungi Langsung -->
                <div class="col-lg-3 col-md-6">
                    <h2 class="h6 fw-bold mb-3">Hubungi Langsung</h2>
                    <div class="d-grid gap-2">
                        <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20servis%20laptop%20atau%20PC" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill fw-semibold justify-content-start px-3">
                            <i class="bi bi-whatsapp me-2" aria-hidden="true"></i> WA Servis PC / Laptop
                        </a>
                        <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20pasang%20WiFi%20atau%20kabel%20LAN" target="_blank" rel="noopener" class="btn btn-outline-theme rounded-pill fw-semibold justify-content-start px-3">
                            <i class="bi bi-router me-2" aria-hidden="true"></i> WA Pasang WiFi / LAN
                        </a>
                    </div>
                </div>
            </div>

            <div class="pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted-theme">
                <span>&copy; <?= date('Y'); ?> Tech Solution. Aditya Pratama - 250121156-TIF B202.</span>
                <span>Servis Rapi, Biaya Jelas, Garansi Tercatat.</span>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Popover -->
    <div class="floating-wa-wrap">
        <div id="waPopover" class="wa-popover surface-card border rounded-4 p-3 shadow-lg" role="dialog" aria-label="Pilih tujuan chat WhatsApp" aria-hidden="true">
            <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom border-theme">
                <span class="fw-bold small">Chat Teknisi Tech Solution</span>
                <button type="button" id="closeWaPopover" class="btn btn-sm btn-outline-theme rounded-circle p-0" style="width: 30px; height: 30px; min-height: 30px;" aria-label="Tutup pilihan chat">
                    <i class="bi bi-x" aria-hidden="true"></i>
                </button>
            </div>
            <div class="d-grid gap-2">
                <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20servis%20laptop%20atau%20PC" target="_blank" rel="noopener" class="wa-route-item p-3 rounded-3 border border-theme text-decoration-none">
                    <div class="fw-bold small">Servis Laptop &amp; PC</div>
                    <div class="text-muted-theme" style="font-size: 0.78rem;">Tanya kerusakan, upgrade SSD &amp; estimasi</div>
                </a>
                <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20pasang%20jaringan%20LAN%20atau%20MikroTik" target="_blank" rel="noopener" class="wa-route-item p-3 rounded-3 border border-theme text-decoration-none">
                    <div class="fw-bold small">Pasang WiFi &amp; Jaringan Kantor</div>
                    <div class="text-muted-theme" style="font-size: 0.78rem;">Kabel LAN Cat6, MikroTik &amp; Access Point</div>
                </a>
            </div>
        </div>
        <button type="button" id="waFloatToggle" class="btn btn-whatsapp rounded-pill px-4 shadow-lg fw-bold gap-2" aria-expanded="false" aria-controls="waPopover">
            <i class="bi bi-whatsapp fs-5" aria-hidden="true"></i>
            <span>Chat WhatsApp</span>
        </button>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="assets/js/motion.js" defer></script>
</body>
</html>
