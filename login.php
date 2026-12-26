<?php
require_once 'config.php';
require_once 'auth.php';

// Jika sudah ada session login, langsung arahkan ke Laporan Servis IT
if (isLoggedIn()) {
    header("Location: laporan.php");
    exit();
}

$error_message = '';
$success_message = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'harus_login') {
    $error_message = 'Silakan login terlebih dahulu untuk mengakses Menu Laporan Servis IT!';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'logout') {
    $success_message = 'Anda telah berhasil logout.';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'csrf') {
    $error_message = 'Sesi formulir telah kedaluwarsa. Silakan ulangi login.';
}

// Proses Form Login saat disubmit
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verifyCsrfToken('login.php?msg=csrf');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error_message = 'Harap isi username dan password!';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, nama_lengkap, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Verifikasi password hash bcrypt
            $is_valid = password_verify($password, $user['password']);

            // Kompatibilitas jika password di database masih plain-text, otomatis di-upgrade ke Bcrypt
            if (!$is_valid && $password === $user['password']) {
                $new_hash = password_hash($password, PASSWORD_BCRYPT);
                $up_stmt = $conn->prepare("UPDATE `users` SET `password` = ? WHERE `id` = ?");
                $up_stmt->bind_param("si", $new_hash, $user['id']);
                $up_stmt->execute();
                $up_stmt->close();
                $is_valid = true;
            }

            if ($is_valid) {
                // Regenerasi Session ID untuk mencegah session fixation
                session_regenerate_id(true);

                // Set Session Login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();

                // Redirect ke Menu Laporan Servis IT
                header("Location: laporan.php");
                exit();
            } else {
                $error_message = 'Password yang Anda masukkan salah!';
            }
        } else {
            $error_message = 'Username tidak terdaftar dalam sistem!';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas IT - Tech Solution</title>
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
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: radial-gradient(circle at 85% 15%, rgba(15, 118, 110, 0.14) 0%, transparent 45%), var(--bg);
        }
        [data-theme="dark"] body {
            background: radial-gradient(circle at 85% 15%, rgba(45, 212, 191, 0.12) 0%, transparent 45%), var(--bg);
        }
        .login-card {
            border-radius: 20px;
            overflow: hidden;
            width: 100%;
            max-width: 440px;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background-color: var(--primary);
            color: var(--primary-fg);
            font-size: 1.75rem;
        }
    </style>
</head>
<body>

<main class="login-card surface-card border" data-stagger="hero" data-stagger-step="70">
    <div class="p-4 p-md-5">
        <div class="d-flex justify-content-end mb-2 stagger-item">
            <button type="button" id="themeToggleBtn" class="btn btn-theme-toggle rounded-3" aria-label="Ganti mode terang atau gelap" aria-pressed="false">
                <i class="bi bi-moon-stars-fill icon-moon" aria-hidden="true"></i>
                <i class="bi bi-sun-fill icon-sun" aria-hidden="true"></i>
            </button>
        </div>
        <div class="text-center mb-4 stagger-item">
            <?php $logo_login = getAppLogo('dark'); ?>
            <?php if ($logo_login['found']): ?>
                <?php if ($logo_login['is_white_on_light']): ?>
                    <div class="mb-3">
                        <div class="d-inline-flex p-3 rounded-4 shadow-sm" style="background-color: #0D252C;">
                            <img src="<?= $logo_login['path']; ?>" alt="Logo Tech Solution" height="58" style="height: 58px; width: auto; object-fit: contain;">
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <img src="<?= $logo_login['path']; ?>" alt="Logo Tech Solution" height="68" style="height: 68px; width: auto; object-fit: contain;">
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="brand-badge mb-3">
                    <i class="bi bi-hdd-network" aria-hidden="true"></i>
                </div>
            <?php endif; ?>
            <h1 class="h4 fw-bold mb-1">Login Petugas IT</h1>
            <p class="text-muted-theme small mb-0">Masuk ke Laporan &amp; Antrian Servis</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2 px-3 small stagger-item" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-6" aria-hidden="true"></i>
                <div><?= htmlspecialchars($error_message); ?></div>
                <button type="button" class="btn-close ms-auto p-2" data-bs-dismiss="alert" aria-label="Tutup peringatan"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center py-2 px-3 small stagger-item" role="alert">
                <i class="bi bi-check-circle-fill me-2 fs-6" aria-hidden="true"></i>
                <div><?= htmlspecialchars($success_message); ?></div>
                <button type="button" class="btn-close ms-auto p-2" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="stagger-item" data-loading-text="Memeriksa Akun...">
            <?= csrfField(); ?>
            <div class="mb-3">
                <label for="username" class="form-label text-muted-theme small fw-bold">Username</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0 text-muted-theme"><i class="bi bi-person" aria-hidden="true"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" id="username" name="username" placeholder="Masukkan username" required autocomplete="username">
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label text-muted-theme small fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0 text-muted-theme"><i class="bi bi-key" aria-hidden="true"></i></span>
                    <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 rounded-3 fw-bold mb-3">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Masuk ke Laporan Servis
            </button>
        </form>

        <div class="text-center mt-3 stagger-item">
            <a href="index.php" class="text-decoration-none small text-muted-theme d-inline-flex align-items-center py-2 px-2">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</main>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/js/motion.js" defer></script>
</body>
</html>
