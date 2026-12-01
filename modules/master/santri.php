<?php
/**
 * FILE: modules/master/santri.php
 * Modul Master Data Santri (5-Step Wizard SIATA + Upload Pas Foto + Multi-Status Lengkap)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin', 'pengajar']);

$is_admin   = (($_SESSION['role'] ?? '') === 'admin');
$page_title = $is_admin ? 'Master Data Santri' : 'Data Santri';
$alert_msg  = '';
$alert_type = 'success';

// Pastikan folder upload foto santri tersedia
$upload_dir = dirname(__DIR__, 2) . '/assets/uploads/santri';
if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0775, true);
}

$daftar_angkatan = [
    '2021/2022',
    '2022/2023',
    '2023/2024',
    '2024/2025',
    '2025/2026',
];

$daftar_kategori_halaqah = ['Tahsin Dasar', 'Tahfidz Lanjutan'];

// Daftar Status Santri Lengkap sesuai permintaan & SIATA
$daftar_status_santri = [
    'Aktif',
    'Tidak Aktif',
    'Lulus',
    'Cuti',
    'Berhenti',
    'Mutasi',
];

$daftar_jalur = [
    'Reguler',
    'Beasiswa Penuh',
    'Prestasi Tahfidz',
    'Yatim / Dhuafa',
    'Undangan Khusus',
];

$daftar_status_berkas = [
    'Lengkap (7 Berkas)',
    'Sebagian / Menyusul',
    'Belum Lengkap',
];

$daftar_penghasilan = [
    '- Pilih Penghasilan -',
    '< Rp 1.500.000',
    'Rp 1.500.000 - Rp 3.000.000',
    'Rp 3.000.000 - Rp 5.000.000',
    '> Rp 5.000.000',
];

// Ambil Nama Lembaga Aktif
$nama_lembaga_default = "Rumah Qur'an Qurthuba";
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $nama_lembaga_default = $rl['nama_lembaga'] ?: $nama_lembaga_default;
}

// Ambil Daftar Halaqah
$list_halaqah = [];
$map_halaqah  = [];
$res_hlq = mysqli_query($conn, "SELECT h.*, p.nama_pengajar FROM halaqah h LEFT JOIN pengajar p ON h.pengajar_id = p.id ORDER BY h.id ASC");
while ($r = mysqli_fetch_assoc($res_hlq)) {
    $list_halaqah[] = $r;
    $map_halaqah[(int) $r['id']] = $r;
}

/**
 * Helper Upload Foto Santri (JPG, JPEG, PNG, WEBP)
 */
function proses_upload_foto_santri(array $file, string $upload_dir, ?string $old_foto = null): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => $old_foto, 'msg' => ''];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => $old_foto, 'msg' => 'Gagal mengunggah file foto (kode error: ' . $file['error'] . ').'];
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        return ['ok' => false, 'filename' => $old_foto, 'msg' => 'Ukuran foto maksimal 4 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'filename' => $old_foto, 'msg' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $new_name = 'santri_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest     = rtrim($upload_dir, '/\\') . DIRECTORY_SEPARATOR . $new_name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'filename' => $old_foto, 'msg' => 'Gagal menyimpan foto ke folder uploads.'];
    }

    if (!empty($old_foto)) {
        $old_path = rtrim($upload_dir, '/\\') . DIRECTORY_SEPARATOR . basename($old_foto);
        if (is_file($old_path)) {
            @unlink($old_path);
        }
    }

    return ['ok' => true, 'filename' => $new_name, 'msg' => ''];
}

