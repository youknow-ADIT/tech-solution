<?php
require_once 'config.php';
require_once 'auth.php';

// Pastikan hanya user login yang bisa update
checkAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken('laporan.php?status_msg=csrf');

    $id = intval($_POST['id'] ?? 0);
    $status = normalizeStatusServis($_POST['status'] ?? 'Diserahkan');
    $teknisi = trim($_POST['teknisi_nama'] ?? 'Teknisi IT');
    $tindakan = trim($_POST['tindakan'] ?? '');
    $biaya = max(0, floatval($_POST['biaya'] ?? 0));
    $catatan = trim($_POST['catatan'] ?? '');
    $hapus_foto = isset($_POST['hapus_foto']);

    if ($id > 0) {
        $old_foto = '';
        $fq = $conn->prepare("SELECT `foto_unit` FROM `laporan_servis` WHERE `id` = ? LIMIT 1");
        if ($fq) {
            $fq->bind_param("i", $id);
            $fq->execute();
            $old_foto = $fq->get_result()->fetch_assoc()['foto_unit'] ?? '';
            $fq->close();
        }

        $upload_err = '';
        $new_foto = handleServicePhotoUpload('foto_unit', $upload_err);
        if ($upload_err !== '') {
            header("Location: laporan.php?status_msg=upload_error");
            exit();
        }
        $final_foto = $hapus_foto ? '' : ($new_foto ?? $old_foto);

        // Jika status diubah menjadi Selesai, catat tanggal_selesai NOW()
        if ($status === 'Selesai') {
            $stmt = $conn->prepare("UPDATE `laporan_servis` SET 
                `status` = ?, 
                `teknisi_nama` = ?, 
                `tindakan` = ?, 
                `biaya` = ?, 
                `catatan` = ?,
                `foto_unit` = ?,
                `tanggal_selesai` = IFNULL(`tanggal_selesai`, NOW())
                WHERE `id` = ?");
            $stmt->bind_param("sssdssi", $status, $teknisi, $tindakan, $biaya, $catatan, $final_foto, $id);
        } else {
            $stmt = $conn->prepare("UPDATE `laporan_servis` SET 
                `status` = ?, 
                `teknisi_nama` = ?, 
                `tindakan` = ?, 
                `biaya` = ?, 
                `catatan` = ?,
                `foto_unit` = ?
                WHERE `id` = ?");
            $stmt->bind_param("sssdssi", $status, $teknisi, $tindakan, $biaya, $catatan, $final_foto, $id);
        }

        $stmt->execute();
        $stmt->close();

        if ($old_foto !== '' && $old_foto !== $final_foto) {
            deleteServicePhotoFile($old_foto);
        }

        header("Location: laporan.php?status_msg=updated");
        exit();
    }
}

header("Location: laporan.php");
exit();
?>
