<?php
/**
 * FILE: modules/presensi/presensi.php
 * Modul Inovasi Presensi Halaqah Digital — Rumah Qur'an Qurthuba
 * Tampilan Premium + Quick Session Pills + Input 1-Klik + Rekap Per Hari / Minggu / Bulan
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Presensi Halaqah Santri';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$active_tab = $_GET['tab'] ?? ($role === 'orang_tua' ? 'rekap' : 'input');
if (!in_array($active_tab, ['input', 'rekap'], true)) {
    $active_tab = 'input';
}
$alert_msg  = '';
$alert_type = 'success';

$daftar_sesi = [
    'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)',
    'Sesi 3 - Pagi / Dhuha (08.00 - 11.00)',
    'Sesi 4 - Siang / Kondisional (13.00 - 14.30)',
    'Sesi 5 - Sore / Ashar: Halaqah Hadis (16.00 - 17.30)',
    'Sesi 6 - Maghrib: Tilawah / Kajian Jumat (18.00 - 19.30)',
    'Sesi 7 - Ba\'da Isya: Evaluasi & Mutaba\'ah (19.30 - 21.00)',
    'Sesi 1 - Dini Hari / Tahajud (03.00 - 04.30)',
];

$label_sesi_pendek = [
    'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)'             => ['short' => 'Subuh',   'jam' => '04.30', 'icon' => 'fa-sun'],
    'Sesi 3 - Pagi / Dhuha (08.00 - 11.00)'                      => ['short' => 'Pagi',    'jam' => '08.00', 'icon' => 'fa-cloud-sun'],
    'Sesi 4 - Siang / Kondisional (13.00 - 14.30)'               => ['short' => 'Siang',   'jam' => '13.00', 'icon' => 'fa-sun'],
    'Sesi 5 - Sore / Ashar: Halaqah Hadis (16.00 - 17.30)'       => ['short' => 'Sore',    'jam' => '16.00', 'icon' => 'fa-book-open'],
    'Sesi 6 - Maghrib: Tilawah / Kajian Jumat (18.00 - 19.30)'   => ['short' => 'Maghrib', 'jam' => '18.00', 'icon' => 'fa-moon'],
    'Sesi 7 - Ba\'da Isya: Evaluasi & Mutaba\'ah (19.30 - 21.00)' => ['short' => 'Isya',    'jam' => '19.30', 'icon' => 'fa-star-and-crescent'],
    'Sesi 1 - Dini Hari / Tahajud (03.00 - 04.30)'               => ['short' => 'Tahajud', 'jam' => '03.05', 'icon' => 'fa-mosque'],
];

$waktu_default_sesi = [
    'Sesi 1 - Dini Hari / Tahajud (03.00 - 04.30)'               => '03:05',
    'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)'             => '04:30',
    'Sesi 3 - Pagi / Dhuha (08.00 - 11.00)'                      => '08:00',
    'Sesi 4 - Siang / Kondisional (13.00 - 14.30)'               => '13:00',
    'Sesi 5 - Sore / Ashar: Halaqah Hadis (16.00 - 17.30)'       => '16:00',
    'Sesi 6 - Maghrib: Tilawah / Kajian Jumat (18.00 - 19.30)'   => '18:00',
    'Sesi 7 - Ba\'da Isya: Evaluasi & Mutaba\'ah (19.30 - 21.00)' => '19:30',
];

// Angkatan Santri Aktif dari Database
$daftar_angkatan = [];
$res_akt = mysqli_query($conn, "SELECT DISTINCT tahun_angkatan FROM santri WHERE status_santri='Aktif' ORDER BY tahun_angkatan ASC");
if ($res_akt) {
    while ($ra = mysqli_fetch_assoc($res_akt)) {
        $daftar_angkatan[] = $ra['tahun_angkatan'];
    }
}

function format_tgl_indo_presensi(string $tgl): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts    = strtotime($tgl);
    if (!$ts) return $tgl;
    return $hari[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
}

// Filter Parameter Input
$f_tanggal    = $_GET['tanggal'] ?? date('Y-m-d');
$f_sesi       = in_array($_GET['sesi'] ?? '', $daftar_sesi, true) ? $_GET['sesi'] : 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)';
$f_halaqah_id = (int) ($_GET['halaqah_id'] ?? 0);
$f_angkatan   = in_array($_GET['angkatan'] ?? '', $daftar_angkatan, true) ? $_GET['angkatan'] : '';

// Filter Rekap 3 Periode (harian | mingguan | bulanan)
$r_mode       = $_GET['periode'] ?? 'bulanan';
if (!in_array($r_mode, ['harian', 'mingguan', 'bulanan'], true)) {
    $r_mode = 'bulanan';
}
$r_tanggal    = $_GET['rekap_tanggal'] ?? date('Y-m-d');
$f_bulan      = $_GET['bulan'] ?? date('Y-m');
$f_rekap_sesi = in_array($_GET['rekap_sesi'] ?? '', $daftar_sesi, true) ? $_GET['rekap_sesi'] : '';

$ts_ref     = strtotime($r_tanggal) ?: time();
$dow        = (int) date('N', $ts_ref);
$week_start = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts_ref));
$week_end   = date('Y-m-d', strtotime('+' . (7 - $dow) . ' days', $ts_ref));

// Proses Simpan Presensi Massal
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
    $active_tab   = 'input';
    $sesi_short   = $label_sesi_pendek[$p_sesi]['short'] ?? $p_sesi;
    $alert_msg    = "Presensi Halaqah $sesi_short (" . format_tgl_indo_presensi($p_tanggal) . ") berhasil disimpan untuk $tersimpan santri!";
}

// Ambil Daftar Halaqah
$list_halaqah = [];
$res_hlq = mysqli_query($conn, "SELECT h.*, p.nama_pengajar FROM halaqah h LEFT JOIN pengajar p ON h.pengajar_id = p.id ORDER BY h.id ASC");
if ($res_hlq) {
    while ($r = mysqli_fetch_assoc($res_hlq)) {
        $list_halaqah[] = $r;
    }
}

// Query Santri untuk Tab 1 (Input Presensi)
$where_hlq  = ($f_halaqah_id > 0) ? "AND s.halaqah_id = $f_halaqah_id" : "";
$where_angk = ($f_angkatan !== '') ? "AND s.tahun_angkatan = '" . mysqli_real_escape_string($conn, $f_angkatan) . "'" : "";
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$esc_tgl    = mysqli_real_escape_string($conn, $f_tanggal);
$esc_sesi   = mysqli_real_escape_string($conn, $f_sesi);

$sql_input = "SELECT s.id AS santri_id, s.nama_santri, s.nama_panggilan, s.jenis_kelamin, s.foto, s.tahun_angkatan, s.pengajar_id, h.nama_halaqah, p.nama_pengajar,
                     pr.id AS presensi_id, pr.status_kehadiran, pr.waktu_hadir, pr.keterangan
              FROM santri s
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN pengajar p ON s.pengajar_id = p.id
              LEFT JOIN presensi_halaqah pr ON (pr.santri_id = s.id AND pr.tanggal = '$esc_tgl' AND pr.sesi_halaqah = '$esc_sesi')
              WHERE s.status_santri = 'Aktif' $where_hlq $where_angk
              ORDER BY s.tahun_angkatan ASC, s.nama_santri ASC";
$res_input = mysqli_query($conn, $sql_input);
$rows_input = [];
$sudah_diisi_sesi = 0;
if ($res_input) {
    while ($ri = mysqli_fetch_assoc($res_input)) {
        if (!empty($ri['presensi_id'])) $sudah_diisi_sesi++;
        $rows_input[] = $ri;
    }
}

// Query Rekap 3 Periode (Tab 2)
$esc_rtgl   = mysqli_real_escape_string($conn, $r_tanggal);
$esc_wstart = mysqli_real_escape_string($conn, $week_start);
$esc_wend   = mysqli_real_escape_string($conn, $week_end);
$esc_bulan  = mysqli_real_escape_string($conn, $f_bulan);

if ($r_mode === 'harian') {
    $rekap_date_cond = "pr.tanggal = '$esc_rtgl'";
    $periode_label   = 'Per Hari — ' . format_tgl_indo_presensi($r_tanggal);
} elseif ($r_mode === 'mingguan') {
    $rekap_date_cond = "pr.tanggal BETWEEN '$esc_wstart' AND '$esc_wend'";
    $periode_label   = 'Per Minggu — ' . date('d M', strtotime($week_start)) . ' s.d. ' . date('d M Y', strtotime($week_end));
} else {
    $rekap_date_cond = "DATE_FORMAT(pr.tanggal, '%Y-%m') = '$esc_bulan'";
    $periode_label   = 'Per Bulan — ' . date('F Y', strtotime($f_bulan . '-01'));
}

$rekap_sesi_cond = ($f_rekap_sesi !== '')
    ? "AND pr.sesi_halaqah = '" . mysqli_real_escape_string($conn, $f_rekap_sesi) . "'"
    : "";

$sql_rekap = "SELECT s.id, s.nama_santri, s.jenis_kelamin, s.foto, s.tahun_angkatan, h.nama_halaqah, p.nama_pengajar,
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
              ORDER BY s.tahun_angkatan ASC, s.nama_santri ASC";
$res_rekap = mysqli_query($conn, $sql_rekap);

$rows_rekap = [];
$kpi_hadir = 0; $kpi_sakit = 0; $kpi_izin = 0; $kpi_alpa = 0;
if ($res_rekap) {
    while ($rk = mysqli_fetch_assoc($res_rekap)) {
        $rows_rekap[] = $rk;
        $kpi_hadir += (int) $rk['jml_hadir'];
        $kpi_sakit += (int) $rk['jml_sakit'];
        $kpi_izin  += (int) $rk['jml_izin'];
        $kpi_alpa  += (int) $rk['jml_alpa'];
    }
}
$kpi_total = $kpi_hadir + $kpi_sakit + $kpi_izin + $kpi_alpa;
$kpi_pct   = $kpi_total > 0 ? round(($kpi_hadir / $kpi_total) * 100, 1) : 0.0;

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<style>
    .prs-hero {
        background: linear-gradient(120deg, #123336 0%, #1d575b 62%, #266c71 100%);
        border-radius: 16px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 28px rgba(18, 51, 54, 0.16);
        border-bottom: 3px solid #c4ab82;
        margin-bottom: 20px;
    }
    .prs-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: rgba(255, 255, 255, 0.13);
        border: 1px solid rgba(255, 255, 255, 0.22);
        padding: 4px 13px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #f1f5f9;
    }
    .prs-mini-stat {
        background: rgba(255, 255, 255, 0.11);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 12px;
        padding: 9px 16px;
        min-width: 100px;
        text-align: center;
    }
    .prs-mini-stat .num { font-size: 1.32rem; font-weight: 800; line-height: 1.15; }
    .prs-mini-stat .lbl { font-size: 0.76rem; color: rgba(255, 255, 255, 0.8); margin-top: 2px; }

    .prs-tab-bar {
        display: inline-flex;
        background: #eef2f6;
        padding: 5px;
        border-radius: 12px;
        gap: 4px;
    }
    .prs-tab-bar .nav-link {
        border: none;
        border-radius: 9px;
        padding: 9px 18px;
        font-weight: 600;
        font-size: 0.92rem;
        color: #475569;
    }
    .prs-tab-bar .nav-link.active {
        background: #ffffff;
        color: #164e52;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    /* Quick Session Selector Pills */
    .sesi-pill-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .sesi-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sesi-pill-btn:hover {
        border-color: #1b5e63;
        color: #1b5e63;
        background: #f0fdfa;
    }
    .sesi-pill-btn.active {
        background: #1b5e63;
        border-color: #1b5e63;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(27, 94, 99, 0.24);
    }
    .sesi-pill-btn .jam-tag {
        font-size: 0.75rem;
        opacity: 0.78;
        font-weight: 500;
    }

    /* Radio Pill Modern Status Kehadiran */
    .prs-radio-group {
        display: inline-flex;
        gap: 6px;
        flex-wrap: nowrap;
    }
    .prs-radio-group input[type="radio"] {
        display: none;
    }
    .prs-radio-group label {
        padding: 6px 13px;
        border-radius: 8px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        user-select: none;
        transition: all 0.14s ease;
    }
    .prs-radio-group input.st-hadir:checked + label { background: #dcfce7; border-color: #16a34a; color: #15803d; }
    .prs-radio-group input.st-sakit:checked + label { background: #fef3c7; border-color: #d97706; color: #b45309; }
    .prs-radio-group input.st-izin:checked  + label { background: #e0f2fe; border-color: #0284c7; color: #0369a1; }
    .prs-radio-group input.st-alpa:checked  + label { background: #fee2e2; border-color: #dc2626; color: #b91c1c; }

    .prs-periode-switcher {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }
    .prs-periode-switcher a {
        text-decoration: none;
        padding: 7px 16px;
        border-radius: 7px;
        font-size: 0.86rem;
        font-weight: 600;
        color: #475569;
    }
    .prs-periode-switcher a.active {
        background: #1b5e63;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(27, 94, 99, 0.25);
    }

    .prs-table { font-size: 0.95rem; }
    .prs-table thead th { font-size: 0.88rem !important; padding: 13px 12px !important; }
    .prs-table tbody td { padding: 13px 12px !important; }
    .prs-dock {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 16px 24px;
        border-radius: 0 0 14px 14px;
    }
</style>

<!-- HERO HEADER PREMIUM PRESENSI -->
<div class="prs-hero">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="prs-hero-badge mb-2">
                <i class="fa-solid fa-sparkles text-warning"></i>
                <span>Inovasi Digital &middot; Pencatatan Kehadiran Halaqah</span>
            </div>
            <h3 class="fw-bold mb-1 text-white" style="font-size:1.52rem;">Presensi Halaqah Santri</h3>
            <div style="color:rgba(255,255,255,0.8); font-size:0.93rem;">
                Absensi cepat 1-klik per sesi harian yang terintegrasi otomatis ke Rapor &amp; Portal Orang Tua
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="prs-mini-stat">
                <div class="num" style="color:#86efac;"><?= $kpi_pct ?>%</div>
                <div class="lbl">Tingkat Hadir</div>
            </div>
            <div class="prs-mini-stat">
                <div class="num"><?= $kpi_hadir ?></div>
                <div class="lbl">Hadir</div>
            </div>
            <div class="prs-mini-stat">
                <div class="num" style="color:#fde68a;"><?= $kpi_sakit + $kpi_izin ?></div>
                <div class="lbl">Sakit / Izin</div>
            </div>
            <div class="prs-mini-stat">
                <div class="num" style="color:#fda4af;"><?= $kpi_alpa ?></div>
                <div class="lbl">Alpa</div>
            </div>
        </div>
    </div>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0 mb-4 fw-semibold" style="font-size:0.95rem;" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- NAVIGASI TAB PREMIUM -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <ul class="nav prs-tab-bar" role="tablist">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'input' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#paneInputPresensi" type="button" role="tab">
                <i class="fa-solid fa-clipboard-check me-2"></i>Input Presensi Halaqah
            </button>
        </li>
        <?php endif; ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'rekap' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#paneRekapPresensi" type="button" role="tab">
                <i class="fa-solid fa-chart-column me-2"></i>Rekap Harian / Mingguan / Bulanan
            </button>
        </li>
    </ul>
</div>

<div class="tab-content">
    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
    <!-- ==================== TAB 1: INPUT PRESENSI CEPAT ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'input' ? 'show active' : '' ?>" id="paneInputPresensi" role="tabpanel">
        <!-- Quick Session Selector + Filter Tanggal, Angkatan, Halaqah -->
        <div class="card-siata p-4 mb-4">
            <div class="mb-3 pb-3 border-bottom">
                <div class="small fw-bold text-secondary mb-2 text-uppercase" style="letter-spacing:0.04em;">
                    <i class="fa-regular fa-clock me-1"></i>Pilih Cepat Sesi Halaqah:
                </div>
                <div class="sesi-pill-wrap">
                    <?php foreach ($daftar_sesi as $s):
                        $meta = $label_sesi_pendek[$s] ?? ['short' => $s, 'jam' => '', 'icon' => 'fa-clock'];
                    ?>
                    <a href="presensi.php?tab=input&tanggal=<?= e($f_tanggal) ?>&sesi=<?= urlencode($s) ?>&angkatan=<?= urlencode($f_angkatan) ?>&halaqah_id=<?= $f_halaqah_id ?>"
                       class="sesi-pill-btn <?= ($f_sesi === $s) ? 'active' : '' ?>">
                        <i class="fa-solid <?= e($meta['icon']) ?>"></i>
                        <span><?= e($meta['short']) ?></span>
                        <span class="jam-tag"><?= e($meta['jam']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <form method="GET" action="presensi.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="input">
                <input type="hidden" name="sesi" value="<?= e($f_sesi) ?>">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Tanggal Presensi</label>
                    <input type="date" name="tanggal" class="form-control fw-semibold" value="<?= e($f_tanggal) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Angkatan</label>
                    <select name="angkatan" class="form-select">
                        <option value="">Semua Angkatan Aktif</option>
                        <?php foreach ($daftar_angkatan as $angk): ?>
                            <option value="<?= e($angk) ?>" <?= ($f_angkatan === $angk) ? 'selected' : '' ?>>Angkatan <?= e($angk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-secondary mb-1">Kelompok Halaqah</label>
                    <select name="halaqah_id" class="form-select">
                        <option value="0">Semua Halaqah</option>
                        <?php foreach ($list_halaqah as $hlq): ?>
                            <option value="<?= (int) $hlq['id'] ?>" <?= ($f_halaqah_id === (int) $hlq['id']) ? 'selected' : '' ?>>
                                <?= e($hlq['nama_halaqah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-siata-teal w-100">
                        <i class="fa-solid fa-filter me-1"></i>Tampilkan
                    </button>
                    <a href="presensi.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- Form Tabel Input Presensi -->
        <div class="card-siata">
            <form method="POST" action="presensi.php?tab=input&tanggal=<?= e($f_tanggal) ?>&sesi=<?= urlencode($f_sesi) ?>&halaqah_id=<?= $f_halaqah_id ?>&angkatan=<?= urlencode($f_angkatan) ?>">
                <input type="hidden" name="aksi" value="simpan_presensi">
                <input type="hidden" name="tanggal" value="<?= e($f_tanggal) ?>">
                <input type="hidden" name="sesi_halaqah" value="<?= e($f_sesi) ?>">
                <input type="hidden" name="halaqah_id" value="<?= $f_halaqah_id ?>">
                <input type="hidden" name="angkatan" value="<?= e($f_angkatan) ?>">

                <!-- Header Sesi & Live Counter -->
                <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h5 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-clipboard-user me-2" style="color:#1b5e63;"></i><?= e($f_sesi) ?>
                        </h5>
                        <div class="text-muted small">
                            <i class="fa-regular fa-calendar me-1"></i><strong><?= e(format_tgl_indo_presensi($f_tanggal)) ?></strong>
                            &middot;
                            <?php if ($sudah_diisi_sesi > 0): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2">Tersimpan (<?= $sudah_diisi_sesi ?> Santri)</span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2">Belum Disimpan</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2" style="font-size:0.86rem;">
                        <span class="badge rounded-pill px-3 py-2 bg-success-subtle text-success border border-success-subtle">Hadir: <strong id="liveCountHadir">0</strong></span>
                        <span class="badge rounded-pill px-3 py-2 bg-warning-subtle text-warning-emphasis border border-warning-subtle">Sakit: <strong id="liveCountSakit">0</strong></span>
                        <span class="badge rounded-pill px-3 py-2 bg-info-subtle text-info-emphasis border border-info-subtle">Izin: <strong id="liveCountIzin">0</strong></span>
                        <span class="badge rounded-pill px-3 py-2 bg-danger-subtle text-danger border border-danger-subtle">Alpa: <strong id="liveCountAlpa">0</strong></span>
                    </div>
                </div>

                <div class="p-4 table-responsive">
                    <table class="table table-hover table-siata-teal prs-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 48px;" class="text-center">No</th>
                                <th style="min-width: 220px;">Santri</th>
                                <th style="min-width: 170px;">Halaqah &amp; Angkatan</th>
                                <th class="text-center" style="min-width: 310px;">Status Kehadiran</th>
                                <th style="width: 120px;">Jam Hadir</th>
                                <th style="min-width: 180px;">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows_input)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">Tidak ada santri aktif pada filter yang dipilih.</td></tr>
                            <?php endif; ?>
                            <?php $no = 1; foreach ($rows_input as $s):
                                $sid      = (int) $s['santri_id'];
                                $st_now   = $s['status_kehadiran'] ?: 'Hadir';
                                $def_wk   = $waktu_default_sesi[$f_sesi] ?? '04:30';
                                $wk_now   = $s['waktu_hadir'] ? substr($s['waktu_hadir'], 0, 5) : $def_wk;
                                $foto_url = foto_santri_url($s['foto'] ?? null, $s['jenis_kelamin'] ?? 'L');
                            ?>
                            <tr>
                                <td class="text-center text-muted fw-bold"><?= $no++ ?></td>
                                <td>
                                    <input type="hidden" name="pengajar_id[<?= $sid ?>]" value="<?= (int) ($s['pengajar_id'] ?: 1) ?>">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-avatar-sm" style="width:42px;height:42px;">
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size:1.02rem;"><?= e($s['nama_santri']) ?></div>
                                            <div class="text-muted" style="font-size:0.82rem;"><?= e($s['nama_pengajar'] ?? '-') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size:0.9rem;"><?= e($s['nama_halaqah'] ?? '-') ?></div>
                                    <div class="text-muted" style="font-size:0.8rem;">Angkatan <?= e($s['tahun_angkatan']) ?></div>
                                </td>
                                <td class="text-center">
                                    <div class="prs-radio-group">
                                        <input type="radio" class="radio-presensi radio-hadir st-hadir" name="status_kehadiran[<?= $sid ?>]" id="st_h_<?= $sid ?>" value="Hadir" <?= $st_now === 'Hadir' ? 'checked' : '' ?>>
                                        <label for="st_h_<?= $sid ?>">Hadir</label>

                                        <input type="radio" class="radio-presensi st-sakit" name="status_kehadiran[<?= $sid ?>]" id="st_s_<?= $sid ?>" value="Sakit" <?= $st_now === 'Sakit' ? 'checked' : '' ?>>
                                        <label for="st_s_<?= $sid ?>">Sakit</label>

                                        <input type="radio" class="radio-presensi st-izin" name="status_kehadiran[<?= $sid ?>]" id="st_i_<?= $sid ?>" value="Izin" <?= $st_now === 'Izin' ? 'checked' : '' ?>>
                                        <label for="st_i_<?= $sid ?>">Izin</label>

                                        <input type="radio" class="radio-presensi st-alpa" name="status_kehadiran[<?= $sid ?>]" id="st_a_<?= $sid ?>" value="Alpa" <?= $st_now === 'Alpa' ? 'checked' : '' ?>>
                                        <label for="st_a_<?= $sid ?>">Alpa</label>
                                    </div>
                                </td>
                                <td>
                                    <input type="time" name="waktu_hadir[<?= $sid ?>]" class="form-control form-control-sm fw-semibold" value="<?= e($wk_now) ?>">
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?= $sid ?>]" class="form-control form-control-sm" value="<?= e($s['keterangan'] ?? '') ?>" placeholder="Opsional...">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Action Dock Bawah Tabel -->
                <?php if (!empty($rows_input)): ?>
                <div class="prs-dock d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <button type="button" class="btn btn-outline-success bg-white px-3 fw-semibold rounded-2" id="btnSetSemuaHadir">
                        <i class="fa-solid fa-check-double me-1"></i>Tandai Semua Hadir
                    </button>
                    <button type="submit" class="btn btn-siata-teal px-4 py-2 fw-semibold rounded-2 shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Presensi Sesi Ini
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ==================== TAB 2: REKAP KEHADIRAN 3 PERIODE ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'rekap' ? 'show active' : '' ?>" id="paneRekapPresensi" role="tabpanel">
        <div class="card-siata p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 mb-3 border-bottom">
                <div>
                    <div class="fw-bold text-dark" style="font-size:1.02rem;">Rekapitulasi Kehadiran Halaqah</div>
                    <div class="text-muted small">Periode aktif: <strong class="text-dark"><?= e($periode_label) ?></strong></div>
                </div>
                <div class="prs-periode-switcher">
                    <a href="presensi.php?tab=rekap&periode=harian&rekap_tanggal=<?= e($r_tanggal) ?>&halaqah_id=<?= $f_halaqah_id ?>" class="<?= $r_mode === 'harian' ? 'active' : '' ?>">Per Hari</a>
                    <a href="presensi.php?tab=rekap&periode=mingguan&rekap_tanggal=<?= e($r_tanggal) ?>&halaqah_id=<?= $f_halaqah_id ?>" class="<?= $r_mode === 'mingguan' ? 'active' : '' ?>">Per Minggu</a>
                    <a href="presensi.php?tab=rekap&periode=bulanan&bulan=<?= e($f_bulan) ?>&halaqah_id=<?= $f_halaqah_id ?>" class="<?= $r_mode === 'bulanan' ? 'active' : '' ?>">Per Bulan</a>
                </div>
            </div>

            <form method="GET" action="presensi.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="rekap">
                <input type="hidden" name="periode" value="<?= e($r_mode) ?>">

                <?php if ($r_mode === 'bulanan'): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Pilih Bulan</label>
                    <input type="month" name="bulan" class="form-control" value="<?= e($f_bulan) ?>">
                </div>
                <?php else: ?>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1"><?= $r_mode === 'mingguan' ? 'Tanggal di Pekan (Senin–Ahad)' : 'Pilih Tanggal' ?></label>
                    <input type="date" name="rekap_tanggal" class="form-control" value="<?= e($r_tanggal) ?>">
                </div>
                <?php endif; ?>

                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Filter Sesi</label>
                    <select name="rekap_sesi" class="form-select">
                        <option value="">Semua Sesi Harian</option>
                        <?php foreach ($daftar_sesi as $s): ?>
                            <option value="<?= e($s) ?>" <?= ($f_rekap_sesi === $s) ? 'selected' : '' ?>><?= e($label_sesi_pendek[$s]['short'] ?? $s) ?> (<?= e($label_sesi_pendek[$s]['jam'] ?? '') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-secondary mb-1">Angkatan</label>
                    <select name="angkatan" class="form-select">
                        <option value="">Semua</option>
                        <?php foreach ($daftar_angkatan as $angk): ?>
                            <option value="<?= e($angk) ?>" <?= ($f_angkatan === $angk) ? 'selected' : '' ?>><?= e($angk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-secondary mb-1">Halaqah</label>
                    <select name="halaqah_id" class="form-select">
                        <option value="0">Semua</option>
                        <?php foreach ($list_halaqah as $hlq): ?>
                            <option value="<?= (int) $hlq['id'] ?>" <?= ($f_halaqah_id === (int) $hlq['id']) ? 'selected' : '' ?>><?= e($hlq['nama_halaqah']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                    <a href="presensi.php?tab=rekap&periode=<?= e($r_mode) ?>" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <div class="card-siata">
            <div class="p-4 table-responsive">
                <table class="table table-hover table-siata-teal datatable-export prs-table align-middle w-100">
                    <thead>
                        <tr>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>Santri</th>
                            <th>Halaqah &amp; Pembimbing</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Sakit</th>
                            <th class="text-center">Izin</th>
                            <th class="text-center">Alpa</th>
                            <th class="text-center">Total</th>
                            <th style="min-width: 190px;">% Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($rows_rekap as $rk):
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
                            <td class="text-center text-muted fw-bold"><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-avatar-sm" style="width:40px;height:40px;">
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size:1rem;"><?= e($rk['nama_santri']) ?></div>
                                        <div class="text-muted" style="font-size:0.82rem;">Angkatan <?= e($rk['tahun_angkatan']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($rk['nama_halaqah'] ?? '-') ?></div>
                                <div class="text-muted" style="font-size:0.82rem;"><?= e($rk['nama_pengajar'] ?? '-') ?></div>
                            </td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold"><?= $hadir ?></span></td>
                            <td class="text-center"><span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1 fw-bold"><?= $sakit ?></span></td>
                            <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1 fw-bold"><?= $izin ?></span></td>
                            <td class="text-center"><span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 fw-bold"><?= $alpa ?></span></td>
                            <td class="text-center fw-bold text-dark"><?= $tot ?></td>
                            <td>
                                <?php if ($tot === 0): ?>
                                    <span class="badge bg-light text-secondary border px-3 py-1">Belum ada data</span>
                                <?php else: ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1 rounded-pill" style="height: 8px; background:#e2e8f0;">
                                            <div class="progress-bar rounded-pill <?= $bar_c ?>" style="width: <?= $pct ?>%"></div>
                                        </div>
                                        <span class="fw-bold text-dark" style="min-width:46px;"><?= $pct ?>%</span>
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