// Proses CRUD Santri (Tambah, Edit, Hapus — Khusus Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id             = (int) ($_POST['id'] ?? 0);
        $nama_santri    = trim($_POST['nama_santri'] ?? '');
        $nama_panggilan = trim($_POST['nama_panggilan'] ?? '');
        $nik            = trim($_POST['nik'] ?? '');
        $jenis_kelamin  = ($_POST['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
        $tempat_lahir   = trim($_POST['tempat_lahir'] ?? 'Bandung') ?: 'Bandung';
        $tanggal_lahir  = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : '2011-01-01';

        $tahun_lhr = (int) substr($tanggal_lahir, 0, 4);
        $usia      = max(7, min(25, (int) date('Y') - $tahun_lhr));

        // Step 2: Alamat
        $anak_ke     = max(1, (int) ($_POST['anak_ke'] ?? 1));
        $jml_saudara = max(1, (int) ($_POST['jml_saudara'] ?? 1));
        $status_anak = ($_POST['status_anak'] ?? 'KANDUNG') === 'ANGKAT' ? 'ANGKAT' : 'KANDUNG';
        $alamat      = trim($_POST['alamat'] ?? '');
        $kota_alamat = trim($_POST['kota_alamat'] ?? 'Kab. Bandung');
        $kecamatan   = trim($_POST['kecamatan'] ?? 'Rancaekek');
        $kelurahan   = trim($_POST['kelurahan'] ?? 'Jelegong');

        // Step 3: Pendidikan & Hafalan
        $jenjang           = ($_POST['jenjang'] ?? 'SMP') === 'SMA' ? 'SMA' : 'SMP';
        $asal_sekolah      = trim($_POST['asal_sekolah'] ?? '') ?: ($jenjang === 'SMA' ? 'SMA / MA Sederajat' : 'SMP / MTs Sederajat');
        $alamat_sekolah    = trim($_POST['alamat_sekolah'] ?? '');
        $nisn              = trim($_POST['nisn'] ?? '') ?: '-';
        $halaqah_id        = (int) ($_POST['halaqah_id'] ?? 1);
        $hlq_info          = $map_halaqah[$halaqah_id] ?? null;
        $kelompok_musyrif  = $hlq_info['nama_halaqah'] ?? 'Tahsin Dasar (Iqra)';
        $pengajar_id       = (int) ($hlq_info['pengajar_id'] ?? 1);
        $kategori_input    = $_POST['kategori_halaqah'] ?? ($hlq_info['target_program'] ?? 'Tahsin Dasar');
        $kategori_halaqah  = in_array($kategori_input, $daftar_kategori_halaqah, true) ? $kategori_input : 'Tahsin Dasar';
        $total_hafalan_juz = max(0, min(30, (float) ($_POST['total_hafalan_juz'] ?? 0)));
        $hafalan_lancar    = max(0, min(30, (float) ($_POST['hafalan_lancar'] ?? 0)));
        $target_juz        = max(1, min(30, (int) ($_POST['target_juz'] ?? 5)));
        $jilid_tahsin      = trim($_POST['jilid_tahsin'] ?? "Al-Qur'an / Tajwid") ?: "Al-Qur'an / Tajwid";
        $kelas_program     = trim($_POST['kelas_program'] ?? 'Program Tahfidz Qurthuba');

        // Step 4: Orang Tua (Ayah, Ibu, Wali)
        $ortu_detail = [
            'wali_dari'        => $_POST['wali_dari'] ?? 'AYAH',
            'nama_ayah'        => trim($_POST['nama_ayah'] ?? ''),
            'tempat_lhr_ayah'  => trim($_POST['tempat_lhr_ayah'] ?? ''),
            'tgl_lhr_ayah'     => $_POST['tgl_lhr_ayah'] ?? '',
            'nik_ayah'         => trim($_POST['nik_ayah'] ?? ''),
            'telp_ayah'        => trim($_POST['telp_ayah'] ?? ''),
            'pekerjaan_ayah'   => trim($_POST['pekerjaan_ayah'] ?? ''),
            'penghasilan_ayah' => $_POST['penghasilan_ayah'] ?? '',
            'pendidikan_ayah'  => trim($_POST['pendidikan_ayah'] ?? ''),
            'nama_ibu'         => trim($_POST['nama_ibu'] ?? ''),
            'tempat_lhr_ibu'   => trim($_POST['tempat_lhr_ibu'] ?? ''),
            'tgl_lhr_ibu'      => $_POST['tgl_lhr_ibu'] ?? '',
            'nik_ibu'          => trim($_POST['nik_ibu'] ?? ''),
            'telp_ibu'         => trim($_POST['telp_ibu'] ?? ''),
            'pekerjaan_ibu'    => trim($_POST['pekerjaan_ibu'] ?? ''),
            'penghasilan_ibu'  => $_POST['penghasilan_ibu'] ?? '',
            'pendidikan_ibu'   => trim($_POST['pendidikan_ibu'] ?? ''),
            'nama_wali'        => trim($_POST['nama_wali'] ?? ''),
            'tempat_lhr_wali'  => trim($_POST['tempat_lhr_wali'] ?? ''),
            'tgl_lhr_wali'     => $_POST['tgl_lhr_wali'] ?? '',
            'nik_wali'         => trim($_POST['nik_wali'] ?? ''),
            'telp_wali'        => trim($_POST['telp_wali'] ?? ''),
            'pekerjaan_wali'   => trim($_POST['pekerjaan_wali'] ?? ''),
            'penghasilan_wali' => $_POST['penghasilan_wali'] ?? '',
            'pendidikan_wali'  => trim($_POST['pendidikan_wali'] ?? ''),
        ];
        $data_ortu_json = json_encode($ortu_detail, JSON_UNESCAPED_UNICODE);

        // Sinkronisasi nama_orang_tua & no_hp_orang_tua utama untuk Rapor & Rekap
        $nama_orang_tua  = $ortu_detail['nama_wali'] ?: ($ortu_detail['nama_ayah'] ?: ($ortu_detail['nama_ibu'] ?: trim($_POST['nama_orang_tua_fallback'] ?? '-')));
        $no_hp_orang_tua = $ortu_detail['telp_wali'] ?: ($ortu_detail['telp_ayah'] ?: ($ortu_detail['telp_ibu'] ?: trim($_POST['no_hp_orang_tua_fallback'] ?? '-')));

        // Pertahankan akun orang tua milik santri ini (1 Akun = 1 Anak) saat edit
        $id_user_orang_tua = null;
        if ($aksi === 'edit' && $id > 0) {
            $res_cur_ortu = mysqli_query($conn, "SELECT id_user_orang_tua FROM santri WHERE id = $id LIMIT 1");
            if ($res_cur_ortu && ($rco = mysqli_fetch_assoc($res_cur_ortu)) && !empty($rco['id_user_orang_tua'])) {
                $id_user_orang_tua = (int) $rco['id_user_orang_tua'];
            }
        }

        // Step 5: Finish (Tanggal Daftar, Status, Jalur, Berkas, Foto)
        $tanggal_masuk     = !empty($_POST['tanggal_masuk']) ? $_POST['tanggal_masuk'] : date('Y-m-d');
        $tahun_angkatan    = in_array($_POST['tahun_angkatan'] ?? '', $daftar_angkatan, true) ? $_POST['tahun_angkatan'] : '2025/2026';
        $status_santri     = in_array($_POST['status_santri'] ?? '', $daftar_status_santri, true) ? $_POST['status_santri'] : 'Aktif';
        $jalur_pendaftaran = in_array($_POST['jalur_pendaftaran'] ?? '', $daftar_jalur, true) ? $_POST['jalur_pendaftaran'] : 'Reguler';
        $status_berkas     = in_array($_POST['status_berkas'] ?? '', $daftar_status_berkas, true) ? $_POST['status_berkas'] : 'Lengkap (7 Berkas)';

        // Cek foto lama jika mode edit
        $old_foto = null;
        if ($aksi === 'edit' && $id > 0) {
            $res_old = mysqli_query($conn, "SELECT foto FROM santri WHERE id = $id");
            if ($res_old && $ro = mysqli_fetch_assoc($res_old)) {
                $old_foto = $ro['foto'];
            }
        }

        $up = proses_upload_foto_santri($_FILES['foto_santri'] ?? [], $upload_dir, $old_foto);
        if (!$up['ok']) {
            $alert_msg  = $up['msg'];
            $alert_type = 'danger';
        } else {
            $foto_final = $up['filename'];

            if ($aksi === 'tambah') {
                $next_no  = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM santri", 1);
                $nis_auto = (string) $next_no;

                $sql_ins = "INSERT INTO santri (
                    nis, nisn, nama_santri, foto, nama_panggilan, nik, jenis_kelamin, tempat_lahir, tanggal_lahir,
                    usia, anak_ke, jml_saudara, status_anak, jenjang, asal_sekolah, alamat_sekolah, tahun_angkatan,
                    kategori_halaqah, kelompok_musyrif, kelas_program, jilid_tahsin, target_juz, total_hafalan_juz, hafalan_lancar,
                    halaqah_id, pengajar_id, id_user_orang_tua, nama_orang_tua, no_hp_orang_tua, data_ortu_json,
                    alamat, kota_alamat, kecamatan, kelurahan, status_berkas, jalur_pendaftaran, tanggal_masuk, status_santri
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

                $stmt = mysqli_prepare($conn, $sql_ins);
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssssssiiisssssssssiddiiisssssssssss',
                    $nis_auto, $nisn, $nama_santri, $foto_final, $nama_panggilan, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir,
                    $usia, $anak_ke, $jml_saudara, $status_anak, $jenjang, $asal_sekolah, $alamat_sekolah, $tahun_angkatan,
                    $kategori_halaqah, $kelompok_musyrif, $kelas_program, $jilid_tahsin, $target_juz, $total_hafalan_juz, $hafalan_lancar,
                    $halaqah_id, $pengajar_id, $id_user_orang_tua, $nama_orang_tua, $no_hp_orang_tua, $data_ortu_json,
                    $alamat, $kota_alamat, $kecamatan, $kelurahan, $status_berkas, $jalur_pendaftaran, $tanggal_masuk, $status_santri
                );

                if (mysqli_stmt_execute($stmt)) {
                    $new_id = (int) mysqli_insert_id($conn);
                    $info_akun_baru = '';
                    if ($new_id > 0) {
                        mysqli_query($conn, "UPDATE santri SET nis = '$new_id' WHERE id = $new_id");
                        $akun_ortu = buat_akun_ortu_untuk_santri($conn, $new_id, $nama_santri, $nama_orang_tua, $no_hp_orang_tua);
                        if (!empty($akun_ortu['username'])) {
                            $info_akun_baru = " | Akun Orang Tua otomatis dibuat: Username '{$akun_ortu['username']}' (Password: {$akun_ortu['password']})";
                        }
                    }
                    $alert_msg = "Data santri \"$nama_santri\" berhasil ditambahkan!" . $info_akun_baru;
                } else {
                    $alert_msg  = 'Gagal menambah santri: ' . mysqli_error($conn);
                    $alert_type = 'danger';
                }
                mysqli_stmt_close($stmt);
            } else {
                $nis_simple = (string) $id;
                $sql_upd = "UPDATE santri SET
                    nis=?, nisn=?, nama_santri=?, foto=?, nama_panggilan=?, nik=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?,
                    usia=?, anak_ke=?, jml_saudara=?, status_anak=?, jenjang=?, asal_sekolah=?, alamat_sekolah=?, tahun_angkatan=?,
                    kategori_halaqah=?, kelompok_musyrif=?, kelas_program=?, jilid_tahsin=?, target_juz=?, total_hafalan_juz=?, hafalan_lancar=?,
                    halaqah_id=?, pengajar_id=?, id_user_orang_tua=?, nama_orang_tua=?, no_hp_orang_tua=?, data_ortu_json=?,
                    alamat=?, kota_alamat=?, kecamatan=?, kelurahan=?, status_berkas=?, jalur_pendaftaran=?, tanggal_masuk=?, status_santri=?
                    WHERE id=?";

                $stmt = mysqli_prepare($conn, $sql_upd);
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssssssiiisssssssssiddiiisssssssssssi',
                    $nis_simple, $nisn, $nama_santri, $foto_final, $nama_panggilan, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir,
                    $usia, $anak_ke, $jml_saudara, $status_anak, $jenjang, $asal_sekolah, $alamat_sekolah, $tahun_angkatan,
                    $kategori_halaqah, $kelompok_musyrif, $kelas_program, $jilid_tahsin, $target_juz, $total_hafalan_juz, $hafalan_lancar,
                    $halaqah_id, $pengajar_id, $id_user_orang_tua, $nama_orang_tua, $no_hp_orang_tua, $data_ortu_json,
                    $alamat, $kota_alamat, $kecamatan, $kelurahan, $status_berkas, $jalur_pendaftaran, $tanggal_masuk, $status_santri,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {
                    if (empty($id_user_orang_tua) && $status_santri === 'Aktif') {
                        buat_akun_ortu_untuk_santri($conn, $id, $nama_santri, $nama_orang_tua, $no_hp_orang_tua);
                    } elseif (!empty($id_user_orang_tua)) {
                        $nm_upd  = mysqli_real_escape_string($conn, ($nama_orang_tua && $nama_orang_tua !== '-') ? $nama_orang_tua : ('Orang Tua ' . $nama_santri));
                        $lbl_upd = mysqli_real_escape_string($conn, 'Orang Tua: ' . $nama_santri);
                        $hp_upd  = mysqli_real_escape_string($conn, $no_hp_orang_tua);
                        @mysqli_query($conn, "UPDATE users SET nama_lengkap='$nm_upd', jabatan_label='$lbl_upd', no_hp='$hp_upd' WHERE id=$id_user_orang_tua AND role='orang_tua'");
                    }
                    // Sinkron 2 arah bila santri alumni ini juga terdaftar sebagai Pengurus / Musyrif
                    $juz_pgj_sync = (int) round($total_hafalan_juz);
                    $st_sync_pgj = mysqli_prepare($conn, "UPDATE pengajar SET nama_pengajar=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, jumlah_hafalan_juz=? WHERE santri_id=?");
                    if ($st_sync_pgj) {
                        mysqli_stmt_bind_param($st_sync_pgj, 'ssssii', $nama_santri, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $juz_pgj_sync, $id);
                        @mysqli_stmt_execute($st_sync_pgj);
                        mysqli_stmt_close($st_sync_pgj);
                    }
                    $alert_msg = "Data santri \"$nama_santri\" (Status: $status_santri) berhasil diperbarui!";
                } else {
                    $alert_msg  = 'Gagal memperbarui santri: ' . mysqli_error($conn);
                    $alert_type = 'danger';
                }
                mysqli_stmt_close($stmt);
            }
        }
    } elseif ($aksi === 'ganti_foto') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $res_old = mysqli_query($conn, "SELECT nama_santri, foto FROM santri WHERE id = $id LIMIT 1");
            if ($res_old && ($ro = mysqli_fetch_assoc($res_old))) {
                $up = proses_upload_foto_santri($_FILES['foto_baru'] ?? [], $upload_dir, $ro['foto']);
                if (!$up['ok']) {
                    $alert_msg  = $up['msg'];
                    $alert_type = 'danger';
                } elseif (!empty($up['filename'])) {
                    $stmt_f = mysqli_prepare($conn, "UPDATE santri SET foto = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt_f, 'si', $up['filename'], $id);
                    if (mysqli_stmt_execute($stmt_f)) {
                        $alert_msg = 'Pas foto santri "' . $ro['nama_santri'] . '" berhasil diperbarui dan otomatis tampil di Portal Orang Tua!';
                    } else {
                        $alert_msg  = 'Gagal menyimpan foto baru.';
                        $alert_type = 'danger';
                    }
                    mysqli_stmt_close($stmt_f);
                }
            }
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $res_f = mysqli_query($conn, "SELECT foto FROM santri WHERE id = $id");
        if ($res_f && $rf = mysqli_fetch_assoc($res_f)) {
            if (!empty($rf['foto'])) {
                $fp = $upload_dir . DIRECTORY_SEPARATOR . basename($rf['foto']);
                if (is_file($fp)) {
                    @unlink($fp);
                }
            }
        }
        $stmt = mysqli_prepare($conn, "DELETE FROM santri WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $alert_msg = 'Data santri berhasil dihapus!';
        } else {
            $alert_msg  = 'Gagal menghapus santri: ' . mysqli_error($conn);
            $alert_type = 'danger';
        }
        mysqli_stmt_close($stmt);
    }
}

