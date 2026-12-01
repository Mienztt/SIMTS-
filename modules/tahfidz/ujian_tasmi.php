<?php
/**
 * FILE: modules/tahfidz/ujian_tasmi.php
 * Modul Evaluasi 10 Halaman & Tasmi' Al-Qur'an (Desain Proporsional & Lega Gaya SIATA + Cetak Sertifikat)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Evaluasi 10 Hal & Tasmi\' Al-Qur\'an';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg  = '';
$alert_type = 'success';

$daftar_jenis_ujian = [
    'Evaluasi Tertutup 10 Halaman',
    'Ujian 10 Halaman',
    'Tasmi 5 Juz',
    'Tasmi 10 Juz',
    'Tasmi 15 Juz',
    'Tasmi 20 Juz',
    'Tasmi 25 Juz',
    'Tasmi 30 Juz',
];

$nama_lembaga_default = "Rumah Qur'an Qurthuba";
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $nama_lembaga_default = $rl['nama_lembaga'] ?: $nama_lembaga_default;
}

// Proses CRUD Ujian Tasmi'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id                    = (int) ($_POST['id'] ?? 0);
        $santri_id             = (int) ($_POST['santri_id'] ?? 1);
        $penguji_id            = (int) ($_POST['penguji_id'] ?? 1);
        $tanggal_ujian         = !empty($_POST['tanggal_ujian']) ? $_POST['tanggal_ujian'] : date('Y-m-d');
        $jenis_ujian           = in_array($_POST['jenis_ujian'] ?? '', $daftar_jenis_ujian, true) ? $_POST['jenis_ujian'] : 'Evaluasi Tertutup 10 Halaman';
        $juz_diujikan          = trim($_POST['juz_diujikan'] ?? 'Juz 30');
        $halaman_awal          = max(1, min(604, (int) ($_POST['halaman_awal'] ?? 582)));
        $halaman_akhir         = max(1, min(604, (int) ($_POST['halaman_akhir'] ?? 591)));
        $kesalahan_fathah_lupa = max(0, (int) ($_POST['kesalahan_fathah_lupa'] ?? 0));
        $kesalahan_tajwid      = max(0, (int) ($_POST['kesalahan_tajwid'] ?? 0));
        $nilai_akhir           = max(0, min(100, (float) ($_POST['nilai_akhir'] ?? 95.0)));
        $predikat              = in_array($_POST['predikat'] ?? '', ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Maqbul', 'Mengulang'], true) ? $_POST['predikat'] : 'Mumtaz';
        $status_lulus          = ($_POST['status_lulus'] ?? 'Lulus') === 'Mengulang' ? 'Mengulang' : 'Lulus';
        $catatan_penguji       = trim($_POST['catatan_penguji'] ?? '');

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO ujian_tasmi (santri_id, penguji_id, tanggal_ujian, jenis_ujian, juz_diujikan, halaman_awal, halaman_akhir, kesalahan_fathah_lupa, kesalahan_tajwid, nilai_akhir, predikat, status_lulus, catatan_penguji) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iisssiiiidsss', $santri_id, $penguji_id, $tanggal_ujian, $jenis_ujian, $juz_diujikan, $halaman_awal, $halaman_akhir, $kesalahan_fathah_lupa, $kesalahan_tajwid, $nilai_akhir, $predikat, $status_lulus, $catatan_penguji);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Data $jenis_ujian berhasil disimpan!";
            } else {
                $alert_msg  = 'Gagal menyimpan ujian tasmi: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE ujian_tasmi SET santri_id=?, penguji_id=?, tanggal_ujian=?, jenis_ujian=?, juz_diujikan=?, halaman_awal=?, halaman_akhir=?, kesalahan_fathah_lupa=?, kesalahan_tajwid=?, nilai_akhir=?, predikat=?, status_lulus=?, catatan_penguji=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'iisssiiiidsssi', $santri_id, $penguji_id, $tanggal_ujian, $jenis_ujian, $juz_diujikan, $halaman_awal, $halaman_akhir, $kesalahan_fathah_lupa, $kesalahan_tajwid, $nilai_akhir, $predikat, $status_lulus, $catatan_penguji, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Data $jenis_ujian berhasil diperbarui!";
            } else {
                $alert_msg  = 'Gagal memperbarui ujian tasmi: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM ujian_tasmi WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data ujian tasmi berhasil dihapus!';
    }
}

// Ambil Daftar Santri & Penguji
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nis, nama_santri, pengajar_id FROM santri WHERE status_santri='Aktif' AND kategori_halaqah='Tahfidz Lanjutan' ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$list_pengajar = [];
$res_p = mysqli_query($conn, "SELECT id, nama_pengajar FROM pengajar WHERE status='Aktif' ORDER BY nama_pengajar ASC");
while ($r = mysqli_fetch_assoc($res_p)) {
    $list_pengajar[] = $r;
}

$preselect_santri = (int) ($_GET['santri_id'] ?? 0);
$base_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";

// Hitung Ringkasan KPI Ujian Tasmi
$jml_lulus     = hitung_total($conn, "SELECT COUNT(*) FROM ujian_tasmi ut JOIN santri s ON ut.santri_id = s.id WHERE ut.status_lulus='Lulus' $base_ortu", 0);
$jml_mengulang = hitung_total($conn, "SELECT COUNT(*) FROM ujian_tasmi ut JOIN santri s ON ut.santri_id = s.id WHERE ut.status_lulus='Mengulang' $base_ortu", 0);
$total_ujian   = $jml_lulus + $jml_mengulang;
$rata_nilai_ut = 0.0;
$res_avg_ut = mysqli_query($conn, "SELECT AVG(ut.nilai_akhir) FROM ujian_tasmi ut JOIN santri s ON ut.santri_id = s.id WHERE 1=1 $base_ortu");
if ($res_avg_ut && $ra_ut = mysqli_fetch_row($res_avg_ut)) {
    $rata_nilai_ut = round((float) $ra_ut[0], 1);
}

// Filter Parameter
$filter_status = trim($_GET['status'] ?? '');
$filter_jenis  = trim($_GET['jenis'] ?? '');

$where_ut = ["1=1"];
if ($role === 'orang_tua') {
    $where_ut[] = "s.id_user_orang_tua = $user_id";
}
if (in_array($filter_status, ['Lulus', 'Mengulang'], true)) {
    $where_ut[] = "ut.status_lulus = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
}
if (in_array($filter_jenis, $daftar_jenis_ujian, true)) {
    $where_ut[] = "ut.jenis_ujian = '" . mysqli_real_escape_string($conn, $filter_jenis) . "'";
}
$where_ut_sql = implode(' AND ', $where_ut);

$sql_tasmi = "SELECT ut.*, s.nis, s.nama_santri, s.foto, s.jenis_kelamin, p.nama_pengajar AS nama_penguji
              FROM ujian_tasmi ut
              JOIN santri s ON ut.santri_id = s.id
              LEFT JOIN pengajar p ON ut.penguji_id = p.id
              WHERE $where_ut_sql
              ORDER BY ut.tanggal_ujian DESC, ut.id DESC";
$res_tasmi = mysqli_query($conn, $sql_tasmi);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-award me-2" style="color:#236a6e;"></i>Evaluasi 10 Halaman &amp; Tasmi' Al-Qur'an
        </h3>
        <div class="text-muted">Evaluasi mutqin hafalan per 10 halaman serta ujian sertifikasi Tasmi' 5, 10, 15, hingga 30 Juz</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewTasmi">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Nilai Evaluasi / Tasmi'
        </button>
        <?php endif; ?>
        <a href="ujian_tasmi.php" class="btn btn-outline-siata-teal">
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

<!-- 4 KARTU RINGKASAN UJIAN TASMI BESAR & GAGAH -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#236a6e;">
            <div>
                <div class="siata-kpi-title">Total Riwayat Ujian</div>
                <div class="siata-kpi-value"><?= $total_ujian ?></div>
                <div class="siata-kpi-sub">Evaluasi 10 Hal &amp; Tasmi'</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-scroll"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Lulus Mutqin</div>
                <div class="siata-kpi-value text-success"><?= $jml_lulus ?></div>
                <div class="siata-kpi-sub">Berhak lanjut hafalan</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-award"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Wajib Mengulang</div>
                <div class="siata-kpi-value text-danger"><?= $jml_mengulang ?></div>
                <div class="siata-kpi-sub">Perlu muraja'ah penguatan</div>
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
                <div class="siata-kpi-value" style="color:#236a6e;"><?= $rata_nilai_ut ?></div>
                <div class="siata-kpi-sub">Skala penilaian 0 – 100</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-star"></i>
            </div>
        </div>
    </div>
</div>

<!-- FILTER PILLS STATUS & JENIS UJIAN -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="ujian_tasmi.php" class="status-pill-link <?= $filter_status === '' ? 'active' : '' ?>">
                Semua <span class="badge bg-secondary rounded-pill"><?= $total_ujian ?></span>
            </a>
            <a href="ujian_tasmi.php?status=Lulus" class="status-pill-link <?= $filter_status === 'Lulus' ? 'active' : '' ?>">
                Lulus <span class="badge bg-success rounded-pill"><?= $jml_lulus ?></span>
            </a>
            <a href="ujian_tasmi.php?status=Mengulang" class="status-pill-link <?= $filter_status === 'Mengulang' ? 'active' : '' ?>">
                Mengulang <span class="badge bg-danger rounded-pill"><?= $jml_mengulang ?></span>
            </a>
        </div>
    </div>

    <form method="GET" action="ujian_tasmi.php" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label mb-1">Jenis Evaluasi / Tasmi'</label>
            <select name="jenis" class="form-select">
                <option value="">-- Semua Jenis Ujian --</option>
                <?php foreach ($daftar_jenis_ujian as $ju): ?>
                    <option value="<?= e($ju) ?>" <?= ($filter_jenis === $ju) ? 'selected' : '' ?>><?= e($ju) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label mb-1">Status Kelulusan</label>
            <select name="status" class="form-select">
                <option value="">-- Semua Status --</option>
                <option value="Lulus" <?= $filter_status === 'Lulus' ? 'selected' : '' ?>>Lulus</option>
                <option value="Mengulang" <?= $filter_status === 'Mengulang' ? 'selected' : '' ?>>Mengulang</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="ujian_tasmi.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL UTAMA HASIL UJIAN TASMI GAYA SIATA -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Santri &amp; Penguji</th>
                    <th>Jenis Ujian</th>
                    <th>Juz &amp; Halaman</th>
                    <th class="text-center">Teguran</th>
                    <th class="text-center">Nilai Akhir</th>
                    <th>Predikat</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 155px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_tasmi)): ?>
                <?php
                    $badge_lulus = $row['status_lulus'] === 'Lulus' ? 'bg-success' : 'bg-danger';
                    $badge_pred  = match ($row['predikat']) {
                        'Mumtaz'        => 'bg-success',
                        'Jayyid Jiddan' => 'bg-primary',
                        'Jayyid'        => 'bg-info text-dark',
                        default         => 'bg-warning text-dark',
                    };
                    $foto_url = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $tgl_fmt  = !empty($row['tanggal_ujian']) ? date('d-m-Y', strtotime($row['tanggal_ujian'])) : '-';
                    $row['foto_url_resolved'] = $foto_url;
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td class="fw-semibold text-nowrap"><?= e($tgl_fmt) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-photo-thumb" style="width:46px;height:58px;">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-muted"><i class="fa-solid fa-user-check me-1"></i>Penguji: <?= e($row['nama_penguji'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-dark"><?= e($row['jenis_ujian']) ?></span></td>
                    <td>
                        <div class="fw-bold" style="color:#236a6e;"><?= e($row['juz_diujikan']) ?></div>
                        <small class="text-muted">Hal. <?= (int) $row['halaman_awal'] ?> s/d <?= (int) $row['halaman_akhir'] ?></small>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-light text-dark border">
                            Lupa: <?= (int) $row['kesalahan_fathah_lupa'] ?> &bull; Tajwid: <?= (int) $row['kesalahan_tajwid'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="fs-5 fw-bold text-dark"><?= number_format((float) $row['nilai_akhir'], 1) ?></span>
                    </td>
                    <td><span class="badge <?= $badge_pred ?>"><?= e($row['predikat']) ?></span></td>
                    <td>
                        <span class="badge <?= $badge_lulus ?> px-3 py-1">
                            <i class="fa-solid <?= $row['status_lulus'] === 'Lulus' ? 'fa-check-circle' : 'fa-rotate-right' ?> me-1"></i>
                            <?= e($row['status_lulus']) ?>
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-print btn-print-tasmi"
                                    data-tasmi='<?= e(json_encode($row)) ?>'
                                    title="Cetak Sertifikat / Berita Acara Tasmi'">
                                <i class="fa-solid fa-print"></i>
                            </button>
                            <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-tasmi"
                                    data-tasmi='<?= e(json_encode($row)) ?>'
                                    title="Edit Nilai Ujian">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-tasmi"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusTasmi"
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

<!-- MODAL FORM UJIAN TASMI (TAMBAH & EDIT LEBAR GAYA SIATA) -->
<div class="modal fade" id="modalFormTasmi" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="ujian_tasmi.php" id="formUjianTasmi">
                <input type="hidden" name="aksi" id="ut_aksi" value="tambah">
                <input type="hidden" name="id" id="ut_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="utModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>Input Nilai Evaluasi 10 Halaman / Tasmi'
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">Peserta &amp; Materi Ujian</div>
                                <div class="siata-wizard-box-body">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label">Nama Santri <span class="text-danger">*</span></label>
                                            <select name="santri_id" id="ut_santri" class="form-select" required>
                                                <?php foreach ($list_santri as $s): ?>
                                                    <option value="<?= (int) $s['id'] ?>"
                                                            data-pengajar="<?= (int) $s['pengajar_id'] ?>"
                                                            <?= ($preselect_santri === (int) $s['id']) ? 'selected' : '' ?>>
                                                        <?= e($s['nama_santri']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Penguji / Musyrif</label>
                                            <select name="penguji_id" id="ut_penguji" class="form-select" required>
                                                <?php foreach ($list_pengajar as $p): ?>
                                                    <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Tanggal Ujian</label>
                                            <input type="date" name="tanggal_ujian" id="ut_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label">Jenis Evaluasi / Tasmi'</label>
                                            <select name="jenis_ujian" id="ut_jenis" class="form-select" required>
                                                <?php foreach ($daftar_jenis_ujian as $ju): ?>
                                                    <option value="<?= e($ju) ?>"><?= e($ju) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Juz yang Diujikan <span class="text-danger">*</span></label>
                                            <input type="text" name="juz_diujikan" id="ut_juz" class="form-control" placeholder="Contoh: Juz 29" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Hal. Awal</label>
                                            <input type="number" name="halaman_awal" id="ut_h_awal" class="form-control" value="582" min="1" max="604" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Hal. Akhir</label>
                                            <input type="number" name="halaman_akhir" id="ut_h_akhir" class="form-control" value="591" min="1" max="604" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">Rekap Teguran, Nilai Akhir &amp; Kelulusan</div>
                                <div class="siata-wizard-box-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Salah Fathah / Lupa (-2 Poin)</label>
                                            <input type="number" name="kesalahan_fathah_lupa" id="ut_lupa" class="form-control" value="0" min="0" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Salah Tajwid (-1 Poin)</label>
                                            <input type="number" name="kesalahan_tajwid" id="ut_tajwid" class="form-control" value="0" min="0" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Nilai Akhir</label>
                                            <input type="number" step="0.5" name="nilai_akhir" id="ut_nilai" class="form-control fw-bold" value="100" min="0" max="100" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Predikat</label>
                                            <select name="predikat" id="ut_predikat" class="form-select fw-semibold">
                                                <option value="Mumtaz">Mumtaz</option>
                                                <option value="Jayyid Jiddan">Jayyid Jiddan</option>
                                                <option value="Jayyid">Jayyid</option>
                                                <option value="Maqbul">Maqbul</option>
                                                <option value="Mengulang">Mengulang</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Status Kelulusan</label>
                                            <select name="status_lulus" id="ut_status" class="form-select fw-semibold">
                                                <option value="Lulus">Lulus</option>
                                                <option value="Mengulang">Mengulang</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Catatan Penguji</label>
                                            <textarea name="catatan_penguji" id="ut_catatan" class="form-control" rows="4" placeholder="Lulus dengan predikat Mumtaz, dipersilakan melanjutkan ke 10 halaman berikutnya..."></textarea>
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

<!-- MODAL HAPUS UJIAN TASMI -->
<div class="modal fade" id="modalHapusTasmi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="ujian_tasmi.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hut_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Data Ujian</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus data evaluasi / tasmi' santri:</p>
                    <h6 class="fw-bold text-danger" id="hut_nama"></h6>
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
    const namaLembaga = <?= json_encode($nama_lembaga_default) ?>;
    const logoLembaga = <?= json_encode(logo_lembaga_url()) ?>;
    const modalEl     = document.getElementById('modalFormTasmi');
    const modalTasmi  = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formTasmi   = document.getElementById('formUjianTasmi');

    function autoHitungNilaiTasmi() {
        const lupa   = Math.max(0, parseInt(document.getElementById('ut_lupa').value, 10) || 0);
        const tajwid = Math.max(0, parseInt(document.getElementById('ut_tajwid').value, 10) || 0);
        const nilai  = Math.max(0, 100 - (lupa * 2) - (tajwid * 1));
        document.getElementById('ut_nilai').value = nilai;

        let pred = 'Mengulang';
        let st   = 'Mengulang';
        if (nilai >= 90) { pred = 'Mumtaz'; st = 'Lulus'; }
        else if (nilai >= 80) { pred = 'Jayyid Jiddan'; st = 'Lulus'; }
        else if (nilai >= 70) { pred = 'Jayyid'; st = 'Lulus'; }
        else if (nilai >= 65) { pred = 'Maqbul'; st = 'Lulus'; }

        document.getElementById('ut_predikat').value = pred;
        document.getElementById('ut_status').value   = st;
    }

    ['ut_lupa', 'ut_tajwid'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', autoHitungNilaiTasmi);
    });

    const btnNew = document.getElementById('btnOpenNewTasmi');
    if (btnNew && modalTasmi) {
        btnNew.addEventListener('click', function () {
            formTasmi.reset();
            document.getElementById('ut_aksi').value = 'tambah';
            document.getElementById('ut_id').value   = '0';
            document.getElementById('utModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Input Nilai Evaluasi 10 Halaman / Tasmi\'';
            autoHitungNilaiTasmi();
            modalTasmi.show();
        });
    }

    document.querySelectorAll('.btn-edit-tasmi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-tasmi'));
            document.getElementById('ut_aksi').value     = 'edit';
            document.getElementById('ut_id').value       = d.id;
            document.getElementById('utModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Hasil Evaluasi / Tasmi\'';
            document.getElementById('ut_santri').value   = d.santri_id;
            document.getElementById('ut_penguji').value  = d.penguji_id;
            document.getElementById('ut_tgl').value      = d.tanggal_ujian;
            document.getElementById('ut_jenis').value    = d.jenis_ujian;
            document.getElementById('ut_juz').value      = d.juz_diujikan;
            document.getElementById('ut_h_awal').value   = d.halaman_awal;
            document.getElementById('ut_h_akhir').value  = d.halaman_akhir;
            document.getElementById('ut_lupa').value     = d.kesalahan_fathah_lupa;
            document.getElementById('ut_tajwid').value   = d.kesalahan_tajwid;
            document.getElementById('ut_nilai').value    = d.nilai_akhir;
            document.getElementById('ut_predikat').value = d.predikat;
            document.getElementById('ut_status').value   = d.status_lulus;
            document.getElementById('ut_catatan').value  = d.catatan_penguji || '';
            modalTasmi.show();
        });
    });

    document.querySelectorAll('.btn-hapus-tasmi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hut_id').value = this.getAttribute('data-id');
            document.getElementById('hut_nama').textContent = this.getAttribute('data-nama');
        });
    });

    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    document.querySelectorAll('.btn-print-tasmi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-tasmi'));
            const w = window.open('', '_blank', 'width=860,height=660');
            w.document.write(`<!DOCTYPE html><html><head><title>Sertifikat / Hasil Tasmi' - ${esc(d.nama_santri)}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>body{padding:36px;font-family:sans-serif;}.cert-box{border:4px double #1f5c5e;padding:34px;border-radius:10px;}</style>
                </head><body onload="setTimeout(()=>window.print(),400)">
                <div class="cert-box text-center">
                    <img src="${esc(logoLembaga)}" alt="Logo" style="width:76px;height:76px;object-fit:contain;margin-bottom:8px;">
                    <h4 class="fw-bold mb-1" style="color:#1f5c5e;">${esc(namaLembaga.toUpperCase())}</h4>
                    <div class="text-muted mb-4">BERITA ACARA &amp; SYAHADAH EVALUASI TAHFIDZ AL-QUR'AN</div>
                    <p class="mb-1">Diberikan kepada santri:</p>
                    <h3 class="fw-bold text-uppercase my-2">${esc(d.nama_santri)}</h3>
                    <p class="mb-3">Telah mengikuti <strong>${esc(d.jenis_ujian)}</strong> (${esc(d.juz_diujikan)} &bull; Hal. ${esc(d.halaman_awal)}–${esc(d.halaman_akhir)}) pada tanggal <strong>${esc(d.tanggal_ujian)}</strong></p>
                    <div class="row justify-content-center my-3">
                        <div class="col-8">
                            <table class="table table-bordered">
                                <tr><th>Nilai Akhir</th><th>Predikat</th><th>Status</th></tr>
                                <tr><td class="fs-5 fw-bold">${esc(d.nilai_akhir)}</td><td class="fw-bold">${esc(d.predikat)}</td><td class="fw-bold">${esc(d.status_lulus)}</td></tr>
                            </table>
                        </div>
                    </div>
                    <p class="small text-muted mb-4">Catatan Penguji: ${esc(d.catatan_penguji || '-')}</p>
                    <div class="mt-4">Penguji / Musyrif,<br><br><br><strong>${esc(d.nama_penguji || '-')}</strong></div>
                </div>
                </body></html>`);
            w.document.close();
        });
    });

    <?php if ($preselect_santri > 0 && in_array($role, ['admin', 'pengajar'], true)): ?>
    if (modalTasmi) {
        autoHitungNilaiTasmi();
        modalTasmi.show();
    }
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
