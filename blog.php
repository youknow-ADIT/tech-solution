<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'includes/site_data.php';

$page_title = 'Tips & Artikel Perawatan Laptop dan Jaringan - Tech Solution';
$active_menu = 'blog';

$articles = getBlogArticles($conn);
$selected_slug = trim($_GET['baca'] ?? '');
$active_article = null;

if (!empty($selected_slug)) {
    foreach ($articles as $art) {
        if ($art['slug'] === $selected_slug) {
            $active_article = $art;
            break;
        }
    }
}

require 'partials/public_header.php';
?>
    <main>
        <section class="hero-nordic py-5 border-bottom border-theme">
            <div class="container py-2" data-stagger="hero" data-stagger-step="65">
                <span class="badge pill-token rounded-pill px-3 py-2 mb-2 stagger-item">TIPS &amp; ARTIKEL</span>
                <h1 class="hero-title fw-extrabold mb-2 stagger-item">Panduan Merawat Laptop, PC &amp; WiFi Kantor</h1>
                <p class="text-muted-theme mb-0 stagger-item" style="max-width: 640px;">
                    Bacaan singkat dari teknisi kami supaya perangkat Anda lebih awet dan jaringan internet di rumah maupun kantor tetap lancar.
                </p>
            </div>
        </section>

        <section class="py-5">
            <div class="container" data-stagger="immediate" data-stagger-step="65">
                <?php if ($active_article): ?>
                    <div class="row justify-content-center mb-5">
                        <div class="col-lg-8 stagger-item">
                            <a href="blog.php" class="btn btn-sm btn-outline-theme rounded-pill px-3 mb-3">
                                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke Daftar Artikel
                            </a>
                            <article class="surface-card border rounded-4 p-4 p-md-5">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                    <span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($active_article['kategori']); ?></span>
                                    <span class="small text-muted-theme"><?= htmlspecialchars($active_article['tanggal']); ?> &bull; <?= htmlspecialchars($active_article['waktu_baca']); ?></span>
                                </div>
                                <h2 class="h3 fw-extrabold mb-3"><?= htmlspecialchars($active_article['judul']); ?></h2>
                                <p class="lead text-muted-theme fs-6 mb-4"><?= htmlspecialchars($active_article['ringkasan']); ?></p>
                                <?php
                                    $hero_img = trim($active_article['gambar'] ?? '');
                                    $has_hero_img = $hero_img !== '' && !preg_match('/^\s*(javascript|data|vbscript):/i', $hero_img);
                                ?>
                                <?php if ($has_hero_img): ?>
                                    <figure class="mb-4">
                                        <img src="<?= htmlspecialchars($hero_img); ?>" alt="<?= htmlspecialchars($active_article['judul']); ?>" width="800" height="420" class="article-hero-photo">
                                    </figure>
                                <?php endif; ?>
                                <hr class="border-theme my-4">
                                <?php foreach ($active_article['isi'] as $paragraf): ?>
                                    <p class="mb-3 lh-lg"><?= htmlspecialchars($paragraf); ?></p>
                                <?php endforeach; ?>
                                <div class="surface-alt border rounded-4 p-4 mt-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div>
                                        <div class="fw-bold small">Punya masalah perangkat yang mirip?</div>
                                        <div class="text-muted-theme small">Konsultasikan gratis sebelum dibawa ke workshop.</div>
                                    </div>
                                    <a href="layanan.php#form-booking" class="btn btn-primary rounded-pill px-4 fw-semibold">Booking Servis</a>
                                </div>
                            </article>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Filter Topik Dinamis dari Database -->
                    <?php
                        $article_categories = [];
                        foreach ($articles as $art_cat_item) {
                            $cat_name = trim($art_cat_item['kategori'] ?? '');
                            if ($cat_name !== '' && !in_array($cat_name, $article_categories, true)) {
                                $article_categories[] = $cat_name;
                            }
                        }
                    ?>
                    <div class="d-flex flex-wrap gap-2 mb-4 stagger-item" data-filter-group data-filter-target="#blogGrid" role="group" aria-label="Filter topik artikel">
                        <button type="button" class="filter-pill is-active" data-filter="semua">Semua Topik</button>
                        <?php foreach ($article_categories as $cat_label): ?>
                            <button type="button" class="filter-pill" data-filter="<?= htmlspecialchars($cat_label); ?>"><?= htmlspecialchars($cat_label); ?></button>
                        <?php endforeach; ?>
                    </div>

                    <div id="blogGrid" class="row g-4">
                        <?php foreach ($articles as $art): ?>
                            <?php
                                $cover_img = trim($art['gambar'] ?? '');
                                $has_cover = $cover_img !== '' && !preg_match('/^\s*(javascript|data|vbscript):/i', $cover_img);
                            ?>
                            <div class="col-md-6 stagger-item filter-card" data-cat="<?= htmlspecialchars($art['kategori']); ?>">
                                <article class="surface-card bento-card border rounded-4 overflow-hidden h-100 d-flex flex-column justify-content-between hover-card">
                                    <div class="min-w-0">
                                        <?php if ($has_cover): ?>
                                            <a href="blog.php?baca=<?= urlencode($art['slug']); ?>" class="d-block overflow-hidden border-bottom border-theme">
                                                <img src="<?= htmlspecialchars($cover_img); ?>" alt="<?= htmlspecialchars($art['judul']); ?>" width="800" height="450" class="article-cover-thumb" loading="lazy">
                                            </a>
                                        <?php endif; ?>
                                        <div class="p-4 pb-2">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                <span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($art['kategori']); ?></span>
                                                <span class="small text-muted-theme"><?= htmlspecialchars($art['tanggal']); ?> &bull; <?= htmlspecialchars($art['waktu_baca']); ?></span>
                                            </div>
                                            <h2 class="h5 fw-bold mb-2"><?= htmlspecialchars($art['judul']); ?></h2>
                                            <p class="text-muted-theme small mb-0"><?= htmlspecialchars($art['ringkasan']); ?></p>
                                        </div>
                                    </div>
                                    <div class="p-4 pt-3">
                                        <a href="blog.php?baca=<?= urlencode($art['slug']); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                            Baca Selengkapnya <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

<?php require 'partials/public_footer.php'; ?>