// Hitung Rekap Jumlah per Status untuk Filter Pill Cepat
$stat_counts = array_fill_keys($daftar_status_santri, 0);
$total_all_santri = 0;
$res_cnt = mysqli_query($conn, "SELECT status_santri, COUNT(*) AS jml FROM santri GROUP BY status_santri");
if ($res_cnt) {
    while ($rc = mysqli_fetch_assoc($res_cnt)) {
        $st_key = $rc['status_santri'];
        $jml_st = (int) $rc['jml'];
        $total_all_santri += $jml_st;
        if (isset($stat_counts[$st_key])) {
            $stat_counts[$st_key] += $jml_st;
        }
    }
}

// Filter Parameter
$filter_angkatan = trim($_GET['angkatan'] ?? '');
$filter_halaqah  = (int) ($_GET['halaqah_id'] ?? 0);
$filter_status   = trim($_GET['status'] ?? '');

$where_clauses = ["1=1"];
if (in_array($filter_angkatan, $daftar_angkatan, true)) {
    $where_clauses[] = "s.tahun_angkatan = '" . mysqli_real_escape_string($conn, $filter_angkatan) . "'";
}
if ($filter_halaqah > 0) {
    $where_clauses[] = "s.halaqah_id = " . $filter_halaqah;
}
if (in_array($filter_status, $daftar_status_santri, true)) {
    $where_clauses[] = "s.status_santri = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
}
$where_sql = implode(' AND ', $where_clauses);

$sql_santri = "SELECT s.*, h.nama_halaqah, p.nama_pengajar,
                      pg_al.id AS pengurus_id, pg_al.spesialisasi AS pengurus_peran, pg_al.status AS pengurus_status
               FROM santri s
               LEFT JOIN halaqah h ON s.halaqah_id = h.id
               LEFT JOIN pengajar p ON s.pengajar_id = p.id
               LEFT JOIN pengajar pg_al ON pg_al.santri_id = s.id
               WHERE $where_sql
               ORDER BY s.id ASC";
$res_santri = mysqli_query($conn, $sql_santri);

