<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'includes/site_data.php';

checkAuth();

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: laporan.php?status_msg=unauthorized");
    exit();
}

$active_tab = $_GET['tab'] ?? $_POST['tab'] ?? 'paket';
if (!in_array($active_tab, ['paket', 'artikel', 'ulasan', 'mitra', 'faq', 'kontak'], true)) {
    $active_tab = 'paket';
}

$alert_type = '';
$alert_msg = '';

function makeSlug($text) {
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug ?: ('item-' . substr(md5(microtime(true)), 0, 6));
}

function handleMitraLogoUpload($field, &$err) {
    $err = '';
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = 'Gagal mengunggah file logo (kode error ' . intval($file['error']) . ').';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $err = 'Ukuran file logo maksimal 2 MB.';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
    if (!in_array($ext, $allowed, true)) {
        $err = 'Format logo harus PNG, JPG, WEBP, atau SVG.';
        return null;
    }

    if ($ext === 'svg') {
        $svg_content = @file_get_contents($file['tmp_name']);
        if ($svg_content === false || stripos($svg_content, '<svg') === false || preg_match('/<script\b|\bon\w+\s*=/i', $svg_content)) {
            $err = 'File SVG tidak valid atau mengandung skrip berbahaya.';
            return null;
        }
    } else {
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            $err = 'File gambar tidak valid.';
            return null;
        }
    }

    $target_dir = __DIR__ . '/assets/img/mitra';
    if (!is_dir($target_dir) && !@mkdir($target_dir, 0755, true)) {
        $err = 'Folder upload assets/img/mitra tidak dapat dibuat.';
        return null;
    }
    $filename = 'mitra-' . bin2hex(random_bytes(5)) . '.' . $ext;
    $dest = $target_dir . '/' . $filename;
    if (!@move_uploaded_file($file['tmp_name'], $dest)) {
        $err = 'Gagal menyimpan file logo ke server.';
        return null;
    }
    return 'assets/img/mitra/' . $filename;
}

