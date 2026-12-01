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

// Daftar Santri Aktif khusus yang sudah Al-Qur'an (Tuntas Tahsin Dasar / Talaqqi Al-Qur'an)
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nama_santri, nama_panggilan, tahun_angkatan, total_hafalan_juz FROM santri WHERE status_santri='Aktif' AND kategori_halaqah='Tahfidz Lanjutan' ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$daftar_angkatan_tfz = [];
$res_akt = mysqli_query($conn, "SELECT DISTINCT tahun_angkatan FROM santri WHERE status_santri='Aktif' AND kategori_halaqah='Tahfidz Lanjutan' ORDER BY tahun_angkatan ASC");
if ($res_akt) {
    while ($ra = mysqli_fetch_assoc($res_akt)) {
        $daftar_angkatan_tfz[] = $ra['tahun_angkatan'];
    }
}

// Rekap Jumlah Status Target & Rata-Rata Capaian (Khusus Santri Aktif Tahfidz / Sudah Al-Qur'an)
$base_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$base_tfz  = "s.status_santri = 'Aktif' AND s.kategori_halaqah = 'Tahfidz Lanjutan' $base_ortu";
$target_counts = array_fill_keys($daftar_status_target, 0);
$total_target_all = 0;
$res_cnt = mysqli_query($conn, "SELECT t.status_target, COUNT(*) AS jml FROM target_tahfidz t JOIN santri s ON t.santri_id = s.id WHERE $base_tfz GROUP BY t.status_target");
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
$res_avg = mysqli_query($conn, "SELECT AVG(t.persentase_capaian) FROM target_tahfidz t JOIN santri s ON t.santri_id = s.id WHERE $base_tfz");
if ($res_avg && $r_avg = mysqli_fetch_row($res_avg)) {
    $rata_capaian = round((float) $r_avg[0], 1);
}

// Filter Parameter
$filter_status   = trim($_GET['status'] ?? '');
$filter_semester = trim($_GET['semester'] ?? '');
$filter_angkatan = trim($_GET['angkatan'] ?? '');

$where_clauses = ["s.status_santri = 'Aktif'", "s.kategori_halaqah = 'Tahfidz Lanjutan'"];
if ($role === 'orang_tua') {
    $where_clauses[] = "s.id_user_orang_tua = $user_id";
}
if (in_array($filter_status, $daftar_status_target, true)) {
    $where_clauses[] = "t.status_target = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
}
if (in_array($filter_semester, ['Ganjil', 'Genap'], true)) {
    $where_clauses[] = "t.semester = '" . mysqli_real_escape_string($conn, $filter_semester) . "'";
}
if ($filter_angkatan !== '') {
    $where_clauses[] = "s.tahun_angkatan = '" . mysqli_real_escape_string($conn, $filter_angkatan) . "'";
}
$where_sql = implode(' AND ', $where_clauses);

$sql_target = "SELECT t.*, s.nama_santri, s.nama_panggilan, s.tahun_angkatan, s.total_hafalan_juz, s.foto, s.jenis_kelamin
               FROM target_tahfidz t
               JOIN santri s ON t.santri_id = s.id
               WHERE $where_sql
               ORDER BY t.id DESC";
$res_target = mysqli_query($conn, $sql_target);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR CLEAN -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-bullseye me-2" style="color:#236a6e;"></i>Target Tahfidz Santri
        </h3>
        <div class="text-muted small">Khusus santri Talaqqi Al-Qur'an (sudah tuntas Tahsin Dasar) &bull; Progres halaman tersinkron otomatis dari <strong>Setoran Ziyadah</strong></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <a href="setoran_ziyadah.php" class="btn btn-outline-siata-teal">
            <i class="fa-solid fa-book-quran me-2"></i>Input Setoran Ziyadah
        </a>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewTarget">
            <i class="fa-solid fa-plus me-2"></i>Tambah Target
        </button>
        <?php endif; ?>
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
        <div class="col-md-4">
            <label class="form-label mb-1">Angkatan</label>
            <select name="angkatan" class="form-select">
                <option value="">-- Semua Angkatan --</option>
                <?php foreach ($daftar_angkatan_tfz as $akt): ?>
                    <option value="<?= e($akt) ?>" <?= ($filter_angkatan === $akt) ? 'selected' : '' ?>>
                        Angkatan <?= e($akt) ?>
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
        <div class="col-md-3">
            <label class="form-label mb-1">Status Target</label>
            <select name="status" class="form-select">
                <option value="">-- Semua Status --</option>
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

