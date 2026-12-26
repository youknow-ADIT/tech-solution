<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'includes/site_data.php';

$page_title = 'Daftar Paket Servis & Jaringan - Tech Solution';
$active_menu = 'katalog';

$initial_cat = $_GET['kategori'] ?? 'semua';
if (!in_array($initial_cat, ['semua', 'komputer', 'upgrade', 'jaringan'], true)) {
    $initial_cat = 'semua';
}
$packages = getServicePackages($conn);

require 'partials/public_header.php';
?>
    <main>
        <section class="hero-nordic py-5 border-bottom border-theme">
            <div class="container py-2" data-stagger="hero" data-stagger-step="65">
                <div class="row align-items-end g-4">
                    <div class="col-lg-7">
                        <span class="badge pill-token rounded-pill px-3 py-2 mb-2 stagger-item">DAFTAR PAKET &amp; PERKIRAAN BIAYA</span>
                        <h1 class="hero-title fw-extrabold mb-2 stagger-item">Pilih Paket Servis atau Pasang Jaringan</h1>
                        <p class="text-muted-theme mb-0 stagger-item">
                            Setiap paket sudah mencakup pengecekan awal, pengerjaan oleh teknisi, serta garansi yang tercatat pada nota.
                        </p>
                    </div>
                    <div class="col-lg-5 stagger-item">
                        <label for="katalogSearch" class="visually-hidden">Cari paket layanan</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                            <input type="search" id="katalogSearch" class="form-control" placeholder="Cari layanan (mis. SSD, MikroTik, LCD, LAN)...">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5" data-stagger="immediate" data-stagger-step="70">
            <div class="container">
                <div class="d-flex flex-wrap gap-2 mb-4 stagger-item" id="katalogFilterGroup" role="group" aria-label="Filter kategori paket">
                    <button type="button" class="filter-pill <?= $initial_cat === 'semua' ? 'is-active' : ''; ?>" data-filter="semua">Semua</button>
                    <button type="button" class="filter-pill <?= $initial_cat === 'komputer' ? 'is-active' : ''; ?>" data-filter="komputer">Laptop &amp; PC</button>
                    <button type="button" class="filter-pill <?= $initial_cat === 'upgrade' ? 'is-active' : ''; ?>" data-filter="upgrade">Upgrade SSD / RAM</button>
                    <button type="button" class="filter-pill <?= $initial_cat === 'jaringan' ? 'is-active' : ''; ?>" data-filter="jaringan">Jaringan &amp; WiFi</button>
                </div>

                <div id="katalogGrid" class="row g-4">
                    <?php foreach ($packages as $pkg): ?>
                        <?php $hidden_cls = ($initial_cat !== 'semua' && $pkg['kategori'] !== $initial_cat) ? 'is-hidden' : ''; ?>
                        <div class="col-md-6 col-lg-4 stagger-item filter-card <?= $hidden_cls; ?>"
                             data-cat="<?= htmlspecialchars($pkg['kategori']); ?>"
                             data-search="<?= htmlspecialchars(strtolower($pkg['judul'] . ' ' . $pkg['ringkasan'] . ' ' . implode(' ', $pkg['spesifikasi']))); ?>">
                            <article class="surface-card bento-card border rounded-4 p-4 h-100 d-flex flex-column justify-content-between hover-card">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($pkg['kategori_label']); ?></span>
                                        <span class="small text-muted-theme fw-semibold"><?= htmlspecialchars($pkg['garansi']); ?></span>
                                    </div>
                                    <h2 class="h5 fw-bold mb-2"><?= htmlspecialchars($pkg['judul']); ?></h2>
                                    <p class="text-muted-theme small mb-3"><?= htmlspecialchars($pkg['ringkasan']); ?></p>
                                    <ul class="list-unstyled small text-muted-theme mb-3">
                                        <?php foreach ($pkg['spesifikasi'] as $sp): ?>
                                            <li class="mb-1"><i class="bi bi-check2 text-primary me-2" aria-hidden="true"></i><?= htmlspecialchars($sp); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="pt-3 border-top border-theme">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <span class="small text-muted-theme">Perkiraan Biaya</span>
                                        <span class="fw-bold tabular-nums"><?= htmlspecialchars($pkg['harga']); ?></span>
                                    </div>
                                    <div class="d-grid gap-2 d-sm-flex">
                                        <a href="layanan.php?paket=<?= urlencode($pkg['id']); ?>#form-booking" class="btn btn-primary rounded-pill flex-fill fw-semibold">
                                            Booking Paket
                                        </a>
                                        <a href="https://wa.me/<?= TECH_WHATSAPP_NUMBER; ?>?text=Halo%20Tech%20Solution,%20saya%20mau%20tanya%20paket%20<?= urlencode($pkg['judul']); ?>" target="_blank" rel="noopener" class="btn btn-whatsapp rounded-pill px-3 fw-semibold" aria-label="Tanya paket <?= htmlspecialchars($pkg['judul']); ?> via WhatsApp">
                                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="katalogEmpty" class="surface-card border rounded-4 p-5 text-center mt-4 d-none">
                    <i class="bi bi-search fs-1 text-muted-theme d-block mb-2" aria-hidden="true"></i>
                    <h2 class="h5 fw-bold">Paket tidak ditemukan</h2>
                    <p class="text-muted-theme small mb-3">Coba kata kunci lain atau pilih kategori Semua.</p>
                    <button type="button" id="resetKatalogBtn" class="btn btn-primary rounded-pill px-4">Tampilkan Semua Paket</button>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var searchInput = document.getElementById('katalogSearch');
            var group = document.getElementById('katalogFilterGroup');
            var grid = document.getElementById('katalogGrid');
            var emptyBox = document.getElementById('katalogEmpty');
            var resetBtn = document.getElementById('resetKatalogBtn');
            if (!searchInput || !group || !grid) return;

            var activeCat = '<?= htmlspecialchars($initial_cat); ?>';
            var cards = grid.querySelectorAll('.filter-card');
            var pills = group.querySelectorAll('.filter-pill');

            function applyFilter() {
                var q = (searchInput.value || '').trim().toLowerCase();
                var shown = 0;

                cards.forEach(function (card) {
                    var c = card.getAttribute('data-cat');
                    var txt = card.getAttribute('data-search') || '';
                    var ok = (activeCat === 'semua' || c === activeCat) && (q === '' || txt.indexOf(q) !== -1);
                    if (ok) {
                        card.classList.remove('is-hidden');
                        card.style.setProperty('--stagger-index', Math.min(shown, 10));
                        card.classList.remove('is-visible');
                        shown++;
                    } else {
                        card.classList.add('is-hidden');
                    }
                });

                if (emptyBox) emptyBox.classList.toggle('d-none', shown > 0);

                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        cards.forEach(function (card) {
                            if (!card.classList.contains('is-hidden')) card.classList.add('is-visible');
                        });
                    });
                });
            }

            pills.forEach(function (p) {
                p.addEventListener('click', function () {
                    activeCat = this.getAttribute('data-filter');
                    pills.forEach(function (x) { x.classList.remove('is-active'); });
                    this.classList.add('is-active');
                    applyFilter();
                });
            });

            searchInput.addEventListener('input', applyFilter);

            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    searchInput.value = '';
                    activeCat = 'semua';
                    pills.forEach(function (x) { x.classList.toggle('is-active', x.getAttribute('data-filter') === 'semua'); });
                    applyFilter();
                });
            }
        });
    </script>

<?php require 'partials/public_footer.php'; ?>
