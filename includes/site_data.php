<?php
/**
 * Data Terpusat Layanan, Paket, FAQ, dan Artikel Edukasi Tech Solution
 * Mengambil data live dari MySQL (paket_layanan & artikel_tips) yang dikelola Admin
 */

function getServicePackages($conn = null, $include_inactive = false) {
    if ($conn instanceof mysqli) {
        $where = $include_inactive ? "" : "WHERE `aktif` = 1";
        $res = @$conn->query("SELECT * FROM `paket_layanan` $where ORDER BY `urutan` ASC, `id` ASC");
        if ($res && $res->num_rows > 0) {
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $specs = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $row['spesifikasi'] ?? ''))));
                $list[] = [
                    'db_id' => intval($row['id']),
                    'id' => $row['kode_paket'],
                    'kategori' => $row['kategori'],
                    'kategori_label' => $row['kategori_label'],
                    'judul' => $row['judul'],
                    'ringkasan' => $row['ringkasan'],
                    'spesifikasi' => $specs,
                    'spesifikasi_raw' => $row['spesifikasi'],
                    'garansi' => $row['garansi'],
                    'harga' => $row['harga'],
                    'perangkat_default' => $row['perangkat_default'],
                    'jenis_layanan' => $row['jenis_layanan'],
                    'urutan' => intval($row['urutan']),
                    'aktif' => intval($row['aktif']) === 1,
                ];
            }
            return $list;
        }
    }

    return [
        [
            'db_id' => 0,
            'id' => 'tuneup-os',
            'kategori' => 'komputer',
            'kategori_label' => 'Laptop & PC',
            'judul' => 'Tune-Up, Bersih Debu & Install Ulang',
            'ringkasan' => 'Laptop/PC lemot atau error? Dibersihkan sampai bersih, ganti pasta prosesor, plus install Windows & driver lengkap.',
            'spesifikasi' => ['Cek kesehatan harddisk/SSD & RAM', 'Pembersihan kipas + ganti thermal paste', 'Install Windows 10/11 & driver resmi'],
            'spesifikasi_raw' => "Cek kesehatan harddisk/SSD & RAM\nPembersihan kipas + ganti thermal paste\nInstall Windows 10/11 & driver resmi",
            'garansi' => 'Garansi 14 hari',
            'harga' => 'Mulai Rp 75.000',
            'perangkat_default' => 'Laptop / PC - Tune-Up & Install Ulang',
            'jenis_layanan' => 'Komputer',
            'urutan' => 1,
            'aktif' => true,
        ],
    ];
}

function getWorkshopFaqs() {
    return [
        [
            'q' => 'Berapa lama waktu pengecekan awal sebelum diperbaiki?',
            'a' => 'Untuk cek kerusakan ringan seperti install ulang, upgrade SSD/RAM, atau cek kabel LAN biasanya selesai di hari yang sama. Untuk kerusakan motherboard/hardware berat, pengecekan awal 1 sampai 2 hari kerja dan kami selalu kabari biaya dulu sebelum lanjut.'
        ],
        [
            'q' => 'Apakah data di laptop atau PC aman saat diservis?',
            'a' => 'Aman. Sebelum install ulang atau ganti komponen penyimpanan, teknisi memastikan folder data kerja dan dokumen penting Anda dipisahkan atau di-backup terlebih dahulu.'
        ],
        [
            'q' => 'Bagaimana cara melihat proses pengerjaan dan cek garansi?',
            'a' => 'Setelah mendaftar di web atau di tempat, Anda mendapat kode tiket (contoh: SRV-202610-001). Masukkan kode itu di menu Cek Servis untuk melihat tahap pengerjaan dan nama teknisi, atau di menu Cek Garansi setelah unit selesai.'
        ],
        [
            'q' => 'Apakah teknisi bisa datang ke kantor atau rumah untuk pasang jaringan?',
            'a' => 'Bisa. Untuk penarikan kabel LAN, setting MikroTik, atau pemasangan Access Point WiFi di area workshop dan sekitarnya, isi alamat di form Booking Servis atau langsung chat WhatsApp kami untuk atur jadwal survei.'
        ],
    ];
}