<!-- TABEL UTAMA TARGET TAHFIDZ (CLEAN & MODERN) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 48px;" class="text-center">No</th>
                    <th>Santri</th>
                    <th>Target &amp; Periode</th>
                    <th style="min-width: 240px;">Progres Hafalan</th>
                    <th>Batas Waktu</th>
                    <th class="text-center">Status</th>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <th class="text-center" style="width: 120px;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_target)): ?>
                <?php
                    $pct = (float) $row['persentase_capaian'];
                    $bar_color = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : 'bg-warning');
                    $badge_st  = match ($row['status_target']) {
                        'Tercapai' => 'bg-success-subtle text-success border border-success-subtle',
                        'Proses'   => 'bg-primary-subtle text-primary border border-primary-subtle',
                        default    => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                    };
                    $foto_url  = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $batas_fmt = !empty($row['batas_waktu']) ? date('d M Y', strtotime($row['batas_waktu'])) : '-';
                ?>
                <tr>
                    <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-photo-thumb rounded-circle" style="width:42px;height:42px;object-fit:cover;">
                            <div>
                                <div class="fw-bold" style="color:#0f172a;"><?= e($row['nama_santri']) ?></div>
                                <div class="text-muted" style="font-size:0.8rem;">
                                    Angkatan <?= e($row['tahun_angkatan']) ?> &middot; Total <strong><?= (float) $row['total_hafalan_juz'] ?> Juz</strong>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold" style="color:#1b5e63;"><?= e($row['juz_target']) ?></div>
                        <div class="text-muted" style="font-size:0.8rem;">Semester <?= e($row['semester']) ?> &middot; <?= e($row['tahun_ajaran']) ?></div>
                    </td>
                    <td>
                        <div class="d-flex justify-content-between align-items-baseline mb-1" style="font-size:0.83rem;">
                            <span class="fw-semibold text-dark"><?= (int) $row['tercapai_halaman'] ?> <span class="text-muted fw-normal">/ <?= (int) $row['target_halaman'] ?> Hal</span></span>
                            <span class="fw-bold <?= $pct >= 100 ? 'text-success' : 'text-dark' ?>"><?= number_format($pct, 0) ?>%</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 8px; background:#e2e8f0;">
                            <div class="progress-bar rounded-pill <?= $bar_color ?>" role="progressbar" style="width: <?= min(100, $pct) ?>%"></div>
                        </div>
                        <?php if (!empty($row['keterangan'])): ?>
                            <div class="text-muted mt-1" style="font-size:0.78rem;"><?= e($row['keterangan']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap text-secondary" style="font-size:0.88rem;"><?= e($batas_fmt) ?></td>
                    <td class="text-center">
                        <span class="badge rounded-pill <?= $badge_st ?> px-3 py-1 fw-semibold"><?= e($row['status_target']) ?></span>
                    </td>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="setoran_ziyadah.php" class="btn-circle-action btn-act-detail" title="Input Setoran Ziyadah">
                                <i class="fa-solid fa-plus"></i>
                            </a>
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-target"
                                    data-target='<?= e(json_encode($row)) ?>'
                                    title="Edit Target">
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
                        <i class="fa-solid fa-bullseye me-2"></i>Tambah Target Tahfidz
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="siata-wizard-box mb-3">
                        <div class="siata-wizard-box-header">Santri &amp; Periode Semester</div>
                        <div class="siata-wizard-box-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">Pilih Santri <span class="text-danger">*</span></label>
                                    <select name="santri_id" id="trg_santri" class="form-select" required>
                                        <?php foreach ($list_santri as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>"><?= e($s['nama_santri']) ?> — Angkatan <?= e($s['tahun_angkatan']) ?> (<?= (float) $s['total_hafalan_juz'] ?> Juz)</option>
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
                        <div class="siata-wizard-box-header">Rincian Target Juz &amp; Halaman</div>
                        <div class="siata-wizard-box-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Target Juz <span class="text-danger">*</span></label>
                                    <input type="text" name="juz_target" id="trg_juz" class="form-control" placeholder="Contoh: Juz 17 & Juz 18" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Batas Waktu</label>
                                    <input type="date" name="batas_waktu" id="trg_batas" class="form-control" value="<?= date('Y-12-20') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Target Halaman <small class="text-muted fw-normal">(1 Juz = 20 Hal)</small></label>
                                    <input type="number" name="target_halaman" id="trg_target_hal" class="form-control" value="20" min="1" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Progres Awal (Halaman)</label>
                                    <input type="number" name="tercapai_halaman" id="trg_tercapai_hal" class="form-control" value="0" min="0" required>
                                    <div class="form-text">Otomatis bertambah saat santri setor di menu <strong>Setoran Ziyadah</strong>.</div>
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
            document.getElementById('trgModalTitle').innerHTML = '<i class="fa-solid fa-bullseye me-2"></i>Tambah Target Tahfidz';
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
