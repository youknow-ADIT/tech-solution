<?php
/**
 * Header & Navbar Publik Bersama (7 Menu Jelas + Toggle Light/Dark Mode)
 */
$page_title = $page_title ?? 'Tech Solution - Servis Komputer & Pasang Jaringan IT';
$active_menu = $active_menu ?? 'beranda';

$nav_items = [
    ['id' => 'beranda',  'label' => 'Beranda',        'href' => 'index.php'],
    ['id' => 'katalog',  'label' => 'Daftar Paket',   'href' => 'katalog.php'],
    ['id' => 'layanan',  'label' => 'Booking Servis', 'href' => 'layanan.php'],
    ['id' => 'tracking', 'label' => 'Cek Servis',     'href' => 'tracking.php'],
    ['id' => 'garansi',  'label' => 'Cek Garansi',    'href' => 'garansi.php'],
    ['id' => 'blog',     'label' => 'Tips & Artikel', 'href' => 'blog.php'],
    ['id' => 'kontak',   'label' => 'Kontak',         'href' => 'kontak.php'],
];
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title); ?></title>
    <!-- Init Theme & Motion sebelum render untuk cegah kedipan -->
    <script>
        (function () {
            document.documentElement.classList.add('motion-ready');
            try {
                var saved = localStorage.getItem('tech_theme');
                var resolved = (saved === 'dark' || saved === 'light')
                    ? saved
                    : ((window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', resolved);
                document.documentElement.setAttribute('data-bs-theme', resolved);
            } catch (e) {}
        })();
    </script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom Nordic Theme & Motion CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <?= $page_head_extra ?? ''; ?>
</head>
<body>
    <!-- Indikator Progres Scroll Tipis di Atas Layar -->
    <div class="scroll-progress-bar" aria-hidden="true"></div>

    <!-- Sticky Navbar Publik -->
    <header class="site-header sticky-top border-bottom">
        <nav class="navbar navbar-expand-xl py-2" aria-label="Menu utama">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2 fw-extrabold" href="index.php">
                    <?php $logo_nav = getAppLogo('dark'); ?>
                    <?php if ($logo_nav['found']): ?>
                        <?php if ($logo_nav['is_white_on_light']): ?>
                            <span class="brand-logo-wrap d-inline-flex align-items-center justify-content-center rounded-3 p-1">
                                <img src="<?= $logo_nav['path']; ?>" alt="Logo Tech Solution" height="28" style="height: 28px; width: auto; object-fit: contain;">
                            </span>
                        <?php else: ?>
                            <img src="<?= $logo_nav['path']; ?>" alt="Logo Tech Solution" height="34" style="height: 34px; width: auto; object-fit: contain;">
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="brand-icon" aria-hidden="true"><i class="bi bi-hdd-network-fill"></i></span>
                    <?php endif; ?>
                    <span class="brand-wordmark fs-5"><?= htmlspecialchars(TECH_BRAND_NAME); ?></span>
                </a>

                <div class="d-flex align-items-center gap-2 order-xl-3 flex-shrink-0">
                    <!-- Tombol Light / Dark Mode -->
                    <button type="button" id="themeToggleBtn" class="btn btn-theme-toggle rounded-3" aria-label="Ganti mode terang atau gelap" aria-pressed="false" title="Ubah mode terang / gelap">
                        <i class="bi bi-moon-stars-fill icon-moon" aria-hidden="true"></i>
                        <i class="bi bi-sun-fill icon-sun" aria-hidden="true"></i>
                    </button>

                    <?php if (isLoggedIn()): ?>
                        <a href="laporan.php" class="btn btn-primary rounded-pill px-3 d-none d-sm-inline-flex gap-2 fw-semibold text-nowrap">
                            <i class="bi bi-clipboard2-data" aria-hidden="true"></i>
                            <span>Laporan</span>
                        </a>
                        <a href="logout.php" class="btn btn-outline-theme rounded-pill px-3 d-none d-md-inline-flex gap-2 fw-semibold text-nowrap" title="Keluar sesi petugas">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            <span>Keluar</span>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-theme rounded-pill px-3 d-none d-sm-inline-flex gap-2 fw-semibold text-nowrap">
                            <i class="bi bi-person-lock" aria-hidden="true"></i>
                            <span>Login</span>
                        </a>
                    <?php endif; ?>

                    <button class="navbar-toggler border px-3 py-2 rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
                        <i class="bi bi-list fs-4" aria-hidden="true"></i>
                        <span class="ms-1 small fw-semibold d-none d-sm-inline">Menu</span>
                    </button>
                </div>

                <div class="collapse navbar-collapse order-xl-2" id="publicNavbar">
                    <ul class="navbar-nav mx-auto my-2 my-xl-0 gap-1">
                        <?php foreach ($nav_items as $item): ?>
                            <?php $is_active = ($active_menu === $item['id']); ?>
                            <li class="nav-item">
                                <a class="nav-link px-3 rounded-pill fw-semibold <?= $is_active ? 'is-active' : ''; ?>"
                                   href="<?= $item['href']; ?>"
                                   <?= $is_active ? 'aria-current="page"' : ''; ?>>
                                    <?= htmlspecialchars($item['label']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="d-sm-none pt-2 pb-1 d-grid gap-2">
                        <?php if (isLoggedIn()): ?>
                            <a href="laporan.php" class="btn btn-primary rounded-pill fw-semibold">Buka Laporan Servis</a>
                            <a href="logout.php" class="btn btn-outline-theme rounded-pill fw-semibold">Keluar Sesi</a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline-theme rounded-pill fw-semibold">
                                <i class="bi bi-person-lock me-1" aria-hidden="true"></i> Login Petugas
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>
