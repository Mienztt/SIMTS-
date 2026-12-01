<?php
/**
 * FILE: modules/pelanggaran/pelanggaran_input.php
 * Modul Input Kejadian Pelanggaran & Riwayat Kedisiplinan Santri (Auto-Fill Poin & Sanksi + Card Besar Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin', 'pengajar']);

$page_title = 'Input Pelanggaran Santri';
$alert_msg  = '';
$alert_type = 'success';

$daftar_status_penanganan = ['Selesai', 'Proses', 'Panggilan Orang Tua Santri'];

// Proses CRUD Pelanggaran Santri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id                   = (int) ($_POST['id'] ?? 0);
        $santri_id            = (int) ($_POST['santri_id'] ?? 1);
        $jenis_pelanggaran_id = (int) ($_POST['jenis_pelanggaran_id'] ?? 1);
        $pelapor_id           = (int) ($_POST['pelapor_id'] ?? 1);
        $tanggal              = !empty($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
        $kronologi            = trim($_POST['kronologi'] ?? '');
        $poin_saat_itu        = max(1, (int) ($_POST['poin_saat_itu'] ?? 5));
        $tindakan_pembinaan   = trim($_POST['tindakan_pembinaan'] ?? '');
        $status_penanganan    = in_array($_POST['status_penanganan'] ?? '', $daftar_status_penanganan, true) ? $_POST['status_penanganan'] : 'Selesai';

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO pelanggaran_santri (santri_id, jenis_pelanggaran_id, pelapor_id, tanggal, kronologi, poin_saat_itu, tindakan_pembinaan, status_penanganan) VALUES (?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iiississ', $santri_id, $jenis_pelanggaran_id, $pelapor_id, $tanggal, $kronologi, $poin_saat_itu, $tindakan_pembinaan, $status_penanganan);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Catatan kejadian pelanggaran santri berhasil disimpan!';
            } else {
                $alert_msg  = 'Gagal menyimpan pelanggaran: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE pelanggaran_santri SET santri_id=?, jenis_pelanggaran_id=?, pelapor_id=?, tanggal=?, kronologi=?, poin_saat_itu=?, tindakan_pembinaan=?, status_penanganan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'iiississi', $santri_id, $jenis_pelanggaran_id, $pelapor_id, $tanggal, $kronologi, $poin_saat_itu, $tindakan_pembinaan, $status_penanganan, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Data pelanggaran santri berhasil diperbarui!';
            } else {
                $alert_msg  = 'Gagal memperbarui pelanggaran: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM pelanggaran_santri WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data pelanggaran santri berhasil dihapus!';
    }
}

// Ambil Daftar Santri, Pengajar, Halaqah & Master Jenis Pelanggaran
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nama_santri, pengajar_id FROM santri WHERE status_santri='Aktif' ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$list_pengajar = [];
$res_p = mysqli_query($conn, "SELECT id, nama_pengajar FROM pengajar WHERE status='Aktif' ORDER BY nama_pengajar ASC");
while ($r = mysqli_fetch_assoc($res_p)) {
    $list_pengajar[] = $r;
}

$list_jenis = [];
$res_j = mysqli_query($conn, "SELECT * FROM jenis_pelanggaran ORDER BY poin ASC, id ASC");
while ($r = mysqli_fetch_assoc($res_j)) {
    $list_jenis[] = $r;
}

$list_halaqah = [];
$res_h = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
while ($rh = mysqli_fetch_assoc($res_h)) {
    $list_halaqah[] = $rh;
}

// Statistik Ringkas Kasus Pelanggaran
$st_counts   = array_fill_keys($daftar_status_penanganan, 0);
$total_kasus = 0;
$res_stat = mysqli_query($conn, "SELECT status_penanganan, COUNT(*) AS jml FROM pelanggaran_santri GROUP BY status_penanganan");
if ($res_stat) {
    while ($rs = mysqli_fetch_assoc($res_stat)) {
        $sk = $rs['status_penanganan'];
        $jm = (int) $rs['jml'];
        $total_kasus += $jm;
        if (isset($st_counts[$sk])) {
            $st_counts[$sk] += $jm;
        }
    }
}

// Filter Parameter
$filter_status  = trim($_GET['status'] ?? '');
$filter_halaqah = (int) ($_GET['halaqah_id'] ?? 0);

$where_parts = ["1=1"];
if (in_array($filter_status, $daftar_status_penanganan, true)) {
    $where_parts[] = "ps.status_penanganan = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
}
if ($filter_halaqah > 0) {
    $where_parts[] = "s.halaqah_id = $filter_halaqah";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

$sql_riwayat = "SELECT ps.*, s.nama_santri, s.foto, s.jenis_kelamin, h.nama_halaqah,
                       jp.nama_pelanggaran, jp.kategori, p.nama_pengajar AS nama_pelapor
                FROM pelanggaran_santri ps
                JOIN santri s ON ps.santri_id = s.id
                LEFT JOIN halaqah h ON s.halaqah_id = h.id
                JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
                LEFT JOIN pengajar p ON ps.pelapor_id = p.id
                $where_sql
                ORDER BY ps.tanggal DESC, ps.id DESC";
$res_riwayat = mysqli_query($conn, $sql_riwayat);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-triangle-exclamation me-2" style="color:#236a6e;"></i>Input &amp; Riwayat Pelanggaran Santri
        </h3>
        <div class="text-muted">Pencatatan kejadian pelanggaran tata tertib santri — otomatis mengisi bobot poin &amp; sanksi pembinaan</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewPelanggaran">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Pelanggaran Baru
        </button>
        <a href="pelanggaran_rekap.php" class="btn btn-gold-siata shadow-sm">
            <i class="fa-solid fa-shield-halved me-2"></i>Rekap Akumulasi Poin
        </a>
        <a href="pelanggaran_input.php" class="btn btn-outline-siata-teal">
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
                <div class="siata-kpi-title">Total Kejadian Tercatat</div>
                <div class="siata-kpi-value"><?= $total_kasus ?></div>
                <div class="siata-kpi-sub">Riwayat kedisiplinan santri</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Selesai Dibina</div>
                <div class="siata-kpi-value text-success"><?= (int) $st_counts['Selesai'] ?></div>
                <div class="siata-kpi-sub">Ta'zir &amp; pembinaan tuntas</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Dalam Proses Pembinaan</div>
                <div class="siata-kpi-value" style="color:#d97706;"><?= (int) $st_counts['Proses'] ?></div>
                <div class="siata-kpi-sub">Pemantauan musyrif asrama</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Panggilan Orang Tua</div>
                <div class="siata-kpi-value text-danger"><?= (int) $st_counts['Panggilan Orang Tua Santri'] ?></div>
                <div class="siata-kpi-sub">Koordinasi bersama wali santri</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-phone-volume"></i>
            </div>
        </div>
    </div>
</div>

<!-- CARD FILTER LEGA -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="pelanggaran_input.php" class="status-pill-link <?= $filter_status === '' ? 'active' : '' ?>">
                Semua Status <span class="badge bg-secondary rounded-pill"><?= $total_kasus ?></span>
            </a>
            <?php
            $s_badges = [
                'Selesai'                    => 'bg-success',
                'Proses'                     => 'bg-warning text-dark',
                'Panggilan Orang Tua Santri' => 'bg-danger',
            ];
            foreach ($daftar_status_penanganan as $st):
            ?>
            <a href="pelanggaran_input.php?status=<?= urlencode($st) ?>"
               class="status-pill-link <?= $filter_status === $st ? 'active' : '' ?>">
                <?= e($st) ?>
                <span class="badge <?= $s_badges[$st] ?> rounded-pill"><?= (int) ($st_counts[$st] ?? 0) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" action="pelanggaran_input.php" class="row g-3 align-items-end">
        <div class="col-md-6">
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
        <div class="col-md-4">
            <label class="form-label mb-1">Status Penanganan</label>
            <select name="status" class="form-select">
                <option value="">-- Semua Status --</option>
                <?php foreach ($daftar_status_penanganan as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="pelanggaran_input.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL BERSIH & LEGA (TANPA KODE PLG) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Santri &amp; Pelapor</th>
                    <th>Pelanggaran Tata Tertib</th>
                    <th>Kronologi &amp; Pembinaan (Ta'zir)</th>
                    <th class="text-center">Poin</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 115px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_riwayat)): ?>
                <?php
                    $badge_st = match ($row['status_penanganan']) {
                        'Selesai' => 'bg-success',
                        'Proses'  => 'bg-warning text-dark',
                        default   => 'bg-danger',
                    };
                    $badge_kat = match ($row['kategori']) {
                        'Ringan' => 'bg-info text-dark',
                        'Sedang' => 'bg-warning text-dark',
                        default  => 'bg-danger',
                    };
                    $foto_url = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $tgl_fmt  = !empty($row['tanggal']) ? date('d-m-Y', strtotime($row['tanggal'])) : '-';
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td class="fw-semibold text-nowrap"><?= e($tgl_fmt) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-photo-thumb">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b; font-size:1rem;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-muted"><i class="fa-solid fa-user-tie me-1"></i>Pelapor: <?= e($row['nama_pelapor'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge <?= $badge_kat ?> mb-1"><?= e($row['kategori']) ?></span>
                        <div class="fw-bold text-dark"><?= e($row['nama_pelanggaran']) ?></div>
                    </td>
                    <td>
                        <div class="mb-1"><strong>Kronologi:</strong> <?= e($row['kronologi'] ?: '-') ?></div>
                        <small class="text-success fw-semibold"><i class="fa-solid fa-gavel me-1"></i>Ta'zir: <?= e($row['tindakan_pembinaan'] ?: '-') ?></small>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-danger px-3 py-2">+<?= (int) $row['poin_saat_itu'] ?> Poin</span>
                    </td>
                    <td><span class="badge <?= $badge_st ?> px-3 py-2"><?= e($row['status_penanganan']) ?></span></td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-plg"
                                    data-plg='<?= e(json_encode($row)) ?>'
                                    title="Edit Catatan Pelanggaran">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-plg"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusPelanggaran"
                                    title="Hapus Catatan Pelanggaran">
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

<!-- MODAL BESAR & LEGA: OTOMATIS ISI POIN & SANKSI DARI JENIS PELANGGARAN -->
<div class="modal fade" id="modalFormPelanggaran" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="pelanggaran_input.php" id="formPelanggaranSantri">
                <input type="hidden" name="aksi" id="plg_aksi" value="tambah">
                <input type="hidden" name="id" id="plg_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="plgModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>Input Kejadian Pelanggaran Santri
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <!-- Card Kiri: Identitas Santri & Pelapor -->
                        <div class="col-lg-5">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-user-graduate me-2" style="color:#236a6e;"></i>1. Identitas Santri &amp; Waktu Kejadian
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Santri <span class="text-danger">*</span></label>
                                        <select name="santri_id" id="plg_santri" class="form-select" required>
                                            <?php foreach ($list_santri as $s): ?>
                                                <option value="<?= (int) $s['id'] ?>" data-pengajar="<?= (int) $s['pengajar_id'] ?>">
                                                    #<?= (int) $s['id'] ?> — <?= e($s['nama_santri']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Asatidz / Musyrif Pelapor</label>
                                        <select name="pelapor_id" id="plg_pelapor" class="form-select" required>
                                            <?php foreach ($list_pengajar as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Kejadian</label>
                                        <input type="date" name="tanggal" id="plg_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Status Penanganan</label>
                                        <select name="status_penanganan" id="plg_status" class="form-select fw-semibold">
                                            <option value="Selesai">Selesai (Sudah Dibina)</option>
                                            <option value="Proses">Proses (Dalam Pemantauan)</option>
                                            <option value="Panggilan Orang Tua Santri">Panggilan Orang Tua Santri</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Kanan: Jenis Pelanggaran Otomatis Poin & Sanksi -->
                        <div class="col-lg-7">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-gavel me-2" style="color:#236a6e;"></i>2. Jenis Pelanggaran, Poin &amp; Tindak Lanjut (Otomatis)
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="row g-3">
                                        <div class="col-md-9">
                                            <label class="form-label">Pilih Jenis Pelanggaran <span class="text-danger">*</span></label>
                                            <select name="jenis_pelanggaran_id" id="plg_jenis" class="form-select fw-bold" required>
                                                <?php foreach ($list_jenis as $j): ?>
                                                    <option value="<?= (int) $j['id'] ?>"
                                                            data-poin="<?= (int) $j['poin'] ?>"
                                                            data-sanksi="<?= e($j['sanksi_pembinaan']) ?>">
                                                        <?= e($j['nama_pelanggaran']) ?> (<?= e($j['kategori']) ?> — +<?= (int) $j['poin'] ?> Poin)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Bobot Poin</label>
                                            <input type="number" name="poin_saat_itu" id="plg_poin" class="form-control fw-bold text-danger text-center fs-5"
                                                   value="<?= (int) ($list_jenis[0]['poin'] ?? 5) ?>" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Tindakan Pembinaan / Sanksi Ta'zir (Otomatis)</label>
                                            <input type="text" name="tindakan_pembinaan" id="plg_tindakan" class="form-control fw-semibold"
                                                   value="<?= e($list_jenis[0]['sanksi_pembinaan'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Kronologi Singkat Kejadian <span class="text-danger">*</span></label>
                                            <textarea name="kronologi" id="plg_kronologi" class="form-control" rows="3" placeholder="Uraikan secara singkat waktu dan kronologi kejadian..." required></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Catatan Pelanggaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS PELANGGARAN -->
<div class="modal fade" id="modalHapusPelanggaran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="pelanggaran_input.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hpl_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Catatan Pelanggaran</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus catatan pelanggaran santri:</p>
                    <h6 class="fw-bold text-danger" id="hpl_nama"></h6>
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
    const modalEl = document.getElementById('modalFormPelanggaran');
    const modalPlg = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formPlg  = document.getElementById('formPelanggaranSantri');

    const selSantri  = document.getElementById('plg_santri');
    const selPelapor = document.getElementById('plg_pelapor');
    const selJenis   = document.getElementById('plg_jenis');
    const inpPoin    = document.getElementById('plg_poin');
    const inpTindakan = document.getElementById('plg_tindakan');

    if (selSantri && selPelapor) {
        selSantri.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.dataset.pengajar) {
                selPelapor.value = opt.dataset.pengajar;
            }
        });
    }

    function syncFromJenis() {
        if (!selJenis) return;
        const opt = selJenis.options[selJenis.selectedIndex];
        if (opt) {
            inpPoin.value     = opt.getAttribute('data-poin') || 5;
            inpTindakan.value = opt.getAttribute('data-sanksi') || '';
        }
    }

    if (selJenis) selJenis.addEventListener('change', syncFromJenis);

    const btnNew = document.getElementById('btnOpenNewPelanggaran');
    if (btnNew && modalPlg) {
        btnNew.addEventListener('click', function () {
            formPlg.reset();
            document.getElementById('plg_aksi').value = 'tambah';
            document.getElementById('plg_id').value   = '0';
            document.getElementById('plgModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Input Kejadian Pelanggaran Santri';
            if (selSantri) selSantri.dispatchEvent(new Event('change'));
            syncFromJenis();
            modalPlg.show();
        });
    }

    document.querySelectorAll('.btn-edit-plg').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-plg'));
            document.getElementById('plg_aksi').value      = 'edit';
            document.getElementById('plg_id').value        = d.id;
            document.getElementById('plgModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Catatan Pelanggaran';
            document.getElementById('plg_santri').value    = d.santri_id;
            document.getElementById('plg_pelapor').value   = d.pelapor_id;
            document.getElementById('plg_jenis').value     = d.jenis_pelanggaran_id;
            document.getElementById('plg_tanggal').value   = d.tanggal;
            document.getElementById('plg_poin').value      = d.poin_saat_itu;
            document.getElementById('plg_tindakan').value  = d.tindakan_pembinaan || '';
            document.getElementById('plg_status').value    = d.status_penanganan;
            document.getElementById('plg_kronologi').value = d.kronologi || '';
            modalPlg.show();
        });
    });

    document.querySelectorAll('.btn-hapus-plg').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hpl_id').value = this.getAttribute('data-id');
            document.getElementById('hpl_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