function deleteCustomMitraLogoIfUnused($conn, $logo_path) {
    $logo_path = trim((string) $logo_path);
    if ($logo_path === '' || strpos($logo_path, 'assets/img/mitra/mitra-') !== 0) {
        return;
    }
    $check = $conn->prepare("SELECT COUNT(*) AS c FROM `mitra_kerjasama` WHERE `logo` = ?");
    if ($check) {
        $check->bind_param("s", $logo_path);
        $check->execute();
        $cnt = intval($check->get_result()->fetch_assoc()['c'] ?? 0);
        $check->close();
        if ($cnt > 0) return;
    }
    $full = __DIR__ . '/' . $logo_path;
    if (is_file($full)) {
        @unlink($full);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken('kelola_konten.php?tab=' . urlencode($active_tab));
    $action = $_POST['action'] ?? '';

    /* ================= CRUD PAKET LAYANAN ================= */
    if ($action === 'tambah_paket' || $action === 'edit_paket') {
        $active_tab = 'paket';
        $id = intval($_POST['id'] ?? 0);
        $kategori = in_array($_POST['kategori'] ?? '', ['komputer', 'upgrade', 'jaringan'], true) ? $_POST['kategori'] : 'komputer';
        $label_map = ['komputer' => 'Laptop & PC', 'upgrade' => 'Upgrade SSD/RAM', 'jaringan' => 'Jaringan & WiFi'];
        $kategori_label = $label_map[$kategori];
        $judul = trim($_POST['judul'] ?? '');
        $ringkasan = trim($_POST['ringkasan'] ?? '');
        $spesifikasi = trim($_POST['spesifikasi'] ?? '');
        $garansi = trim($_POST['garansi'] ?? 'Garansi 30 hari');
        $harga = trim($_POST['harga'] ?? '');
        $perangkat_default = trim($_POST['perangkat_default'] ?? $judul);
        $jenis_layanan = ($kategori === 'jaringan') ? 'Jaringan' : 'Komputer';
        $urutan = max(1, intval($_POST['urutan'] ?? 1));
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        if (empty($judul) || empty($ringkasan) || empty($harga)) {
            $alert_type = 'danger';
            $alert_msg = 'Judul, ringkasan, dan perkiraan harga wajib diisi.';
        } elseif ($action === 'tambah_paket') {
            $kode = makeSlug($judul) . '-' . substr(md5(microtime(true)), 0, 4);
            $stmt = $conn->prepare("INSERT INTO `paket_layanan` (`kode_paket`, `kategori`, `kategori_label`, `judul`, `ringkasan`, `spesifikasi`, `garansi`, `harga`, `perangkat_default`, `jenis_layanan`, `urutan`, `aktif`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssii", $kode, $kategori, $kategori_label, $judul, $ringkasan, $spesifikasi, $garansi, $harga, $perangkat_default, $jenis_layanan, $urutan, $aktif);
            if ($stmt->execute()) {
                $alert_type = 'success';
                $alert_msg = "Paket <strong>" . htmlspecialchars($judul) . "</strong> berhasil ditambahkan ke halaman publik.";
            } else {
                $alert_type = 'danger';
                $alert_msg = "Gagal menambahkan paket.";
            }
            $stmt->close();
        } elseif ($id > 0) {
            $stmt = $conn->prepare("UPDATE `paket_layanan` SET `kategori` = ?, `kategori_label` = ?, `judul` = ?, `ringkasan` = ?, `spesifikasi` = ?, `garansi` = ?, `harga` = ?, `perangkat_default` = ?, `jenis_layanan` = ?, `urutan` = ?, `aktif` = ? WHERE `id` = ?");
            $stmt->bind_param("sssssssssiii", $kategori, $kategori_label, $judul, $ringkasan, $spesifikasi, $garansi, $harga, $perangkat_default, $jenis_layanan, $urutan, $aktif, $id);
            if ($stmt->execute()) {
                $alert_type = 'info';
                $alert_msg = "Paket <strong>" . htmlspecialchars($judul) . "</strong> berhasil diperbarui.";
            } else {
                $alert_type = 'danger';
                $alert_msg = "Gagal memperbarui paket.";
            }
            $stmt->close();
        }
    } elseif ($action === 'hapus_paket') {
        $active_tab = 'paket';
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM `paket_layanan` WHERE `id` = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $alert_type = 'warning';
            $alert_msg = 'Paket berhasil dihapus.';
        }
    }

    /* ================= CRUD TIPS & ARTIKEL ================= */
    elseif ($action === 'tambah_artikel' || $action === 'edit_artikel') {
        $active_tab = 'artikel';
        $id = intval($_POST['id'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'Tips Pengguna');
        $tanggal_tampil = trim($_POST['tanggal_tampil'] ?? date('d M Y'));
        $waktu_baca = trim($_POST['waktu_baca'] ?? '3 menit baca');
        $ringkasan = trim($_POST['ringkasan'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $gambar_url = trim($_POST['gambar_url'] ?? '');
        $hapus_gambar = isset($_POST['hapus_gambar']);
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        $upload_err = '';
        $uploaded_gambar = handleArticlePhotoUpload('gambar_file', $upload_err);
        if ($gambar_url !== '' && preg_match('/^\s*(javascript|data|vbscript):/i', $gambar_url)) {
            $upload_err = 'URL gambar artikel tidak valid.';
        }
        $final_gambar = $hapus_gambar ? '' : ($uploaded_gambar ?? $gambar_url);

        if ($upload_err !== '') {
            $alert_type = 'danger';
            $alert_msg = htmlspecialchars($upload_err);
        } elseif (empty($judul) || empty($ringkasan) || empty($isi)) {
            $alert_type = 'danger';
            $alert_msg = 'Judul, ringkasan, dan isi artikel wajib diisi.';
        } elseif ($action === 'tambah_artikel') {
            $slug = makeSlug($judul) . '-' . substr(md5(microtime(true)), 0, 4);
            $stmt = $conn->prepare("INSERT INTO `artikel_tips` (`slug`, `kategori`, `tanggal_tampil`, `waktu_baca`, `judul`, `ringkasan`, `isi`, `gambar`, `aktif`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssi", $slug, $kategori, $tanggal_tampil, $waktu_baca, $judul, $ringkasan, $isi, $final_gambar, $aktif);
            if ($stmt->execute()) {
                $alert_type = 'success';
                $alert_msg = "Artikel <strong>" . htmlspecialchars($judul) . "</strong> berhasil diterbitkan.";
            } else {
                $alert_type = 'danger';
                $alert_msg = "Gagal menerbitkan artikel.";
            }
            $stmt->close();
        } elseif ($id > 0) {
            $old_img = '';
            $aq = $conn->prepare("SELECT `gambar` FROM `artikel_tips` WHERE `id` = ? LIMIT 1");
            if ($aq) {
                $aq->bind_param("i", $id);
                $aq->execute();
                $old_img = $aq->get_result()->fetch_assoc()['gambar'] ?? '';
                $aq->close();
            }

            $stmt = $conn->prepare("UPDATE `artikel_tips` SET `kategori` = ?, `tanggal_tampil` = ?, `waktu_baca` = ?, `judul` = ?, `ringkasan` = ?, `isi` = ?, `gambar` = ?, `aktif` = ? WHERE `id` = ?");
            $stmt->bind_param("sssssssii", $kategori, $tanggal_tampil, $waktu_baca, $judul, $ringkasan, $isi, $final_gambar, $aktif, $id);
            if ($stmt->execute()) {
                if ($old_img !== '' && $old_img !== $final_gambar) {
                    deleteArticlePhotoFile($old_img);
                }
                $alert_type = 'info';
                $alert_msg = "Artikel <strong>" . htmlspecialchars($judul) . "</strong> berhasil diperbarui.";
            } else {
                $alert_type = 'danger';
                $alert_msg = "Gagal memperbarui artikel.";
            }
            $stmt->close();
        }
    } elseif ($action === 'hapus_artikel') {
        $active_tab = 'artikel';
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $old_img = '';
            $aq = $conn->prepare("SELECT `gambar` FROM `artikel_tips` WHERE `id` = ? LIMIT 1");
            if ($aq) {
                $aq->bind_param("i", $id);
                $aq->execute();
                $old_img = $aq->get_result()->fetch_assoc()['gambar'] ?? '';
                $aq->close();
            }
            $stmt = $conn->prepare("DELETE FROM `artikel_tips` WHERE `id` = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            if ($old_img !== '') {
                deleteArticlePhotoFile($old_img);
            }
            $alert_type = 'warning';
            $alert_msg = 'Artikel berhasil dihapus.';
        }
    }

    /* ================= SIMPAN KONTAK & WORKSHOP ================= */
    elseif ($action === 'simpan_kontak') {
        $active_tab = 'kontak';
        $brand_name = trim($_POST['brand_name'] ?? 'TECH SOLUTION');
        $alamat = trim($_POST['alamat'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');
        $wa_raw = preg_replace('/[^0-9]/', '', $_POST['whatsapp'] ?? '');
        if (strpos($wa_raw, '0') === 0) {
            $wa_raw = '62' . substr($wa_raw, 1);
        }
        $email = trim($_POST['email'] ?? '');
        $jam_buka = trim($_POST['jam_buka'] ?? '');
        $maps_link = trim($_POST['maps_link'] ?? '');
        $maps_embed = trim($_POST['maps_embed'] ?? '');

        if ($maps_embed !== '' && !isValidGoogleMapsEmbed($maps_embed)) {
            $alert_type = 'danger';
            $alert_msg = 'URL Embed Google Maps harus diawali https://www.google.com/maps atau https://maps.google.com/.';
        } else {
            $pairs = [
                'brand_name' => $brand_name ?: 'TECH SOLUTION',
                'alamat' => $alamat,
                'telepon' => $telepon,
                'whatsapp' => $wa_raw ?: TECH_WHATSAPP_NUMBER,
                'email' => $email,
                'jam_buka' => $jam_buka,
                'maps_link' => $maps_link ?: TECH_MAPS_LINK,
                'maps_embed' => $maps_embed ?: TECH_MAPS_EMBED,
            ];

            $stmt = $conn->prepare("INSERT INTO `pengaturan_web` (`kunci`, `nilai`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `nilai` = VALUES(`nilai`)");
            foreach ($pairs as $k => $v) {
                $stmt->bind_param("ss", $k, $v);
                $stmt->execute();
            }
            $stmt->close();

            $alert_type = 'success';
            $alert_msg = 'Pengaturan kontak, alamat workshop, peta lokasi, dan jam buka berhasil disimpan.';
        }
    }

    elseif ($action === 'toggle_ulasan') {
        $active_tab = 'ulasan';
        $id = intval($_POST['id'] ?? 0);
        $set_aktif = intval($_POST['set_aktif'] ?? 1) === 1 ? 1 : 0;
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE `ulasan_pelanggan` SET `aktif` = ? WHERE `id` = ?");
            $stmt->bind_param("ii", $set_aktif, $id);
            $stmt->execute();
            $stmt->close();
            $alert_type = 'success';
            $alert_msg = $set_aktif ? 'Ulasan disetujui &amp; ditampilkan di Beranda.' : 'Ulasan disembunyikan dari Beranda.';
        }
    }

    /* ================= CRUD RATING & ULASAN ================= */
    elseif ($action === 'tambah_ulasan' || $action === 'edit_ulasan') {
        $active_tab = 'ulasan';
        $id = intval($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_pelanggan'] ?? '');
        $layanan = trim($_POST['perangkat_layanan'] ?? '');
        $rating = max(1, min(5, intval($_POST['rating'] ?? 5)));
        $komentar = trim($_POST['komentar'] ?? '');
        $tanggal = trim($_POST['tanggal_tampil'] ?? date('d M Y'));
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        if (empty($nama) || empty($layanan) || empty($komentar)) {
            $alert_type = 'danger';
            $alert_msg = 'Nama pelanggan, layanan/perangkat, dan komentar wajib diisi.';
        } elseif ($action === 'tambah_ulasan') {
            $stmt = $conn->prepare("INSERT INTO `ulasan_pelanggan` (`nama_pelanggan`, `perangkat_layanan`, `rating`, `komentar`, `tanggal_tampil`, `aktif`) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssissi", $nama, $layanan, $rating, $komentar, $tanggal, $aktif);
            if ($stmt->execute()) {
                $alert_type = 'success';
                $alert_msg = "Ulasan dari <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan.";
            }
            $stmt->close();
        } elseif ($id > 0) {
            $stmt = $conn->prepare("UPDATE `ulasan_pelanggan` SET `nama_pelanggan` = ?, `perangkat_layanan` = ?, `rating` = ?, `komentar` = ?, `tanggal_tampil` = ?, `aktif` = ? WHERE `id` = ?");
            $stmt->bind_param("ssissii", $nama, $layanan, $rating, $komentar, $tanggal, $aktif, $id);
            if ($stmt->execute()) {
                $alert_type = 'info';
                $alert_msg = "Ulasan dari <strong>" . htmlspecialchars($nama) . "</strong> berhasil diperbarui.";
            }
            $stmt->close();
        }
    } elseif ($action === 'hapus_ulasan') {
        $active_tab = 'ulasan';
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM `ulasan_pelanggan` WHERE `id` = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $alert_type = 'warning';
            $alert_msg = 'Ulasan berhasil dihapus.';
        }
    }

    /* ================= CRUD MITRA KERJA SAMA ================= */
    elseif ($action === 'tambah_mitra' || $action === 'edit_mitra') {
        $active_tab = 'mitra';
        $id = intval($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_mitra'] ?? '');
        $bidang = trim($_POST['bidang_kerjasama'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $logo_url = trim($_POST['logo_url'] ?? '');
        $hapus_logo = isset($_POST['hapus_logo']);
        $urutan = max(1, intval($_POST['urutan'] ?? 1));
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        $upload_err = '';
        $uploaded_logo = handleMitraLogoUpload('logo_file', $upload_err);
        if ($logo_url !== '' && preg_match('/^\s*(javascript|data|vbscript):/i', $logo_url)) {
            $upload_err = 'URL logo tidak valid.';
        }
        $final_logo = $hapus_logo ? '' : ($uploaded_logo ?? $logo_url);

        if ($upload_err !== '') {
            $alert_type = 'danger';
            $alert_msg = htmlspecialchars($upload_err);
        } elseif (empty($nama) || empty($bidang)) {
            $alert_type = 'danger';
            $alert_msg = 'Nama mitra/instansi dan bidang kerja sama wajib diisi.';
        } elseif ($action === 'tambah_mitra') {
            $stmt = $conn->prepare("INSERT INTO `mitra_kerjasama` (`nama_mitra`, `bidang_kerjasama`, `keterangan`, `logo`, `urutan`, `aktif`) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssii", $nama, $bidang, $keterangan, $final_logo, $urutan, $aktif);
            if ($stmt->execute()) {
                $alert_type = 'success';
                $alert_msg = "Mitra <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan.";
            }
            $stmt->close();
        } elseif ($id > 0) {
            $old_logo = '';
            $old_q = $conn->prepare("SELECT `logo` FROM `mitra_kerjasama` WHERE `id` = ? LIMIT 1");
            if ($old_q) {
                $old_q->bind_param("i", $id);
                $old_q->execute();
                $old_logo = $old_q->get_result()->fetch_assoc()['logo'] ?? '';
                $old_q->close();
            }

            $stmt = $conn->prepare("UPDATE `mitra_kerjasama` SET `nama_mitra` = ?, `bidang_kerjasama` = ?, `keterangan` = ?, `logo` = ?, `urutan` = ?, `aktif` = ? WHERE `id` = ?");
            $stmt->bind_param("ssssiii", $nama, $bidang, $keterangan, $final_logo, $urutan, $aktif, $id);
            if ($stmt->execute()) {
                if ($old_logo !== '' && $old_logo !== $final_logo) {
                    deleteCustomMitraLogoIfUnused($conn, $old_logo);
                }
                $alert_type = 'info';
                $alert_msg = "Mitra <strong>" . htmlspecialchars($nama) . "</strong> berhasil diperbarui.";
            }
            $stmt->close();
        }
    } elseif ($action === 'hapus_mitra') {
        $active_tab = 'mitra';
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $old_logo = '';
            $old_q = $conn->prepare("SELECT `logo` FROM `mitra_kerjasama` WHERE `id` = ? LIMIT 1");
            if ($old_q) {
                $old_q->bind_param("i", $id);
                $old_q->execute();
                $old_logo = $old_q->get_result()->fetch_assoc()['logo'] ?? '';
                $old_q->close();
            }

            $stmt = $conn->prepare("DELETE FROM `mitra_kerjasama` WHERE `id` = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            if ($old_logo !== '') {
                deleteCustomMitraLogoIfUnused($conn, $old_logo);
            }
            $alert_type = 'warning';
            $alert_msg = 'Data mitra kerja sama berhasil dihapus.';
        }
    }

    /* ================= CRUD FAQ WORKSHOP ================= */
    elseif ($action === 'tambah_faq' || $action === 'edit_faq') {
        $active_tab = 'faq';
        $id = intval($_POST['id'] ?? 0);
        $pertanyaan = trim($_POST['pertanyaan'] ?? '');
        $jawaban = trim($_POST['jawaban'] ?? '');
        $urutan = max(1, intval($_POST['urutan'] ?? 1));
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        if (empty($pertanyaan) || empty($jawaban)) {
            $alert_type = 'danger';
            $alert_msg = 'Pertanyaan dan jawaban FAQ wajib diisi.';
        } elseif ($action === 'tambah_faq') {
            $stmt = $conn->prepare("INSERT INTO `faq_workshop` (`pertanyaan`, `jawaban`, `urutan`, `aktif`) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssii", $pertanyaan, $jawaban, $urutan, $aktif);
            if ($stmt->execute()) {
                $alert_type = 'success';
                $alert_msg = 'Pertanyaan FAQ baru berhasil ditambahkan.';
            }
            $stmt->close();
        } elseif ($id > 0) {
            $stmt = $conn->prepare("UPDATE `faq_workshop` SET `pertanyaan` = ?, `jawaban` = ?, `urutan` = ?, `aktif` = ? WHERE `id` = ?");
            $stmt->bind_param("ssiii", $pertanyaan, $jawaban, $urutan, $aktif, $id);
            if ($stmt->execute()) {
                $alert_type = 'info';
                $alert_msg = 'FAQ berhasil diperbarui.';
            }
            $stmt->close();
        }
    } elseif ($action === 'hapus_faq') {
        $active_tab = 'faq';
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM `faq_workshop` WHERE `id` = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $alert_type = 'warning';
            $alert_msg = 'Item FAQ berhasil dihapus.';
        }
    }
}

$packages_list = getServicePackages($conn, true);
$articles_list = getBlogArticles($conn, true);
$reviews_list = getCustomerReviews($conn, true);
$partners_list = getPartnersList($conn, true);
$faqs_list = getWorkshopFaqs($conn, true);
$settings_map = loadSiteSettingsMap($conn);
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Konten Web - Tech Solution</title>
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="scroll-progress-bar" aria-hidden="true"></div>

    <!-- Navbar Admin -->
    <nav class="site-header navbar navbar-expand-lg sticky-top border-bottom py-2" aria-label="Navigasi admin konten">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="laporan.php">
                <?php $logo_admin = getAppLogo('dark'); ?>
                <?php if ($logo_admin['found']): ?>
                    <?php if ($logo_admin['is_white_on_light']): ?>
                        <span class="brand-logo-wrap d-inline-flex align-items-center justify-content-center rounded-3 p-1">
                            <img src="<?= $logo_admin['path']; ?>" alt="Logo Tech Solution" height="28" style="height: 28px; width: auto; object-fit: contain;">
                        </span>
                    <?php else: ?>
                        <img src="<?= $logo_admin['path']; ?>" alt="Logo Tech Solution" height="34" style="height: 34px; width: auto; object-fit: contain;">
                    <?php endif; ?>
                <?php else: ?>
                    <span class="brand-icon" aria-hidden="true"><i class="bi bi-hdd-network-fill"></i></span>
                <?php endif; ?>
                <span class="brand-wordmark">TECH <span class="brand-accent">PANEL ADMIN</span></span>
            </a>

            <button class="navbar-toggler border px-3 py-2 rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Buka navigasi admin">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>

            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1 ms-lg-3">
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-pill fw-semibold" href="laporan.php">
                            <i class="bi bi-clipboard2-data-fill me-1" aria-hidden="true"></i> Data Servis
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link is-active px-3 rounded-pill fw-semibold" href="kelola_konten.php">
                            <i class="bi bi-layout-text-window-reverse me-1" aria-hidden="true"></i> Isi Konten Web
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-pill fw-semibold" href="users.php">
                            <i class="bi bi-people-fill me-1" aria-hidden="true"></i> Akun Petugas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-pill fw-semibold" href="index.php" target="_blank">
                            <i class="bi bi-globe me-1" aria-hidden="true"></i> Lihat Website
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="themeToggleBtn" class="btn btn-theme-toggle rounded-3" aria-label="Ganti mode terang atau gelap" aria-pressed="false">
                        <i class="bi bi-moon-stars-fill icon-moon" aria-hidden="true"></i>
                        <i class="bi bi-sun-fill icon-sun" aria-hidden="true"></i>
                    </button>
                    <div class="text-end d-none d-md-block px-2">
                        <div class="fw-bold small"><?= htmlspecialchars($_SESSION['nama'] ?? 'User'); ?></div>
                        <span class="badge bg-danger text-uppercase" style="font-size: 0.7rem;"><?= htmlspecialchars($_SESSION['role'] ?? 'Admin'); ?></span>
                    </div>
                    <a href="logout.php" class="btn btn-soft-danger btn-sm d-flex align-items-center gap-1 rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-lg-4 py-4">
        <?php if (!empty($alert_msg)): ?>
            <div class="alert alert-<?= $alert_type; ?> alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                <?= $alert_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" data-stagger="hero" data-stagger-step="60">
            <div class="stagger-item">
                <h1 class="h3 fw-extrabold mb-1">
                    <i class="bi bi-layout-text-window-reverse text-primary me-2" aria-hidden="true"></i>Isi Konten Website
                </h1>
                <p class="text-muted-theme small mb-0">Kelola Daftar Paket &amp; Harga, Tips &amp; Artikel, serta Kontak Workshop yang tampil di halaman depan.</p>
            </div>
            <div class="admin-tab-dock stagger-item" role="navigation" aria-label="Tab pengelolaan konten web">
                <a href="kelola_konten.php?tab=paket" class="admin-tab-pill <?= $active_tab === 'paket' ? 'is-active' : ''; ?>">
                    <i class="bi bi-grid" aria-hidden="true"></i>
                    <span>Daftar Paket</span>
                    <span class="admin-tab-count"><?= count($packages_list); ?></span>
                </a>
                <a href="kelola_konten.php?tab=artikel" class="admin-tab-pill <?= $active_tab === 'artikel' ? 'is-active' : ''; ?>">
                    <i class="bi bi-journal-richtext" aria-hidden="true"></i>
                    <span>Tips &amp; Artikel</span>
                    <span class="admin-tab-count"><?= count($articles_list); ?></span>
                </a>
                <a href="kelola_konten.php?tab=ulasan" class="admin-tab-pill <?= $active_tab === 'ulasan' ? 'is-active' : ''; ?>">
                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                    <span>Rating &amp; Ulasan</span>
                    <span class="admin-tab-count"><?= count($reviews_list); ?></span>
                </a>
                <a href="kelola_konten.php?tab=mitra" class="admin-tab-pill <?= $active_tab === 'mitra' ? 'is-active' : ''; ?>">
                    <i class="bi bi-building-check" aria-hidden="true"></i>
                    <span>Mitra Kerja Sama</span>
                    <span class="admin-tab-count"><?= count($partners_list); ?></span>
                </a>
                <a href="kelola_konten.php?tab=faq" class="admin-tab-pill <?= $active_tab === 'faq' ? 'is-active' : ''; ?>">
                    <i class="bi bi-question-circle" aria-hidden="true"></i>
                    <span>Tanya Jawab (FAQ)</span>
                    <span class="admin-tab-count"><?= count($faqs_list); ?></span>
                </a>
                <a href="kelola_konten.php?tab=kontak" class="admin-tab-pill <?= $active_tab === 'kontak' ? 'is-active' : ''; ?>">
                    <i class="bi bi-telephone" aria-hidden="true"></i>
                    <span>Kontak &amp; Jam Buka</span>
                </a>
            </div>
        </div>

        <?php if ($active_tab === 'paket'): ?>
            <!-- ================= TAB 1: DAFTAR PAKET ================= -->
            <div class="surface-card border rounded-4 overflow-hidden" data-stagger="immediate" data-stagger-step="50">
                <div class="p-4 border-bottom border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h5 fw-bold mb-0">Daftar Paket Servis &amp; Pasang Jaringan</h2>
                        <small class="text-muted-theme">Tampil otomatis di Beranda, Daftar Paket, dan pilihan Booking Servis.</small>
                    </div>
                    <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahPaket">
                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tambah Paket
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4">URUTAN</th>
                                <th>KATEGORI</th>
                                <th>JUDUL &amp; RINGKASAN</th>
                                <th>HARGA</th>
                                <th>GARANSI</th>
                                <th>STATUS</th>
                                <th class="text-center pe-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages_list as $pkg): ?>
                                <tr class="stagger-item">
                                    <td class="ps-4 fw-bold"><?= $pkg['urutan']; ?></td>
                                    <td><span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($pkg['kategori_label']); ?></span></td>
                                    <td style="min-width: 240px; max-width: 340px;">
                                        <div class="fw-bold"><?= htmlspecialchars($pkg['judul']); ?></div>
                                        <small class="text-muted-theme d-block"><?= htmlspecialchars($pkg['ringkasan']); ?></small>
                                    </td>
                                    <td class="fw-semibold tabular-nums text-nowrap"><?= htmlspecialchars($pkg['harga']); ?></td>
                                    <td class="small text-muted-theme text-nowrap"><?= htmlspecialchars($pkg['garansi']); ?></td>
                                    <td>
                                        <span class="badge <?= $pkg['aktif'] ? 'bg-success' : 'bg-secondary'; ?> rounded-pill">
                                            <?= $pkg['aktif'] ? 'Tampil' : 'Disembunyikan'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="action-dock">
                                            <button type="button" class="btn-action btn-action-edit"
                                                    title="Edit Paket"
                                                    aria-label="Edit paket <?= htmlspecialchars($pkg['judul']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditPaket"
                                                    data-id="<?= $pkg['db_id']; ?>"
                                                    data-kategori="<?= htmlspecialchars($pkg['kategori']); ?>"
                                                    data-judul="<?= htmlspecialchars($pkg['judul']); ?>"
                                                    data-ringkasan="<?= htmlspecialchars($pkg['ringkasan']); ?>"
                                                    data-spesifikasi="<?= htmlspecialchars($pkg['spesifikasi_raw']); ?>"
                                                    data-garansi="<?= htmlspecialchars($pkg['garansi']); ?>"
                                                    data-harga="<?= htmlspecialchars($pkg['harga']); ?>"
                                                    data-perangkat="<?= htmlspecialchars($pkg['perangkat_default']); ?>"
                                                    data-urutan="<?= $pkg['urutan']; ?>"
                                                    data-aktif="<?= $pkg['aktif'] ? '1' : '0'; ?>">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn-action btn-action-delete"
                                                    title="Hapus Paket"
                                                    aria-label="Hapus paket <?= htmlspecialchars($pkg['judul']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalHapusPaket"
                                                    data-id="<?= $pkg['db_id']; ?>"
                                                    data-judul="<?= htmlspecialchars($pkg['judul']); ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($active_tab === 'artikel'): ?>
            <!-- ================= TAB 2: TIPS & ARTIKEL ================= -->
            <div class="surface-card border rounded-4 overflow-hidden" data-stagger="immediate" data-stagger-step="50">
                <div class="p-4 border-bottom border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h5 fw-bold mb-0">Tips &amp; Artikel Edukasi</h2>
                        <small class="text-muted-theme">Artikel yang berstatus Tampil otomatis muncul di Beranda dan halaman Tips &amp; Artikel.</small>
                    </div>
                    <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahArtikel">
                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tulis Artikel Baru
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4">KATEGORI</th>
                                <th>JUDUL &amp; RINGKASAN</th>
                                <th>TANGGAL</th>
                                <th>STATUS</th>
                                <th class="text-center pe-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles_list as $art): ?>
                                <tr class="stagger-item">
                                    <td class="ps-4"><span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($art['kategori']); ?></span></td>
                                    <td style="min-width: 260px; max-width: 420px;">
                                        <div class="d-flex align-items-start gap-2">
                                            <?php if (!empty($art['gambar'])): ?>
                                                <img src="<?= htmlspecialchars($art['gambar']); ?>" alt="Foto <?= htmlspecialchars($art['judul']); ?>" width="56" height="40" class="admin-article-thumb mt-1">
                                            <?php endif; ?>
                                            <div class="min-w-0">
                                                <div class="fw-bold"><?= htmlspecialchars($art['judul']); ?></div>
                                                <small class="text-muted-theme d-block"><?= htmlspecialchars($art['ringkasan']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-muted-theme text-nowrap"><?= htmlspecialchars($art['tanggal']); ?></td>
                                    <td>
                                        <span class="badge <?= $art['aktif'] ? 'bg-success' : 'bg-secondary'; ?> rounded-pill">
                                            <?= $art['aktif'] ? 'Tampil' : 'Draft'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="action-dock">
                                            <button type="button" class="btn-action btn-action-edit"
                                                    title="Edit Artikel"
                                                    aria-label="Edit artikel <?= htmlspecialchars($art['judul']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditArtikel"
                                                    data-id="<?= $art['db_id']; ?>"
                                                    data-kategori="<?= htmlspecialchars($art['kategori']); ?>"
                                                    data-tanggal="<?= htmlspecialchars($art['tanggal']); ?>"
                                                    data-waktu="<?= htmlspecialchars($art['waktu_baca']); ?>"
                                                    data-judul="<?= htmlspecialchars($art['judul']); ?>"
                                                    data-ringkasan="<?= htmlspecialchars($art['ringkasan']); ?>"
                                                    data-isi="<?= htmlspecialchars($art['isi_raw']); ?>"
                                                    data-gambar="<?= htmlspecialchars($art['gambar']); ?>"
                                                    data-aktif="<?= $art['aktif'] ? '1' : '0'; ?>">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn-action btn-action-delete"
                                                    title="Hapus Artikel"
                                                    aria-label="Hapus artikel <?= htmlspecialchars($art['judul']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalHapusArtikel"
                                                    data-id="<?= $art['db_id']; ?>"
                                                    data-judul="<?= htmlspecialchars($art['judul']); ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($active_tab === 'ulasan'): ?>
            <!-- ================= TAB: RATING & ULASAN ================= -->
            <div class="surface-card border rounded-4 overflow-hidden" data-stagger="immediate" data-stagger-step="50">
                <div class="p-4 border-bottom border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h5 fw-bold mb-0">Rating &amp; Komentar Pelanggan</h2>
                        <small class="text-muted-theme">Tampil di atas footer halaman Beranda. Edit data contoh dengan ulasan asli pelanggan Anda.</small>
                    </div>
                    <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahUlasan">
                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tambah Ulasan
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4">NAMA &amp; LAYANAN</th>
                                <th>RATING</th>
                                <th>KOMENTAR</th>
                                <th>TANGGAL</th>
                                <th>STATUS</th>
                                <th class="text-center pe-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviews_list as $rv): ?>
                                <tr class="stagger-item">
                                    <td class="ps-4" style="min-width: 190px;">
                                        <div class="fw-bold"><?= htmlspecialchars($rv['nama']); ?></div>
                                        <small class="text-muted-theme d-block"><?= htmlspecialchars($rv['layanan']); ?></small>
                                        <?php if (!empty($rv['kode_tiket'])): ?>
                                            <span class="badge pill-token font-monospace mt-1" style="font-size: 0.7rem;">Tiket: <?= htmlspecialchars($rv['kode_tiket']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap fw-bold">
                                        <span class="badge pill-token rounded-pill px-2 py-1"><?= $rv['rating']; ?> / 5</span>
                                    </td>
                                    <td style="min-width: 260px; max-width: 380px;">
                                        <small class="text-muted-theme"><?= htmlspecialchars($rv['komentar']); ?></small>
                                    </td>
                                    <td class="small text-muted-theme text-nowrap"><?= htmlspecialchars($rv['tanggal']); ?></td>
                                    <td>
                                        <span class="badge <?= $rv['aktif'] ? 'bg-success' : 'bg-warning text-dark'; ?> rounded-pill">
                                            <?= $rv['aktif'] ? 'Tampil' : (!empty($rv['kode_tiket']) ? 'Menunggu Persetujuan' : 'Disembunyikan'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="action-dock">
                                            <form method="POST" action="kelola_konten.php?tab=ulasan" class="d-inline">
                                                <?= csrfField(); ?>
                                                <input type="hidden" name="action" value="toggle_ulasan">
                                                <input type="hidden" name="tab" value="ulasan">
                                                <input type="hidden" name="id" value="<?= $rv['db_id']; ?>">
                                                <input type="hidden" name="set_aktif" value="<?= $rv['aktif'] ? '0' : '1'; ?>">
                                                <button type="submit" class="btn-action <?= $rv['aktif'] ? 'btn-action-print' : 'btn-action-wa'; ?>"
                                                        title="<?= $rv['aktif'] ? 'Sembunyikan dari Beranda' : 'Setujui & Tampilkan di Beranda'; ?>"
                                                        aria-label="<?= $rv['aktif'] ? 'Sembunyikan ulasan ' : 'Setujui ulasan '; ?><?= htmlspecialchars($rv['nama']); ?>">
                                                    <i class="bi <?= $rv['aktif'] ? 'bi-eye-slash' : 'bi-check-lg'; ?>" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                            <button type="button" class="btn-action btn-action-edit"
                                                    title="Edit Ulasan"
                                                    aria-label="Edit ulasan <?= htmlspecialchars($rv['nama']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditUlasan"
                                                    data-id="<?= $rv['db_id']; ?>"
                                                    data-nama="<?= htmlspecialchars($rv['nama']); ?>"
                                                    data-layanan="<?= htmlspecialchars($rv['layanan']); ?>"
                                                    data-rating="<?= $rv['rating']; ?>"
                                                    data-komentar="<?= htmlspecialchars($rv['komentar']); ?>"
                                                    data-tanggal="<?= htmlspecialchars($rv['tanggal']); ?>"
                                                    data-aktif="<?= $rv['aktif'] ? '1' : '0'; ?>">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn-action btn-action-delete"
                                                    title="Hapus Ulasan"
                                                    aria-label="Hapus ulasan <?= htmlspecialchars($rv['nama']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalHapusUlasan"
                                                    data-id="<?= $rv['db_id']; ?>"
                                                    data-nama="<?= htmlspecialchars($rv['nama']); ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($active_tab === 'mitra'): ?>
            <!-- ================= TAB: MITRA KERJA SAMA ================= -->
            <div class="surface-card border rounded-4 overflow-hidden" data-stagger="immediate" data-stagger-step="50">
                <div class="p-4 border-bottom border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h5 fw-bold mb-0">Daftar Mitra &amp; Klien Kerja Sama</h2>
                        <small class="text-muted-theme">Tampil di Beranda untuk menunjukkan instansi, klinik, sekolah, atau kantor yang pernah bekerja sama.</small>
                    </div>
                    <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahMitra">
                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tambah Mitra
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4">URUTAN</th>
                                <th>LOGO &amp; INSTANSI / MITRA</th>
                                <th>BIDANG KERJA SAMA</th>
                                <th>KETERANGAN</th>
                                <th>STATUS</th>
                                <th class="text-center pe-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($partners_list as $mt): ?>
                                <?php
                                    $clean_mt = trim(preg_replace('/^\[Contoh\]\s*/i', '', $mt['nama']));
                                    $words_mt = preg_split('/\s+/', $clean_mt);
                                    $init_mt = strtoupper(substr($words_mt[0] ?? 'TS', 0, 1) . substr($words_mt[1] ?? '', 0, 1));
                                ?>
                                <tr class="stagger-item">
                                    <td class="ps-4 fw-bold"><?= $mt['urutan']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($mt['logo'])): ?>
                                                <span class="admin-mitra-thumb">
                                                    <img src="<?= htmlspecialchars($mt['logo']); ?>" alt="Logo <?= htmlspecialchars($clean_mt); ?>" width="32" height="32">
                                                </span>
                                            <?php else: ?>
                                                <span class="admin-mitra-thumb pill-token fw-bold small" aria-hidden="true"><?= htmlspecialchars($init_mt); ?></span>
                                            <?php endif; ?>
                                            <span class="fw-bold"><?= htmlspecialchars($mt['nama']); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge pill-token rounded-pill px-3 py-1"><?= htmlspecialchars($mt['bidang']); ?></span></td>
                                    <td class="small text-muted-theme"><?= htmlspecialchars($mt['keterangan']); ?></td>
                                    <td>
                                        <span class="badge <?= $mt['aktif'] ? 'bg-success' : 'bg-secondary'; ?> rounded-pill">
                                            <?= $mt['aktif'] ? 'Tampil' : 'Disembunyikan'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="action-dock">
                                            <button type="button" class="btn-action btn-action-edit"
                                                    title="Edit Mitra"
                                                    aria-label="Edit mitra <?= htmlspecialchars($mt['nama']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditMitra"
                                                    data-id="<?= $mt['db_id']; ?>"
                                                    data-nama="<?= htmlspecialchars($mt['nama']); ?>"
                                                    data-bidang="<?= htmlspecialchars($mt['bidang']); ?>"
                                                    data-keterangan="<?= htmlspecialchars($mt['keterangan']); ?>"
                                                    data-logo="<?= htmlspecialchars($mt['logo']); ?>"
                                                    data-urutan="<?= $mt['urutan']; ?>"
                                                    data-aktif="<?= $mt['aktif'] ? '1' : '0'; ?>">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn-action btn-action-delete"
                                                    title="Hapus Mitra"
                                                    aria-label="Hapus mitra <?= htmlspecialchars($mt['nama']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalHapusMitra"
                                                    data-id="<?= $mt['db_id']; ?>"
                                                    data-nama="<?= htmlspecialchars($mt['nama']); ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($active_tab === 'faq'): ?>
            <!-- ================= TAB: TANYA JAWAB (FAQ) ================= -->
            <div class="surface-card border rounded-4 overflow-hidden" data-stagger="immediate" data-stagger-step="50">
                <div class="p-4 border-bottom border-theme d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h5 fw-bold mb-0">Daftar Pertanyaan yang Sering Ditanyakan (FAQ)</h2>
                        <small class="text-muted-theme">Tampil otomatis di Beranda dan halaman Booking Servis.</small>
                    </div>
                    <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahFaq">
                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tambah Pertanyaan
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4">URUTAN</th>
                                <th>PERTANYAAN &amp; JAWABAN</th>
                                <th>STATUS</th>
                                <th class="text-center pe-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faqs_list as $fq): ?>
                                <tr class="stagger-item">
                                    <td class="ps-4 fw-bold"><?= $fq['urutan']; ?></td>
                                    <td style="min-width: 280px; max-width: 560px;">
                                        <div class="fw-bold mb-1"><?= htmlspecialchars($fq['q']); ?></div>
                                        <small class="text-muted-theme d-block"><?= htmlspecialchars($fq['a']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= $fq['aktif'] ? 'bg-success' : 'bg-secondary'; ?> rounded-pill">
                                            <?= $fq['aktif'] ? 'Tampil' : 'Disembunyikan'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="action-dock">
                                            <button type="button" class="btn-action btn-action-edit"
                                                    title="Edit FAQ"
                                                    aria-label="Edit FAQ <?= htmlspecialchars($fq['q']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditFaq"
                                                    data-id="<?= $fq['db_id']; ?>"
                                                    data-q="<?= htmlspecialchars($fq['q']); ?>"
                                                    data-a="<?= htmlspecialchars($fq['a']); ?>"
                                                    data-urutan="<?= $fq['urutan']; ?>"
                                                    data-aktif="<?= $fq['aktif'] ? '1' : '0'; ?>">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn-action btn-action-delete"
                                                    title="Hapus FAQ"
                                                    aria-label="Hapus FAQ <?= htmlspecialchars($fq['q']); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalHapusFaq"
                                                    data-id="<?= $fq['db_id']; ?>"
                                                    data-q="<?= htmlspecialchars($fq['q']); ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: ?>
            <!-- ================= TAB 3: KONTAK & JAM BUKA ================= -->
            <div class="row justify-content-center" data-stagger="immediate">
                <div class="col-lg-8 stagger-item">
                    <div class="surface-card border rounded-4 p-4 p-md-5">
                        <h2 class="h5 fw-bold mb-1">Pengaturan Kontak, Alamat &amp; Jam Buka</h2>
                        <p class="text-muted-theme small mb-4">Perubahan di sini otomatis memperbarui Navbar, Footer, Halaman Kontak, Tombol WhatsApp, dan Kop Cetak Nota.</p>

                        <form method="POST" action="kelola_konten.php?tab=kontak" data-loading-text="Menyimpan...">
                            <?= csrfField(); ?>
                            <input type="hidden" name="action" value="simpan_kontak">
                            <input type="hidden" name="tab" value="kontak">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="cfg_brand" class="form-label small fw-bold">Nama Toko / Workshop</label>
                                    <input type="text" id="cfg_brand" name="brand_name" value="<?= htmlspecialchars($settings_map['brand_name'] ?? TECH_BRAND_NAME); ?>" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="cfg_hours" class="form-label small fw-bold">Jam Buka Workshop</label>
                                    <input type="text" id="cfg_hours" name="jam_buka" value="<?= htmlspecialchars($settings_map['jam_buka'] ?? TECH_HOURS); ?>" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="cfg_telp" class="form-label small fw-bold">Nomor Telepon Tampilan</label>
                                    <input type="text" id="cfg_telp" name="telepon" value="<?= htmlspecialchars($settings_map['telepon'] ?? TECH_PHONE_DISPLAY); ?>" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="cfg_wa" class="form-label small fw-bold">Nomor WhatsApp (Format 628xx / 08xx)</label>
                                    <input type="text" id="cfg_wa" name="whatsapp" value="<?= htmlspecialchars($settings_map['whatsapp'] ?? TECH_WHATSAPP_NUMBER); ?>" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <label for="cfg_email" class="form-label small fw-bold">Email Workshop</label>
                                    <input type="email" id="cfg_email" name="email" value="<?= htmlspecialchars($settings_map['email'] ?? TECH_EMAIL); ?>" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <label for="cfg_alamat" class="form-label small fw-bold">Alamat Lengkap Workshop</label>
                                    <textarea id="cfg_alamat" name="alamat" class="form-control" rows="2" required><?= htmlspecialchars($settings_map['alamat'] ?? TECH_ADDRESS); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="cfg_maps_link" class="form-label small fw-bold">Link Google Maps Workshop</label>
                                    <input type="url" id="cfg_maps_link" name="maps_link" value="<?= htmlspecialchars($settings_map['maps_link'] ?? TECH_MAPS_LINK); ?>" class="form-control" placeholder="https://maps.google.com/...">
                                </div>
                                <div class="col-md-6">
                                    <label for="cfg_maps_embed" class="form-label small fw-bold">URL Embed Peta Google Maps (Iframe)</label>
                                    <input type="url" id="cfg_maps_embed" name="maps_embed" value="<?= htmlspecialchars($settings_map['maps_embed'] ?? TECH_MAPS_EMBED); ?>" class="form-control" placeholder="https://www.google.com/maps/embed?...">
                                </div>
                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                                        <i class="bi bi-save me-2" aria-hidden="true"></i> Simpan Pengaturan Kontak
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- ================= MODALS PAKET ================= -->
    <div class="modal fade" id="modalTambahPaket" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Paket Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=paket">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="tambah_paket">
                    <input type="hidden" name="tab" value="paket">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Kategori *</label>
                                <select name="kategori" class="form-select" required>
                                    <option value="komputer">Laptop &amp; PC</option>
                                    <option value="upgrade">Upgrade SSD / RAM</option>
                                    <option value="jaringan">Jaringan &amp; WiFi</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Urutan Tampil</label>
                                <input type="number" name="urutan" class="form-control" value="8" min="1">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="add_pkg_aktif" checked>
                                    <label class="form-check-label small fw-bold" for="add_pkg_aktif">Tampilkan</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Judul Paket *</label>
                                <input type="text" name="judul" class="form-control" required placeholder="Misal: Ganti Keyboard Laptop + Bersih Debu">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Perkiraan Harga *</label>
                                <input type="text" name="harga" class="form-control" required placeholder="Misal: Mulai Rp 150.000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Label Garansi *</label>
                                <input type="text" name="garansi" class="form-control" value="Garansi 30 hari" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Ringkasan Singkat *</label>
                                <textarea name="ringkasan" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Poin Spesifikasi (1 baris per poin)</label>
                                <textarea name="spesifikasi" class="form-control" rows="3" placeholder="Poin 1&#10;Poin 2&#10;Poin 3"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Teks Default saat Klik Booking</label>
                                <input type="text" name="perangkat_default" class="form-control" placeholder="Misal: Laptop - Ganti Keyboard">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Paket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditPaket" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Paket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=paket">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="edit_paket">
                    <input type="hidden" name="tab" value="paket">
                    <input type="hidden" name="id" id="ep_id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Kategori *</label>
                                <select name="kategori" id="ep_kategori" class="form-select" required>
                                    <option value="komputer">Laptop &amp; PC</option>
                                    <option value="upgrade">Upgrade SSD / RAM</option>
                                    <option value="jaringan">Jaringan &amp; WiFi</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Urutan Tampil</label>
                                <input type="number" name="urutan" id="ep_urutan" class="form-control" min="1">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="ep_aktif">
                                    <label class="form-check-label small fw-bold" for="ep_aktif">Tampilkan</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Judul Paket *</label>
                                <input type="text" name="judul" id="ep_judul" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Perkiraan Harga *</label>
                                <input type="text" name="harga" id="ep_harga" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Label Garansi *</label>
                                <input type="text" name="garansi" id="ep_garansi" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Ringkasan Singkat *</label>
                                <textarea name="ringkasan" id="ep_ringkasan" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Poin Spesifikasi (1 baris per poin)</label>
                                <textarea name="spesifikasi" id="ep_spesifikasi" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Teks Default saat Klik Booking</label>
                                <input type="text" name="perangkat_default" id="ep_perangkat" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Perbarui Paket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalHapusPaket" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger">Hapus Paket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=paket">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="hapus_paket">
                    <input type="hidden" name="tab" value="paket">
                    <input type="hidden" name="id" id="hp_id">
                    <div class="modal-body p-4">
                        <p class="mb-0">Hapus paket <strong id="hp_judul"></strong> dari daftar website?</p>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODALS ARTIKEL ================= -->
    <div class="modal fade" id="modalTambahArtikel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tulis Tips &amp; Artikel Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=artikel" enctype="multipart/form-data">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="tambah_artikel">
                    <input type="hidden" name="tab" value="artikel">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Kategori Topik *</label>
                                <input type="text" name="kategori" class="form-control" value="Perawatan Laptop" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Tanggal Tampil</label>
                                <input type="text" name="tanggal_tampil" class="form-control" value="<?= date('d M Y'); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Durasi Baca</label>
                                <input type="text" name="waktu_baca" class="form-control" value="3 menit baca">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Judul Artikel *</label>
                                <input type="text" name="judul" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Ringkasan Singkat *</label>
                                <textarea name="ringkasan" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Isi Artikel (Pisahkan paragraf dengan 1 baris kosong) *</label>
                                <textarea name="isi" class="form-control" rows="5" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Upload Foto Bukti / Cover (Opsional)</label>
                                <input type="file" name="gambar_file" class="form-control" accept=".png,.jpg,.jpeg,.webp">
                                <small class="text-muted-theme d-block mt-1">Format PNG/JPG/WEBP maks 3 MB.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Atau URL / Link Foto (Misal Unsplash)</label>
                                <input type="url" name="gambar_url" class="form-control" placeholder="https://images.unsplash.com/...">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="add_art_aktif" checked>
                                    <label class="form-check-label small fw-bold" for="add_art_aktif">Langsung Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Terbitkan Artikel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditArtikel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Artikel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=artikel" enctype="multipart/form-data">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="edit_artikel">
                    <input type="hidden" name="tab" value="artikel">
                    <input type="hidden" name="id" id="ea_id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Kategori Topik *</label>
                                <input type="text" name="kategori" id="ea_kategori" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Tanggal Tampil</label>
                                <input type="text" name="tanggal_tampil" id="ea_tanggal" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Durasi Baca</label>
                                <input type="text" name="waktu_baca" id="ea_waktu" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Judul Artikel *</label>
                                <input type="text" name="judul" id="ea_judul" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Ringkasan Singkat *</label>
                                <textarea name="ringkasan" id="ea_ringkasan" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Isi Artikel *</label>
                                <textarea name="isi" id="ea_isi" class="form-control" rows="5" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Ganti Foto Cover / Bukti (Opsional)</label>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <img id="ea_gambar_preview" src="" alt="Pratinjau foto artikel" width="56" height="40" class="admin-article-thumb d-none">
                                    <input type="file" name="gambar_file" class="form-control" accept=".png,.jpg,.jpeg,.webp">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">URL / Path Foto Artikel</label>
                                <input type="text" name="gambar_url" id="ea_gambar_url" class="form-control" placeholder="https://... atau assets/img/artikel/...">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="hapus_gambar" id="ea_hapus_gambar">
                                    <label class="form-check-label small text-muted-theme" for="ea_hapus_gambar">Hapus foto artikel saat ini</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="ea_aktif">
                                    <label class="form-check-label small fw-bold" for="ea_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalHapusArtikel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger">Hapus Artikel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=artikel">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="hapus_artikel">
                    <input type="hidden" name="tab" value="artikel">
                    <input type="hidden" name="id" id="ha_id">
                    <div class="modal-body p-4">
                        <p class="mb-0">Hapus artikel <strong id="ha_judul"></strong>?</p>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODALS RATING & ULASAN ================= -->
    <div class="modal fade" id="modalTambahUlasan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Rating &amp; Komentar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=ulasan">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="tambah_ulasan">
                    <input type="hidden" name="tab" value="ulasan">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Nama Pelanggan / Usaha *</label>
                                <input type="text" name="nama_pelanggan" class="form-control" required placeholder="Misal: Pak Budi / Klinik Sehat">
                            </div>
                            <div class="col-md-6">
                                <span class="form-label small fw-bold d-block">Pilih Bintang *</span>
                                <div class="star-picker-wrap" data-star-picker>
                                    <input type="hidden" name="rating" value="5" data-star-input>
                                    <div class="star-picker-stars" role="radiogroup" aria-label="Pilih penilaian bintang 1 sampai 5">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <button type="button" class="star-picker-btn is-active" data-value="<?= $s; ?>" role="radio" aria-checked="<?= $s === 5 ? 'true' : 'false'; ?>" aria-label="<?= $s; ?> bintang">
                                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                            </button>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="star-picker-label small fw-semibold" data-star-label>5 / 5 - Sangat Puas</span>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-bold">Layanan / Perangkat *</label>
                                <input type="text" name="perangkat_layanan" class="form-control" required placeholder="Misal: Upgrade SSD &amp; Tune-Up">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Tanggal Tampil</label>
                                <input type="text" name="tanggal_tampil" class="form-control" value="<?= date('d M Y'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Komentar / Ulasan *</label>
                                <textarea name="komentar" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="add_rev_aktif" checked>
                                    <label class="form-check-label small fw-bold" for="add_rev_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Ulasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditUlasan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Rating &amp; Komentar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=ulasan">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="edit_ulasan">
                    <input type="hidden" name="tab" value="ulasan">
                    <input type="hidden" name="id" id="er_id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Nama Pelanggan / Usaha *</label>
                                <input type="text" name="nama_pelanggan" id="er_nama" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <span class="form-label small fw-bold d-block">Pilih Bintang *</span>
                                <div class="star-picker-wrap" data-star-picker>
                                    <input type="hidden" name="rating" id="er_rating" value="5" data-star-input>
                                    <div class="star-picker-stars" role="radiogroup" aria-label="Pilih penilaian bintang 1 sampai 5">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <button type="button" class="star-picker-btn is-active" data-value="<?= $s; ?>" role="radio" aria-checked="<?= $s === 5 ? 'true' : 'false'; ?>" aria-label="<?= $s; ?> bintang">
                                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                            </button>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="star-picker-label small fw-semibold" data-star-label>5 / 5 - Sangat Puas</span>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-bold">Layanan / Perangkat *</label>
                                <input type="text" name="perangkat_layanan" id="er_layanan" class="form-control" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Tanggal Tampil</label>
                                <input type="text" name="tanggal_tampil" id="er_tanggal" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Komentar / Ulasan *</label>
                                <textarea name="komentar" id="er_komentar" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="er_aktif">
                                    <label class="form-check-label small fw-bold" for="er_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Perbarui Ulasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalHapusUlasan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger">Hapus Ulasan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=ulasan">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="hapus_ulasan">
                    <input type="hidden" name="tab" value="ulasan">
                    <input type="hidden" name="id" id="hr_id">
                    <div class="modal-body p-4">
                        <p class="mb-0">Hapus ulasan dari <strong id="hr_nama"></strong>?</p>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODALS MITRA KERJA SAMA ================= -->
    <div class="modal fade" id="modalTambahMitra" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Mitra Kerja Sama</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=mitra" enctype="multipart/form-data">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="tambah_mitra">
                    <input type="hidden" name="tab" value="mitra">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold">Nama Instansi / Perusahaan *</label>
                                <input type="text" name="nama_mitra" class="form-control" required placeholder="Misal: Klinik Medika Nusantara / PT. Maju Jaya">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Bidang Kerja Sama *</label>
                                <input type="text" name="bidang_kerjasama" class="form-control" required placeholder="Misal: Maintenance PC &amp; MikroTik">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Urutan</label>
                                <input type="number" name="urutan" class="form-control" value="5" min="1">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Keterangan Singkat</label>
                                <input type="text" name="keterangan" class="form-control" placeholder="Misal: Perawatan rutin 15 unit PC kantor">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Upload Logo Perusahaan (Opsional)</label>
                                <input type="file" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.webp,.svg">
                                <small class="text-muted-theme d-block mt-1">Format PNG, JPG, WEBP, atau SVG (maks 2 MB).</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Atau Path / URL Logo</label>
                                <input type="text" name="logo_url" class="form-control" placeholder="Misal: assets/img/mitra/klinik-medika.svg atau https://...">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="add_mt_aktif" checked>
                                    <label class="form-check-label small fw-bold" for="add_mt_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Mitra</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditMitra" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Mitra Kerja Sama</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=mitra" enctype="multipart/form-data">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="edit_mitra">
                    <input type="hidden" name="tab" value="mitra">
                    <input type="hidden" name="id" id="em_id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold">Nama Instansi / Perusahaan *</label>
                                <input type="text" name="nama_mitra" id="em_nama" class="form-control" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Bidang Kerja Sama *</label>
                                <input type="text" name="bidang_kerjasama" id="em_bidang" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Urutan</label>
                                <input type="number" name="urutan" id="em_urutan" class="form-control" min="1">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Keterangan Singkat</label>
                                <input type="text" name="keterangan" id="em_ket" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Ganti Logo Perusahaan (Opsional)</label>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <span class="admin-mitra-thumb d-none" id="em_logo_preview_wrap">
                                        <img id="em_logo_preview" src="" alt="Pratinjau logo mitra" width="32" height="32">
                                    </span>
                                    <input type="file" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.webp,.svg">
                                </div>
                                <small class="text-muted-theme d-block">Kosongkan jika tetap memakai logo yang sudah ada.</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Path / URL Logo</label>
                                <input type="text" name="logo_url" id="em_logo_url" class="form-control" placeholder="assets/img/mitra/... atau https://...">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="hapus_logo" id="em_hapus_logo">
                                    <label class="form-check-label small text-muted-theme" for="em_hapus_logo">Hapus logo &amp; pakai inisial nama saja</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="em_aktif">
                                    <label class="form-check-label small fw-bold" for="em_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Perbarui Mitra</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalHapusMitra" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger">Hapus Mitra</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=mitra">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="hapus_mitra">
                    <input type="hidden" name="tab" value="mitra">
                    <input type="hidden" name="id" id="hm_id">
                    <div class="modal-body p-4">
                        <p class="mb-0">Hapus data mitra <strong id="hm_nama"></strong>?</p>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODALS FAQ WORKSHOP ================= -->
    <div class="modal fade" id="modalTambahFaq" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Pertanyaan FAQ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=faq">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="tambah_faq">
                    <input type="hidden" name="tab" value="faq">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-9">
                                <label class="form-label small fw-bold">Pertanyaan *</label>
                                <input type="text" name="pertanyaan" class="form-control" required placeholder="Misal: Apakah ada garansi servis?">
                            </div>
                            <div class="col-3">
                                <label class="form-label small fw-bold">Urutan</label>
                                <input type="number" name="urutan" class="form-control" value="5" min="1">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Jawaban *</label>
                                <textarea name="jawaban" class="form-control" rows="4" required></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="add_faq_aktif" checked>
                                    <label class="form-check-label small fw-bold" for="add_faq_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditFaq" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Pertanyaan FAQ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=faq">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="edit_faq">
                    <input type="hidden" name="tab" value="faq">
                    <input type="hidden" name="id" id="ef_id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-9">
                                <label class="form-label small fw-bold">Pertanyaan *</label>
                                <input type="text" name="pertanyaan" id="ef_q" class="form-control" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label small fw-bold">Urutan</label>
                                <input type="number" name="urutan" id="ef_urutan" class="form-control" min="1">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Jawaban *</label>
                                <textarea name="jawaban" id="ef_a" class="form-control" rows="4" required></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="ef_aktif">
                                    <label class="form-check-label small fw-bold" for="ef_aktif">Tampilkan di Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Perbarui FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalHapusFaq" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger">Hapus FAQ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" action="kelola_konten.php?tab=faq">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="hapus_faq">
                    <input type="hidden" name="tab" value="faq">
                    <input type="hidden" name="id" id="hf_id">
                    <div class="modal-body p-4">
                        <p class="mb-0">Hapus pertanyaan <strong id="hf_q"></strong>?</p>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="assets/js/motion.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var mEditPkg = document.getElementById('modalEditPaket');
            if (mEditPkg) {
                mEditPkg.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('ep_id').value = b.getAttribute('data-id');
                    document.getElementById('ep_kategori').value = b.getAttribute('data-kategori');
                    document.getElementById('ep_judul').value = b.getAttribute('data-judul');
                    document.getElementById('ep_ringkasan').value = b.getAttribute('data-ringkasan');
                    document.getElementById('ep_spesifikasi').value = b.getAttribute('data-spesifikasi');
                    document.getElementById('ep_garansi').value = b.getAttribute('data-garansi');
                    document.getElementById('ep_harga').value = b.getAttribute('data-harga');
                    document.getElementById('ep_perangkat').value = b.getAttribute('data-perangkat');
                    document.getElementById('ep_urutan').value = b.getAttribute('data-urutan');
                    document.getElementById('ep_aktif').checked = b.getAttribute('data-aktif') === '1';
                });
            }

            var mHapusPkg = document.getElementById('modalHapusPaket');
            if (mHapusPkg) {
                mHapusPkg.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('hp_id').value = b.getAttribute('data-id');
                    document.getElementById('hp_judul').textContent = b.getAttribute('data-judul');
                });
            }

            var mEditArt = document.getElementById('modalEditArtikel');
            if (mEditArt) {
                mEditArt.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('ea_id').value = b.getAttribute('data-id');
                    document.getElementById('ea_kategori').value = b.getAttribute('data-kategori');
                    document.getElementById('ea_tanggal').value = b.getAttribute('data-tanggal');
                    document.getElementById('ea_waktu').value = b.getAttribute('data-waktu');
                    document.getElementById('ea_judul').value = b.getAttribute('data-judul');
                    document.getElementById('ea_ringkasan').value = b.getAttribute('data-ringkasan');
                    document.getElementById('ea_isi').value = b.getAttribute('data-isi');
                    var artImg = b.getAttribute('data-gambar') || '';
                    document.getElementById('ea_gambar_url').value = artImg;
                    document.getElementById('ea_hapus_gambar').checked = false;
                    var artPrev = document.getElementById('ea_gambar_preview');
                    if (artPrev) {
                        if (artImg) {
                            artPrev.src = artImg;
                            artPrev.classList.remove('d-none');
                        } else {
                            artPrev.src = '';
                            artPrev.classList.add('d-none');
                        }
                    }
                    document.getElementById('ea_aktif').checked = b.getAttribute('data-aktif') === '1';
                });
            }

            var mHapusArt = document.getElementById('modalHapusArtikel');
            if (mHapusArt) {
                mHapusArt.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('ha_id').value = b.getAttribute('data-id');
                    document.getElementById('ha_judul').textContent = b.getAttribute('data-judul');
                });
            }

            var mEditUl = document.getElementById('modalEditUlasan');
            if (mEditUl) {
                mEditUl.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('er_id').value = b.getAttribute('data-id');
                    document.getElementById('er_nama').value = b.getAttribute('data-nama');
                    document.getElementById('er_layanan').value = b.getAttribute('data-layanan');
                    var ratingEl = document.getElementById('er_rating');
                    ratingEl.value = b.getAttribute('data-rating');
                    ratingEl.dispatchEvent(new Event('star:sync'));
                    document.getElementById('er_komentar').value = b.getAttribute('data-komentar');
                    document.getElementById('er_tanggal').value = b.getAttribute('data-tanggal');
                    document.getElementById('er_aktif').checked = b.getAttribute('data-aktif') === '1';
                });
            }

            var mHapusUl = document.getElementById('modalHapusUlasan');
            if (mHapusUl) {
                mHapusUl.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('hr_id').value = b.getAttribute('data-id');
                    document.getElementById('hr_nama').textContent = b.getAttribute('data-nama');
                });
            }

            var mEditMt = document.getElementById('modalEditMitra');
            if (mEditMt) {
                mEditMt.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    var logoPath = b.getAttribute('data-logo') || '';
                    document.getElementById('em_id').value = b.getAttribute('data-id');
                    document.getElementById('em_nama').value = b.getAttribute('data-nama');
                    document.getElementById('em_bidang').value = b.getAttribute('data-bidang');
                    document.getElementById('em_ket').value = b.getAttribute('data-keterangan');
                    document.getElementById('em_urutan').value = b.getAttribute('data-urutan');
                    document.getElementById('em_logo_url').value = logoPath;
                    document.getElementById('em_hapus_logo').checked = false;
                    document.getElementById('em_aktif').checked = b.getAttribute('data-aktif') === '1';

                    var previewWrap = document.getElementById('em_logo_preview_wrap');
                    var previewImg = document.getElementById('em_logo_preview');
                    if (previewWrap && previewImg) {
                        if (logoPath) {
                            previewImg.src = logoPath;
                            previewWrap.classList.remove('d-none');
                        } else {
                            previewImg.src = '';
                            previewWrap.classList.add('d-none');
                        }
                    }
                });
            }

            var mHapusMt = document.getElementById('modalHapusMitra');
            if (mHapusMt) {
                mHapusMt.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('hm_id').value = b.getAttribute('data-id');
                    document.getElementById('hm_nama').textContent = b.getAttribute('data-nama');
                });
            }

            var mEditFaq = document.getElementById('modalEditFaq');
            if (mEditFaq) {
                mEditFaq.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('ef_id').value = b.getAttribute('data-id');
                    document.getElementById('ef_q').value = b.getAttribute('data-q');
                    document.getElementById('ef_a').value = b.getAttribute('data-a');
                    document.getElementById('ef_urutan').value = b.getAttribute('data-urutan');
                    document.getElementById('ef_aktif').checked = b.getAttribute('data-aktif') === '1';
                });
            }

            var mHapusFaq = document.getElementById('modalHapusFaq');
            if (mHapusFaq) {
                mHapusFaq.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('hf_id').value = b.getAttribute('data-id');
                    document.getElementById('hf_q').textContent = b.getAttribute('data-q');
                });
            }
        });
    </script>
</body>
</html>