$default_avatar_l = base_url('assets/img/default-santri-l.svg');
$default_avatar_p = base_url('assets/img/default-santri-p.svg');
$next_auto_id     = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM santri", 1);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR & TOMBOL AKSI GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-user-graduate me-2" style="color:#236a6e;"></i><?= $is_admin ? 'Master Data Santri' : 'Data Santri' ?>
        </h3>
        <div class="text-muted">
            <?= $is_admin
                ? 'Kelola biodata lengkap, pas foto, dan status keaktifan santri '
                : 'Direktori biodata, halaqah, dan status keaktifan santri (Mode Lihat — perubahan data induk oleh Admin) ' ?>
            <strong><?= e($nama_lembaga_default) ?></strong>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <?php if ($is_admin): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewSantri">
            <i class="fa-solid fa-circle-plus me-2"></i>New Data Santri
        </button>
        <?php else: ?>
        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill fw-semibold">
            <i class="fa-solid fa-eye me-1 text-success"></i>Mode Lihat Saja
        </span>
        <?php endif; ?>
        <a href="santri.php" class="btn btn-outline-siata-teal" title="Muat Ulang Data">
            <i class="fa-solid fa-arrows-rotate me-2"></i>Refresh
        </a>
    </div>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
    <i class="fa-solid fa-circle-info me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- FILTER CEPAT STATUS (AKTIF, TIDAK AKTIF, LULUS, CUTI, BERHENTI, MUTASI) + ANGKATAN & HALAQAH -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="santri.php" class="status-pill-link <?= $filter_status === '' ? 'active' : '' ?>">
                Semua <span class="badge bg-secondary rounded-pill"><?= $total_all_santri ?></span>
            </a>
            <?php
            $pill_badge_map = [
                'Aktif'       => 'bg-success',
                'Tidak Aktif' => 'bg-secondary',
                'Lulus'       => 'bg-primary',
                'Cuti'        => 'bg-warning text-dark',
                'Berhenti'    => 'bg-danger',
                'Mutasi'      => 'bg-info text-dark',
            ];
            foreach ($daftar_status_santri as $st):
                $q_params = array_filter([
                    'status'     => $st,
                    'angkatan'   => $filter_angkatan,
                    'halaqah_id' => $filter_halaqah ?: null,
                ]);
            ?>
            <a href="santri.php?<?= http_build_query($q_params) ?>"
               class="status-pill-link <?= $filter_status === $st ? 'active' : '' ?>">
                <?= e($st) ?>
                <span class="badge <?= $pill_badge_map[$st] ?? 'bg-secondary' ?> rounded-pill"><?= (int) ($stat_counts[$st] ?? 0) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" action="santri.php" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label mb-1">Tahun Angkatan</label>
            <select name="angkatan" class="form-select">
                <option value="">-- Semua Angkatan --</option>
                <?php foreach ($daftar_angkatan as $idx => $angk): ?>
                    <option value="<?= e($angk) ?>" <?= ($filter_angkatan === $angk) ? 'selected' : '' ?>>
                        Angkatan <?= $idx + 1 ?> (<?= e($angk) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label mb-1">Kelompok Halaqah / Musyrif</label>
            <select name="halaqah_id" class="form-select">
                <option value="0">-- Semua Kelompok Halaqah --</option>
                <?php foreach ($list_halaqah as $hlq): ?>
                    <option value="<?= (int) $hlq['id'] ?>" <?= ($filter_halaqah === (int) $hlq['id']) ? 'selected' : '' ?>>
                        <?= e($hlq['nama_halaqah']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label mb-1">Status Keaktifan</label>
            <select name="status" class="form-select">
                <option value="">-- Semua Status --</option>
                <?php foreach ($daftar_status_santri as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="santri.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL UTAMA DATA SANTRI GAYA SIATA (DENGAN PAS FOTO & MULTI-STATUS) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 58px;" class="text-center">No</th>
                    <th>Nama Santri</th>
                    <th>Lembaga &amp; Halaqah</th>
                    <th>Tanggal Daftar</th>
                    <th>Status</th>
                    <th class="text-center">Foto</th>
                    <th class="text-center" style="width: 190px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_santri)): ?>
                <?php
                    $st_val = $row['status_santri'] ?: 'Aktif';
                    $badge_status = match ($st_val) {
                        'Aktif'       => 'bg-success',
                        'Tidak Aktif' => 'bg-secondary',
                        'Lulus'       => 'bg-primary',
                        'Cuti'        => 'bg-warning text-dark',
                        'Berhenti'    => 'bg-danger',
                        'Mutasi'      => 'bg-info text-dark',
                        default       => 'bg-dark',
                    };
                    $foto_url = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $tgl_daftar_fmt = !empty($row['tanggal_masuk']) ? date('d-m-Y', strtotime($row['tanggal_masuk'])) : '-';
                    $row['foto_url_resolved'] = $foto_url;
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td>
                        <div class="fw-bold text-uppercase d-flex align-items-center flex-wrap gap-1" style="color:#1e293b; letter-spacing:0.2px;">
                            <span><?= e($row['nama_santri']) ?></span>
                            <?php if (!empty($row['pengurus_id'])): ?>
                                <span class="badge rounded-pill text-bg-warning text-dark" style="font-size:0.68rem;letter-spacing:0;" title="<?= e($row['pengurus_peran']) ?>">
                                    <i class="fa-solid fa-user-tie me-1"></i>Pengurus / Musyrif
                                </span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted">
                            <?= $row['jenis_kelamin'] === 'P' ? 'Putri (P)' : 'Putra (L)' ?>
                            &bull; <?= e($row['jenjang']) ?> (<?= e($row['tahun_angkatan']) ?>)
                            &bull; Hafalan: <strong><?= (float) $row['total_hafalan_juz'] ?> Juz</strong>
                        </small>
                        <?php if (!empty($row['pengurus_id'])): ?>
                            <div class="small fw-semibold mt-1" style="color:#14534c;font-size:0.75rem;">
                                <i class="fa-solid fa-link me-1"></i>Sinkron Pengurus: <?= e($row['pengurus_peran']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="fw-semibold text-uppercase small" style="color:#0f172a;"><?= e($nama_lembaga_default) ?></div>
                        <small class="text-success fw-medium"><?= e($row['kelompok_musyrif'] ?: ($row['nama_halaqah'] ?? '-')) ?></small>
                    </td>
                    <td class="fw-medium text-nowrap"><?= e($tgl_daftar_fmt) ?></td>
                    <td>
                        <span class="badge <?= $badge_status ?> px-2 py-1"><?= e($st_val) ?></span>
                        <?php if (!empty($row['jalur_pendaftaran']) && $row['jalur_pendaftaran'] !== 'Reguler'): ?>
                            <small class="d-block text-muted mt-1" style="font-size:0.72rem;"><?= e($row['jalur_pendaftaran']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <img src="<?= e($foto_url) ?>"
                             alt="Foto <?= e($row['nama_santri']) ?>"
                             class="santri-photo-thumb btn-zoom-foto"
                             data-id="<?= (int) $row['id'] ?>"
                             data-foto="<?= e($foto_url) ?>"
                             data-nama="<?= e($row['nama_santri']) ?>"
                             data-status="<?= e($st_val) ?>"
                             title="<?= $is_admin ? 'Klik untuk memperbesar atau mengganti pas foto' : 'Klik untuk memperbesar pas foto' ?>">
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-detail btn-detail-santri"
                                    data-santri='<?= e(json_encode($row)) ?>'
                                    title="Lihat Biodata Lengkap">
                                <i class="fa-regular fa-file-lines"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-print btn-print-santri"
                                    data-santri='<?= e(json_encode($row)) ?>'
                                    title="Cetak Kartu / Biodata Santri">
                                <i class="fa-solid fa-print"></i>
                            </button>
                            <?php if ($is_admin): ?>
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-santri"
                                    data-santri='<?= e(json_encode($row)) ?>'
                                    title="Edit Data Santri">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-santri"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusSantri"
                                    title="Hapus Data Santri">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================================================
     MODAL 5-STEP WIZARD: NEW DATA SANTRI & EDIT DATA SANTRI (PERSIS SIATA)
     ========================================================================== -->
<div class="modal fade" id="modalWizardSantri" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="santri.php" enctype="multipart/form-data" id="formWizardSantri">
                <input type="hidden" name="aksi" id="wiz_aksi" value="tambah">
                <input type="hidden" name="id" id="wiz_id" value="0">
                <input type="hidden" name="kelas_program" id="wiz_kelas_program" value="Program Tahfidz Qurthuba">
                <input type="hidden" name="id_user_orang_tua" id="wiz_id_user_orang_tua" value="3">
                <input type="hidden" name="nama_orang_tua_fallback" id="wiz_nama_ortu_fb" value="">
                <input type="hidden" name="no_hp_orang_tua_fallback" id="wiz_hp_ortu_fb" value="">

                <!-- Modal Header Teal SIATA -->
                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="wizModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>New Data Santri
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body px-4 pt-3 pb-4">
                    <!-- 5-STEP STEPPER -->
                    <div class="siata-stepper" id="siataStepper">
                        <div class="siata-step-progress" id="siataStepProgress"></div>
                        <div class="siata-step-item active" data-step="1">
                            <div class="siata-step-circle">1</div>
                            <div class="siata-step-label">Data Diri</div>
                        </div>
                        <div class="siata-step-item" data-step="2">
                            <div class="siata-step-circle">2</div>
                            <div class="siata-step-label">Alamat</div>
                        </div>
                        <div class="siata-step-item" data-step="3">
                            <div class="siata-step-circle">3</div>
                            <div class="siata-step-label">Pendidikan</div>
                        </div>
                        <div class="siata-step-item" data-step="4">
                            <div class="siata-step-circle">4</div>
                            <div class="siata-step-label">Orang Tua</div>
                        </div>
                        <div class="siata-step-item" data-step="5">
                            <div class="siata-step-circle">5</div>
                            <div class="siata-step-label">Finish</div>
                        </div>
                    </div>

                    <!-- ==================== STEP 1: DATA DIRI ==================== -->
                    <div class="wiz-step-pane" data-pane="1">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-header">Data Diri</div>
                            <div class="siata-wizard-box-body">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Nama Lembaga</label>
                                    <div class="col-sm-9">
                                        <select class="form-select" disabled>
                                            <option selected><?= e(strtoupper($nama_lembaga_default)) ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">No. Urut Santri</label>
                                    <div class="col-sm-9">
                                        <input type="text" id="wiz_no_urut" class="form-control bg-light fw-semibold" value="Otomatis (#<?= $next_auto_id ?>)" readonly>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Nama Lengkap <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" name="nama_santri" id="wiz_nama_santri" class="form-control" placeholder="Masukkan nama lengkap santri" required>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Nama Panggilan</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="nama_panggilan" id="wiz_nama_panggilan" class="form-control" placeholder="Nama panggilan sehari-hari">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">NIK <span class="text-muted fw-normal">(Opsional)</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" name="nik" id="wiz_nik" class="form-control" placeholder="Nomor Induk Kependudukan (16 digit)">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Jenis Kelamin</label>
                                    <div class="col-sm-9">
                                        <select name="jenis_kelamin" id="wiz_jenis_kelamin" class="form-select">
                                            <option value="L">Laki-laki (Putra)</option>
                                            <option value="P">Perempuan (Putri)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Kota Kelahiran</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="tempat_lahir" id="wiz_tempat_lahir" class="form-control" value="Bandung" placeholder="Contoh: Bandung">
                                    </div>
                                </div>
                                <div class="row mb-1 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Tanggal Lahir</label>
                                    <div class="col-sm-9">
                                        <input type="date" name="tanggal_lahir" id="wiz_tanggal_lahir" class="form-control" value="2011-05-10">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== STEP 2: ALAMAT ==================== -->
                    <div class="wiz-step-pane d-none" data-pane="2">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-header">Alamat</div>
                            <div class="siata-wizard-box-body">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Anak Ke</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="anak_ke" id="wiz_anak_ke" class="form-control" value="1" min="1">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Dari</label>
                                    <div class="col-sm-4">
                                        <input type="number" name="jml_saudara" id="wiz_jml_saudara" class="form-control" value="2" min="1">
                                    </div>
                                    <div class="col-sm-5 small fw-semibold text-secondary">Bersaudara</div>
                                </div>
                                <div class="row mb-4 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Status Anak</label>
                                    <div class="col-sm-9">
                                        <input type="hidden" name="status_anak" id="wiz_status_anak" value="KANDUNG">
                                        <div class="siata-toggle-group" id="toggleStatusAnak">
                                            <button type="button" class="siata-toggle-btn active" data-val="KANDUNG">KANDUNG</button>
                                            <button type="button" class="siata-toggle-btn" data-val="ANGKAT">ANGKAT</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Alamat Rumah</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="alamat" id="wiz_alamat" class="form-control" placeholder="Nama jalan / perumahan / RT RW">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Kota / Kabupaten</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="kota_alamat" id="wiz_kota_alamat" class="form-control" value="Kab. Bandung">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Kecamatan</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="kecamatan" id="wiz_kecamatan" class="form-control" value="Rancaekek">
                                    </div>
                                </div>
                                <div class="row mb-1 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Kelurahan / Desa</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="kelurahan" id="wiz_kelurahan" class="form-control" value="Jelegong">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== STEP 3: PENDIDIKAN & HAFALAN ==================== -->
                    <div class="wiz-step-pane d-none" data-pane="3">
                        <div class="row g-3">
                            <!-- Kiri: Sekolah Asal -->
                            <div class="col-lg-6">
                                <div class="siata-wizard-box">
                                    <div class="siata-wizard-box-header">Sekolah Asal</div>
                                    <div class="siata-wizard-box-body">
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Jenjang</label>
                                            <div class="col-sm-8">
                                                <select name="jenjang" id="wiz_jenjang" class="form-select">
                                                    <option value="SMP">SMP / MTs Sederajat</option>
                                                    <option value="SMA">SMA / MA / SMK Sederajat</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Nama Sekolah</label>
                                            <div class="col-sm-8">
                                                <input type="text" name="asal_sekolah" id="wiz_asal_sekolah" class="form-control" placeholder="Contoh: SMPN 1 Rancaekek">
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Alamat Sekolah</label>
                                            <div class="col-sm-8">
                                                <input type="text" name="alamat_sekolah" id="wiz_alamat_sekolah" class="form-control" placeholder="Alamat sekolah asal">
                                            </div>
                                        </div>
                                        <div class="row mb-1 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">NISN <span class="text-muted fw-normal">(Opsional)</span></label>
                                            <div class="col-sm-8">
                                                <input type="text" name="nisn" id="wiz_nisn" class="form-control" placeholder="Kosongkan jika belum ada">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kanan: Hafalan & Halaqah -->
                            <div class="col-lg-6">
                                <div class="siata-wizard-box">
                                    <div class="siata-wizard-box-header">Hafalan &amp; Halaqah</div>
                                    <div class="siata-wizard-box-body">
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Kelompok Halaqah</label>
                                            <div class="col-sm-8">
                                                <select name="halaqah_id" id="wiz_halaqah_id" class="form-select">
                                                    <?php foreach ($list_halaqah as $hlq): ?>
                                                        <option value="<?= (int) $hlq['id'] ?>"><?= e($hlq['nama_halaqah']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Hafal (Juz)</label>
                                            <div class="col-sm-4">
                                                <input type="number" step="0.5" name="total_hafalan_juz" id="wiz_total_hafalan_juz" class="form-control" value="1" min="0" max="30">
                                            </div>
                                            <label class="col-sm-2 col-form-label small fw-semibold text-dark">Target</label>
                                            <div class="col-sm-2">
                                                <input type="number" name="target_juz" id="wiz_target_juz" class="form-control" value="5" min="1" max="30">
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Lancar (Juz)</label>
                                            <div class="col-sm-8">
                                                <input type="number" step="0.5" name="hafalan_lancar" id="wiz_hafalan_lancar" class="form-control" value="0" min="0" max="30">
                                            </div>
                                        </div>
                                        <div class="row mb-1 align-items-center">
                                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Tahap Bacaan / Tahsin</label>
                                            <div class="col-sm-8">
                                                <select name="jilid_tahsin" id="wiz_jilid_tahsin" class="form-select">
                                                    <option value="Iqra 1">Iqra 1</option>
                                                    <option value="Iqra 2">Iqra 2</option>
                                                    <option value="Iqra 3">Iqra 3</option>
                                                    <option value="Iqra 4">Iqra 4</option>
                                                    <option value="Iqra 5">Iqra 5</option>
                                                    <option value="Iqra 6">Iqra 6</option>
                                                    <option value="Pelancaran Baca Al-Qur'an">Pelancaran Baca Al-Qur'an</option>
                                                    <option value="Talaqqi Al-Qur'an" selected>Talaqqi Al-Qur'an</option>
                                                    <option value="Al-Qur'an / Tajwid">Al-Qur'an / Tajwid</option>
                                                    <option value="Al-Qur'an / Gharib">Al-Qur'an / Gharib</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== STEP 4: ORANG TUA ==================== -->
                    <div class="wiz-step-pane d-none" data-pane="4">
                        <div class="row g-3">
                            <!-- Kolom 1: Data Ayah -->
                            <div class="col-lg-4">
                                <div class="siata-wizard-box">
                                    <div class="siata-wizard-box-header">Data Ayah</div>
                                    <div class="siata-wizard-box-body">
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Nama Ayah</label>
                                            <input type="text" name="nama_ayah" id="wiz_nama_ayah" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Tempat, Tgl. Lahir</label>
                                            <input type="text" name="tempat_lhr_ayah" id="wiz_tempat_lhr_ayah" class="form-control form-control-sm mb-1" placeholder="Kota lahir">
                                            <input type="date" name="tgl_lhr_ayah" id="wiz_tgl_lhr_ayah" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">NIK Ayah</label>
                                            <input type="text" name="nik_ayah" id="wiz_nik_ayah" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Telepon / WA Ayah</label>
                                            <input type="text" name="telp_ayah" id="wiz_telp_ayah" class="form-control form-control-sm" placeholder="0812xxxx">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Pekerjaan Ayah</label>
                                            <input type="text" name="pekerjaan_ayah" id="wiz_pekerjaan_ayah" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Penghasilan</label>
                                            <select name="penghasilan_ayah" id="wiz_penghasilan_ayah" class="form-select form-select-sm">
                                                <?php foreach ($daftar_penghasilan as $ph): ?>
                                                    <option value="<?= e($ph) ?>"><?= e($ph) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label small fw-semibold mb-1">Pendidikan Ayah</label>
                                            <input type="text" name="pendidikan_ayah" id="wiz_pendidikan_ayah" class="form-control form-control-sm" placeholder="SMA / S1 / S2">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom 2: Data Ibu -->
                            <div class="col-lg-4">
                                <div class="siata-wizard-box">
                                    <div class="siata-wizard-box-header">Data Ibu</div>
                                    <div class="siata-wizard-box-body">
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Nama Ibu</label>
                                            <input type="text" name="nama_ibu" id="wiz_nama_ibu" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Tempat, Tgl. Lahir</label>
                                            <input type="text" name="tempat_lhr_ibu" id="wiz_tempat_lhr_ibu" class="form-control form-control-sm mb-1" placeholder="Kota lahir">
                                            <input type="date" name="tgl_lhr_ibu" id="wiz_tgl_lhr_ibu" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">NIK Ibu</label>
                                            <input type="text" name="nik_ibu" id="wiz_nik_ibu" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Telepon / WA Ibu</label>
                                            <input type="text" name="telp_ibu" id="wiz_telp_ibu" class="form-control form-control-sm" placeholder="0812xxxx">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Pekerjaan Ibu</label>
                                            <input type="text" name="pekerjaan_ibu" id="wiz_pekerjaan_ibu" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Penghasilan</label>
                                            <select name="penghasilan_ibu" id="wiz_penghasilan_ibu" class="form-select form-select-sm">
                                                <?php foreach ($daftar_penghasilan as $ph): ?>
                                                    <option value="<?= e($ph) ?>"><?= e($ph) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label small fw-semibold mb-1">Pendidikan Ibu</label>
                                            <input type="text" name="pendidikan_ibu" id="wiz_pendidikan_ibu" class="form-control form-control-sm" placeholder="SMA / S1 / S2">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom 3: Data Wali (AYAH / IBU / LAINNYA) -->
                            <div class="col-lg-4">
                                <div class="siata-wizard-box">
                                    <div class="siata-wizard-box-header d-flex justify-content-between align-items-center">
                                        <span>Data Wali</span>
                                    </div>
                                    <div class="siata-wizard-box-body">
                                        <div class="mb-3">
                                            <input type="hidden" name="wali_dari" id="wiz_wali_dari" value="AYAH">
                                            <div class="siata-toggle-group w-100" id="toggleWaliDari">
                                                <button type="button" class="siata-toggle-btn flex-fill active" data-val="AYAH">AYAH</button>
                                                <button type="button" class="siata-toggle-btn flex-fill" data-val="IBU">IBU</button>
                                                <button type="button" class="siata-toggle-btn flex-fill" data-val="LAINNYA">LAINNYA</button>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Nama Wali / Kontak Utama</label>
                                            <input type="text" name="nama_wali" id="wiz_nama_wali" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Tempat, Tgl. Lahir</label>
                                            <input type="text" name="tempat_lhr_wali" id="wiz_tempat_lhr_wali" class="form-control form-control-sm mb-1" placeholder="Kota lahir">
                                            <input type="date" name="tgl_lhr_wali" id="wiz_tgl_lhr_wali" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">NIK Wali</label>
                                            <input type="text" name="nik_wali" id="wiz_nik_wali" class="form-control form-control-sm">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Telepon / WA Wali</label>
                                            <input type="text" name="telp_wali" id="wiz_telp_wali" class="form-control form-control-sm" placeholder="0812xxxx">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold mb-1">Pekerjaan Wali</label>
                                            <input type="text" name="pekerjaan_wali" id="wiz_pekerjaan_wali" class="form-control form-control-sm">
                                        </div>
                                        <div>
                                            <label class="form-label small fw-semibold mb-1">Pendidikan Wali</label>
                                            <input type="text" name="pendidikan_wali" id="wiz_pendidikan_wali" class="form-control form-control-sm">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== STEP 5: FINISH (STATUS & UPLOAD FOTO) ==================== -->
                    <div class="wiz-step-pane d-none" data-pane="5">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-body py-4">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Tanggal Daftar</label>
                                    <div class="col-sm-9">
                                        <input type="date" name="tanggal_masuk" id="wiz_tanggal_masuk" class="form-control" value="<?= date('Y-m-d') ?>">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Tahun Angkatan</label>
                                    <div class="col-sm-9">
                                        <select name="tahun_angkatan" id="wiz_tahun_angkatan" class="form-select">
                                            <?php foreach ($daftar_angkatan as $idx => $angk): ?>
                                                <option value="<?= e($angk) ?>" <?= $angk === '2025/2026' ? 'selected' : '' ?>>
                                                    Angkatan <?= $idx + 1 ?> (<?= e($angk) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Status Santri</label>
                                    <div class="col-sm-9">
                                        <select name="status_santri" id="wiz_status_santri" class="form-select fw-semibold">
                                            <?php foreach ($daftar_status_santri as $st): ?>
                                                <option value="<?= e($st) ?>"><?= e($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Jalur Pendaftaran</label>
                                    <div class="col-sm-9">
                                        <select name="jalur_pendaftaran" id="wiz_jalur_pendaftaran" class="form-select">
                                            <?php foreach ($daftar_jalur as $jlr): ?>
                                                <option value="<?= e($jlr) ?>"><?= e($jlr) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-4 align-items-center">
                                    <label class="col-sm-3 col-form-label small fw-semibold text-dark">Kelengkapan Berkas</label>
                                    <div class="col-sm-9">
                                        <select name="status_berkas" id="wiz_status_berkas" class="form-select">
                                            <?php foreach ($daftar_status_berkas as $sb): ?>
                                                <option value="<?= e($sb) ?>"><?= e($sb) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- PAS FOTO PREVIEW & FILE UPLOAD (PERSIS GAMBAR 3 SIATA) -->
                                <div class="text-center pt-2">
                                    <div class="santri-photo-preview-box">
                                        <img src="<?= e($default_avatar_l) ?>" id="wizFotoPreview" alt="Preview Pas Foto Santri">
                                    </div>
                                    <div class="d-inline-block" style="max-width: 340px;">
                                        <input type="file" name="foto_santri" id="wizFotoInput" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                                        <small class="text-muted d-block mt-1">Format pas foto: JPG, PNG, atau WEBP (Maks. 4 MB)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer Navigasi Previous / Next / Finish -->
                <div class="modal-footer bg-white border-top px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-siata-teal d-none" id="btnWizPrev">Previous</button>
                    <button type="button" class="btn btn-siata-teal" id="btnWizNext">Next</button>
                    <button type="submit" class="btn btn-siata-teal d-none" id="btnWizFinish">
                        <i class="fa-solid fa-check me-1"></i> Finish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL DETAIL BIODATA LENGKAP SANTRI
     ========================================================================== -->
<div class="modal fade" id="modalDetailSantri" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header modal-header-siata-teal">
                <h5 class="modal-title"><i class="fa-solid fa-id-card me-2"></i>Biodata Lengkap Santri</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailSantriBody"></div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL ZOOM & GANTI CEPAT PAS FOTO SANTRI (ADMIN / PENGAJAR)
     ========================================================================== -->
<div class="modal fade" id="modalZoomFoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow text-center">
            <div class="modal-header modal-header-siata-teal py-2">
                <h6 class="modal-title" id="zoomFotoNama">Foto Santri</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <img src="" id="zoomFotoImg" alt="Foto Santri" class="img-fluid rounded shadow-sm mb-2" style="max-height: 260px; object-fit: cover;">
                <div class="mb-3"><span class="badge bg-success" id="zoomFotoStatus"></span></div>
                <?php if ($is_admin): ?>
                <form method="POST" action="santri.php" enctype="multipart/form-data" class="border-top pt-3 text-start">
                    <input type="hidden" name="aksi" value="ganti_foto">
                    <input type="hidden" name="id" id="zoomFotoId" value="0">
                    <label class="form-label small fw-semibold mb-1">Ganti Pas Foto Santri:</label>
                    <input type="file" name="foto_baru" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp" required>
                    <button type="submit" class="btn btn-siata-teal btn-sm w-100">
                        <i class="fa-solid fa-camera me-1"></i> Simpan Foto Baru
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL KONFIRMASI HAPUS SANTRI
     ========================================================================== -->
<div class="modal fade" id="modalHapusSantri" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="santri.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hapus_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Konfirmasi Hapus</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Yakin ingin menghapus data santri:</p>
                    <h6 class="fw-bold text-danger" id="hapus_nama"></h6>
                    <small class="text-muted">Seluruh riwayat terkait juga akan terhapus.</small>
                </div>
                <div class="modal-footer bg-light justify-content-center">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultAvatarL = <?= json_encode($default_avatar_l) ?>;
    const defaultAvatarP = <?= json_encode($default_avatar_p) ?>;
    const nextAutoId     = <?= (int) $next_auto_id ?>;
    const namaLembaga    = <?= json_encode($nama_lembaga_default) ?>;

    const modalWizardEl  = document.getElementById('modalWizardSantri');
    const modalWizard    = new bootstrap.Modal(modalWizardEl);
    const formWizard     = document.getElementById('formWizardSantri');

    let currentStep = 1;
    let hasCustomPhoto = false;

    function goToStep(step) {
        if (step < 1 || step > 5) return;
        // Validasi Nama Lengkap wajib terisi saat lanjut dari Step 1
        if (step > 1) {
            const namaInput = document.getElementById('wiz_nama_santri');
            if (!namaInput.value.trim()) {
                goToStep(1);
                namaInput.focus();
                namaInput.reportValidity();
                return;
            }
        }
        currentStep = step;

        // Tampilkan pane yang sesuai
        document.querySelectorAll('.wiz-step-pane').forEach(function (pane) {
            pane.classList.toggle('d-none', parseInt(pane.dataset.pane, 10) !== currentStep);
        });

        // Update stepper circles & progress bar
        document.querySelectorAll('#siataStepper .siata-step-item').forEach(function (item) {
            const s = parseInt(item.dataset.step, 10);
            item.classList.remove('active', 'completed');
            if (s < currentStep) {
                item.classList.add('completed');
            } else if (s === currentStep) {
                item.classList.add('active');
            }
        });

        const pct = ((currentStep - 1) / 4) * 82;
        document.getElementById('siataStepProgress').style.width = pct + '%';

        // Tampilkan / sembunyikan tombol Previous, Next, Finish
        document.getElementById('btnWizPrev').classList.toggle('d-none', currentStep === 1);
        document.getElementById('btnWizNext').classList.toggle('d-none', currentStep === 5);
        document.getElementById('btnWizFinish').classList.toggle('d-none', currentStep !== 5);
    }

    document.getElementById('btnWizNext').addEventListener('click', function () {
        goToStep(currentStep + 1);
    });
    document.getElementById('btnWizPrev').addEventListener('click', function () {
        goToStep(currentStep - 1);
    });
    document.querySelectorAll('#siataStepper .siata-step-item').forEach(function (item) {
        item.addEventListener('click', function () {
            goToStep(parseInt(this.dataset.step, 10));
        });
    });

    // Toggle Status Anak (KANDUNG / ANGKAT)
    function setStatusAnak(val) {
        document.getElementById('wiz_status_anak').value = val;
        document.querySelectorAll('#toggleStatusAnak .siata-toggle-btn').forEach(function (b) {
            b.classList.toggle('active', b.dataset.val === val);
        });
    }
    document.querySelectorAll('#toggleStatusAnak .siata-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setStatusAnak(this.dataset.val);
        });
    });

    // Toggle Data Wali (AYAH / IBU / LAINNYA) & sinkronisasi otomatis
    function syncWaliFromSource(mode) {
        document.getElementById('wiz_wali_dari').value = mode;
        document.querySelectorAll('#toggleWaliDari .siata-toggle-btn').forEach(function (b) {
            b.classList.toggle('active', b.dataset.val === mode);
        });
        if (mode === 'AYAH') {
            document.getElementById('wiz_nama_wali').value       = document.getElementById('wiz_nama_ayah').value;
            document.getElementById('wiz_tempat_lhr_wali').value = document.getElementById('wiz_tempat_lhr_ayah').value;
            document.getElementById('wiz_tgl_lhr_wali').value    = document.getElementById('wiz_tgl_lhr_ayah').value;
            document.getElementById('wiz_nik_wali').value        = document.getElementById('wiz_nik_ayah').value;
            document.getElementById('wiz_telp_wali').value       = document.getElementById('wiz_telp_ayah').value;
            document.getElementById('wiz_pekerjaan_wali').value  = document.getElementById('wiz_pekerjaan_ayah').value;
            document.getElementById('wiz_pendidikan_wali').value = document.getElementById('wiz_pendidikan_ayah').value;
        } else if (mode === 'IBU') {
            document.getElementById('wiz_nama_wali').value       = document.getElementById('wiz_nama_ibu').value;
            document.getElementById('wiz_tempat_lhr_wali').value = document.getElementById('wiz_tempat_lhr_ibu').value;
            document.getElementById('wiz_tgl_lhr_wali').value    = document.getElementById('wiz_tgl_lhr_ibu').value;
            document.getElementById('wiz_nik_wali').value        = document.getElementById('wiz_nik_ibu').value;
            document.getElementById('wiz_telp_wali').value       = document.getElementById('wiz_telp_ibu').value;
            document.getElementById('wiz_pekerjaan_wali').value  = document.getElementById('wiz_pekerjaan_ibu').value;
            document.getElementById('wiz_pendidikan_wali').value = document.getElementById('wiz_pendidikan_ibu').value;
        }
    }
    document.querySelectorAll('#toggleWaliDari .siata-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            syncWaliFromSource(this.dataset.val);
        });
    });

    ['wiz_nama_ayah', 'wiz_telp_ayah', 'wiz_pekerjaan_ayah'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', function () {
            if (document.getElementById('wiz_wali_dari').value === 'AYAH') {
                syncWaliFromSource('AYAH');
            }
        });
    });
    ['wiz_nama_ibu', 'wiz_telp_ibu', 'wiz_pekerjaan_ibu'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', function () {
            if (document.getElementById('wiz_wali_dari').value === 'IBU') {
                syncWaliFromSource('IBU');
            }
        });
    });

    // Live Preview Pas Foto saat pilih file atau ganti Jenis Kelamin
    const fotoInput   = document.getElementById('wizFotoInput');
    const fotoPreview = document.getElementById('wizFotoPreview');
    const jkSelect    = document.getElementById('wiz_jenis_kelamin');

    jkSelect.addEventListener('change', function () {
        if (!hasCustomPhoto && (!fotoInput.files || !fotoInput.files.length)) {
            fotoPreview.src = (this.value === 'P') ? defaultAvatarP : defaultAvatarL;
        }
    });

    fotoInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function (ev) {
                fotoPreview.src = ev.target.result;
                hasCustomPhoto = true;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Buka Modal Tambah (+ New Data Santri — Khusus Admin)
    const btnOpenNewSantri = document.getElementById('btnOpenNewSantri');
    if (btnOpenNewSantri) {
        btnOpenNewSantri.addEventListener('click', function () {
            formWizard.reset();
            hasCustomPhoto = false;
            document.getElementById('wiz_aksi').value = 'tambah';
            document.getElementById('wiz_id').value   = '0';
            document.getElementById('wiz_no_urut').value = 'Otomatis (#' + nextAutoId + ')';
            document.getElementById('wizModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>New Data Santri';
            document.getElementById('wiz_nama_ortu_fb').value = '';
            document.getElementById('wiz_hp_ortu_fb').value   = '';
            setStatusAnak('KANDUNG');
            syncWaliFromSource('AYAH');
            fotoPreview.src = defaultAvatarL;
            goToStep(1);
            modalWizard.show();
        });
    }

    // Buka Modal Edit Data Santri (5-Step terisi lengkap)
    document.querySelectorAll('.btn-edit-santri').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-santri'));
            formWizard.reset();
            hasCustomPhoto = Boolean(d.foto);

            document.getElementById('wiz_aksi').value = 'edit';
            document.getElementById('wiz_id').value   = d.id;
            document.getElementById('wiz_no_urut').value = '#' + d.id;
            document.getElementById('wizModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Edit Data Santri';

            // Step 1
            document.getElementById('wiz_nama_santri').value    = d.nama_santri || '';
            document.getElementById('wiz_nama_panggilan').value = d.nama_panggilan || '';
            document.getElementById('wiz_nik').value            = d.nik || '';
            document.getElementById('wiz_jenis_kelamin').value  = d.jenis_kelamin || 'L';
            document.getElementById('wiz_tempat_lahir').value   = d.tempat_lahir || 'Bandung';
            document.getElementById('wiz_tanggal_lahir').value  = d.tanggal_lahir || '2011-01-01';

            // Step 2
            document.getElementById('wiz_anak_ke').value     = d.anak_ke || 1;
            document.getElementById('wiz_jml_saudara').value = d.jml_saudara || 2;
            setStatusAnak(d.status_anak === 'ANGKAT' ? 'ANGKAT' : 'KANDUNG');
            document.getElementById('wiz_alamat').value      = d.alamat || '';
            document.getElementById('wiz_kota_alamat').value = d.kota_alamat || 'Kab. Bandung';
            document.getElementById('wiz_kecamatan').value   = d.kecamatan || 'Rancaekek';
            document.getElementById('wiz_kelurahan').value   = d.kelurahan || 'Jelegong';

            // Step 3
            document.getElementById('wiz_jenjang').value           = d.jenjang || 'SMP';
            document.getElementById('wiz_asal_sekolah').value      = d.asal_sekolah || '';
            document.getElementById('wiz_alamat_sekolah').value    = d.alamat_sekolah || '';
            document.getElementById('wiz_nisn').value              = (d.nisn && d.nisn !== '-') ? d.nisn : '';
            document.getElementById('wiz_halaqah_id').value        = d.halaqah_id || 1;
            document.getElementById('wiz_total_hafalan_juz').value = d.total_hafalan_juz || 0;
            document.getElementById('wiz_target_juz').value        = d.target_juz || 5;
            document.getElementById('wiz_hafalan_lancar').value    = d.hafalan_lancar || 0;
            document.getElementById('wiz_jilid_tahsin').value      = d.jilid_tahsin || "Al-Qur'an / Tajwid";
            document.getElementById('wiz_kelas_program').value     = d.kelas_program || 'Program Tahfidz Qurthuba';
            document.getElementById('wiz_id_user_orang_tua').value = d.id_user_orang_tua || 3;

            // Step 4: Parse JSON Ortu atau isi dari nama_orang_tua lama
            let ortu = {};
            if (d.data_ortu_json) {
                try { ortu = JSON.parse(d.data_ortu_json) || {}; } catch (e) { ortu = {}; }
            }
            document.getElementById('wiz_nama_ortu_fb').value = d.nama_orang_tua || '';
            document.getElementById('wiz_hp_ortu_fb').value   = d.no_hp_orang_tua || '';

            document.getElementById('wiz_nama_ayah').value        = ortu.nama_ayah || d.nama_orang_tua || '';
            document.getElementById('wiz_tempat_lhr_ayah').value  = ortu.tempat_lhr_ayah || '';
            document.getElementById('wiz_tgl_lhr_ayah').value     = ortu.tgl_lhr_ayah || '';
            document.getElementById('wiz_nik_ayah').value         = ortu.nik_ayah || '';
            document.getElementById('wiz_telp_ayah').value        = ortu.telp_ayah || d.no_hp_orang_tua || '';
            document.getElementById('wiz_pekerjaan_ayah').value   = ortu.pekerjaan_ayah || '';
            document.getElementById('wiz_penghasilan_ayah').value = ortu.penghasilan_ayah || '- Pilih Penghasilan -';
            document.getElementById('wiz_pendidikan_ayah').value  = ortu.pendidikan_ayah || '';

            document.getElementById('wiz_nama_ibu').value        = ortu.nama_ibu || '';
            document.getElementById('wiz_tempat_lhr_ibu').value  = ortu.tempat_lhr_ibu || '';
            document.getElementById('wiz_tgl_lhr_ibu').value     = ortu.tgl_lhr_ibu || '';
            document.getElementById('wiz_nik_ibu').value         = ortu.nik_ibu || '';
            document.getElementById('wiz_telp_ibu').value        = ortu.telp_ibu || '';
            document.getElementById('wiz_pekerjaan_ibu').value   = ortu.pekerjaan_ibu || '';
            document.getElementById('wiz_penghasilan_ibu').value = ortu.penghasilan_ibu || '- Pilih Penghasilan -';
            document.getElementById('wiz_pendidikan_ibu').value  = ortu.pendidikan_ibu || '';

            const waliMode = ortu.wali_dari || 'AYAH';
            document.getElementById('wiz_wali_dari').value = waliMode;
            document.querySelectorAll('#toggleWaliDari .siata-toggle-btn').forEach(function (b) {
                b.classList.toggle('active', b.dataset.val === waliMode);
            });
            document.getElementById('wiz_nama_wali').value       = ortu.nama_wali || d.nama_orang_tua || '';
            document.getElementById('wiz_tempat_lhr_wali').value = ortu.tempat_lhr_wali || '';
            document.getElementById('wiz_tgl_lhr_wali').value    = ortu.tgl_lhr_wali || '';
            document.getElementById('wiz_nik_wali').value        = ortu.nik_wali || '';
            document.getElementById('wiz_telp_wali').value       = ortu.telp_wali || d.no_hp_orang_tua || '';
            document.getElementById('wiz_pekerjaan_wali').value  = ortu.pekerjaan_wali || '';
            document.getElementById('wiz_pendidikan_wali').value = ortu.pendidikan_wali || '';

            // Step 5
            document.getElementById('wiz_tanggal_masuk').value     = d.tanggal_masuk || '';
            document.getElementById('wiz_tahun_angkatan').value    = d.tahun_angkatan || '2025/2026';
            document.getElementById('wiz_status_santri').value     = d.status_santri || 'Aktif';
            document.getElementById('wiz_jalur_pendaftaran').value = d.jalur_pendaftaran || 'Reguler';
            document.getElementById('wiz_status_berkas').value     = d.status_berkas || 'Lengkap (7 Berkas)';

            fotoPreview.src = d.foto_url_resolved || ((d.jenis_kelamin === 'P') ? defaultAvatarP : defaultAvatarL);

            goToStep(1);
            modalWizard.show();
        });
    });

    // Klik Thumbnail Foto -> Zoom & Ganti Cepat Modal
    const modalZoom = new bootstrap.Modal(document.getElementById('modalZoomFoto'));
    document.querySelectorAll('.btn-zoom-foto').forEach(function (img) {
        img.addEventListener('click', function () {
            const zoomFotoIdEl = document.getElementById('zoomFotoId');
            if (zoomFotoIdEl) zoomFotoIdEl.value = this.dataset.id || '0';
            document.getElementById('zoomFotoImg').src = this.dataset.foto;
            document.getElementById('zoomFotoNama').textContent = this.dataset.nama;
            document.getElementById('zoomFotoStatus').textContent = 'Status: ' + this.dataset.status;
            modalZoom.show();
        });
    });

    // Detail Biodata Lengkap
    const modalDetail = new bootstrap.Modal(document.getElementById('modalDetailSantri'));
    function escHtml(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    function buildBiodataHtml(d) {
        const foto = escHtml(d.foto_url_resolved || defaultAvatarL);
        return `
            <div class="row g-4 align-items-start">
                <div class="col-md-3 text-center">
                    <div class="santri-photo-preview-box mb-2" style="width:140px;height:175px;">
                        <img src="${foto}" alt="Foto Santri">
                    </div>
                    <span class="badge bg-success px-3 py-1">${escHtml(d.status_santri || 'Aktif')}</span>
                    <div class="small text-muted mt-1">No. Santri: <strong>#${escHtml(d.id)}</strong></div>
                </div>
                <div class="col-md-9">
                    <h5 class="fw-bold text-uppercase mb-1" style="color:#1f5c5e;">${escHtml(d.nama_santri)}</h5>
                    <p class="text-muted small mb-3">${escHtml(namaLembaga)} &bull; Angkatan ${escHtml(d.tahun_angkatan)}</p>
                    <table class="table table-sm table-bordered small mb-0">
                        <tr><th style="width:36%;background:#f8fafc;">Tempat, Tanggal Lahir</th><td>${escHtml(d.tempat_lahir)}, ${escHtml(d.tanggal_lahir)} (${escHtml(d.usia)} Thn)</td></tr>
                        <tr><th style="background:#f8fafc;">Jenis Kelamin</th><td>${d.jenis_kelamin === 'P' ? 'Perempuan (Putri)' : 'Laki-laki (Putra)'}</td></tr>
                        <tr><th style="background:#f8fafc;">Pendidikan &amp; Sekolah Asal</th><td>${escHtml(d.jenjang)} — ${escHtml(d.asal_sekolah || '-')}</td></tr>
                        <tr><th style="background:#f8fafc;">Kelompok Halaqah</th><td>${escHtml(d.kelompok_musyrif || d.nama_halaqah || '-')}</td></tr>
                        <tr><th style="background:#f8fafc;">Capaian / Target Hafalan</th><td><strong>${escHtml(d.total_hafalan_juz)} Juz</strong> (Target: ${escHtml(d.target_juz)} Juz &bull; ${escHtml(d.jilid_tahsin)})</td></tr>
                        <tr><th style="background:#f8fafc;">Orang Tua / Wali</th><td>${escHtml(d.nama_orang_tua || '-')} (${escHtml(d.no_hp_orang_tua || '-')})</td></tr>
                        <tr><th style="background:#f8fafc;">Alamat Rumah</th><td>${escHtml(d.alamat || '-')}, ${escHtml(d.kelurahan || '')} ${escHtml(d.kecamatan || '')} ${escHtml(d.kota_alamat || '')}</td></tr>
                        <tr><th style="background:#f8fafc;">Tgl Daftar &amp; Jalur</th><td>${escHtml(d.tanggal_masuk || '-')} &bull; ${escHtml(d.jalur_pendaftaran || 'Reguler')} (${escHtml(d.status_berkas || 'Lengkap')})</td></tr>
                        ${d.pengurus_id ? `<tr><th style="background:#eef7f5;color:#0f3d38;">Pengabdian Pengurus</th><td><span class="badge text-bg-warning text-dark me-1">Pengurus / Musyrif (${escHtml(d.pengurus_status || 'Aktif')})</span> ${escHtml(d.pengurus_peran || '')}</td></tr>` : ''}
                    </table>
                </div>
            </div>
        `;
    }

    document.querySelectorAll('.btn-detail-santri').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-santri'));
            document.getElementById('detailSantriBody').innerHTML = buildBiodataHtml(d);
            modalDetail.show();
        });
    });

    // Tombol Print Biodata Santri
    document.querySelectorAll('.btn-print-santri').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-santri'));
            const w = window.open('', '_blank', 'width=820,height=650');
            w.document.write(`<!DOCTYPE html><html><head><title>Biodata Santri - ${escHtml(d.nama_santri)}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>body{padding:30px;font-family:sans-serif;}.santri-photo-preview-box{width:130px;height:165px;border:2px solid #333;border-radius:6px;overflow:hidden;margin:0 auto;}.santri-photo-preview-box img{width:100%;height:100%;object-fit:cover;}</style>
                </head><body onload="setTimeout(()=>window.print(),400)">
                <div class="border-bottom border-2 pb-2 mb-4 text-center">
                    <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo" style="width:68px;height:68px;object-fit:contain;margin-bottom:6px;">
                    <h4 class="fw-bold mb-0">${escHtml(namaLembaga.toUpperCase())}</h4>
                    <small>Kartu Biodata Induk Santri</small>
                </div>
                ${buildBiodataHtml(d)}
                </body></html>`);
            w.document.close();
        });
    });

    // Konfirmasi Hapus
    document.querySelectorAll('.btn-hapus-santri').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hapus_id').value = this.getAttribute('data-id');
            document.getElementById('hapus_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
