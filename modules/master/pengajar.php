<?php
/**
 * FILE: modules/master/pengajar.php
 * Modul Master Data Asatidzah / Guru & Kelompok Halaqah (Wizard SIATA + Pas Foto + Multi-Status)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin']);

$page_title = 'Master Data Asatidzah & Halaqah';
$alert_msg  = '';
$alert_type = 'success';
$active_tab = $_GET['tab'] ?? 'pengajar';

$upload_dir_pgj = dirname(__DIR__, 2) . '/assets/uploads/pengajar';
if (!is_dir($upload_dir_pgj)) {
    @mkdir($upload_dir_pgj, 0775, true);
}

$daftar_spesialisasi = [
    'Pimpinan / Mudir (Halaqah Subuh Fleksibel)',
    'Musyrif Halaqah Tahsin Dasar (Iqra & Pelancaran)',
    'Musyrif Halaqah Talaqqi Al-Qur\'an (Setoran)',
    'Pengajar Bahasa Arab & Halaqah Fleksibel',
    'Pengajar Akademik (Matematika, dll)',
    'Musyrif Talaqqi Al-Qur\'an & Halaqah Siang/Sore (B. Jepang, B. Inggris)',
    'Musyrif Halaqah Siang/Sore (Hadis, Khat, dll)',
    'Musyrif Halaqah Siang/Sore (Doa-doa, Hadis, dll)',
    'Staf Multimedia & Pembina Santri',
];

$daftar_status_pengajar = [
    'Aktif',
    'Tidak Aktif',
    'Cuti',
    'Tugas Belajar',
    'Berhenti',
];

// Ambil Nama Lembaga Aktif
$nama_lembaga_default = "Rumah Qur'an Qurthuba";
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $nama_lembaga_default = $rl['nama_lembaga'] ?: $nama_lembaga_default;
}

/**
 * Helper Upload Foto Asatidz/Pengajar (JPG, JPEG, PNG, WEBP)
 */
function proses_upload_foto_pengajar(array $file, string $upload_dir, ?string $old_foto = null): array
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

    $new_name = 'ustadz_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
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

