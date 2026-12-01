<?php
/**
 * FILE: modules/tahfidz/target_tahfidz.php
 * Modul Penetapan & Monitoring Target Tahfidz Santri (Desain Proporsional & Lega Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Target Tahfidz Santri';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg  = '';
$alert_type = 'success';

$daftar_status_target = ['Tercapai', 'Proses', 'Belum Tercapai'];

// Proses CRUD Target Tahfidz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id               = (int) ($_POST['id'] ?? 0);
        $santri_id        = (int) ($_POST['santri_id'] ?? 1);
        $semester         = ($_POST['semester'] ?? 'Ganjil') === 'Genap' ? 'Genap' : 'Ganjil';
        $tahun_ajaran     = trim($_POST['tahun_ajaran'] ?? '2025/2026') ?: '2025/2026';
        $juz_target       = trim($_POST['juz_target'] ?? 'Juz 30') ?: 'Juz 30';
        $target_halaman   = max(1, (int) ($_POST['target_halaman'] ?? 20));
        $tercapai_halaman = max(0, (int) ($_POST['tercapai_halaman'] ?? 0));
        $batas_waktu      = !empty($_POST['batas_waktu']) ? $_POST['batas_waktu'] : date('Y-12-20');
        $keterangan       = trim($_POST['keterangan'] ?? '');

        $persentase_capaian = min(100, round(($tercapai_halaman / $target_halaman) * 100, 2));
        if ($persentase_capaian >= 100) {
            $status_target = 'Tercapai';
        } elseif ($persentase_capaian > 0) {
            $status_target = 'Proses';
        } else {
            $status_target = 'Belum Tercapai';
        }

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO target_tahfidz (santri_id, semester, tahun_ajaran, juz_target, target_halaman, tercapai_halaman, persentase_capaian, batas_waktu, status_target, keterangan) VALUES (?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'isssiidsss', $santri_id, $semester, $tahun_ajaran, $juz_target, $target_halaman, $tercapai_halaman, $persentase_capaian, $batas_waktu, $status_target, $keterangan);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Target tahfidz santri berhasil ditambahkan!';
            } else {
                $alert_msg  = 'Gagal menyimpan target: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE target_tahfidz SET santri_id=?, semester=?, tahun_ajaran=?, juz_target=?, target_halaman=?, tercapai_halaman=?, persentase_capaian=?, batas_waktu=?, status_target=?, keterangan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'isssiidsssi', $santri_id, $semester, $tahun_ajaran, $juz_target, $target_halaman, $tercapai_halaman, $persentase_capaian, $batas_waktu, $status_target, $keterangan, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Target tahfidz santri berhasil diperbarui!';
            } else {
                $alert_msg  = 'Gagal memperbarui target: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM target_tahfidz WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data target tahfidz berhasil dihapus!';
    }
}

// Daftar Santri Aktif & Halaqah untuk Modal & Filter
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nis, nama_santri, target_juz FROM santri WHERE status_santri='Aktif' ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$list_halaqah = [];
$res_h = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
while ($rh = mysqli_fetch_assoc($res_h)) {
    $list_halaqah[] = $rh;
}

// Rekap Jumlah Status Target & Rata-Rata Capaian
$base_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$target_counts = array_fill_keys($daftar_status_target, 0);
$total_target_all = 0;
$res_cnt = mysqli_query($conn, "SELECT t.status_target, COUNT(*) AS jml FROM target_tahfidz t JOIN santri s ON t.santri_id = s.id WHERE 1=1 $base_ortu GROUP BY t.status_target");
if ($res_cnt) {
    while ($rc = mysqli_fetch_assoc($res_cnt)) {
        $sk = $rc['status_target'];
        $jk = (int) $rc['jml'];
        $total_target_all += $jk;
        if (isset($target_counts[$sk])) {
            $target_counts[$sk] += $jk;
        }
    }
}

$rata_capaian = 0.0;
$res_avg = mysqli_query($conn, "SELECT AVG(t.persentase_capaian) FROM target_tahfidz t JOIN santri s ON t.santri_id = s.id WHERE 1=1 $base_ortu");
if ($res_avg && $r_avg = mysqli_fetch_row($res_avg)) {
    $rata_capaian = round((float) $r_avg[0], 1);
}

// Filter Parameter
$filter_status   = trim($_GET['status'] ?? '');
$filter_semester = trim($_GET['semester'] ?? '');
$filter_halaqah  = (int) ($_GET['halaqah_id'] ?? 0);

$where_clauses = ["1=1"];
if ($role === 'orang_tua') {
    $where_clauses[] = "s.id_user_orang_tua = $user_id";
}
if (in_array($filter_status, $daftar_status_target, true)) {
    $where_clauses[] = "t.status_target = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
}
if (in_array($filter_semester, ['Ganjil', 'Genap'], true)) {
    $where_clauses[] = "t.semester = '" . mysqli_real_escape_string($conn, $filter_semester) . "'";
}
if ($filter_halaqah > 0) {
    $where_clauses[] = "s.halaqah_id = " . $filter_halaqah;
}
$where_sql = implode(' AND ', $where_clauses);

$sql_target = "SELECT t.*, s.nis, s.nama_santri, s.foto, s.jenis_kelamin, h.nama_halaqah
               FROM target_tahfidz t
               JOIN santri s ON t.santri_id = s.id
               LEFT JOIN halaqah h ON s.halaqah_id = h.id
               WHERE $where_sql
               ORDER BY t.id DESC";
$res_target = mysqli_query($conn, $sql_target);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-bullseye me-2" style="color:#236a6e;"></i>Target Tahfidz &amp; Persentase Capaian
        </h3>
        <div class="text-muted">Perencanaan target hafalan semester dan pemantauan realisasi capaian halaman santri</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewTarget">
            <i class="fa-solid fa-circle-plus me-2"></i>New Target Tahfidz
        </button>
        <?php endif; ?>
        <a href="target_tahfidz.php" class="btn btn-outline-siata-teal">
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

<!-- 4 KARTU RINGKASAN CAPAIAN TARGET BESAR & GAGAH -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#236a6e;">
            <div>
                <div class="siata-kpi-title">Total Target Aktif</div>
                <div class="siata-kpi-value"><?= $total_target_all ?></div>
                <div class="siata-kpi-sub">Rencana target terdaftar</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-bullseye"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Tercapai (100%)</div>
                <div class="siata-kpi-value text-success"><?= (int) $target_counts['Tercapai'] ?></div>
                <div class="siata-kpi-sub">Tuntas sesuai target</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#2563eb;">
            <div>
                <div class="siata-kpi-title">Dalam Proses</div>
                <div class="siata-kpi-value text-primary"><?= (int) $target_counts['Proses'] ?></div>
                <div class="siata-kpi-sub">Berjalan semester ini</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div class="w-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="siata-kpi-title mb-0">Rata-Rata Capaian</span>
                    <span class="fs-3 fw-bold text-success"><?= $rata_capaian ?>%</span>
                </div>
                <div class="progress my-2" style="height: 12px;">
                    <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" style="width: <?= min(100, $rata_capaian) ?>%"></div>
                </div>
                <div class="siata-kpi-sub">Realisasi seluruh santri</div>
            </div>
        </div>
    </div>
</div>

<!-- FILTER PILLS STATUS & DROPDOWN -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="target_tahfidz.php" class="status-pill-link <?= $filter_status === '' ? 'active' : '' ?>">
                Semua <span class="badge bg-secondary rounded-pill"><?= $total_target_all ?></span>
            </a>
            <?php
            $t_badges = [
                'Tercapai'       => 'bg-success',
                'Proses'         => 'bg-primary',
                'Belum Tercapai' => 'bg-secondary',
            ];
            foreach ($daftar_status_target as $st):
            ?>
            <a href="target_tahfidz.php?status=<?= urlencode($st) ?>"
               class="status-pill-link <?= $filter_status === $st ? 'active' : '' ?>">
                <?= e($st) ?>
                <span class="badge <?= $t_badges[$st] ?> rounded-pill"><?= (int) ($target_counts[$st] ?? 0) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" action="target_tahfidz.php" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label class="form-label mb-1">Kelompok Halaqah</label>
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
            <label class="form-label mb-1">Semester</label>
            <select name="semester" class="form-select">
                <option value="">-- Semua Semester --</option>
                <option value="Ganjil" <?= $filter_semester === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                <option value="Genap" <?= $filter_semester === 'Genap' ? 'selected' : '' ?>>Genap</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Status Target</label>
            <select name="status" class="form-select">
                <option value="">-- Semua --</option>
                <?php foreach ($daftar_status_target as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="target_tahfidz.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL UTAMA TARGET TAHFIDZ GAYA SIATA -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Santri</th>
                    <th>Periode</th>
                    <th>Target Juz</th>
                    <th class="text-center">Realisasi Halaman</th>
                    <th style="width: 230px;">Progres Capaian</th>
                    <th>Batas Waktu</th>
                    <th>Status</th>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <th class="text-center" style="width: 115px;">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_target)): ?>
                <?php
                    $pct = (float) $row['persentase_capaian'];
                    $bar_color = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-info' : 'bg-warning');
                    $badge_st  = match ($row['status_target']) {
                        'Tercapai' => 'bg-success',
                        'Proses'   => 'bg-primary',
                        default    => 'bg-secondary',
                    };
                    $foto_url  = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $batas_fmt = !empty($row['batas_waktu']) ? date('d-m-Y', strtotime($row['batas_waktu'])) : '-';
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-photo-thumb" style="width:46px;height:58px;">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-success fw-medium"><?= e($row['nama_halaqah'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= e($row['tahun_ajaran']) ?></div>
                        <span class="badge bg-light text-dark border mt-1"><?= e($row['semester']) ?></span>
                    </td>
                    <td class="fw-bold" style="color:#236a6e;"><?= e($row['juz_target']) ?></td>
                    <td class="text-center">
                        <span class="fs-6 fw-bold text-dark"><?= (int) $row['tercapai_halaman'] ?></span>
                        <span class="text-muted">/ <?= (int) $row['target_halaman'] ?> Hal</span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height: 12px;">
                                <div class="progress-bar <?= $bar_color ?>" role="progressbar" style="width: <?= min(100, $pct) ?>%"></div>
                            </div>
                            <span class="fw-bold text-dark"><?= number_format($pct, 0) ?>%</span>
                        </div>
                        <?php if (!empty($row['keterangan'])): ?>
                            <small class="text-muted d-block mt-1"><?= e($row['keterangan']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="fw-medium text-nowrap"><?= e($batas_fmt) ?></td>
                    <td><span class="badge <?= $badge_st ?> px-3 py-1"><?= e($row['status_target']) ?></span></td>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-target"
                                    data-target='<?= e(json_encode($row)) ?>'
                                    title="Edit Target & Capaian">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-target"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusTarget"
                                    title="Hapus Target">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL FORM TARGET TAHFIDZ (TAMBAH & EDIT GAYA SIATA) -->
<div class="modal fade" id="modalFormTarget" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="target_tahfidz.php" id="formTargetTahfidz">
                <input type="hidden" name="aksi" id="trg_aksi" value="tambah">
                <input type="hidden" name="id" id="trg_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="trgModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>New Target Tahfidz
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="siata-wizard-box mb-3">
                        <div class="siata-wizard-box-header">Data Santri &amp; Periode Semester</div>
                        <div class="siata-wizard-box-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">Pilih Santri <span class="text-danger">*</span></label>
                                    <select name="santri_id" id="trg_santri" class="form-select" required>
                                        <?php foreach ($list_santri as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>">#<?= (int) $s['id'] ?> — <?= e($s['nama_santri']) ?> (Target Induk: <?= (int) $s['target_juz'] ?> Juz)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tahun Ajaran</label>
                                    <input type="text" name="tahun_ajaran" id="trg_ta" class="form-control" value="2025/2026" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Semester</label>
                                    <select name="semester" id="trg_sem" class="form-select">
                                        <option value="Ganjil">Ganjil</option>
                                        <option value="Genap" selected>Genap</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="siata-wizard-box">
                        <div class="siata-wizard-box-header">Rincian Target Juz &amp; Realisasi Halaman</div>
                        <div class="siata-wizard-box-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Target Juz <span class="text-danger">*</span></label>
                                    <input type="text" name="juz_target" id="trg_juz" class="form-control" placeholder="Contoh: Juz 29 & Juz 30" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Batas Waktu</label>
                                    <input type="date" name="batas_waktu" id="trg_batas" class="form-control" value="<?= date('Y-12-20') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Target Halaman (1 Juz = 20 Hal)</label>
                                    <input type="number" name="target_halaman" id="trg_target_hal" class="form-control" value="20" min="1" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tercapai Saat Ini (Halaman)</label>
                                    <input type="number" name="tercapai_halaman" id="trg_tercapai_hal" class="form-control" value="0" min="0" required>
                                </div>
                                <div class="col-12">
                                    <div class="p-3 rounded bg-light border">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="fw-semibold">Estimasi Persentase Capaian Otomatis:</span>
                                            <span class="fw-bold text-success" id="trg_live_pct">0%</span>
                                        </div>
                                        <div class="progress" style="height: 12px;">
                                            <div class="progress-bar bg-success" id="trg_live_bar" style="width: 0%;"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Keterangan / Catatan Pembimbing</label>
                                    <textarea name="keterangan" id="trg_ket" class="form-control" rows="2" placeholder="Catatan progres atau motivasi untuk santri..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS TARGET -->
<div class="modal fade" id="modalHapusTarget" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="target_tahfidz.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="ht_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Target</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus target tahfidz santri:</p>
                    <h6 class="fw-bold text-danger" id="ht_nama"></h6>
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
    const modalEl = document.getElementById('modalFormTarget');
    const modalTarget = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formTarget  = document.getElementById('formTargetTahfidz');

    function updateLiveProgress() {
        const tgt = Math.max(1, parseFloat(document.getElementById('trg_target_hal').value) || 1);
        const cap = Math.max(0, parseFloat(document.getElementById('trg_tercapai_hal').value) || 0);
        const pct = Math.min(100, Math.round((cap / tgt) * 100));
        document.getElementById('trg_live_pct').textContent = pct + '%';
        document.getElementById('trg_live_bar').style.width = pct + '%';
    }

    ['trg_target_hal', 'trg_tercapai_hal'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', updateLiveProgress);
    });

    const btnNew = document.getElementById('btnOpenNewTarget');
    if (btnNew && modalTarget) {
        btnNew.addEventListener('click', function () {
            formTarget.reset();
            document.getElementById('trg_aksi').value = 'tambah';
            document.getElementById('trg_id').value   = '0';
            document.getElementById('trgModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>New Target Tahfidz';
            updateLiveProgress();
            modalTarget.show();
        });
    }

    document.querySelectorAll('.btn-edit-target').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-target'));
            document.getElementById('trg_aksi').value         = 'edit';
            document.getElementById('trg_id').value           = d.id;
            document.getElementById('trgModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Target & Capaian';
            document.getElementById('trg_santri').value       = d.santri_id;
            document.getElementById('trg_ta').value           = d.tahun_ajaran;
            document.getElementById('trg_sem').value          = d.semester;
            document.getElementById('trg_juz').value          = d.juz_target;
            document.getElementById('trg_batas').value        = d.batas_waktu;
            document.getElementById('trg_target_hal').value   = d.target_halaman;
            document.getElementById('trg_tercapai_hal').value = d.tercapai_halaman;
            document.getElementById('trg_ket').value          = d.keterangan || '';
            updateLiveProgress();
            modalTarget.show();
        });
    });

    document.querySelectorAll('.btn-hapus-target').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('ht_id').value = this.getAttribute('data-id');
            document.getElementById('ht_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
