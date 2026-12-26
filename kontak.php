<?php
require_once 'config.php';
require_once 'auth.php';

$page_title = 'Kontak & Lokasi Workshop - Tech Solution';
$active_menu = 'kontak';

require 'partials/public_header.php';
?>
    <main>
        <section class="hero-nordic py-5 border-bottom border-theme">
            <div class="container py-2" data-stagger="hero" data-stagger-step="65">
                <span class="badge pill-token rounded-pill px-3 py-2 mb-2 stagger-item">KONTAK &amp; ALAMAT</span>
                <h1 class="hero-title fw-extrabold mb-2 stagger-item">Hubungi Teknisi atau Kunjungi Workshop Kami</h1>
                <p class="text-muted-theme mb-0 stagger-item" style="max-width: 620px;">
                    Pilih jalur WhatsApp sesuai kebutuhan Anda agar langsung dijawab oleh teknisi yang menangani.
                </p>
            </div>
        </section>

        <section class="py-5">
            <div class="container" data-stagger="immediate" data-stagger-step="70">
                <div class="row g-4">
                    <div class="col-lg-6 stagger-item">
                        <div class="surface-card border rounded-4 p-4 p-md-5 h-100">
                            <h2 class="h4 fw-bold mb-4">Alamat &amp; Jam Buka</h2>
                            <div class="d-grid gap-3 small">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                                    <div>
                                        <div class="fw-bold">Lokasi Workshop</div>
                                        <div class="text-muted-theme"><?= htmlspecialchars(TECH_ADDRESS); ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start gap-3">
                                    <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
                                    <div>
                                        <div class="fw-bold">Telepon / WhatsApp</div>
                                        <div class="text-muted-theme"><?= htmlspecialchars(TECH_PHONE_DISPLAY); ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start gap-3">
                                    <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-envelope-fill"></i></span>
                                    <div>
                                        <div class="fw-bold">Email</div>
                                        <div class="text-muted-theme"><?= htmlspecialchars(TECH_EMAIL); ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start gap-3">
                                    <span class="pillar-icon pill-token" aria-hidden="true"><i class="bi bi-clock-fill"></i></span>
                                    <div>
                                        <div class="fw-bold">Jam Operasional</div>
                                        <div class="text-muted-theme"><?= htmlspecialchars(TECH_HOURS); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6 stagger-item">
                        <div class="surface-banner rounded-4 p-4 p-md-5 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <span class="badge btn-accent rounded-pill px-3 py-1 mb-3">Chat Langsung</span>
                                <h2 class="h4 fw-bold mb-2">Pilih Keperluan Anda</h2>
                                <p class="small opacity-75 mb-4">
                                    Untuk antrian servis yang sudah tercatat kode tiketnya, gunakan menu Cek Servis atau kirim foto kendala lewat WhatsApp.
                                </p>
                            </div>

                            <div class="d-grid gap-3">
                                <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20servis%20komputer%20atau%20laptop" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-4 p-3 justify-content-between fw-bold">
                                    <span><i class="bi bi-whatsapp me-2" aria-hidden="true"></i> Tanya Servis Komputer &amp; Laptop</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                                <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20pasang%20jaringan%20WiFi%20atau%20kabel%20LAN" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-4 p-3 justify-content-between fw-bold">
                                    <span><i class="bi bi-whatsapp me-2" aria-hidden="true"></i> Tanya Pasang WiFi, LAN &amp; MikroTik</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                                <a href="layanan.php#form-booking" class="btn btn-primary rounded-4 p-3 justify-content-between fw-bold">
                                    <span><i class="bi bi-calendar-check me-2" aria-hidden="true"></i> Daftar Servis Lewat Web</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Peta Lokasi Workshop -->
                <div class="surface-card border rounded-4 p-4 mt-4 stagger-item">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Peta Lokasi Workshop</h2>
                            <p class="text-muted-theme small mb-0"><?= htmlspecialchars(TECH_ADDRESS); ?></p>
                        </div>
                        <a href="<?= htmlspecialchars(TECH_MAPS_LINK); ?>" target="_blank" rel="noopener" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
                            <i class="bi bi-map me-2" aria-hidden="true"></i> Buka di Google Maps
                        </a>
                    </div>
                    <?php if (isValidGoogleMapsEmbed(TECH_MAPS_EMBED)): ?>
                        <div class="ratio ratio-21x9 rounded-4 overflow-hidden border border-theme" style="min-height: 260px;">
                            <iframe
                                src="<?= htmlspecialchars(TECH_MAPS_EMBED); ?>"
                                title="Peta Lokasi Workshop <?= htmlspecialchars(TECH_BRAND_NAME); ?>"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                style="border:0;"></iframe>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

<?php require 'partials/public_footer.php'; ?>