// Proses CRUD Pengajar & Halaqah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    // --- CRUD PENGAJAR / ASATIDZAH ---
    if ($aksi === 'tambah_pengajar' || $aksi === 'edit_pengajar') {
        $id                  = (int) ($_POST['id'] ?? 0);
        $nama_pengajar       = trim($_POST['nama_pengajar'] ?? '');
        $nik                 = trim($_POST['nik'] ?? '');
        $jenis_kelamin       = ($_POST['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
        $tempat_lahir        = trim($_POST['tempat_lahir'] ?? 'Bandung') ?: 'Bandung';
        $tanggal_lahir       = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : '1992-01-01';
        $pendidikan_terakhir = trim($_POST['pendidikan_terakhir'] ?? 'S1 Ilmu Al-Qur\'an & Tafsir');
        $jumlah_hafalan_juz  = max(0, min(30, (int) ($_POST['jumlah_hafalan_juz'] ?? 30)));
        $spesialisasi        = in_array($_POST['spesialisasi'] ?? '', $daftar_spesialisasi, true) ? $_POST['spesialisasi'] : 'Musyrif Halaqah Tahfidz (Lanjutan)';
        $no_hp               = trim($_POST['no_hp'] ?? '');
        $email               = trim($_POST['email'] ?? '');
        $alamat              = trim($_POST['alamat'] ?? '');
        $kota_alamat         = trim($_POST['kota_alamat'] ?? 'Kab. Bandung');
        $tanggal_bergabung   = !empty($_POST['tanggal_bergabung']) ? $_POST['tanggal_bergabung'] : date('Y-m-d');
        $status              = in_array($_POST['status'] ?? '', $daftar_status_pengajar, true) ? $_POST['status'] : 'Aktif';
        $santri_id_raw       = (int) ($_POST['santri_id'] ?? 0);
        $santri_id_val       = $santri_id_raw > 0 ? $santri_id_raw : null;

        $old_foto = null;
        if ($aksi === 'edit_pengajar' && $id > 0) {
            $res_old = mysqli_query($conn, "SELECT foto FROM pengajar WHERE id = $id");
            if ($res_old && $ro = mysqli_fetch_assoc($res_old)) {
                $old_foto = $ro['foto'];
            }
        }

        $up = proses_upload_foto_pengajar($_FILES['foto_pengajar'] ?? [], $upload_dir_pgj, $old_foto);
        if (!$up['ok']) {
            $alert_msg  = $up['msg'];
            $alert_type = 'danger';
        } else {
            $foto_final = $up['filename'];

            if ($aksi === 'tambah_pengajar') {
                $next_no  = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM pengajar", 1);
                $nip_auto = (string) $next_no;

                $sql_ins = "INSERT INTO pengajar (
                    santri_id, nip, nama_pengajar, foto, nik, jenis_kelamin, tempat_lahir, tanggal_lahir,
                    pendidikan_terakhir, jumlah_hafalan_juz, spesialisasi, no_hp, email,
                    alamat, kota_alamat, tanggal_bergabung, status
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $stmt = mysqli_prepare($conn, $sql_ins);
                mysqli_stmt_bind_param(
                    $stmt,
                    'issssssssisssssss',
                    $santri_id_val, $nip_auto, $nama_pengajar, $foto_final, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir,
                    $pendidikan_terakhir, $jumlah_hafalan_juz, $spesialisasi, $no_hp, $email,
                    $alamat, $kota_alamat, $tanggal_bergabung, $status
                );
                if (mysqli_stmt_execute($stmt)) {
                    $new_id = (int) mysqli_insert_id($conn);
                    if ($new_id > 0) {
                        mysqli_query($conn, "UPDATE pengajar SET nip = '$new_id' WHERE id = $new_id");
                    }
                    if ($santri_id_val !== null) {
                        $st_sync_s = mysqli_prepare($conn, "UPDATE santri SET nama_santri=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, total_hafalan_juz=? WHERE id=?");
                        if ($st_sync_s) {
                            $juz_dbl = (float) $jumlah_hafalan_juz;
                            mysqli_stmt_bind_param($st_sync_s, 'ssssdi', $nama_pengajar, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $juz_dbl, $santri_id_val);
                            @mysqli_stmt_execute($st_sync_s);
                            mysqli_stmt_close($st_sync_s);
                        }
                    }
                    $alert_msg = "Data Asatidz \"$nama_pengajar\" (Status: $status) berhasil ditambahkan!";
                } else {
                    $alert_msg  = 'Gagal menambah pengajar: ' . mysqli_error($conn);
                    $alert_type = 'danger';
                }
                mysqli_stmt_close($stmt);
            } else {
                $nip_simple = (string) $id;
                $sql_upd = "UPDATE pengajar SET
                    santri_id=?, nip=?, nama_pengajar=?, foto=?, nik=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?,
                    pendidikan_terakhir=?, jumlah_hafalan_juz=?, spesialisasi=?, no_hp=?, email=?,
                    alamat=?, kota_alamat=?, tanggal_bergabung=?, status=?
                    WHERE id=?";
                $stmt = mysqli_prepare($conn, $sql_upd);
                mysqli_stmt_bind_param(
                    $stmt,
                    'issssssssisssssssi',
                    $santri_id_val, $nip_simple, $nama_pengajar, $foto_final, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir,
                    $pendidikan_terakhir, $jumlah_hafalan_juz, $spesialisasi, $no_hp, $email,
                    $alamat, $kota_alamat, $tanggal_bergabung, $status,
                    $id
                );
                if (mysqli_stmt_execute($stmt)) {
                    if ($santri_id_val !== null) {
                        $st_sync_s = mysqli_prepare($conn, "UPDATE santri SET nama_santri=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, total_hafalan_juz=? WHERE id=?");
                        if ($st_sync_s) {
                            $juz_dbl = (float) $jumlah_hafalan_juz;
                            mysqli_stmt_bind_param($st_sync_s, 'ssssdi', $nama_pengajar, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $juz_dbl, $santri_id_val);
                            @mysqli_stmt_execute($st_sync_s);
                            mysqli_stmt_close($st_sync_s);
                        }
                    }
                    $alert_msg = "Data Asatidz \"$nama_pengajar\" (Status: $status) berhasil diperbarui!";
                } else {
                    $alert_msg  = 'Gagal memperbarui pengajar: ' . mysqli_error($conn);
                    $alert_type = 'danger';
                }
                mysqli_stmt_close($stmt);
            }
        }
    } elseif ($aksi === 'hapus_pengajar') {
        $id = (int) ($_POST['id'] ?? 0);
        $res_f = mysqli_query($conn, "SELECT foto FROM pengajar WHERE id = $id");
        if ($res_f && $rf = mysqli_fetch_assoc($res_f)) {
            if (!empty($rf['foto'])) {
                $fp = $upload_dir_pgj . DIRECTORY_SEPARATOR . basename($rf['foto']);
                if (is_file($fp)) {
                    @unlink($fp);
                }
            }
        }
        $stmt = mysqli_prepare($conn, "DELETE FROM pengajar WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data Asatidz berhasil dihapus!';
    }

    // --- CRUD KELOMPOK HALAQAH ---
    elseif ($aksi === 'tambah_halaqah' || $aksi === 'edit_halaqah') {
        $active_tab     = 'halaqah';
        $id             = (int) ($_POST['id'] ?? 0);
        $kode_halaqah   = trim($_POST['kode_halaqah'] ?? '');
        $nama_halaqah   = trim($_POST['nama_halaqah'] ?? '');
        $pengajar_id    = (int) ($_POST['pengajar_id'] ?? 1);
        $ruangan        = trim($_POST['ruangan'] ?? 'Ruang Utama Masjid');
        $target_program = trim($_POST['target_program'] ?? 'Tahfidz Lanjutan');

        if ($kode_halaqah === '') {
            $next_hlq     = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM halaqah", 1);
            $kode_halaqah = 'HLQ-' . str_pad((string) $next_hlq, 2, '0', STR_PAD_LEFT);
        }

        if ($aksi === 'tambah_halaqah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO halaqah (kode_halaqah, nama_halaqah, pengajar_id, ruangan, target_program) VALUES (?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'ssiss', $kode_halaqah, $nama_halaqah, $pengajar_id, $ruangan, $target_program);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Kelompok \"$nama_halaqah\" berhasil ditambahkan!";
            } else {
                $alert_msg  = 'Gagal menambah halaqah: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE halaqah SET kode_halaqah=?, nama_halaqah=?, pengajar_id=?, ruangan=?, target_program=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'ssissi', $kode_halaqah, $nama_halaqah, $pengajar_id, $ruangan, $target_program, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Kelompok \"$nama_halaqah\" berhasil diperbarui!";
            } else {
                $alert_msg  = 'Gagal memperbarui halaqah: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus_halaqah') {
        $active_tab = 'halaqah';
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM halaqah WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Kelompok Halaqah berhasil dihapus!';
    }
}

// Hitung Rekap Status Pengajar untuk Filter Pills
$pgj_counts = array_fill_keys($daftar_status_pengajar, 0);
$total_all_pgj = 0;
$res_cnt_pgj = mysqli_query($conn, "SELECT status, COUNT(*) AS jml FROM pengajar GROUP BY status");
if ($res_cnt_pgj) {
    while ($rc = mysqli_fetch_assoc($res_cnt_pgj)) {
        $st_k = $rc['status'];
        $jml_k = (int) $rc['jml'];
        $total_all_pgj += $jml_k;
        if (isset($pgj_counts[$st_k])) {
            $pgj_counts[$st_k] += $jml_k;
        }
    }
}

// Filter Pengajar
$filter_status_pgj = trim($_GET['status'] ?? '');
$filter_spes_pgj   = trim($_GET['spesialisasi'] ?? '');

$where_pgj = ["1=1"];
if (in_array($filter_status_pgj, $daftar_status_pengajar, true)) {
    $where_pgj[] = "p.status = '" . mysqli_real_escape_string($conn, $filter_status_pgj) . "'";
}
if (in_array($filter_spes_pgj, $daftar_spesialisasi, true)) {
    $where_pgj[] = "p.spesialisasi = '" . mysqli_real_escape_string($conn, $filter_spes_pgj) . "'";
}
$where_pgj_sql = implode(' AND ', $where_pgj);

$res_pengajar = mysqli_query($conn, "
    SELECT p.*, sa.nis AS alumni_nis, sa.tahun_angkatan AS alumni_angkatan, sa.total_hafalan_juz AS alumni_juz
    FROM pengajar p
    LEFT JOIN santri sa ON p.santri_id = sa.id
    WHERE $where_pgj_sql
    ORDER BY p.id ASC
");
$filtered_pengajar = [];
while ($r = mysqli_fetch_assoc($res_pengajar)) {
    $filtered_pengajar[] = $r;
}

// Daftar Santri Lulus / Alumni untuk opsi sinkronisasi Alumni -> Pengurus
$list_alumni_opt = [];
$res_al_opt = mysqli_query($conn, "SELECT id, nis, nama_santri, tahun_angkatan, total_hafalan_juz FROM santri WHERE status_santri IN ('Lulus', 'Alumni') ORDER BY id ASC");
if ($res_al_opt) {
    while ($ao = mysqli_fetch_assoc($res_al_opt)) {
        $list_alumni_opt[] = $ao;
    }
}

// Daftar seluruh pengajar untuk dropdown Halaqah
$all_pengajar_list = [];
$res_all_p = mysqli_query($conn, "SELECT id, nama_pengajar FROM pengajar ORDER BY nama_pengajar ASC");
while ($rp = mysqli_fetch_assoc($res_all_p)) {
    $all_pengajar_list[] = $rp;
}

// Query Data Halaqah beserta jumlah santri aktif
$sql_halaqah = "SELECT h.*, p.nama_pengajar,
                (SELECT COUNT(*) FROM santri s WHERE s.halaqah_id = h.id AND s.status_santri='Aktif') AS jml_santri
                FROM halaqah h
                LEFT JOIN pengajar p ON h.pengajar_id = p.id
                ORDER BY h.id ASC";
$res_halaqah = mysqli_query($conn, $sql_halaqah);

$default_ustadz   = base_url('assets/img/default-ustadz.svg');
$default_ustadzah = base_url('assets/img/default-ustadzah.svg');
$next_pgj_id      = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM pengajar", 1);
$next_hlq_no      = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM halaqah", 1);
$next_hlq_kode    = 'HLQ-' . str_pad((string) $next_hlq_no, 2, '0', STR_PAD_LEFT);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR & TOMBOL AKSI GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-chalkboard-user me-2" style="color:#236a6e;"></i>Master Data Asatidzah &amp; Halaqah
        </h3>
        <div class="text-muted">Manajemen biodata asatidz/guru, pas foto, status keaktifan, dan kelompok halaqah <strong><?= e($nama_lembaga_default) ?></strong></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewPengajar">
            <i class="fa-solid fa-circle-plus me-2"></i>New Data Asatidzah
        </button>
        <button type="button" class="btn btn-gold-siata shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahHalaqah">
            <i class="fa-solid fa-people-group me-2"></i>Tambah Halaqah
        </button>
        <a href="pengajar.php" class="btn btn-outline-siata-teal" title="Muat Ulang Data">
            <i class="fa-solid fa-arrows-rotate me-2"></i>Refresh
        </a>
    </div>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- NAVIGASI 2 TAB LEGA -->
<ul class="nav nav-tabs nav-tabs-siata mb-4 bg-white rounded-3 px-3 pt-2 border shadow-sm" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $active_tab === 'pengajar' ? 'active' : '' ?>" id="tab-pengajar-btn"
                data-bs-toggle="tab" data-bs-target="#panePengajar" type="button" role="tab">
            <i class="fa-solid fa-user-tie me-2"></i>Data Asatidzah / Guru (<?= $total_all_pgj ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $active_tab === 'halaqah' ? 'active' : '' ?>" id="tab-halaqah-btn"
                data-bs-toggle="tab" data-bs-target="#paneHalaqah" type="button" role="tab">
            <i class="fa-solid fa-mosque me-2"></i>Kelompok Halaqah (<?= mysqli_num_rows($res_halaqah) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- ==================== TAB 1: DATA ASATIDZAH / GURU ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'pengajar' ? 'show active' : '' ?>" id="panePengajar" role="tabpanel">
        <!-- Filter Status Pills & Spesialisasi -->
        <div class="card-siata p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <div class="status-pill-bar">
                    <a href="pengajar.php" class="status-pill-link <?= $filter_status_pgj === '' ? 'active' : '' ?>">
                        Semua <span class="badge bg-secondary rounded-pill"><?= $total_all_pgj ?></span>
                    </a>
                    <?php
                    $pgj_pill_badges = [
                        'Aktif'         => 'bg-success',
                        'Tidak Aktif'   => 'bg-secondary',
                        'Cuti'          => 'bg-warning text-dark',
                        'Tugas Belajar' => 'bg-info text-dark',
                        'Berhenti'      => 'bg-danger',
                    ];
                    foreach ($daftar_status_pengajar as $st):
                        $qp = array_filter([
                            'status'       => $st,
                            'spesialisasi' => $filter_spes_pgj ?: null,
                        ]);
                    ?>
                    <a href="pengajar.php?<?= http_build_query($qp) ?>"
                       class="status-pill-link <?= $filter_status_pgj === $st ? 'active' : '' ?>">
                        <?= e($st) ?>
                        <span class="badge <?= $pgj_pill_badges[$st] ?? 'bg-secondary' ?> rounded-pill"><?= (int) ($pgj_counts[$st] ?? 0) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <form method="GET" action="pengajar.php" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label mb-1">Peran / Spesialisasi Tugas</label>
                    <select name="spesialisasi" class="form-select">
                        <option value="">-- Semua Spesialisasi --</option>
                        <?php foreach ($daftar_spesialisasi as $sp): ?>
                            <option value="<?= e($sp) ?>" <?= ($filter_spes_pgj === $sp) ? 'selected' : '' ?>><?= e($sp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label mb-1">Status Keaktifan</label>
                    <select name="status" class="form-select">
                        <option value="">-- Semua Status --</option>
                        <?php foreach ($daftar_status_pengajar as $st): ?>
                            <option value="<?= e($st) ?>" <?= ($filter_status_pgj === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="pengajar.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- Tabel Utama Data Asatidzah Gaya SIATA -->
        <div class="card-siata">
            <div class="p-4 table-responsive">
                <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
                    <thead>
                        <tr>
                            <th style="width: 58px;" class="text-center">No</th>
                            <th>Nama Asatidzah</th>
                            <th>Lembaga &amp; Spesialisasi</th>
                            <th>Kontak</th>
                            <th>Tgl Bergabung</th>
                            <th>Status</th>
                            <th class="text-center">Foto</th>
                            <th class="text-center" style="width: 190px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($filtered_pengajar as $row): ?>
                        <?php
                            $st_p = $row['status'] ?: 'Aktif';
                            $badge_st = match ($st_p) {
                                'Aktif'         => 'bg-success',
                                'Tidak Aktif'   => 'bg-secondary',
                                'Cuti'          => 'bg-warning text-dark',
                                'Tugas Belajar' => 'bg-info text-dark',
                                'Berhenti'      => 'bg-danger',
                                default         => 'bg-dark',
                            };
                            $foto_url = foto_pengajar_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                            $tgl_gabung_fmt = !empty($row['tanggal_bergabung']) ? date('d-m-Y', strtotime($row['tanggal_bergabung'])) : '-';
                            $row['foto_url_resolved'] = $foto_url;
                        ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold d-flex align-items-center flex-wrap gap-1" style="color:#1e293b; font-size:1rem;">
                                    <span><?= e($row['nama_pengajar']) ?></span>
                                    <?php if (!empty($row['santri_id'])): ?>
                                        <span class="badge rounded-pill" style="background:#e6f4f1;color:#0f4c45;border:1px solid #b5dcd5;font-size:0.68rem;">
                                            <i class="fa-solid fa-graduation-cap me-1"></i>Alumni Angk. <?= e($row['alumni_angkatan'] ?: '-') ?> (NIS <?= e($row['alumni_nis'] ?: $row['santri_id']) ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?= $row['jenis_kelamin'] === 'P' ? 'Ustadzah (P)' : 'Ustadz (L)' ?>
                                    &bull; <?= e($row['pendidikan_terakhir']) ?>
                                    &bull; Hafalan: <strong><?= (int) $row['jumlah_hafalan_juz'] ?> Juz</strong>
                                </small>
                            </td>
                            <td>
                                <div class="fw-semibold text-uppercase small" style="color:#0f172a;"><?= e($nama_lembaga_default) ?></div>
                                <small class="text-success fw-semibold"><?= e($row['spesialisasi']) ?></small>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-medium"><i class="fa-brands fa-whatsapp text-success me-1"></i><?= e($row['no_hp'] ?: '-') ?></div>
                                <?php if (!empty($row['email'])): ?>
                                    <small class="text-muted"><?= e($row['email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="fw-medium text-nowrap"><?= e($tgl_gabung_fmt) ?></td>
                            <td>
                                <span class="badge <?= $badge_st ?> px-2 py-1"><?= e($st_p) ?></span>
                            </td>
                            <td class="text-center">
                                <img src="<?= e($foto_url) ?>"
                                     alt="Foto <?= e($row['nama_pengajar']) ?>"
                                     class="santri-photo-thumb btn-zoom-foto-pgj"
                                     data-foto="<?= e($foto_url) ?>"
                                     data-nama="<?= e($row['nama_pengajar']) ?>"
                                     data-status="<?= e($st_p) ?>"
                                     title="Klik untuk memperbesar pas foto">
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="d-inline-flex gap-2">
                                    <button type="button" class="btn-circle-action btn-act-detail btn-detail-pengajar"
                                            data-pengajar='<?= e(json_encode($row)) ?>'
                                            title="Lihat Biodata Lengkap">
                                        <i class="fa-regular fa-file-lines"></i>
                                    </button>
                                    <button type="button" class="btn-circle-action btn-act-print btn-print-pengajar"
                                            data-pengajar='<?= e(json_encode($row)) ?>'
                                            title="Cetak Biodata Asatidzah">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    <button type="button" class="btn-circle-action btn-act-edit btn-edit-pengajar"
                                            data-pengajar='<?= e(json_encode($row)) ?>'
                                            title="Edit Data Asatidzah">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn-circle-action btn-act-delete btn-hapus-pengajar"
                                            data-id="<?= (int) $row['id'] ?>"
                                            data-nama="<?= e($row['nama_pengajar']) ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalHapusPengajar"
                                            title="Hapus Data Asatidzah">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 2: KELOMPOK HALAQAH ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'halaqah' ? 'show active' : '' ?>" id="paneHalaqah" role="tabpanel">
        <div class="card-siata">
            <div class="p-4 table-responsive">
                <table class="table table-hover table-striped table-siata-teal datatable-siata align-middle w-100">
                    <thead>
                        <tr>
                            <th style="width: 58px;" class="text-center">No</th>
                            <th>Kode</th>
                            <th>Nama Kelompok Halaqah</th>
                            <th>Musyrif / Pembimbing</th>
                            <th>Ruangan</th>
                            <th>Target Program</th>
                            <th>Santri Aktif</th>
                            <th class="text-center" style="width: 120px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($hlq = mysqli_fetch_assoc($res_halaqah)): ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $no++ ?></td>
                            <td><span class="badge bg-dark"><?= e($hlq['kode_halaqah']) ?></span></td>
                            <td class="fw-bold text-dark"><?= e($hlq['nama_halaqah']) ?></td>
                            <td class="fw-semibold text-success"><i class="fa-solid fa-user-tie me-2"></i><?= e($hlq['nama_pengajar'] ?? '-') ?></td>
                            <td><?= e($hlq['ruangan']) ?></td>
                            <td><span class="badge bg-info text-dark"><?= e($hlq['target_program']) ?></span></td>
                            <td>
                                <a href="santri.php?halaqah_id=<?= (int) $hlq['id'] ?>" class="badge bg-success text-decoration-none">
                                    <?= (int) $hlq['jml_santri'] ?> Santri Aktif
                                </a>
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="d-inline-flex gap-2">
                                    <button type="button" class="btn-circle-action btn-act-edit btn-edit-halaqah"
                                            data-halaqah='<?= e(json_encode($hlq)) ?>'
                                            data-bs-toggle="modal" data-bs-target="#modalEditHalaqah"
                                            title="Edit Halaqah">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn-circle-action btn-act-delete btn-hapus-halaqah"
                                            data-id="<?= (int) $hlq['id'] ?>"
                                            data-nama="<?= e($hlq['nama_halaqah']) ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalHapusHalaqah"
                                            title="Hapus Halaqah">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 4-STEP WIZARD: NEW & EDIT DATA ASATIDZAH (PERSIS GAYA SIATA)
     ========================================================================== -->
<div class="modal fade" id="modalWizardPengajar" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="pengajar.php" enctype="multipart/form-data" id="formWizardPengajar">
                <input type="hidden" name="aksi" id="pgj_aksi" value="tambah_pengajar">
                <input type="hidden" name="id" id="pgj_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="pgjModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>New Data Asatidzah
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body px-4 pt-3 pb-4">
                    <!-- 4-STEP STEPPER -->
                    <div class="siata-stepper" id="pgjStepper">
                        <div class="siata-step-progress" id="pgjStepProgress"></div>
                        <div class="siata-step-item active" data-step="1">
                            <div class="siata-step-circle">1</div>
                            <div class="siata-step-label">Data Diri</div>
                        </div>
                        <div class="siata-step-item" data-step="2">
                            <div class="siata-step-circle">2</div>
                            <div class="siata-step-label">Kontak &amp; Alamat</div>
                        </div>
                        <div class="siata-step-item" data-step="3">
                            <div class="siata-step-circle">3</div>
                            <div class="siata-step-label">Pendidikan &amp; Tugas</div>
                        </div>
                        <div class="siata-step-item" data-step="4">
                            <div class="siata-step-circle">4</div>
                            <div class="siata-step-label">Finish</div>
                        </div>
                    </div>

                    <!-- STEP 1: DATA DIRI -->
                    <div class="pgj-step-pane" data-pane="1">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-header">Data Diri Asatidzah</div>
                            <div class="siata-wizard-box-body">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Nama Lembaga</label>
                                    <div class="col-sm-9">
                                        <select class="form-select" disabled>
                                            <option selected><?= e(strtoupper($nama_lembaga_default)) ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">No. Urut Pengajar</label>
                                    <div class="col-sm-9">
                                        <input type="text" id="pgj_no_urut" class="form-control bg-light fw-semibold" value="Otomatis (#<?= $next_pgj_id ?>)" readonly>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" name="nama_pengajar" id="pgj_nama_pengajar" class="form-control" placeholder="Contoh: Ustadz Abdul Fatah" required>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">NIK <span class="text-muted fw-normal">(Opsional)</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" name="nik" id="pgj_nik" class="form-control" placeholder="Nomor Induk Kependudukan">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Jenis Kelamin</label>
                                    <div class="col-sm-9">
                                        <select name="jenis_kelamin" id="pgj_jenis_kelamin" class="form-select">
                                            <option value="L">Laki-laki (Ustadz)</option>
                                            <option value="P">Perempuan (Ustadzah)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Kota Kelahiran</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="tempat_lahir" id="pgj_tempat_lahir" class="form-control" value="Bandung">
                                    </div>
                                </div>
                                <div class="row mb-1 align-items-center">
                                    <label class="col-sm-3 col-form-label">Tanggal Lahir</label>
                                    <div class="col-sm-9">
                                        <input type="date" name="tanggal_lahir" id="pgj_tanggal_lahir" class="form-control" value="1992-05-15">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: KONTAK & ALAMAT -->
                    <div class="pgj-step-pane d-none" data-pane="2">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-header">Kontak &amp; Alamat Domisili</div>
                            <div class="siata-wizard-box-body">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">No. HP / WhatsApp</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="no_hp" id="pgj_no_hp" class="form-control" placeholder="Contoh: 0812-xxxx-xxxx">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Email <span class="text-muted fw-normal">(Opsional)</span></label>
                                    <div class="col-sm-9">
                                        <input type="email" name="email" id="pgj_email" class="form-control" placeholder="nama@qurthuba.id">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Alamat Domisili</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="alamat" id="pgj_alamat" class="form-control" placeholder="Alamat tempat tinggal / asrama">
                                    </div>
                                </div>
                                <div class="row mb-1 align-items-center">
                                    <label class="col-sm-3 col-form-label">Kota / Kabupaten</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="kota_alamat" id="pgj_kota_alamat" class="form-control" value="Kab. Bandung">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: PENDIDIKAN & SPESIALISASI TUGAS -->
                    <div class="pgj-step-pane d-none" data-pane="3">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-header">Pendidikan, Kompetensi Hafalan &amp; Jabatan</div>
                            <div class="siata-wizard-box-body">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Pendidikan Terakhir</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="pendidikan_terakhir" id="pgj_pendidikan_terakhir" class="form-control" value="S1 Ilmu Al-Qur'an & Tafsir" placeholder="Contoh: S1 LIPIA / Ma'had Aly">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Jumlah Hafalan (Juz)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="jumlah_hafalan_juz" id="pgj_jumlah_hafalan_juz" class="form-control" value="30" min="0" max="30">
                                    </div>
                                </div>
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Peran / Spesialisasi</label>
                                    <div class="col-sm-9">
                                        <select name="spesialisasi" id="pgj_spesialisasi" class="form-select">
                                            <?php foreach ($daftar_spesialisasi as $sp): ?>
                                                <option value="<?= e($sp) ?>"><?= e($sp) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-1 align-items-center">
                                    <label class="col-sm-3 col-form-label">Sinkron Alumni Santri</label>
                                    <div class="col-sm-9">
                                        <select name="santri_id" id="pgj_santri_id" class="form-select">
                                            <option value="">-- Bukan Alumni / Tidak Dihubungkan --</option>
                                            <?php foreach ($list_alumni_opt as $ao): ?>
                                                <option value="<?= (int) $ao['id'] ?>">
                                                    NIS <?= e($ao['nis']) ?> &mdash; <?= e($ao['nama_santri']) ?> (Angk. <?= e($ao['tahun_angkatan']) ?> &bull; <?= (float) $ao['total_hafalan_juz'] ?> Juz)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">Jika pengurus ini berasal dari alumni santri, hubungkan agar nama &amp; jumlah hafalan tersinkron otomatis dengan Data Santri.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 4: FINISH (STATUS & UPLOAD PAS FOTO) -->
                    <div class="pgj-step-pane d-none" data-pane="4">
                        <div class="siata-wizard-box">
                            <div class="siata-wizard-box-body py-4">
                                <div class="row mb-3 align-items-center">
                                    <label class="col-sm-3 col-form-label">Tanggal Bergabung</label>
                                    <div class="col-sm-9">
                                        <input type="date" name="tanggal_bergabung" id="pgj_tanggal_bergabung" class="form-control" value="<?= date('Y-m-d') ?>">
                                    </div>
                                </div>
                                <div class="row mb-4 align-items-center">
                                    <label class="col-sm-3 col-form-label">Status Keaktifan</label>
                                    <div class="col-sm-9">
                                        <select name="status" id="pgj_status" class="form-select fw-semibold">
                                            <?php foreach ($daftar_status_pengajar as $st): ?>
                                                <option value="<?= e($st) ?>"><?= e($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="text-center pt-2">
                                    <div class="santri-photo-preview-box">
                                        <img src="<?= e($default_ustadz) ?>" id="pgjFotoPreview" alt="Preview Foto Asatidzah">
                                    </div>
                                    <div class="d-inline-block" style="max-width: 360px;">
                                        <input type="file" name="foto_pengajar" id="pgjFotoInput" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                        <small class="text-muted d-block mt-1">Format pas foto: JPG, PNG, atau WEBP (Maks. 4 MB)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-siata-teal d-none" id="btnPgjPrev">Previous</button>
                    <button type="button" class="btn btn-siata-teal" id="btnPgjNext">Next</button>
                    <button type="submit" class="btn btn-siata-teal d-none" id="btnPgjFinish">
                        <i class="fa-solid fa-check me-1"></i> Finish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL DETAIL BIODATA ASATIDZAH -->
<div class="modal fade" id="modalDetailPengajar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header modal-header-siata-teal">
                <h5 class="modal-title"><i class="fa-solid fa-id-badge me-2"></i>Biodata Lengkap Asatidzah</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailPengajarBody"></div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ZOOM PAS FOTO ASATIDZAH -->
<div class="modal fade" id="modalZoomFotoPgj" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow text-center">
            <div class="modal-header modal-header-siata-teal py-2">
                <h6 class="modal-title" id="zoomPgjNama">Foto Asatidzah</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <img src="" id="zoomPgjImg" alt="Foto Asatidzah" class="img-fluid rounded shadow-sm mb-2" style="max-height: 300px; object-fit: cover;">
                <div><span class="badge bg-success" id="zoomPgjStatus"></span></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL HAPUS PENGAJAR -->
<div class="modal fade" id="modalHapusPengajar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="pengajar.php">
                <input type="hidden" name="aksi" value="hapus_pengajar">
                <input type="hidden" name="id" id="hp_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Konfirmasi Hapus</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus data Asatidzah:</p>
                    <h6 class="fw-bold text-danger" id="hp_nama"></h6>
                </div>
                <div class="modal-footer bg-light justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH HALAQAH -->
<div class="modal fade" id="modalTambahHalaqah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="pengajar.php?tab=halaqah">
                <input type="hidden" name="aksi" value="tambah_halaqah">
                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title"><i class="fa-solid fa-people-group me-2"></i>Tambah Kelompok Halaqah</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="kode_halaqah" value="<?= e($next_hlq_kode) ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama Kelompok Halaqah <span class="text-danger">*</span></label>
                        <input type="text" name="nama_halaqah" class="form-control" placeholder="Contoh: Kelompok Musyrif Ust. Ali (Tahfidz)" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Musyrif / Pembimbing</label>
                        <select name="pengajar_id" class="form-select" required>
                            <?php foreach ($all_pengajar_list as $pgj): ?>
                                <option value="<?= (int) $pgj['id'] ?>"><?= e($pgj['nama_pengajar']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ruangan</label>
                        <input type="text" name="ruangan" class="form-control" value="Masjid Utama Qurthuba" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Target Program</label>
                        <select name="target_program" class="form-select">
                            <option value="Tahsin Dasar">Tahsin Dasar (Iqra &amp; Pelancaran)</option>
                            <option value="Talaqqi Al-Qur'an" selected>Talaqqi Al-Qur'an (Setoran)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal">Simpan Halaqah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT HALAQAH -->
<div class="modal fade" id="modalEditHalaqah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="pengajar.php?tab=halaqah">
                <input type="hidden" name="aksi" value="edit_halaqah">
                <input type="hidden" name="id" id="eh_id">
                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title"><i class="fa-solid fa-pen me-2"></i>Edit Kelompok Halaqah</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Kode Halaqah</label>
                        <input type="text" name="kode_halaqah" id="eh_kode" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Kelompok Halaqah</label>
                        <input type="text" name="nama_halaqah" id="eh_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Musyrif / Pembimbing</label>
                        <select name="pengajar_id" id="eh_pengajar" class="form-select" required>
                            <?php foreach ($all_pengajar_list as $pgj): ?>
                                <option value="<?= (int) $pgj['id'] ?>"><?= e($pgj['nama_pengajar']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ruangan</label>
                        <input type="text" name="ruangan" id="eh_ruangan" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Target Program</label>
                        <input type="text" name="target_program" id="eh_target" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS HALAQAH -->
<div class="modal fade" id="modalHapusHalaqah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="pengajar.php?tab=halaqah">
                <input type="hidden" name="aksi" value="hapus_halaqah">
                <input type="hidden" name="id" id="hh_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title">Hapus Halaqah</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus kelompok halaqah:</p>
                    <h6 class="fw-bold text-danger" id="hh_nama"></h6>
                </div>
                <div class="modal-footer bg-light justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultUstadz   = <?= json_encode($default_ustadz) ?>;
    const defaultUstadzah = <?= json_encode($default_ustadzah) ?>;
    const nextPgjId       = <?= (int) $next_pgj_id ?>;
    const namaLembaga     = <?= json_encode($nama_lembaga_default) ?>;

    const modalWizardPgj = new bootstrap.Modal(document.getElementById('modalWizardPengajar'));
    const formWizardPgj  = document.getElementById('formWizardPengajar');
    let curStep = 1;
    let hasCustomFoto = false;

    function goPgjStep(step) {
        if (step < 1 || step > 4) return;
        if (step > 1) {
            const nm = document.getElementById('pgj_nama_pengajar');
            if (!nm.value.trim()) {
                goPgjStep(1);
                nm.focus();
                nm.reportValidity();
                return;
            }
        }
        curStep = step;

        document.querySelectorAll('.pgj-step-pane').forEach(function (p) {
            p.classList.toggle('d-none', parseInt(p.dataset.pane, 10) !== curStep);
        });

        document.querySelectorAll('#pgjStepper .siata-step-item').forEach(function (item) {
            const s = parseInt(item.dataset.step, 10);
            item.classList.remove('active', 'completed');
            if (s < curStep) item.classList.add('completed');
            else if (s === curStep) item.classList.add('active');
        });

        const pct = ((curStep - 1) / 3) * 80;
        document.getElementById('pgjStepProgress').style.width = pct + '%';

        document.getElementById('btnPgjPrev').classList.toggle('d-none', curStep === 1);
        document.getElementById('btnPgjNext').classList.toggle('d-none', curStep === 4);
        document.getElementById('btnPgjFinish').classList.toggle('d-none', curStep !== 4);
    }

    document.getElementById('btnPgjNext').addEventListener('click', function () { goPgjStep(curStep + 1); });
    document.getElementById('btnPgjPrev').addEventListener('click', function () { goPgjStep(curStep - 1); });
    document.querySelectorAll('#pgjStepper .siata-step-item').forEach(function (item) {
        item.addEventListener('click', function () { goPgjStep(parseInt(this.dataset.step, 10)); });
    });

    const pgjFotoInput   = document.getElementById('pgjFotoInput');
    const pgjFotoPreview = document.getElementById('pgjFotoPreview');
    const pgjJkSelect    = document.getElementById('pgj_jenis_kelamin');

    pgjJkSelect.addEventListener('change', function () {
        if (!hasCustomFoto && (!pgjFotoInput.files || !pgjFotoInput.files.length)) {
            pgjFotoPreview.src = (this.value === 'P') ? defaultUstadzah : defaultUstadz;
        }
    });

    pgjFotoInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function (ev) {
                pgjFotoPreview.src = ev.target.result;
                hasCustomFoto = true;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Buka Modal Tambah Asatidzah
    document.getElementById('btnOpenNewPengajar').addEventListener('click', function () {
        formWizardPgj.reset();
        hasCustomFoto = false;
        document.getElementById('pgj_aksi').value    = 'tambah_pengajar';
        document.getElementById('pgj_id').value      = '0';
        document.getElementById('pgj_no_urut').value = 'Otomatis (#' + nextPgjId + ')';
        document.getElementById('pgjModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>New Data Asatidzah';
        pgjFotoPreview.src = defaultUstadz;
        goPgjStep(1);
        modalWizardPgj.show();
    });

    // Buka Modal Edit Asatidzah
    document.querySelectorAll('.btn-edit-pengajar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-pengajar'));
            formWizardPgj.reset();
            hasCustomFoto = Boolean(d.foto);

            document.getElementById('pgj_aksi').value    = 'edit_pengajar';
            document.getElementById('pgj_id').value      = d.id;
            document.getElementById('pgj_no_urut').value = '#' + d.id;
            document.getElementById('pgjModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Edit Data Asatidzah';

            document.getElementById('pgj_nama_pengajar').value       = d.nama_pengajar || '';
            document.getElementById('pgj_nik').value                 = d.nik || '';
            document.getElementById('pgj_jenis_kelamin').value       = d.jenis_kelamin || 'L';
            document.getElementById('pgj_tempat_lahir').value        = d.tempat_lahir || 'Bandung';
            document.getElementById('pgj_tanggal_lahir').value       = d.tanggal_lahir || '1992-01-01';
            document.getElementById('pgj_no_hp').value               = d.no_hp || '';
            document.getElementById('pgj_email').value               = d.email || '';
            document.getElementById('pgj_alamat').value              = d.alamat || '';
            document.getElementById('pgj_kota_alamat').value         = d.kota_alamat || 'Kab. Bandung';
            document.getElementById('pgj_pendidikan_terakhir').value = d.pendidikan_terakhir || '';
            document.getElementById('pgj_jumlah_hafalan_juz').value  = d.jumlah_hafalan_juz || 30;
            document.getElementById('pgj_spesialisasi').value        = d.spesialisasi || 'Musyrif Halaqah Tahfidz (Lanjutan)';
            document.getElementById('pgj_santri_id').value           = d.santri_id || '';
            document.getElementById('pgj_tanggal_bergabung').value   = d.tanggal_bergabung || '';
            document.getElementById('pgj_status').value              = d.status || 'Aktif';

            pgjFotoPreview.src = d.foto_url_resolved || ((d.jenis_kelamin === 'P') ? defaultUstadzah : defaultUstadz);
            goPgjStep(1);
            modalWizardPgj.show();
        });
    });

    // Zoom Foto
    const modalZoomPgj = new bootstrap.Modal(document.getElementById('modalZoomFotoPgj'));
    document.querySelectorAll('.btn-zoom-foto-pgj').forEach(function (img) {
        img.addEventListener('click', function () {
            document.getElementById('zoomPgjImg').src = this.dataset.foto;
            document.getElementById('zoomPgjNama').textContent = this.dataset.nama;
            document.getElementById('zoomPgjStatus').textContent = 'Status: ' + this.dataset.status;
            modalZoomPgj.show();
        });
    });

    // Detail & Print Biodata Asatidzah
    const modalDetailPgj = new bootstrap.Modal(document.getElementById('modalDetailPengajar'));
    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    function buildPgjHtml(d) {
        const foto = esc(d.foto_url_resolved || defaultUstadz);
        return `
            <div class="row g-4 align-items-start">
                <div class="col-md-3 text-center">
                    <div class="santri-photo-preview-box mb-2" style="width:140px;height:175px;">
                        <img src="${foto}" alt="Foto Asatidzah">
                    </div>
                    <span class="badge bg-success px-3 py-1">${esc(d.status || 'Aktif')}</span>
                    <div class="small text-muted mt-1">No. Urut: <strong>#${esc(d.id)}</strong></div>
                </div>
                <div class="col-md-9">
                    <h5 class="fw-bold mb-1" style="color:#1f5c5e;">${esc(d.nama_pengajar)}</h5>
                    <p class="text-muted small mb-3">${esc(namaLembaga)} &bull; ${esc(d.spesialisasi)}</p>
                    <table class="table table-bordered mb-0">
                        <tr><th style="width:36%;background:#f8fafc;">Tempat, Tanggal Lahir</th><td>${esc(d.tempat_lahir)}, ${esc(d.tanggal_lahir)}</td></tr>
                        <tr><th style="background:#f8fafc;">Jenis Kelamin</th><td>${d.jenis_kelamin === 'P' ? 'Perempuan (Ustadzah)' : 'Laki-laki (Ustadz)'}</td></tr>
                        <tr><th style="background:#f8fafc;">Pendidikan Terakhir</th><td>${esc(d.pendidikan_terakhir)}</td></tr>
                        <tr><th style="background:#f8fafc;">Hafalan Al-Qur'an</th><td><strong>${esc(d.jumlah_hafalan_juz)} Juz</strong></td></tr>
                        <tr><th style="background:#f8fafc;">Kontak / WhatsApp</th><td>${esc(d.no_hp || '-')} ${d.email ? '(' + esc(d.email) + ')' : ''}</td></tr>
                        <tr><th style="background:#f8fafc;">Alamat Domisili</th><td>${esc(d.alamat || '-')}, ${esc(d.kota_alamat || '')}</td></tr>
                        <tr><th style="background:#f8fafc;">Tanggal Bergabung</th><td>${esc(d.tanggal_bergabung || '-')}</td></tr>
                        ${d.santri_id ? `<tr><th style="background:#eef7f5;color:#0f3d38;">Riwayat Alumni Santri</th><td><span class="badge bg-success me-1">Alumni Santri</span> NIS ${esc(d.alumni_nis || d.santri_id)} &bull; Angkatan ${esc(d.alumni_angkatan || '-')} (Tersinkron dengan Data Santri)</td></tr>` : ''}
                    </table>
                </div>
            </div>
        `;
    }

    document.querySelectorAll('.btn-detail-pengajar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-pengajar'));
            document.getElementById('detailPengajarBody').innerHTML = buildPgjHtml(d);
            modalDetailPgj.show();
        });
    });

    document.querySelectorAll('.btn-print-pengajar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-pengajar'));
            const w = window.open('', '_blank', 'width=820,height=650');
            w.document.write(`<!DOCTYPE html><html><head><title>Biodata Asatidzah - ${esc(d.nama_pengajar)}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>body{padding:30px;font-family:sans-serif;}.santri-photo-preview-box{width:130px;height:165px;border:2px solid #333;border-radius:6px;overflow:hidden;margin:0 auto;}.santri-photo-preview-box img{width:100%;height:100%;object-fit:cover;}</style>
                </head><body onload="setTimeout(()=>window.print(),400)">
                <div class="border-bottom border-2 pb-2 mb-4 text-center">
                    <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo" style="width:68px;height:68px;object-fit:contain;margin-bottom:6px;">
                    <h4 class="fw-bold mb-0">${esc(namaLembaga.toUpperCase())}</h4>
                    <small>Biodata Induk Pengajar / Asatidzah</small>
                </div>
                ${buildPgjHtml(d)}
                </body></html>`);
            w.document.close();
        });
    });

    // Hapus Pengajar
    document.querySelectorAll('.btn-hapus-pengajar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hp_id').value = this.getAttribute('data-id');
            document.getElementById('hp_nama').textContent = this.getAttribute('data-nama');
        });
    });

    // Edit & Hapus Halaqah
    document.querySelectorAll('.btn-edit-halaqah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-halaqah'));
            document.getElementById('eh_id').value       = d.id;
            document.getElementById('eh_kode').value     = d.kode_halaqah;
            document.getElementById('eh_nama').value     = d.nama_halaqah;
            document.getElementById('eh_pengajar').value = d.pengajar_id;
            document.getElementById('eh_ruangan').value  = d.ruangan;
            document.getElementById('eh_target').value   = d.target_program;
        });
    });

    document.querySelectorAll('.btn-hapus-halaqah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hh_id').value   = this.getAttribute('data-id');
            document.getElementById('hh_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
