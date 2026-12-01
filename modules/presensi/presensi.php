<?php
/**
 * FILE: modules/presensi/presensi.php
 * Modul Presensi 7 Sesi Harian Santri - Rumah Qur'an Qurthuba
 * Tampilan Kontras Tinggi, Teks Tajam & Mudah Dibaca (Tab Input Harian + Tab Rekap Absensi)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Presensi 7 Sesi Harian';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$active_tab = $_GET['tab'] ?? ($role === 'orang_tua' ? 'rekap' : 'input');
$alert_msg  = '';
$alert_type = 'success';

$daftar_sesi = [
    'Sesi 1 - Dini Hari / Tahajud (03.00 - 04.30)',
    'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)',
    'Sesi 3 - Pagi / Dhuha (08.00 - 11.00)',
    'Sesi 4 - Siang / Kondisional (13.00 - 14.30)',
    'Sesi 5 - Sore / Ashar: Halaqah Hadis (16.00 - 17.30)',
    'Sesi 6 - Maghrib: Tilawah / Kajian Jumat (18.00 - 19.30)',
    'Sesi 7 - Ba\'da Isya: Evaluasi & Mutaba\'ah (19.30 - 21.00)'
];

$waktu_default_sesi = [
    'Sesi 1 - Dini Hari / Tahajud (03.00 - 04.30)'               => '03:05',
    'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)'             => '04:30',
    'Sesi 3 - Pagi / Dhuha (08.00 - 11.00)'                      => '08:00',
    'Sesi 4 - Siang / Kondisional (13.00 - 14.30)'               => '13:00',
    'Sesi 5 - Sore / Ashar: Halaqah Hadis (16.00 - 17.30)'       => '16:00',
    'Sesi 6 - Maghrib: Tilawah / Kajian Jumat (18.00 - 19.30)'   => '18:00',
    'Sesi 7 - Ba\'da Isya: Evaluasi & Mutaba\'ah (19.30 - 21.00)' => '19:30'
];

$daftar_angkatan = [
    '2021/2022',
    '2022/2023',
    '2023/2024',
    '2024/2025',
    '2025/2026'
];

function format_tgl_indo_presensi(string $tgl): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts    = strtotime($tgl);
    if (!$ts) {
        return $tgl;
    }
    return $hari[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
}

// Filter Parameter Input & Rekap
$f_tanggal    = $_GET['tanggal'] ?? date('Y-m-d');
$f_sesi       = in_array($_GET['sesi'] ?? '', $daftar_sesi, true) ? $_GET['sesi'] : 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)';
$f_halaqah_id = (int) ($_GET['halaqah_id'] ?? 0);
$f_angkatan   = in_array($_GET['angkatan'] ?? '', $daftar_angkatan, true) ? $_GET['angkatan'] : '';
$f_bulan      = $_GET['bulan'] ?? date('Y-m');
$f_rekap_tgl  = trim($_GET['rekap_tanggal'] ?? '');
$f_rekap_sesi = in_array($_GET['rekap_sesi'] ?? '', $daftar_sesi, true) ? $_GET['rekap_sesi'] : '';

// Simpan Presensi Massal / Harian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'simpan_presensi') {
    cek_role(['admin', 'pengajar']);

    $p_tanggal    = $_POST['tanggal'] ?: date('Y-m-d');
    $p_sesi       = in_array($_POST['sesi_halaqah'] ?? '', $daftar_sesi, true) ? $_POST['sesi_halaqah'] : 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)';
    $p_halaqah_id = (int) ($_POST['halaqah_id'] ?? 0);
    $p_angkatan   = in_array($_POST['angkatan'] ?? '', $daftar_angkatan, true) ? $_POST['angkatan'] : '';
    $status_arr   = $_POST['status_kehadiran'] ?? [];
    $waktu_arr    = $_POST['waktu_hadir'] ?? [];
    $ket_arr      = $_POST['keterangan'] ?? [];
    $pengajar_arr = $_POST['pengajar_id'] ?? [];

    $tersimpan = 0;
    foreach ($status_arr as $santri_id => $status_kehadiran) {
        $santri_id        = (int) $santri_id;
        $pengajar_id      = (int) ($pengajar_arr[$santri_id] ?? 1);
        $status_kehadiran = in_array($status_kehadiran, ['Hadir', 'Sakit', 'Izin', 'Alpa'], true) ? $status_kehadiran : 'Hadir';
        $default_wkt      = ($waktu_default_sesi[$p_sesi] ?? '04:30') . ':00';
        $waktu_hadir      = ($status_kehadiran === 'Hadir') ? ($waktu_arr[$santri_id] ?: $default_wkt) : null;
        $keterangan       = trim($ket_arr[$santri_id] ?? '');

        $cek = mysqli_prepare($conn, "SELECT id FROM presensi_halaqah WHERE santri_id=? AND tanggal=? AND sesi_halaqah=? LIMIT 1");
        mysqli_stmt_bind_param($cek, 'iss', $santri_id, $p_tanggal, $p_sesi);
        mysqli_stmt_execute($cek);
        $res_cek = mysqli_stmt_get_result($cek);

        if ($row_cek = mysqli_fetch_assoc($res_cek)) {
            $id_pres = (int) $row_cek['id'];
            $upd = mysqli_prepare($conn, "UPDATE presensi_halaqah SET pengajar_id=?, status_kehadiran=?, waktu_hadir=?, keterangan=? WHERE id=?");
            mysqli_stmt_bind_param($upd, 'isssi', $pengajar_id, $status_kehadiran, $waktu_hadir, $keterangan, $id_pres);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        } else {
            $ins = mysqli_prepare($conn, "INSERT INTO presensi_halaqah (santri_id, pengajar_id, tanggal, sesi_halaqah, status_kehadiran, waktu_hadir, keterangan) VALUES (?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($ins, 'iisssss', $santri_id, $pengajar_id, $p_tanggal, $p_sesi, $status_kehadiran, $waktu_hadir, $keterangan);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }
        mysqli_stmt_close($cek);
        $tersimpan++;
    }

    $f_tanggal    = $p_tanggal;
    $f_sesi       = $p_sesi;
    $f_halaqah_id = $p_halaqah_id;
    $f_angkatan   = $p_angkatan;
    $alert_msg    = "Presensi $p_sesi pada " . format_tgl_indo_presensi($p_tanggal) . " berhasil disimpan untuk $tersimpan santri!";
}

// Ambil Daftar Halaqah
$list_halaqah = [];
$res_hlq = mysqli_query($conn, "SELECT h.*, p.nama_pengajar FROM halaqah h LEFT JOIN pengajar p ON h.pengajar_id = p.id ORDER BY h.id ASC");
while ($r = mysqli_fetch_assoc($res_hlq)) {
    $list_halaqah[] = $r;
}

// Data Santri untuk Tab 1 (Input Presensi Harian)
$where_hlq  = ($f_halaqah_id > 0) ? "AND s.halaqah_id = $f_halaqah_id" : "";
$where_angk = ($f_angkatan !== '') ? "AND s.tahun_angkatan = '" . mysqli_real_escape_string($conn, $f_angkatan) . "'" : "";
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$esc_tgl    = mysqli_real_escape_string($conn, $f_tanggal);
$esc_sesi   = mysqli_real_escape_string($conn, $f_sesi);

$sql_input = "SELECT s.id AS santri_id, s.nama_santri, s.jenis_kelamin, s.foto, s.tahun_angkatan, s.jenjang, s.pengajar_id, h.nama_halaqah, p.nama_pengajar,
                     pr.id AS presensi_id, pr.status_kehadiran, pr.waktu_hadir, pr.keterangan
              FROM santri s
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN pengajar p ON s.pengajar_id = p.id
              LEFT JOIN presensi_halaqah pr ON (pr.santri_id = s.id AND pr.tanggal = '$esc_tgl' AND pr.sesi_halaqah = '$esc_sesi')
              WHERE s.status_santri = 'Aktif' $where_hlq $where_angk
              ORDER BY s.id ASC";
$res_input  = mysqli_query($conn, $sql_input);
$rows_input = [];
$sudah_diisi_sesi = 0;
while ($ri = mysqli_fetch_assoc($res_input)) {
    if (!empty($ri['presensi_id'])) {
        $sudah_diisi_sesi++;
    }
    $rows_input[] = $ri;
}

// Data Rekap untuk Tab 2
$esc_bulan       = mysqli_real_escape_string($conn, $f_bulan);
$rekap_date_cond = ($f_rekap_tgl !== '')
    ? "pr.tanggal = '" . mysqli_real_escape_string($conn, $f_rekap_tgl) . "'"
    : "DATE_FORMAT(pr.tanggal, '%Y-%m') = '$esc_bulan'";
$rekap_sesi_cond = ($f_rekap_sesi !== '')
    ? "AND pr.sesi_halaqah = '" . mysqli_real_escape_string($conn, $f_rekap_sesi) . "'"
    : "";

$sql_rekap = "SELECT s.id, s.nama_santri, s.jenis_kelamin, s.foto, s.tahun_angkatan, s.jenjang, h.nama_halaqah, p.nama_pengajar,
                     SUM(CASE WHEN pr.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
                     SUM(CASE WHEN pr.status_kehadiran = 'Sakit' THEN 1 ELSE 0 END) AS jml_sakit,
                     SUM(CASE WHEN pr.status_kehadiran = 'Izin'  THEN 1 ELSE 0 END) AS jml_izin,
                     SUM(CASE WHEN pr.status_kehadiran = 'Alpa'  THEN 1 ELSE 0 END) AS jml_alpa,
                     COUNT(pr.id) AS total_pertemuan
              FROM santri s
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN pengajar p ON s.pengajar_id = p.id
              LEFT JOIN presensi_halaqah pr ON (pr.santri_id = s.id AND $rekap_date_cond $rekap_sesi_cond)
              WHERE s.status_santri = 'Aktif' $where_ortu $where_hlq $where_angk
              GROUP BY s.id
              ORDER BY s.id ASC";
$res_rekap = mysqli_query($conn, $sql_rekap);

$rows_rekap = [];
$kpi_hadir  = 0;
$kpi_sakit  = 0;
$kpi_izin   = 0;
$kpi_alpa   = 0;
while ($rk = mysqli_fetch_assoc($res_rekap)) {
    $rows_rekap[] = $rk;
    $kpi_hadir   += (int) $rk['jml_hadir'];
    $kpi_sakit   += (int) $rk['jml_sakit'];
    $kpi_izin    += (int) $rk['jml_izin'];
    $kpi_alpa    += (int) $rk['jml_alpa'];
}
$kpi_total = $kpi_hadir + $kpi_sakit + $kpi_izin + $kpi_alpa;
$kpi_pct   = $kpi_total > 0 ? round(($kpi_hadir / $kpi_total) * 100, 1) : 0.0;

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-extrabold mb-1" style="color:#0b2220;font-size:1.45rem;">
            <i class="fa-solid fa-calendar-check me-2" style="color:#145345;"></i>Presensi 7 Sesi Kegiatan Harian Santri
        </h4>
        <p class="mb-0" style="font-size:0.95rem;color:#334155;">
            Pencatatan &amp; rekapitulasi kehadiran harian 7 sesi (03.00–21.00 WIB) santri <strong>Rumah Qur'an Qurthuba</strong>
        </p>
    </div>

    <!-- Navigasi 2 Tab Jelas & Tegas -->
    <ul class="nav nav-pills-presensi" role="tablist">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'input' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#paneInputPresensi" type="button" role="tab">
                <i class="fa-solid fa-user-check me-2"></i>Input Presensi Harian
            </button>
        </li>
        <?php endif; ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'rekap' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#paneRekapPresensi" type="button" role="tab">
                <i class="fa-solid fa-chart-column me-2"></i>Rekap Absensi Santri
            </button>
        </li>
    </ul>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0 mb-4 fw-semibold" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- 4 KARTU STATISTIK PRESENSI (KONTRAS TINGGI) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-emerald">
            <div class="siata-kpi-icon"><i class="fa-solid fa-user-check"></i></div>
            <div>
                <div class="siata-kpi-label">Total Kehadiran (Hadir)</div>
                <div class="siata-kpi-value"><?= $kpi_hadir ?> <small class="fs-6 fw-bold text-secondary">Sesi</small></div>
                <div class="siata-kpi-sub"><?= $kpi_total > 0 ? "Tingkat hadir: {$kpi_pct}%" : 'Periode ' . e($f_bulan) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-gold">
            <div class="siata-kpi-icon"><i class="fa-solid fa-notes-medical"></i></div>
            <div>
                <div class="siata-kpi-label">Keterangan Sakit</div>
                <div class="siata-kpi-value"><?= $kpi_sakit ?> <small class="fs-6 fw-bold text-secondary">Sesi</small></div>
                <div class="siata-kpi-sub">Istirahat / perawatan kesehatan</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-teal">
            <div class="siata-kpi-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
            <div>
                <div class="siata-kpi-label">Keterangan Izin</div>
                <div class="siata-kpi-value"><?= $kpi_izin ?> <small class="fs-6 fw-bold text-secondary">Sesi</small></div>
                <div class="siata-kpi-sub">Keperluan sekolah / keluarga</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-rose">
            <div class="siata-kpi-icon"><i class="fa-solid fa-user-xmark"></i></div>
            <div>
                <div class="siata-kpi-label">Tanpa Keterangan (Alpa)</div>
                <div class="siata-kpi-value"><?= $kpi_alpa ?> <small class="fs-6 fw-bold text-secondary">Sesi</small></div>
                <div class="siata-kpi-sub">Evaluasi kedisiplinan halaqah</div>
            </div>
        </div>
    </div>
</div>

<div class="tab-content">
    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
    <!-- ======================================================================
         TAB 1: INPUT PRESENSI HARIAN (TEKS TAJAM & TOMBOL PILIHAN JELAS)
         ====================================================================== -->
    <div class="tab-pane fade <?= $active_tab === 'input' ? 'show active' : '' ?>" id="paneInputPresensi" role="tabpanel">

        <!-- Filter Pilih Tanggal, Sesi, Angkatan & Halaqah -->
        <div class="card-siata p-4 mb-4">
            <form method="GET" action="presensi.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="input">
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Tanggal Presensi</label>
                    <input type="date" name="tanggal" class="form-control fw-semibold" value="<?= e($f_tanggal) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold text-dark mb-1">Sesi Kegiatan (7 Sesi Harian)</label>
                    <select name="sesi" class="form-select fw-semibold">
                        <?php foreach ($daftar_sesi as $s): ?>
                            <option value="<?= e($s) ?>" <?= ($f_sesi === $s) ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Tahun Angkatan</label>
                    <select name="angkatan" class="form-select">
                        <option value="">Semua Angkatan</option>
                        <?php foreach ($daftar_angkatan as $angk): ?>
                            <option value="<?= e($angk) ?>" <?= ($f_angkatan === $angk) ? 'selected' : '' ?>>Angkatan <?= e($angk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Kelompok Halaqah</label>
                    <select name="halaqah_id" class="form-select">
                        <option value="0">Semua Halaqah</option>
                        <?php foreach ($list_halaqah as $hlq): ?>
                            <option value="<?= (int) $hlq['id'] ?>" <?= ($f_halaqah_id === (int) $hlq['id']) ? 'selected' : '' ?>>
                                <?= e($hlq['nama_halaqah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-siata w-100">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Tampilkan Sesi
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabel Form Input Presensi -->
        <div class="card-siata">
            <form method="POST" action="presensi.php?tab=input&tanggal=<?= e($f_tanggal) ?>&sesi=<?= urlencode($f_sesi) ?>&halaqah_id=<?= $f_halaqah_id ?>&angkatan=<?= urlencode($f_angkatan) ?>">
                <input type="hidden" name="aksi" value="simpan_presensi">
                <input type="hidden" name="tanggal" value="<?= e($f_tanggal) ?>">
                <input type="hidden" name="sesi_halaqah" value="<?= e($f_sesi) ?>">
                <input type="hidden" name="halaqah_id" value="<?= $f_halaqah_id ?>">
                <input type="hidden" name="angkatan" value="<?= e($f_angkatan) ?>">

                <div class="card-header-siata">
                    <div>
                        <h5 class="mb-1">
                            <i class="fa-solid fa-clipboard-user"></i>
                            <?= e($f_sesi) ?>
                        </h5>
                        <div style="font-size:0.88rem;color:#fde68a;font-weight:600;">
                            <i class="fa-regular fa-calendar me-1"></i> <?= e(format_tgl_indo_presensi($f_tanggal)) ?>
                            &bull;
                            <?php if ($sudah_diisi_sesi > 0): ?>
                                <span class="badge bg-success text-white ms-1"><i class="fa-solid fa-check me-1"></i>Tersimpan (<?= $sudah_diisi_sesi ?> Santri)</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark ms-1">Belum Disimpan Hari Ini</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <button type="button" class="btn btn-warning btn-sm fw-extrabold text-dark px-3 rounded-pill shadow-sm" id="btnSetSemuaHadir">
                            <i class="fa-solid fa-check-double me-1"></i> Tandai Semua Hadir
                        </button>
                        <button type="submit" class="btn btn-light btn-sm fw-extrabold text-success px-3 rounded-pill shadow-sm">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Presensi
                        </button>
                    </div>
                </div>

                <!-- Bar Ringkasan Langsung Saat Klik Radio -->
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#f8fafc;">
                    <div class="fw-bold text-dark" style="font-size:0.92rem;">
                        Daftar Santri Aktif: <strong><?= count($rows_input) ?> Santri</strong>
                    </div>
                    <div class="d-flex flex-wrap gap-2" style="font-size:0.88rem;">
                        <span class="badge rounded-pill px-3 py-2" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">
                            Hadir: <strong id="liveCountHadir">0</strong>
                        </span>
                        <span class="badge rounded-pill px-3 py-2" style="background:#fef3c7;color:#92400e;border:1px solid #fcd34d;">
                            Sakit: <strong id="liveCountSakit">0</strong>
                        </span>
                        <span class="badge rounded-pill px-3 py-2" style="background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;">
                            Izin: <strong id="liveCountIzin">0</strong>
                        </span>
                        <span class="badge rounded-pill px-3 py-2" style="background:#ffe4e6;color:#9f1239;border:1px solid #fda4af;">
                            Alpa: <strong id="liveCountAlpa">0</strong>
                        </span>
                    </div>
                </div>

                <div class="p-4 table-responsive">
                    <table class="table table-hover table-siata-teal align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 52px;">No</th>
                                <th style="min-width: 240px;">Nama Santri &amp; Pembimbing</th>
                                <th style="min-width: 220px;">Angkatan &amp; Kelompok Halaqah</th>
                                <th class="text-center" style="width: 340px;">Status Kehadiran</th>
                                <th style="width: 140px;">Jam Hadir</th>
                                <th style="min-width: 190px;">Catatan / Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows_input)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-secondary fw-semibold">
                                    Tidak ada data santri aktif sesuai filter yang dipilih.
                                </td>
                            </tr>
                            <?php endif; ?>

                            <?php $no = 1; foreach ($rows_input as $s): ?>
                            <?php
                                $sid      = (int) $s['santri_id'];
                                $st_now   = $s['status_kehadiran'] ?: 'Hadir';
                                $def_wk   = $waktu_default_sesi[$f_sesi] ?? '04:30';
                                $wk_now   = $s['waktu_hadir'] ? substr($s['waktu_hadir'], 0, 5) : $def_wk;
                                $foto_url = foto_santri_url($s['foto'] ?? null, $s['jenis_kelamin'] ?? 'L');
                            ?>
                            <tr>
                                <td class="fw-bold text-dark"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-avatar-sm">
                                        <div>
                                            <div class="fw-extrabold" style="color:#0f172a;font-size:0.98rem;"><?= e($s['nama_santri']) ?></div>
                                            <div style="font-size:0.85rem;color:#334155;font-weight:500;">
                                                <i class="fa-solid fa-user-tie me-1 text-success"></i><?= e($s['nama_pengajar'] ?? '-') ?>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="pengajar_id[<?= $sid ?>]" value="<?= (int) $s['pengajar_id'] ?>">
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1 mb-1" style="background:#e0f2fe;color:#0c4a6e;font-weight:700;">
                                        <?= e($s['jenjang'] ?? 'SMP') ?> &bull; Angkatan <?= e($s['tahun_angkatan'] ?? '-') ?>
                                    </span>
                                    <div style="font-size:0.88rem;color:#1e293b;font-weight:600;line-height:1.35;">
                                        <?= e($s['nama_halaqah'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="presensi-choice-group" role="group" aria-label="Pilihan Kehadiran">
                                        <input type="radio" class="btn-check radio-presensi radio-hadir" name="status_kehadiran[<?= $sid ?>]" id="hadir_<?= $sid ?>" value="Hadir" <?= $st_now === 'Hadir' ? 'checked' : '' ?>>
                                        <label class="presensi-choice-lbl lbl-hadir" for="hadir_<?= $sid ?>">Hadir</label>

                                        <input type="radio" class="btn-check radio-presensi" name="status_kehadiran[<?= $sid ?>]" id="sakit_<?= $sid ?>" value="Sakit" <?= $st_now === 'Sakit' ? 'checked' : '' ?>>
                                        <label class="presensi-choice-lbl lbl-sakit" for="sakit_<?= $sid ?>">Sakit</label>

                                        <input type="radio" class="btn-check radio-presensi" name="status_kehadiran[<?= $sid ?>]" id="izin_<?= $sid ?>" value="Izin" <?= $st_now === 'Izin' ? 'checked' : '' ?>>
                                        <label class="presensi-choice-lbl lbl-izin" for="izin_<?= $sid ?>">Izin</label>

                                        <input type="radio" class="btn-check radio-presensi" name="status_kehadiran[<?= $sid ?>]" id="alpa_<?= $sid ?>" value="Alpa" <?= $st_now === 'Alpa' ? 'checked' : '' ?>>
                                        <label class="presensi-choice-lbl lbl-alpa" for="alpa_<?= $sid ?>">Alpa</label>
                                    </div>
                                </td>
                                <td>
                                    <input type="time" name="waktu_hadir[<?= $sid ?>]" class="form-control form-control-sm fw-semibold text-dark" value="<?= e($wk_now) ?>">
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?= $sid ?>]" class="form-control form-control-sm text-dark"
                                           placeholder="Tulis keterangan..." value="<?= e($s['keterangan'] ?? '') ?>">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-light border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-dark fw-semibold" style="font-size:0.9rem;">
                        Pastikan status kehadiran sudah sesuai sebelum menekan tombol simpan.
                    </span>
                    <button type="submit" class="btn btn-siata px-4 py-2">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Seluruh Presensi Sesi Ini
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ======================================================================
         TAB 2: REKAP ABSENSI SANTRI (TEKS JELAS & MUDAH DIBACA)
         ====================================================================== -->
    <div class="tab-pane fade <?= $active_tab === 'rekap' ? 'show active' : '' ?>" id="paneRekapPresensi" role="tabpanel">
        <div class="card-siata p-4 mb-4">
            <form method="GET" action="presensi.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="rekap">
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Bulan Rekap</label>
                    <input type="month" name="bulan" class="form-control fw-semibold" value="<?= e($f_bulan) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Tanggal Tertentu</label>
                    <input type="date" name="rekap_tanggal" class="form-control" value="<?= e($f_rekap_tgl) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark mb-1">Filter Sesi (1–7)</label>
                    <select name="rekap_sesi" class="form-select">
                        <option value="">Semua Sesi Harian (1–7)</option>
                        <?php foreach ($daftar_sesi as $s): ?>
                            <option value="<?= e($s) ?>" <?= ($f_rekap_sesi === $s) ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Tahun Angkatan</label>
                    <select name="angkatan" class="form-select">
                        <option value="">Semua Angkatan</option>
                        <?php foreach ($daftar_angkatan as $angk): ?>
                            <option value="<?= e($angk) ?>" <?= ($f_angkatan === $angk) ? 'selected' : '' ?>>Angkatan <?= e($angk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark mb-1">Kelompok Halaqah</label>
                    <select name="halaqah_id" class="form-select">
                        <option value="0">Semua Halaqah</option>
                        <?php foreach ($list_halaqah as $hlq): ?>
                            <option value="<?= (int) $hlq['id'] ?>" <?= ($f_halaqah_id === (int) $hlq['id']) ? 'selected' : '' ?>>
                                <?= e($hlq['nama_halaqah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-siata w-100" title="Terapkan Filter">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
            </form>
        </div>

        <div class="card-siata">
            <div class="card-header-siata">
                <h5>
                    <i class="fa-solid fa-chart-pie me-1"></i>
                    Rekapitulasi Kehadiran Halaqah Santri
                    (<?= $f_rekap_tgl !== '' ? 'Tanggal: ' . e(format_tgl_indo_presensi($f_rekap_tgl)) : 'Bulan: ' . e($f_bulan) ?>)
                </h5>
                <?php if ($f_rekap_tgl !== '' || $f_rekap_sesi !== '' || $f_angkatan !== '' || $f_halaqah_id > 0): ?>
                    <a href="presensi.php?tab=rekap" class="btn btn-outline-light btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-rotate-left me-1"></i> Reset Filter
                    </a>
                <?php endif; ?>
            </div>
            <div class="p-4 table-responsive">
                <table class="table table-hover table-siata-teal datatable-export align-middle w-100">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Santri</th>
                            <th>Kelompok Halaqah &amp; Pembimbing</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Sakit</th>
                            <th class="text-center">Izin</th>
                            <th class="text-center">Alpa</th>
                            <th class="text-center">Total Sesi</th>
                            <th style="width: 220px;">Persentase Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($rows_rekap as $rk): ?>
                        <?php
                            $tot      = (int) $rk['total_pertemuan'];
                            $hadir    = (int) $rk['jml_hadir'];
                            $sakit    = (int) $rk['jml_sakit'];
                            $izin     = (int) $rk['jml_izin'];
                            $alpa     = (int) $rk['jml_alpa'];
                            $pct      = $tot > 0 ? round(($hadir / $tot) * 100, 1) : 0.0;
                            $bar_c    = $pct >= 85 ? 'bg-success' : ($pct >= 70 ? 'bg-warning' : 'bg-danger');
                            $foto_url = foto_santri_url($rk['foto'] ?? null, $rk['jenis_kelamin'] ?? 'L');
                        ?>
                        <tr>
                            <td class="fw-bold text-dark"><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-avatar-sm">
                                    <div>
                                        <div class="fw-extrabold" style="color:#0f172a;font-size:0.97rem;"><?= e($rk['nama_santri']) ?></div>
                                        <div style="font-size:0.84rem;color:#334155;font-weight:600;">
                                            <?= e($rk['jenjang'] ?? 'SMP') ?> &bull; Angkatan <?= e($rk['tahun_angkatan'] ?? '-') ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold" style="color:#1e293b;font-size:0.92rem;"><?= e($rk['nama_halaqah'] ?? '-') ?></div>
                                <div style="font-size:0.85rem;color:#334155;font-weight:500;">
                                    <i class="fa-solid fa-user-tie me-1 text-success"></i><?= e($rk['nama_pengajar'] ?? '-') ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#dcfce7;color:#166534;font-size:0.88rem;"><?= $hadir ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#fef3c7;color:#92400e;font-size:0.88rem;"><?= $sakit ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#e0f2fe;color:#075985;font-size:0.88rem;"><?= $izin ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#ffe4e6;color:#9f1239;font-size:0.88rem;"><?= $alpa ?></span>
                            </td>
                            <td class="text-center fw-extrabold text-dark"><?= $tot ?></td>
                            <td>
                                <?php if ($tot === 0): ?>
                                    <span class="badge bg-light text-secondary border px-3 py-2 fw-semibold">Belum Ada Presensi</span>
                                <?php else: ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 10px;background:#e2e8f0;border-radius:8px;">
                                            <div class="progress-bar <?= $bar_c ?>" style="width: <?= $pct ?>%"></div>
                                        </div>
                                        <span class="fw-extrabold text-dark" style="font-size:0.9rem;min-width:48px;text-align:right;"><?= $pct ?>%</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function hitungLivePresensi() {
        let hadir = 0, sakit = 0, izin = 0, alpa = 0;
        document.querySelectorAll('.radio-presensi:checked').forEach(function (r) {
            if (r.value === 'Hadir') hadir++;
            else if (r.value === 'Sakit') sakit++;
            else if (r.value === 'Izin') izin++;
            else if (r.value === 'Alpa') alpa++;
        });
        const elH = document.getElementById('liveCountHadir');
        const elS = document.getElementById('liveCountSakit');
        const elI = document.getElementById('liveCountIzin');
        const elA = document.getElementById('liveCountAlpa');
        if (elH) elH.textContent = hadir;
        if (elS) elS.textContent = sakit;
        if (elI) elI.textContent = izin;
        if (elA) elA.textContent = alpa;
    }

    document.querySelectorAll('.radio-presensi').forEach(function (r) {
        r.addEventListener('change', hitungLivePresensi);
    });
    hitungLivePresensi();

    const btnSetAll = document.getElementById('btnSetSemuaHadir');
    if (btnSetAll) {
        btnSetAll.addEventListener('click', function () {
            document.querySelectorAll('.radio-hadir').forEach(function (r) {
                r.checked = true;
            });
            hitungLivePresensi();
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