function getBlogArticles($conn = null, $include_inactive = false) {
    if ($conn instanceof mysqli) {
        $where = $include_inactive ? "" : "WHERE `aktif` = 1";
        $res = @$conn->query("SELECT * FROM `artikel_tips` $where ORDER BY `id` DESC");
        if ($res && $res->num_rows > 0) {
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $paras = array_values(array_filter(array_map('trim', preg_split('/\r\n\r\n|\n\n|\r\r/', $row['isi'] ?? ''))));
                $list[] = [
                    'db_id' => intval($row['id']),
                    'slug' => $row['slug'],
                    'kategori' => $row['kategori'],
                    'tanggal' => $row['tanggal_tampil'],
                    'waktu_baca' => $row['waktu_baca'],
                    'judul' => $row['judul'],
                    'ringkasan' => $row['ringkasan'],
                    'isi' => $paras,
                    'isi_raw' => $row['isi'],
                    'aktif' => intval($row['aktif']) === 1,
                ];
            }
            return $list;
        }
    }

    return [
        [
            'db_id' => 0,
            'slug' => 'tanda-laptop-perlu-ganti-thermal-paste',
            'kategori' => 'Perawatan Laptop',
            'tanggal' => '20 Des 2026',
            'waktu_baca' => '3 menit baca',
            'judul' => '5 Tanda Laptop Harus Segera Dibersihkan & Ganti Thermal Paste',
            'ringkasan' => 'Kipas berisik, bodi panas berlebih, dan laptop tiba-tiba mati saat dipakai kerja berat sering berawal dari debu dan pasta pendingin yang mengering.',
            'isi' => [
                'Debu yang menumpuk di kisi-kisi kipas laptop menghambat pembuangan panas prosesor. Akibatnya suhu naik cepat meski hanya membuka browser atau rapat online.',
                'Pembersihan debu heatsink dan penggantian thermal paste idealnya dilakukan setiap 12 sampai 18 bulan sekali agar umur prosesor lebih awet.'
            ],
            'isi_raw' => '',
            'aktif' => true,
        ],
    ];
}

function getCustomerReviews($conn = null, $include_inactive = false) {
    if ($conn instanceof mysqli) {
        $where = $include_inactive ? "" : "WHERE `aktif` = 1";
        $res = @$conn->query("SELECT * FROM `ulasan_pelanggan` $where ORDER BY `id` DESC");
        if ($res) {
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $list[] = [
                    'db_id' => intval($row['id']),
                    'nama' => $row['nama_pelanggan'],
                    'layanan' => $row['perangkat_layanan'],
                    'rating' => max(1, min(5, intval($row['rating']))),
                    'komentar' => $row['komentar'],
                    'tanggal' => $row['tanggal_tampil'],
                    'aktif' => intval($row['aktif']) === 1,
                ];
            }
            return $list;
        }
    }
    return [];
}

function getPartnersList($conn = null, $include_inactive = false) {
    if ($conn instanceof mysqli) {
        $where = $include_inactive ? "" : "WHERE `aktif` = 1";
        $res = @$conn->query("SELECT * FROM `mitra_kerjasama` $where ORDER BY `urutan` ASC, `id` ASC");
        if ($res) {
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $list[] = [
                    'db_id' => intval($row['id']),
                    'nama' => $row['nama_mitra'],
                    'bidang' => $row['bidang_kerjasama'],
                    'keterangan' => $row['keterangan'] ?? '',
                    'urutan' => intval($row['urutan']),
                    'aktif' => intval($row['aktif']) === 1,
                ];
            }
            return $list;
        }
    }
    return [];
}
?>
