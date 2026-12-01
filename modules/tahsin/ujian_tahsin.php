<?php
/**
 * FILE: modules/tahsin/ujian_tahsin.php
 * Modul Ujian Kenaikan Jilid Tahsin (Otomatisasi Jilid Asal -> Tujuan + Cetak Sertifikat + Card Besar Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Ujian Kenaikan Jilid Tahsin';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg  = '';
$alert_type = 'success';

$daftar_jilid = [
    'Iqra 1',
    'Iqra 2',
    'Iqra 3',
    'Iqra 4',
    'Iqra 5',
    'Iqra 6',
    'Pelancaran Baca Al-Qur\'an',
    'Talaqqi Al-Qur\'an',
    'Al-Qur\'an / Tajwid',
    'Al-Qur\'an / Gharib',
];

$nama_lembaga_default = "Rumah Qur'an Qurthuba";
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $nama_lembaga_default = $rl['nama_lembaga'] ?: $nama_lembaga_default;
}

// Proses CRUD Ujian Kenaikan Jilid
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id            = (int) ($_POST['id'] ?? 0);
        $santri_id     = (int) ($_POST['santri_id'] ?? 1);
        $penguji_id    = (int) ($_POST['penguji_id'] ?? 1);
        $tanggal_ujian = !empty($_POST['tanggal_ujian']) ? $_POST['tanggal_ujian'] : date('Y-m-d');
        $jilid_asal    = trim($_POST['jilid_asal'] ?? 'Iqra 1');
        $jilid_tujuan  = trim($_POST['jilid_tujuan'] ?? 'Iqra 2');

        $n1 = max(0, min(100, (int) ($_POST['nilai_makharijul_huruf'] ?? 88)));
        $n2 = max(0, min(100, (int) ($_POST['nilai_shifatul_huruf'] ?? 86)));
        $n3 = max(0, min(100, (int) ($_POST['nilai_ahkamul_huruf'] ?? 88)));
        $n4 = max(0, min(100, (int) ($_POST['nilai_mad_waqaf'] ?? 90)));

        $nilai_rata_rata = round(($n1 + $n2 + $n3 + $n4) / 4, 2);
        $keputusan       = ($_POST['keputusan'] ?? 'Naik Jilid') === 'Belum Naik / Mengulang' ? 'Belum Naik / Mengulang' : 'Naik Jilid';
        $catatan         = trim($_POST['catatan'] ?? '');

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO ujian_tahsin (santri_id, penguji_id, tanggal_ujian, jilid_asal, jilid_tujuan, nilai_makharijul_huruf, nilai_shifatul_huruf, nilai_ahkamul_huruf, nilai_mad_waqaf, nilai_rata_rata, keputusan, catatan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iisssiiiidss', $santri_id, $penguji_id, $tanggal_ujian, $jilid_asal, $jilid_tujuan, $n1, $n2, $n3, $n4, $nilai_rata_rata, $keputusan, $catatan);
            if (mysqli_stmt_execute($stmt)) {
                if ($keputusan === 'Naik Jilid') {
                    $naik_quran = in_array($jilid_tujuan, ['Talaqqi Al-Qur\'an', 'Al-Qur\'an / Gharib', 'Al-Qur\'an / Tajwid'], true);
                    if ($naik_quran) {
                        $up_s = mysqli_prepare($conn, "UPDATE santri SET jilid_tahsin=?, kategori_halaqah='Tahfidz Lanjutan', halaqah_id=2, kelompok_musyrif='Talaqqi Al-Qur\'an (Setoran)' WHERE id=?");
                    } else {
                        $up_s = mysqli_prepare($conn, "UPDATE santri SET jilid_tahsin=? WHERE id=?");
                    }
                    mysqli_stmt_bind_param($up_s, 'si', $jilid_tujuan, $santri_id);
                    mysqli_stmt_execute($up_s);
                    mysqli_stmt_close($up_s);
                }
                $alert_msg = "Data ujian kenaikan jilid berhasil disimpan! Nilai rata-rata: $nilai_rata_rata ($keputusan).";
            } else {
                $alert_msg  = 'Gagal menyimpan ujian tahsin: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE ujian_tahsin SET santri_id=?, penguji_id=?, tanggal_ujian=?, jilid_asal=?, jilid_tujuan=?, nilai_makharijul_huruf=?, nilai_shifatul_huruf=?, nilai_ahkamul_huruf=?, nilai_mad_waqaf=?, nilai_rata_rata=?, keputusan=?, catatan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'iisssiiiidssi', $santri_id, $penguji_id, $tanggal_ujian, $jilid_asal, $jilid_tujuan, $n1, $n2, $n3, $n4, $nilai_rata_rata, $keputusan, $catatan, $id);
            if (mysqli_stmt_execute($stmt)) {
                if ($keputusan === 'Naik Jilid') {
                    $naik_quran = in_array($jilid_tujuan, ['Talaqqi Al-Qur\'an', 'Al-Qur\'an / Gharib', 'Al-Qur\'an / Tajwid'], true);
                    if ($naik_quran) {
                        $up_s = mysqli_prepare($conn, "UPDATE santri SET jilid_tahsin=?, kategori_halaqah='Tahfidz Lanjutan', halaqah_id=2, kelompok_musyrif='Talaqqi Al-Qur\'an (Setoran)' WHERE id=?");
                    } else {
                        $up_s = mysqli_prepare($conn, "UPDATE santri SET jilid_tahsin=? WHERE id=?");
                    }
                    mysqli_stmt_bind_param($up_s, 'si', $jilid_tujuan, $santri_id);
                    mysqli_stmt_execute($up_s);
                    mysqli_stmt_close($up_s);
                }
                $alert_msg = 'Data ujian kenaikan jilid berhasil diperbarui!';
            } else {
                $alert_msg  = 'Gagal memperbarui ujian tahsin: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM ujian_tahsin WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data ujian kenaikan jilid berhasil dihapus!';
    }
}

// Daftar Santri & Pengajar
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nama_santri, jilid_tahsin, pengajar_id FROM santri s WHERE status_santri='Aktif' $where_ortu ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$list_pengajar = [];
$res_p = mysqli_query($conn, "SELECT id, nama_pengajar FROM pengajar WHERE status='Aktif' ORDER BY nama_pengajar ASC");
while ($r = mysqli_fetch_assoc($res_p)) {
    $list_pengajar[] = $r;
}

// Statistik Ringkas Ujian Tahsin
$jml_naik      = hitung_total($conn, "SELECT COUNT(*) FROM ujian_tahsin ut JOIN santri s ON ut.santri_id = s.id WHERE ut.keputusan='Naik Jilid' $where_ortu", 0);
$jml_mengulang = hitung_total($conn, "SELECT COUNT(*) FROM ujian_tahsin ut JOIN santri s ON ut.santri_id = s.id WHERE ut.keputusan='Belum Naik / Mengulang' $where_ortu", 0);
$total_ujian   = $jml_naik + $jml_mengulang;
$rata_nilai_uj = 0.0;
$res_avg = mysqli_query($conn, "SELECT AVG(ut.nilai_rata_rata) FROM ujian_tahsin ut JOIN santri s ON ut.santri_id = s.id WHERE 1=1 $where_ortu");
if ($res_avg && $ra = mysqli_fetch_row($res_avg)) {
    $rata_nilai_uj = round((float) $ra[0], 1);
}

// Filter Parameter
$filter_keputusan = trim($_GET['keputusan'] ?? '');
$filter_jilid     = trim($_GET['jilid_tujuan'] ?? '');

$where_parts = ["1=1"];
if ($role === 'orang_tua') {
    $where_parts[] = "s.id_user_orang_tua = $user_id";
}
if (in_array($filter_keputusan, ['Naik Jilid', 'Belum Naik / Mengulang'], true)) {
    $where_parts[] = "ut.keputusan = '" . mysqli_real_escape_string($conn, $filter_keputusan) . "'";
}
if (in_array($filter_jilid, $daftar_jilid, true)) {
    $where_parts[] = "ut.jilid_tujuan = '" . mysqli_real_escape_string($conn, $filter_jilid) . "'";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

$sql_ujian = "SELECT ut.*, s.nama_santri, s.foto, s.jenis_kelamin, p.nama_pengajar AS nama_penguji
              FROM ujian_tahsin ut
              JOIN santri s ON ut.santri_id = s.id
              LEFT JOIN pengajar p ON ut.penguji_id = p.id
              $where_sql
              ORDER BY ut.tanggal_ujian DESC, ut.id DESC";
$res_ujian = mysqli_query($conn, $sql_ujian);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-graduation-cap me-2" style="color:#236a6e;"></i>Ujian Kenaikan Jilid Tahsin
        </h3>
        <div class="text-muted">Evaluasi kelayakan kenaikan jilid Qurtuba menuju Al-Qur'an — otomatis memperbarui tingkat jilid santri saat lulus</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewUjianTahsin">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Ujian Kenaikan Jilid
        </button>
        <?php endif; ?>
        <a href="ujian_tahsin.php" class="btn btn-outline-siata-teal">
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

<!-- 4 CARD STATISTIK BESAR & GAGAH -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#236a6e;">
            <div>
                <div class="siata-kpi-title">Total Ujian Tahsin</div>
                <div class="siata-kpi-value"><?= $total_ujian ?></div>
                <div class="siata-kpi-sub">Ujian kenaikan tercatat</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Lulus / Naik Jilid</div>
                <div class="siata-kpi-value text-success"><?= $jml_naik ?></div>
                <div class="siata-kpi-sub">Otomatis naik tingkat</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-award"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Belum Naik / Ulang</div>
                <div class="siata-kpi-value text-danger"><?= $jml_mengulang ?></div>
                <div class="siata-kpi-sub">Perlu pemantapan jilid</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-rotate-right"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Rata-Rata Nilai Ujian</div>
                <div class="siata-kpi-value" style="color:#236a6e;"><?= $rata_nilai_uj ?></div>
                <div class="siata-kpi-sub">Sesuai rubrik Iqra / Al-Qur'an</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-star"></i>
            </div>
        </div>
    </div>
</div>

<!-- CARD FILTER LEGA -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="ujian_tahsin.php" class="status-pill-link <?= $filter_keputusan === '' ? 'active' : '' ?>">
                Semua <span class="badge bg-secondary rounded-pill"><?= $total_ujian ?></span>
            </a>
            <a href="ujian_tahsin.php?keputusan=<?= urlencode('Naik Jilid') ?>"
               class="status-pill-link <?= $filter_keputusan === 'Naik Jilid' ? 'active' : '' ?>">
                Naik Jilid <span class="badge bg-success rounded-pill"><?= $jml_naik ?></span>
            </a>
            <a href="ujian_tahsin.php?keputusan=<?= urlencode('Belum Naik / Mengulang') ?>"
               class="status-pill-link <?= $filter_keputusan === 'Belum Naik / Mengulang' ? 'active' : '' ?>">
                Mengulang <span class="badge bg-danger rounded-pill"><?= $jml_mengulang ?></span>
            </a>
        </div>
    </div>

    <form method="GET" action="ujian_tahsin.php" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label mb-1">Jilid Tujuan</label>
            <select name="jilid_tujuan" class="form-select">
                <option value="">-- Semua Jilid Tujuan --</option>
                <?php foreach ($daftar_jilid as $jld): ?>
                    <option value="<?= e($jld) ?>" <?= ($filter_jilid === $jld) ? 'selected' : '' ?>><?= e($jld) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label mb-1">Keputusan Ujian</label>
            <select name="keputusan" class="form-select">
                <option value="">-- Semua Keputusan --</option>
                <option value="Naik Jilid" <?= $filter_keputusan === 'Naik Jilid' ? 'selected' : '' ?>>Naik Jilid</option>
                <option value="Belum Naik / Mengulang" <?= $filter_keputusan === 'Belum Naik / Mengulang' ? 'selected' : '' ?>>Belum Naik / Mengulang</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="ujian_tahsin.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL BERSIH & LEGA HASIL UJIAN KENAIKAN JILID -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Santri &amp; Penguji</th>
                    <th>Kenaikan Tingkat / Jilid</th>
                    <th class="text-center">Rincian Nilai (M/S/A/W)</th>
                    <th class="text-center">Rata-Rata</th>
                    <th>Keputusan</th>
                    <th class="text-center" style="width: 155px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_ujian)): ?>
                <?php
                    $foto_url = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $tgl_fmt  = !empty($row['tanggal_ujian']) ? date('d-m-Y', strtotime($row['tanggal_ujian'])) : '-';
                    $is_naik  = ($row['keputusan'] === 'Naik Jilid');
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td class="fw-semibold text-nowrap"><?= e($tgl_fmt) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-photo-thumb">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b; font-size:1rem;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-muted"><i class="fa-solid fa-user-check me-1"></i>Penguji: <?= e($row['nama_penguji'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="badge bg-secondary px-2 py-1"><?= e($row['jilid_asal']) ?></span>
                            <i class="fa-solid fa-arrow-right text-success"></i>
                            <span class="badge bg-primary px-2 py-1"><?= e($row['jilid_tujuan']) ?></span>
                        </div>
                        <?php if (!empty($row['catatan'])): ?>
                            <small class="text-muted d-block mt-1"><i class="fa-regular fa-comment-dots me-1"></i><?= e($row['catatan']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-light text-dark border px-2 py-1">
                            <?= (int) $row['nilai_makharijul_huruf'] ?> / <?= (int) $row['nilai_shifatul_huruf'] ?> / <?= (int) $row['nilai_ahkamul_huruf'] ?> / <?= (int) $row['nilai_mad_waqaf'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="fs-5 fw-bold" style="color:#236a6e;"><?= number_format((float) $row['nilai_rata_rata'], 1) ?></span>
                    </td>
                    <td>
                        <span class="badge <?= $is_naik ? 'bg-success' : 'bg-danger' ?> px-3 py-2">
                            <i class="fa-solid <?= $is_naik ? 'fa-check-circle' : 'fa-rotate-right' ?> me-1"></i><?= e($row['keputusan']) ?>
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-print btn-print-ujtahsin"
                                    data-ujtahsin='<?= e(json_encode($row)) ?>'
                                    title="Cetak Syahadah / Surat Kenaikan Jilid">
                                <i class="fa-solid fa-print"></i>
                            </button>
                            <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-ujtahsin"
                                    data-ujtahsin='<?= e(json_encode($row)) ?>'
                                    title="Edit Nilai Ujian">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-ujtahsin"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusUjianTahsin"
                                    title="Hapus Data Ujian">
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

<!-- MODAL BESAR & LEGA: OTOMATIS JILID ASAL -> JILID TUJUAN & RATA-RATA NILAI -->
<div class="modal fade" id="modalFormUjianTahsin" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="ujian_tahsin.php" id="formUjianTahsin">
                <input type="hidden" name="aksi" id="utj_aksi" value="tambah">
                <input type="hidden" name="id" id="utj_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="utjModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>Input Nilai Ujian Kenaikan Jilid Tahsin
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <!-- Card Kiri: Peserta & Kenaikan Jilid Otomatis -->
                        <div class="col-lg-6">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-user-graduate me-2" style="color:#236a6e;"></i>1. Peserta &amp; Kenaikan Tingkat Jilid
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="quran-live-banner mb-4" id="utj_preview_banner">
                                        <i class="fa-solid fa-graduation-cap me-2"></i>Kenaikan Jilid Tahsin
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label">Nama Santri <span class="text-danger">*</span></label>
                                            <select name="santri_id" id="utj_santri" class="form-select" required>
                                                <?php foreach ($list_santri as $s): ?>
                                                    <option value="<?= (int) $s['id'] ?>"
                                                            data-pengajar="<?= (int) $s['pengajar_id'] ?>"
                                                            data-jilid="<?= e($s['jilid_tahsin']) ?>">
                                                        <?= e($s['nama_santri']) ?> (Saat ini: <?= e($s['jilid_tahsin']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label">Penguji Tahsin</label>
                                            <select name="penguji_id" id="utj_penguji" class="form-select" required>
                                                <?php foreach ($list_pengajar as $p): ?>
                                                    <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Tanggal Ujian</label>
                                            <input type="date" name="tanggal_ujian" id="utj_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Jilid Asal (Saat Ini)</label>
                                            <select name="jilid_asal" id="utj_asal" class="form-select fw-semibold" required>
                                                <?php foreach ($daftar_jilid as $j): ?>
                                                    <option value="<?= e($j) ?>"><?= e($j) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Jilid Tujuan (Naik Ke)</label>
                                            <select name="jilid_tujuan" id="utj_tujuan" class="form-select fw-bold text-primary" required>
                                                <?php foreach ($daftar_jilid as $j): ?>
                                                    <option value="<?= e($j) ?>"><?= e($j) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Kanan: Komponen Penilaian & Keputusan Otomatis (Dinamis per Materi) -->
                        <div class="col-lg-6">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header d-flex justify-content-between align-items-center flex-wrap gap-1">
                                    <span><i class="fa-solid fa-clipboard-check me-2" style="color:#236a6e;"></i>2. Komponen Nilai &amp; Keputusan Kelulusan</span>
                                    <span class="badge bg-info-subtle text-dark border" id="utj_rubrik_badge" style="font-size:0.74rem;">Rubrik Penilaian</span>
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label" id="lbl_utj_n1">1. Pengenalan Huruf Hijaiyah (0–100)</label>
                                            <input type="number" name="nilai_makharijul_huruf" id="utj_n1" class="form-control" value="88" min="0" max="100" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" id="lbl_utj_n2">2. Ketepatan Harakat (0–100)</label>
                                            <input type="number" name="nilai_shifatul_huruf" id="utj_n2" class="form-control" value="86" min="0" max="100" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" id="lbl_utj_n3">3. Makhraj Dasar (0–100)</label>
                                            <input type="number" name="nilai_ahkamul_huruf" id="utj_n3" class="form-control" value="88" min="0" max="100" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" id="lbl_utj_n4">4. Kelancaran Sambung (0–100)</label>
                                            <input type="number" name="nilai_mad_waqaf" id="utj_n4" class="form-control" value="90" min="0" max="100" required>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Rata-Rata Otomatis</label>
                                            <input type="text" id="utj_rata_display" class="form-control bg-light fw-bold fs-5 text-center" value="88.0" readonly>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label">Keputusan Kelulusan</label>
                                            <select name="keputusan" id="utj_keputusan" class="form-select fw-bold">
                                                <option value="Naik Jilid" id="utj_opt_lulus">Naik Jilid (Lulus &ge; 75)</option>
                                                <option value="Belum Naik / Mengulang" id="utj_opt_ulang">Belum Naik / Mengulang (&lt; 75)</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Catatan Penguji <span class="text-muted fw-normal">(Opsional)</span></label>
                                            <textarea name="catatan" id="utj_catatan" class="form-control" rows="2" placeholder="Contoh: Alhamdulillah lulus dengan baik, lanjut ke tingkat berikutnya..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Hasil Ujian</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS UJIAN TAHSIN -->
<div class="modal fade" id="modalHapusUjianTahsin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="ujian_tahsin.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hut2_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Data Ujian</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus data ujian kenaikan jilid:</p>
                    <h6 class="fw-bold text-danger" id="hut2_nama"></h6>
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
    const daftarJilid = <?= json_encode($daftar_jilid) ?>;
    const namaLembaga = <?= json_encode($nama_lembaga_default) ?>;
    const logoLembaga = <?= json_encode(logo_lembaga_url()) ?>;
    const modalEl = document.getElementById('modalFormUjianTahsin');
    const modalUtj = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formUtj  = document.getElementById('formUjianTahsin');

    const selSantri = document.getElementById('utj_santri');
    const selPenguji = document.getElementById('utj_penguji');
    const selAsal   = document.getElementById('utj_asal');
    const selTujuan = document.getElementById('utj_tujuan');
    const bannerEl  = document.getElementById('utj_preview_banner');

    function updateBanner() {
        if (!bannerEl) return;
        bannerEl.innerHTML =
            '<i class="fa-solid fa-graduation-cap me-2"></i>' +
            'Ujian Kenaikan: <strong>' + (selAsal.value || '-') + '</strong> ' +
            '<i class="fa-solid fa-arrow-right mx-2"></i> ' +
            '<strong class="text-primary">' + (selTujuan.value || '-') + '</strong>';
    }

    function autoNextJilid(currentJilid) {
        const idx = daftarJilid.indexOf(currentJilid);
        if (idx >= 0 && idx < daftarJilid.length - 1) {
            return daftarJilid[idx + 1];
        }
        return daftarJilid[daftarJilid.length - 1];
    }

    // Rubrik Penilaian Dinamis sesuai Tingkatan Materi Tahsin
    function getRubrikTahsin(jilid) {
        const j = (jilid || '').trim();
        if (j === 'Iqra 1' || j === 'Iqra 2') {
            return {
                badge: 'Iqra 1–2 · KKM 75',
                kkm: 75,
                labels: ['Pengenalan Huruf Hijaiyah', 'Ketepatan Harakat', 'Makhraj Dasar', 'Kelancaran Sambung'],
                lulus: 'Naik Jilid (Lulus ≥ 75)',
                ulang: 'Belum Naik / Mengulang (< 75)'
            };
        }
        if (j === 'Iqra 3' || j === 'Iqra 4' || j === 'Iqra 5' || j === 'Iqra 6') {
            return {
                badge: 'Iqra 3–6 · KKM 78',
                kkm: 78,
                labels: ['Mad / Panjang-Pendek', 'Tanwin, Sukun & Tasydid', 'Hukum Nun/Mim & Qalqalah', 'Kelancaran & Ketartilan'],
                lulus: 'Naik Jilid (Lulus ≥ 78)',
                ulang: 'Belum Naik / Mengulang (< 78)'
            };
        }
        if (j === "Pelancaran Baca Al-Qur'an") {
            return {
                badge: 'Pelancaran Al-Qur\'an · KKM 80',
                kkm: 80,
                labels: ['Kelancaran & Tartil', 'Makharijul Huruf', 'Mad & Ghunnah', "Waqaf & Ibtida' Dasar"],
                lulus: "Naik ke Talaqqi Al-Qur'an (≥ 80)",
                ulang: 'Belum Naik / Mengulang (< 80)'
            };
        }
        return {
            badge: "Talaqqi / Tajwid / Gharib · KKM 82",
            kkm: 82,
            labels: ['Makharijul Huruf', 'Shifatul Huruf', 'Ahkamul Huruf & Gharib', "Mad, Waqaf & Ibtida'"],
            lulus: 'Lulus / Naik Tingkat (≥ 82)',
            ulang: 'Belum Lulus / Mengulang (< 82)'
        };
    }

    function applyRubrikTahsin(jilid) {
        const rb = getRubrikTahsin(jilid);
        const badge = document.getElementById('utj_rubrik_badge');
        if (badge) badge.textContent = rb.badge;
        rb.labels.forEach(function (lbl, idx) {
            const el = document.getElementById('lbl_utj_n' + (idx + 1));
            if (el) el.textContent = (idx + 1) + '. ' + lbl + ' (0–100)';
        });
        const optL = document.getElementById('utj_opt_lulus');
        const optU = document.getElementById('utj_opt_ulang');
        if (optL) optL.textContent = rb.lulus;
        if (optU) optU.textContent = rb.ulang;
    }

    function autoFillFromSantri() {
        if (!selSantri) return;
        const opt = selSantri.options[selSantri.selectedIndex];
        if (opt && opt.dataset.pengajar && selPenguji) {
            selPenguji.value = opt.dataset.pengajar;
        }
        if (document.getElementById('utj_aksi').value === 'tambah' && opt) {
            const jAsal = opt.dataset.jilid || 'Iqra 1';
            selAsal.value   = daftarJilid.includes(jAsal) ? jAsal : 'Iqra 1';
            selTujuan.value = autoNextJilid(selAsal.value);
        }
        applyRubrikTahsin(selAsal.value);
        hitungRataUjianTahsin();
        updateBanner();
    }

    if (selSantri) selSantri.addEventListener('change', autoFillFromSantri);
    if (selAsal) {
        selAsal.addEventListener('change', function () {
            selTujuan.value = autoNextJilid(this.value);
            applyRubrikTahsin(this.value);
            hitungRataUjianTahsin();
            updateBanner();
        });
    }
    if (selTujuan) selTujuan.addEventListener('change', updateBanner);

    // Kalkulasi otomatis Rata-rata & Keputusan berdasarkan KKM rubrik materi aktif
    function hitungRataUjianTahsin() {
        const n1 = parseFloat(document.getElementById('utj_n1').value) || 0;
        const n2 = parseFloat(document.getElementById('utj_n2').value) || 0;
        const n3 = parseFloat(document.getElementById('utj_n3').value) || 0;
        const n4 = parseFloat(document.getElementById('utj_n4').value) || 0;
        const avg = ((n1 + n2 + n3 + n4) / 4).toFixed(1);
        const rb = getRubrikTahsin(selAsal ? selAsal.value : '');
        document.getElementById('utj_rata_display').value = avg;
        document.getElementById('utj_keputusan').value = (parseFloat(avg) >= rb.kkm) ? 'Naik Jilid' : 'Belum Naik / Mengulang';
    }

    ['utj_n1', 'utj_n2', 'utj_n3', 'utj_n4'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', hitungRataUjianTahsin);
    });

    const btnNew = document.getElementById('btnOpenNewUjianTahsin');
    if (btnNew && modalUtj) {
        btnNew.addEventListener('click', function () {
            formUtj.reset();
            document.getElementById('utj_aksi').value = 'tambah';
            document.getElementById('utj_id').value   = '0';
            document.getElementById('utjModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Input Nilai Ujian Kenaikan Jilid Tahsin';
            autoFillFromSantri();
            hitungRataUjianTahsin();
            modalUtj.show();
        });
    }

    document.querySelectorAll('.btn-edit-ujtahsin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-ujtahsin'));
            document.getElementById('utj_aksi').value      = 'edit';
            document.getElementById('utj_id').value        = d.id;
            document.getElementById('utjModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Ujian Kenaikan Jilid';
            document.getElementById('utj_santri').value    = d.santri_id;
            document.getElementById('utj_penguji').value   = d.penguji_id;
            document.getElementById('utj_tgl').value       = d.tanggal_ujian;
            document.getElementById('utj_asal').value      = d.jilid_asal;
            document.getElementById('utj_tujuan').value    = d.jilid_tujuan;
            document.getElementById('utj_n1').value        = d.nilai_makharijul_huruf;
            document.getElementById('utj_n2').value        = d.nilai_shifatul_huruf;
            document.getElementById('utj_n3').value        = d.nilai_ahkamul_huruf;
            document.getElementById('utj_n4').value        = d.nilai_mad_waqaf;
            document.getElementById('utj_rata_display').value = parseFloat(d.nilai_rata_rata).toFixed(1);
            document.getElementById('utj_keputusan').value = d.keputusan;
            document.getElementById('utj_catatan').value   = d.catatan || '';
            applyRubrikTahsin(d.jilid_asal);
            updateBanner();
            modalUtj.show();
        });
    });

    document.querySelectorAll('.btn-hapus-ujtahsin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hut2_id').value = this.getAttribute('data-id');
            document.getElementById('hut2_nama').textContent = this.getAttribute('data-nama');
        });
    });

    // Cetak Syahadah / Surat Kenaikan Jilid
    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    document.querySelectorAll('.btn-print-ujtahsin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-ujtahsin'));
            const rb = getRubrikTahsin(d.jilid_asal);
            const w = window.open('', '_blank', 'width=860,height=650');
            w.document.write(`<!DOCTYPE html><html><head><title>Syahadah Kenaikan Jilid - ${esc(d.nama_santri)}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>body{padding:36px;font-family:sans-serif;}.cert-box{border:4px double #1f5c5e;padding:34px;border-radius:10px;}</style>
                </head><body onload="setTimeout(()=>window.print(),400)">
                <div class="cert-box text-center">
                    <img src="${esc(logoLembaga)}" alt="Logo" style="width:76px;height:76px;object-fit:contain;margin-bottom:8px;">
                    <h4 class="fw-bold mb-1" style="color:#1f5c5e;">${esc(namaLembaga.toUpperCase())}</h4>
                    <div class="text-muted mb-4">SYAHADAH UJIAN KENAIKAN TINGKAT TAHSIN</div>
                    <p class="mb-1">Diberikan kepada santri:</p>
                    <h3 class="fw-bold text-uppercase my-2">${esc(d.nama_santri)}</h3>
                    <p class="mb-3">Telah mengikuti Ujian Kenaikan Tingkat dari <strong>${esc(d.jilid_asal)}</strong> menuju <strong>${esc(d.jilid_tujuan)}</strong> pada tanggal <strong>${esc(d.tanggal_ujian)}</strong></p>
                    <div class="row justify-content-center my-3">
                        <div class="col-11">
                            <table class="table table-bordered">
                                <tr><th>${esc(rb.labels[0])}</th><th>${esc(rb.labels[1])}</th><th>${esc(rb.labels[2])}</th><th>${esc(rb.labels[3])}</th><th>Rata-Rata</th><th>Keputusan</th></tr>
                                <tr>
                                    <td>${esc(d.nilai_makharijul_huruf)}</td>
                                    <td>${esc(d.nilai_shifatul_huruf)}</td>
                                    <td>${esc(d.nilai_ahkamul_huruf)}</td>
                                    <td>${esc(d.nilai_mad_waqaf)}</td>
                                    <td class="fw-bold fs-5">${esc(d.nilai_rata_rata)}</td>
                                    <td class="fw-bold">${esc(d.keputusan)}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <p class="small text-muted mb-4">Catatan Penguji: ${esc(d.catatan || '-')}</p>
                    <div class="mt-4">Penguji Tahsin,<br><br><br><strong>${esc(d.nama_penguji || '-')}</strong></div>
                </div>
                </body></html>`);
            w.document.close();
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
