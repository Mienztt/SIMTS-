<?php
/**
 * FILE: modules/mutabaah/mutabaah_santri.php
 * Modul Mutaba'ah Yaumiyah Santri — Tampilan Premium:
 * 1. Input Massal Harian (Semua Santri x Dropdown Kegiatan + Live Count + Pilih Semua Terlaksana)
 * 2. Rekapitulasi 3 Periode: Harian, Mingguan (Senin–Ahad), dan Bulanan
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Mutaba\'ah Yaumiyah Santri';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$nama_user  = $_SESSION['nama_lengkap'] ?? 'Musyrif / Pengajar';
$active_tab = $_GET['tab'] ?? ($role === 'orang_tua' ? 'rekap' : 'input');
if (!in_array($active_tab, ['input', 'rekap'], true)) {
    $active_tab = 'input';
}
$alert_msg  = '';
$alert_type = 'success';

// Filter Parameter Input & Rekap
$f_tanggal     = $_GET['tanggal'] ?? date('Y-m-d');
$f_angkatan    = trim($_GET['angkatan'] ?? '');
$f_halaqah     = (int) ($_GET['halaqah_id'] ?? 0);

// Filter Rekap 3 Periode (harian | mingguan | bulanan)
$r_mode        = $_GET['periode'] ?? 'bulanan';
if (!in_array($r_mode, ['harian', 'mingguan', 'bulanan'], true)) {
    $r_mode = 'bulanan';
}
$r_tanggal     = $_GET['r_tanggal'] ?? date('Y-m-d');
$r_bulan       = $_GET['bulan'] ?? date('Y-m');
$r_halaqah     = (int) ($_GET['r_halaqah_id'] ?? 0);

// Hitung Rentang Tanggal untuk Mode Mingguan (Senin s.d. Ahad)
$ts_ref        = strtotime($r_tanggal) ?: time();
$dow           = (int) date('N', $ts_ref); // 1=Senin .. 7=Ahad
$week_start    = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts_ref));
$week_end      = date('Y-m-d', strtotime('+' . (7 - $dow) . ' days', $ts_ref));

// Ambil Daftar Santri Aktif
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT s.id, s.nama_santri, s.nama_panggilan, s.foto, s.jenis_kelamin, s.tahun_angkatan, s.halaqah_id, h.nama_halaqah
                              FROM santri s
                              LEFT JOIN halaqah h ON s.halaqah_id = h.id
                              WHERE s.status_santri='Aktif' $where_ortu
                              ORDER BY s.tahun_angkatan ASC, s.nama_santri ASC");
if ($res_s) {
    while ($r = mysqli_fetch_assoc($res_s)) {
        $list_santri[] = $r;
    }
}

$list_halaqah = [];
$res_hlq = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
if ($res_hlq) {
    while ($rh = mysqli_fetch_assoc($res_hlq)) {
        $list_halaqah[] = $rh;
    }
}

$daftar_angkatan = [];
$res_akt = mysqli_query($conn, "SELECT DISTINCT tahun_angkatan FROM santri WHERE status_santri='Aktif' ORDER BY tahun_angkatan ASC");
if ($res_akt) {
    while ($ra = mysqli_fetch_assoc($res_akt)) {
        $daftar_angkatan[] = $ra['tahun_angkatan'];
    }
}

$total_amalan_aktif = hitung_total($conn, "SELECT COUNT(*) FROM master_mutabaah WHERE status_aktif='Aktif'", 21);

// Proses Simpan Massal Mutaba'ah Harian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'simpan_massal') {
    cek_role(['admin', 'pengajar']);
    $p_tanggal  = !empty($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
    $p_angkatan = trim($_POST['angkatan'] ?? '');
    $p_halaqah  = (int) ($_POST['halaqah_id'] ?? 0);
    $matriks    = $_POST['matriks'] ?? [];

    $f_tanggal  = $p_tanggal;
    $f_angkatan = $p_angkatan;
    $f_halaqah  = $p_halaqah;
    $active_tab = 'input';

    $jml_santri_disimpan = 0;
    $jml_sel_disimpan    = 0;

    foreach ($matriks as $sid_raw => $items_map) {
        $sid_m = (int) $sid_raw;
        if ($sid_m <= 0 || !is_array($items_map)) {
            continue;
        }
        $santri_ada_isian = false;
        foreach ($items_map as $mid_raw => $val_raw) {
            $mid_m = (int) $mid_raw;
            if ($mid_m <= 0) {
                continue;
            }
            $val_clean = trim((string) $val_raw);
            if ($val_clean === '') {
                $del = mysqli_prepare($conn, "DELETE FROM mutabaah_santri WHERE santri_id=? AND tanggal=? AND master_mutabaah_id=?");
                mysqli_stmt_bind_param($del, 'isi', $sid_m, $p_tanggal, $mid_m);
                mysqli_stmt_execute($del);
                mysqli_stmt_close($del);
                continue;
            }
            $st_pel = in_array($val_clean, ['Ya', 'Tidak', 'Uzur'], true) ? $val_clean : 'Ya';
            $cap    = $st_pel === 'Ya' ? 'Terlaksana' : ($st_pel === 'Uzur' ? 'Uzur Syar\'i' : 'Tidak');

            $cek = mysqli_prepare($conn, "SELECT id FROM mutabaah_santri WHERE santri_id=? AND tanggal=? AND master_mutabaah_id=? LIMIT 1");
            mysqli_stmt_bind_param($cek, 'isi', $sid_m, $p_tanggal, $mid_m);
            mysqli_stmt_execute($cek);
            $res_c = mysqli_stmt_get_result($cek);

            if ($row_c = mysqli_fetch_assoc($res_c)) {
                $id_ms = (int) $row_c['id'];
                $upd = mysqli_prepare($conn, "UPDATE mutabaah_santri SET status_pelaksanaan=?, jumlah_capaian=?, diinput_oleh=? WHERE id=?");
                mysqli_stmt_bind_param($upd, 'sssi', $st_pel, $cap, $nama_user, $id_ms);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            } else {
                $ins = mysqli_prepare($conn, "INSERT INTO mutabaah_santri (santri_id, tanggal, master_mutabaah_id, status_pelaksanaan, jumlah_capaian, diinput_oleh) VALUES (?,?,?,?,?,?)");
                mysqli_stmt_bind_param($ins, 'isisss', $sid_m, $p_tanggal, $mid_m, $st_pel, $cap, $nama_user);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
            }
            mysqli_stmt_close($cek);
            $jml_sel_disimpan++;
            $santri_ada_isian = true;
        }
        if ($santri_ada_isian) {
            $jml_santri_disimpan++;
        }
    }

    $alert_msg = "Mutaba'ah Harian tanggal " . date('d M Y', strtotime($p_tanggal)) . " berhasil disimpan ($jml_santri_disimpan santri, $jml_sel_disimpan catatan kegiatan)!";
}

// Data Matriks untuk Tanggal Terpilih (Tab 1)
$esc_tgl = mysqli_real_escape_string($conn, $f_tanggal);
$matriks_data = [];
$santri_terisi_set = [];
$res_mat = mysqli_query($conn, "SELECT santri_id, master_mutabaah_id, status_pelaksanaan FROM mutabaah_santri WHERE tanggal = '$esc_tgl'");
if ($res_mat) {
    while ($rm = mysqli_fetch_assoc($res_mat)) {
        $sid_k = (int) $rm['santri_id'];
        $mid_k = (int) $rm['master_mutabaah_id'];
        $matriks_data[$sid_k][$mid_k] = $rm['status_pelaksanaan'];
        $santri_terisi_set[$sid_k] = true;
    }
}

$list_santri_tampil = array_values(array_filter($list_santri, function ($s) use ($f_angkatan, $f_halaqah) {
    if ($f_angkatan !== '' && $s['tahun_angkatan'] !== $f_angkatan) return false;
    if ($f_halaqah > 0 && (int) $s['halaqah_id'] !== $f_halaqah) return false;
    return true;
}));

// Urutan 21 Kolom Kegiatan
$kolom_kegiatan = [
    ['id' => 1,  'label' => 'Shubuh',   'group' => 'wajib',   'title' => 'Shalat Shubuh Berjamaah'],
    ['id' => 2,  'label' => 'Dzuhur',   'group' => 'wajib',   'title' => 'Shalat Dzuhur Berjamaah'],
    ['id' => 3,  'label' => 'Ashar',    'group' => 'wajib',   'title' => 'Shalat Ashar Berjamaah'],
    ['id' => 4,  'label' => 'Maghrib',  'group' => 'wajib',   'title' => 'Shalat Maghrib Berjamaah'],
    ['id' => 5,  'label' => 'Isya',     'group' => 'wajib',   'title' => 'Shalat Isya Berjamaah'],
    ['id' => 6,  'label' => 'Tahajjud', 'group' => 'sunnah',  'title' => 'Shalat Tahajjud'],
    ['id' => 7,  'label' => 'Sahur',    'group' => 'sunnah',  'title' => 'Sahur Sunnah'],
    ['id' => 8,  'label' => 'Syuruq',   'group' => 'sunnah',  'title' => 'Shalat Syuruq / Isyraq'],
    ['id' => 9,  'label' => 'Dhuha',    'group' => 'sunnah',  'title' => 'Shalat Sunnah Dhuha'],
    ['id' => 15, 'label' => 'Shaum',    'group' => 'sunnah',  'title' => 'Shaum / Puasa Sunnah'],
    ['id' => 10, 'label' => 'QS',       'group' => 'rawatib', 'title' => 'Qobliyah Shubuh'],
    ['id' => 11, 'label' => 'QD',       'group' => 'rawatib', 'title' => 'Qobliyah Dzuhur'],
    ['id' => 12, 'label' => 'BD',       'group' => 'rawatib', 'title' => 'Ba\'diyah Dzuhur'],
    ['id' => 13, 'label' => 'BM',       'group' => 'rawatib', 'title' => 'Ba\'diyah Maghrib'],
    ['id' => 14, 'label' => 'BI',       'group' => 'rawatib', 'title' => 'Ba\'diyah Isya'],
    ['id' => 16, 'label' => 'Shubuh',   'group' => 'halaqoh', 'title' => 'Halaqoh Shubuh'],
    ['id' => 17, 'label' => 'Pagi',     'group' => 'halaqoh', 'title' => 'Halaqoh Pagi'],
    ['id' => 18, 'label' => 'Siang',    'group' => 'halaqoh', 'title' => 'Halaqoh Siang'],
    ['id' => 19, 'label' => 'Sore',     'group' => 'halaqoh', 'title' => 'Halaqoh Sore'],
    ['id' => 20, 'label' => 'Malam',    'group' => 'halaqoh', 'title' => 'Halaqoh Malam'],
    ['id' => 21, 'label' => 'Piket',    'group' => 'adab',    'title' => 'Piket Kebersihan Asrama & Masjid'],
];

// Query Rekap 3 Periode (Harian, Mingguan, Bulanan)
$esc_rtgl   = mysqli_real_escape_string($conn, $r_tanggal);
$esc_wstart = mysqli_real_escape_string($conn, $week_start);
$esc_wend   = mysqli_real_escape_string($conn, $week_end);
$esc_bulan  = mysqli_real_escape_string($conn, $r_bulan);

if ($r_mode === 'harian') {
    $date_cond     = "ms.tanggal = '$esc_rtgl'";
    $periode_label = 'Harian — ' . date('d M Y', strtotime($r_tanggal));
} elseif ($r_mode === 'mingguan') {
    $date_cond     = "ms.tanggal BETWEEN '$esc_wstart' AND '$esc_wend'";
    $periode_label = 'Mingguan — ' . date('d M', strtotime($week_start)) . ' s.d. ' . date('d M Y', strtotime($week_end));
} else {
    $date_cond     = "DATE_FORMAT(ms.tanggal, '%Y-%m') = '$esc_bulan'";
    $periode_label = 'Bulanan — ' . date('F Y', strtotime($r_bulan . '-01'));
}

$where_rekap_hlq = ($r_halaqah > 0) ? "AND s.halaqah_id = $r_halaqah" : "";
$sql_rekap = "SELECT s.id, s.nama_santri, s.nama_panggilan, s.foto, s.jenis_kelamin, s.tahun_angkatan, h.nama_halaqah,
                     COUNT(DISTINCT ms.tanggal) AS jml_hari,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' AND ms.master_mutabaah_id BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS jml_wajib,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' AND ms.master_mutabaah_id BETWEEN 6 AND 15 THEN 1 ELSE 0 END) AS jml_sunnah,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' AND ms.master_mutabaah_id BETWEEN 16 AND 21 THEN 1 ELSE 0 END) AS jml_halaqoh,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' THEN 1 ELSE 0 END) AS jml_ya,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Tidak' THEN 1 ELSE 0 END) AS jml_tidak,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Uzur' THEN 1 ELSE 0 END) AS jml_uzur,
                     COUNT(ms.id) AS total_isian
              FROM santri s
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN mutabaah_santri ms ON (ms.santri_id = s.id AND $date_cond)
              WHERE s.status_santri = 'Aktif' $where_ortu $where_rekap_hlq
              GROUP BY s.id
              ORDER BY jml_ya DESC, s.nama_santri ASC";
$res_rekap = mysqli_query($conn, $sql_rekap);

$rekap_rows   = [];
$sum_ya_all   = 0;
$sum_tdk_all  = 0;
$sum_uzr_all  = 0;
$sum_tot_all  = 0;
if ($res_rekap) {
    while ($rk = mysqli_fetch_assoc($res_rekap)) {
        $rekap_rows[] = $rk;
        $sum_ya_all  += (int) $rk['jml_ya'];
        $sum_tdk_all += (int) $rk['jml_tidak'];
        $sum_uzr_all += (int) $rk['jml_uzur'];
        $sum_tot_all += (int) $rk['total_isian'];
    }
}
$avg_ketaatan_periode = $sum_tot_all > 0 ? round((($sum_ya_all + $sum_uzr_all) / $sum_tot_all) * 100, 1) : 0.0;

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<style>
    .mtb-hero {
        background: linear-gradient(120deg, #123336 0%, #1d575b 62%, #266c71 100%);
        border-radius: 16px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 28px rgba(18, 51, 54, 0.16);
        border-bottom: 3px solid #c4ab82;
        margin-bottom: 22px;
    }
    .mtb-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.13);
        border: 1px solid rgba(255, 255, 255, 0.22);
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        color: #f1f5f9;
    }
    .mtb-mini-stat {
        background: rgba(255, 255, 255, 0.10);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        padding: 10px 16px;
        min-width: 118px;
        backdrop-filter: blur(4px);
    }
    .mtb-mini-stat .num { font-size: 1.25rem; font-weight: 800; line-height: 1.15; }
    .mtb-mini-stat .lbl { font-size: 0.73rem; color: rgba(255, 255, 255, 0.78); }

    /* Segmented Tabs Premium */
    .mtb-tab-bar {
        display: inline-flex;
        background: #eef2f6;
        padding: 5px;
        border-radius: 12px;
        gap: 4px;
    }
    .mtb-tab-bar .nav-link {
        border: none;
        border-radius: 9px;
        padding: 9px 18px;
        font-weight: 600;
        font-size: 0.88rem;
        color: #475569;
        transition: all 0.18s ease;
    }
    .mtb-tab-bar .nav-link.active {
        background: #ffffff;
        color: #164e52;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    /* Periode Switcher (Harian / Mingguan / Bulanan) */
    .periode-switcher {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }
    .periode-switcher a {
        text-decoration: none;
        padding: 6px 16px;
        border-radius: 7px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #475569;
        transition: all 0.15s ease;
    }
    .periode-switcher a.active {
        background: #1b5e63;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(27, 94, 99, 0.25);
    }

    /* Matriks Premium */
    .mtb-matrix-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: auto;
        max-height: 600px;
        background: #ffffff;
    }
    .mtb-matrix-table {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.92rem;
    }
    .mtb-matrix-table th, .mtb-matrix-table td {
        border-right: 1px solid #e2e8f0;
        border-bottom: 1px solid #eef2f6;
        vertical-align: middle;
    }
    .mtb-matrix-table thead th {
        position: sticky;
        top: 0;
        z-index: 4;
        font-weight: 700;
        font-size: 0.86rem;
        letter-spacing: 0.01em;
    }
    .mtb-matrix-table thead tr:nth-child(2) th {
        top: 37px;
        z-index: 4;
        font-size: 0.84rem;
    }
    .mtb-sticky-col {
        position: sticky;
        left: 0;
        background: #ffffff !important;
        z-index: 3;
        box-shadow: 3px 0 10px rgba(15, 23, 42, 0.05);
    }
    .mtb-matrix-table thead .mtb-sticky-col {
        background: #f8fafc !important;
        z-index: 6 !important;
    }
    .mtb-matrix-table tbody tr:hover td {
        background-color: #f8fafc;
    }
    .mtb-matrix-table tbody tr:hover .mtb-sticky-col {
        background-color: #f1f5f9 !important;
    }
    .mtb-select {
        width: 58px;
        height: 36px;
        padding: 0 4px;
        font-size: 0.95rem;
        font-weight: 700;
        text-align: center;
        border-radius: 8px;
        border: 1.5px solid #cbd5e1;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .mtb-select:focus { outline: none; box-shadow: 0 0 0 2px rgba(27, 94, 99, 0.22); }
    .mtb-select.val-ya    { background-color: #dcfce7; color: #15803d; border-color: #86efac; }
    .mtb-select.val-tidak { background-color: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
    .mtb-select.val-uzur  { background-color: #fef3c7; color: #b45309; border-color: #fcd34d; }
    .mtb-select.val-empty { background-color: #ffffff; color: #94a3b8; }

    .th-grp-wajib   { background: #e6f4f5 !important; color: #134e4a !important; }
    .th-grp-sunnah  { background: #eff6ff !important; color: #1e3a8a !important; }
    .th-grp-rawatib { background: #fefce8 !important; color: #854d0e !important; }
    .th-grp-halaqoh { background: #f0fdf4 !important; color: #14532d !important; }
    .th-grp-adab    { background: #f8fafc !important; color: #334155 !important; }

    .mtb-action-dock {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        margin-top: 16px;
    }
    @media print {
        .no-print, .simts-sidebar, .simts-topbar { display: none !important; }
        .simts-main { margin-left: 0 !important; padding: 0 !important; }
        .mtb-matrix-wrap { max-height: none !important; overflow: visible !important; }
    }
</style>

<!-- HERO BANNER PREMIUM -->
<div class="mtb-hero no-print">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="mtb-hero-badge mb-2">
                <i class="fa-solid fa-moon text-warning"></i>
                <span>Rumah Qur'an Qurthuba &middot; Evaluasi Ibadah Harian</span>
            </div>
            <h3 class="fw-bold mb-1 text-white">Mutaba'ah Yaumiyah Santri</h3>
            <div style="color:rgba(255,255,255,0.78); font-size:0.88rem;">
                Pencatatan serentak Shalat 5 Waktu, Sunnah/Rawatib, Halaqoh &amp; Piket serta rekap Harian, Mingguan, dan Bulanan
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="mtb-mini-stat">
                <div class="num"><?= count($list_santri) ?></div>
                <div class="lbl">Santri Aktif</div>
            </div>
            <div class="mtb-mini-stat">
                <div class="num"><?= $total_amalan_aktif ?></div>
                <div class="lbl">Butir Ibadah</div>
            </div>
            <div class="mtb-mini-stat">
                <div class="num"><?= count($santri_terisi_set) ?> / <?= count($list_santri) ?></div>
                <div class="lbl">Terisi (<?= e(date('d/m', strtotime($f_tanggal))) ?>)</div>
            </div>
        </div>
    </div>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0 rounded-3 no-print" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- NAVIGASI TAB PREMIUM + TOMBOL KELOLA -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 no-print">
    <ul class="nav mtb-tab-bar" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'input' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#paneInputMutabaah" type="button" role="tab">
                <i class="fa-solid fa-table-cells me-2"></i><?= ($role === 'orang_tua') ? "Pantau Harian" : "Isi Mutaba'ah Harian" ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'rekap' ? 'active' : '' ?>"
                    data-bs-toggle="tab" data-bs-target="#paneRekapMutabaah" type="button" role="tab">
                <i class="fa-solid fa-chart-column me-2"></i>Rekap Harian / Mingguan / Bulanan
            </button>
        </li>
    </ul>

    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <a href="master_mutabaah.php" class="btn btn-outline-siata-teal btn-sm px-3 rounded-2 fw-semibold">
            <i class="fa-solid fa-sliders me-1"></i>Kelola Butir Amalan
        </a>
        <?php endif; ?>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm px-3 rounded-2 fw-semibold">
            <i class="fa-solid fa-print me-1"></i>Cetak Lembar
        </button>
    </div>
</div>

<div class="tab-content">
    <!-- ==================== TAB 1: INPUT MASSAL MUTABA'AH HARIAN ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'input' ? 'show active' : '' ?>" id="paneInputMutabaah" role="tabpanel">
        <!-- Filter Bar Clean -->
        <div class="card-siata p-3 px-4 mb-4 no-print">
            <form method="GET" action="mutabaah_santri.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="input">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Tanggal Lembar</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= e($f_tanggal) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Angkatan</label>
                    <select name="angkatan" class="form-select">
                        <option value="">Semua Angkatan</option>
                        <?php foreach ($daftar_angkatan as $akt): ?>
                            <option value="<?= e($akt) ?>" <?= $f_angkatan === $akt ? 'selected' : '' ?>>Angkatan <?= e($akt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kelompok Halaqah</label>
                    <select name="halaqah_id" class="form-select">
                        <option value="0">Semua Halaqah</option>
                        <?php foreach ($list_halaqah as $hlq): ?>
                            <option value="<?= (int) $hlq['id'] ?>" <?= $f_halaqah === (int) $hlq['id'] ? 'selected' : '' ?>><?= e($hlq['nama_halaqah']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-siata-teal w-100">
                        <i class="fa-solid fa-filter me-1"></i>Tampilkan
                    </button>
                    <a href="mutabaah_santri.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- Lembar Matriks Massal -->
        <form method="POST" action="mutabaah_santri.php?tab=input&tanggal=<?= e($f_tanggal) ?>&angkatan=<?= e($f_angkatan) ?>&halaqah_id=<?= $f_halaqah ?>" id="formMassalMutabaah">
            <input type="hidden" name="aksi" value="simpan_massal">
            <input type="hidden" name="tanggal" value="<?= e($f_tanggal) ?>">
            <input type="hidden" name="angkatan" value="<?= e($f_angkatan) ?>">
            <input type="hidden" name="halaqah_id" value="<?= $f_halaqah ?>">

            <div class="card-siata p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-uppercase" style="color:#0f172a; letter-spacing:0.03em;">
                            Laporan Mutaba'ah Harian Santri Rumah Qur'an Qurthuba
                        </h6>
                        <div class="text-muted small">
                            Tanggal: <strong class="text-dark"><?= e(date('d M Y', strtotime($f_tanggal))) ?></strong>
                            &middot; Menampilkan <strong><?= count($list_santri_tampil) ?></strong> santri aktif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 no-print" style="font-size:0.76rem;">
                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1">✓ Terlaksana</span>
                        <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">✗ Tidak</span>
                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">U Uzur</span>
                        <span class="badge rounded-pill bg-light text-secondary border px-2 py-1">— Kosong</span>
                    </div>
                </div>

                <div class="mtb-matrix-wrap">
                    <table class="table mtb-matrix-table text-center">
                        <thead>
                            <tr>
                                <th rowspan="2" class="mtb-sticky-col text-start px-3" style="min-width:215px;">Nama Santri</th>
                                <th colspan="5" class="th-grp-wajib py-2">Shalat Wajib</th>
                                <th colspan="5" class="th-grp-sunnah py-2">Ibadah Sunnah</th>
                                <th colspan="5" class="th-grp-rawatib py-2">Rawatib</th>
                                <th colspan="5" class="th-grp-halaqoh py-2">Halaqoh</th>
                                <th rowspan="2" class="th-grp-adab px-3">Piket</th>
                                <th rowspan="2" class="th-grp-adab px-3 no-print" style="min-width:72px;">Tuntas</th>
                            </tr>
                            <tr>
                                <?php foreach ($kolom_kegiatan as $col): if ($col['id'] === 21) continue; ?>
                                    <th class="th-grp-<?= e($col['group']) ?> text-nowrap py-2 px-2" title="<?= e($col['title']) ?>"><?= e($col['label']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list_santri_tampil)): ?>
                                <tr><td colspan="23" class="text-center text-muted py-5">Tidak ada santri aktif pada filter yang dipilih.</td></tr>
                            <?php else: ?>
                                <?php $no_m = 1; foreach ($list_santri_tampil as $sm):
                                    $sid_m = (int) $sm['id'];
                                    $row_ya_cnt = 0;
                                    foreach ($kolom_kegiatan as $ck) {
                                        if (($matriks_data[$sid_m][$ck['id']] ?? '') === 'Ya') $row_ya_cnt++;
                                    }
                                ?>
                                <tr data-row-santri="<?= $sid_m ?>">
                                    <td class="text-start mtb-sticky-col px-3 py-2" title="<?= e($sm['nama_santri']) ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="text-muted fw-semibold" style="font-size:0.86rem; min-width:22px;"><?= $no_m++ ?>.</span>
                                            <div>
                                                <div class="fw-bold text-dark lh-sm" style="font-size:0.96rem;"><?= e($sm['nama_panggilan'] ?: $sm['nama_santri']) ?></div>
                                                <?php if (!empty($sm['nama_panggilan']) && $sm['nama_panggilan'] !== $sm['nama_santri']): ?>
                                                    <div class="text-muted" style="font-size:0.78rem;"><?= e($sm['nama_santri']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <?php foreach ($kolom_kegiatan as $col):
                                        $mid = $col['id'];
                                        $cur = $matriks_data[$sid_m][$mid] ?? '';
                                        $cls = $cur === 'Ya' ? 'val-ya' : ($cur === 'Tidak' ? 'val-tidak' : ($cur === 'Uzur' ? 'val-uzur' : 'val-empty'));
                                    ?>
                                    <td class="p-1">
                                        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                                            <select name="matriks[<?= $sid_m ?>][<?= $mid ?>]"
                                                    class="mtb-select <?= $cls ?>"
                                                    data-santri="<?= $sid_m ?>"
                                                    data-group="<?= e($col['group']) ?>"
                                                    title="<?= e(($sm['nama_panggilan'] ?: $sm['nama_santri']) . ' — ' . $col['title']) ?>">
                                                <option value="" <?= $cur === '' ? 'selected' : '' ?>>—</option>
                                                <option value="Ya" <?= $cur === 'Ya' ? 'selected' : '' ?>>✓</option>
                                                <option value="Tidak" <?= $cur === 'Tidak' ? 'selected' : '' ?>>✗</option>
                                                <option value="Uzur" <?= $cur === 'Uzur' ? 'selected' : '' ?>>U</option>
                                            </select>
                                        <?php else: ?>
                                            <?= $cur === 'Ya' ? '<span class="text-success fw-bold">✓</span>' : ($cur === 'Tidak' ? '<span class="text-danger fw-bold">✗</span>' : ($cur === 'Uzur' ? '<span class="text-warning fw-bold">U</span>' : '<span class="text-muted">—</span>')) ?>
                                        <?php endif; ?>
                                    </td>
                                    <?php endforeach; ?>
                                    <td class="px-2 no-print">
                                        <span class="badge rounded-pill bg-light text-dark border fw-bold row-ya-badge" id="cnt_row_<?= $sid_m ?>"><?= $row_ya_cnt ?>/21</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Keterangan Singkatan -->
                <div class="small text-muted mt-3">
                    <strong>Ket:</strong>
                    <code>QS</code> Qobliyah Shubuh &middot;
                    <code>QD</code> Qobliyah Dzuhur &middot;
                    <code>BD</code> Ba'diyah Dzuhur &middot;
                    <code>BM</code> Ba'diyah Maghrib &middot;
                    <code>BI</code> Ba'diyah Isya
                </div>

                <!-- DOCK AKSI CEPAT DI BAGIAN BAWAH TABEL -->
                <?php if (in_array($role, ['admin', 'pengajar'], true) && !empty($list_santri_tampil)): ?>
                <div class="mtb-action-dock d-flex justify-content-between align-items-center flex-wrap gap-3 no-print">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="small fw-semibold text-secondary me-1">Isi Cepat:</span>
                        <button type="button" class="btn btn-outline-success bg-white btn-sm rounded-2 px-3 fw-semibold" id="btnPilihSemuaYa">
                            <i class="fa-solid fa-check-double me-1"></i>Pilih Semua Terlaksana (✓)
                        </button>
                        <button type="button" class="btn btn-outline-primary bg-white btn-sm rounded-2 px-3 fw-semibold" id="btnPilihWajibHalaqoh">
                            <i class="fa-solid fa-mosque me-1"></i>Wajib, Halaqoh &amp; Piket
                        </button>
                        <button type="button" class="btn btn-outline-secondary bg-white btn-sm rounded-2 px-3" id="btnResetKosong">
                            <i class="fa-solid fa-eraser me-1"></i>Kosongkan
                        </button>
                    </div>
                    <button type="submit" class="btn btn-siata-teal px-4 py-2 rounded-2 shadow-sm fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Mutaba'ah Harian
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ==================== TAB 2: REKAPITULASI HARIAN / MINGGUAN / BULANAN ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'rekap' ? 'show active' : '' ?>" id="paneRekapMutabaah" role="tabpanel">
        <!-- Switcher Mode Periode + Filter -->
        <div class="card-siata p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 mb-3 border-bottom">
                <div>
                    <div class="fw-bold text-dark" style="font-size:1rem;">Rekapitulasi Mutaba'ah Santri</div>
                    <div class="text-muted small">Periode aktif: <strong class="text-dark"><?= e($periode_label) ?></strong></div>
                </div>
                <div class="periode-switcher">
                    <a href="mutabaah_santri.php?tab=rekap&periode=harian&r_tanggal=<?= e($r_tanggal) ?>&r_halaqah_id=<?= $r_halaqah ?>"
                       class="<?= $r_mode === 'harian' ? 'active' : '' ?>">
                        <i class="fa-regular fa-calendar-check me-1"></i>Per Hari
                    </a>
                    <a href="mutabaah_santri.php?tab=rekap&periode=mingguan&r_tanggal=<?= e($r_tanggal) ?>&r_halaqah_id=<?= $r_halaqah ?>"
                       class="<?= $r_mode === 'mingguan' ? 'active' : '' ?>">
                        <i class="fa-solid fa-calendar-week me-1"></i>Per Minggu
                    </a>
                    <a href="mutabaah_santri.php?tab=rekap&periode=bulanan&bulan=<?= e($r_bulan) ?>&r_halaqah_id=<?= $r_halaqah ?>"
                       class="<?= $r_mode === 'bulanan' ? 'active' : '' ?>">
                        <i class="fa-regular fa-calendar-days me-1"></i>Per Bulan
                    </a>
                </div>
            </div>

            <form method="GET" action="mutabaah_santri.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="rekap">
                <input type="hidden" name="periode" value="<?= e($r_mode) ?>">

                <?php if ($r_mode === 'harian'): ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pilih Tanggal</label>
                    <input type="date" name="r_tanggal" class="form-control" value="<?= e($r_tanggal) ?>">
                </div>
                <?php elseif ($r_mode === 'mingguan'): ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pilih Tanggal di Pekan Tersebut (Senin–Ahad)</label>
                    <input type="date" name="r_tanggal" class="form-control" value="<?= e($r_tanggal) ?>">
                </div>
                <?php else: ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pilih Bulan</label>
                    <input type="month" name="bulan" class="form-control" value="<?= e($r_bulan) ?>">
                </div>
                <?php endif; ?>

                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kelompok Halaqah</label>
                    <select name="r_halaqah_id" class="form-select">
                        <option value="0">Semua Kelompok Halaqah</option>
                        <?php foreach ($list_halaqah as $hlq): ?>
                            <option value="<?= (int) $hlq['id'] ?>" <?= ($r_halaqah === (int) $hlq['id']) ? 'selected' : '' ?>>
                                <?= e($hlq['nama_halaqah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-siata-teal w-100">
                        <i class="fa-solid fa-filter me-1"></i>Tampilkan Rekap
                    </button>
                    <a href="mutabaah_santri.php?tab=rekap&periode=<?= e($r_mode) ?>" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- 3 Kartu Ringkasan Periode -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
                    <div>
                        <div class="siata-kpi-title">Rata-Rata Ketaatan</div>
                        <div class="siata-kpi-value text-success"><?= $avg_ketaatan_periode ?>%</div>
                        <div class="siata-kpi-sub"><?= e($periode_label) ?></div>
                    </div>
                    <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                        <i class="fa-solid fa-award"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="siata-kpi-card" style="--kpi-accent:#236a6e;">
                    <div>
                        <div class="siata-kpi-title">Total Kegiatan Terlaksana</div>
                        <div class="siata-kpi-value" style="color:#1b5e63;"><?= $sum_ya_all ?></div>
                        <div class="siata-kpi-sub">Dari <?= $sum_tot_all ?> catatan terisi</div>
                    </div>
                    <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
                    <div>
                        <div class="siata-kpi-title">Tidak Terlaksana / Uzur</div>
                        <div class="siata-kpi-value text-danger"><?= $sum_tdk_all ?> <span class="fs-5 text-warning">/ <?= $sum_uzr_all ?> U</span></div>
                        <div class="siata-kpi-sub">Evaluasi pembinaan santri</div>
                    </div>
                    <div class="siata-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Rekapitulasi -->
        <div class="card-siata">
            <div class="p-4 table-responsive">
                <table class="table table-hover table-siata-teal datatable-export align-middle w-100">
                    <thead>
                        <tr>
                            <th style="width: 46px;" class="text-center">No</th>
                            <th>Santri</th>
                            <?php if ($r_mode !== 'harian'): ?>
                            <th class="text-center">Hari Terisi</th>
                            <?php endif; ?>
                            <th class="text-center">Wajib</th>
                            <th class="text-center">Sunnah &amp; Rawatib</th>
                            <th class="text-center">Halaqoh &amp; Piket</th>
                            <th class="text-center">Terlaksana</th>
                            <th class="text-center">Tidak / Uzur</th>
                            <th style="min-width: 190px;">% Ketaatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($rekap_rows as $rk): ?>
                        <?php
                            $tot = (int) $rk['total_isian'];
                            $ya  = (int) $rk['jml_ya'];
                            $tdk = (int) $rk['jml_tidak'];
                            $uzr = (int) $rk['jml_uzur'];
                            $pct = $tot > 0 ? round((($ya + $uzr) / $tot) * 100, 1) : 0.0;
                            $bar = $pct >= 85 ? 'bg-success' : ($pct >= 65 ? 'bg-primary' : 'bg-warning');
                            $foto_rk = foto_santri_url($rk['foto'] ?? null, $rk['jenis_kelamin'] ?? 'L');
                        ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e($foto_rk) ?>" alt="Foto" class="santri-photo-thumb rounded-circle" style="width:38px;height:38px;object-fit:cover;">
                                    <div>
                                        <div class="fw-bold text-dark"><?= e($rk['nama_santri']) ?></div>
                                        <small class="text-muted">Angkatan <?= e($rk['tahun_angkatan']) ?> &middot; <?= e($rk['nama_halaqah'] ?? '-') ?></small>
                                    </div>
                                </div>
                            </td>
                            <?php if ($r_mode !== 'harian'): ?>
                            <td class="text-center fw-semibold text-secondary"><?= (int) $rk['jml_hari'] ?> hr</td>
                            <?php endif; ?>
                            <td class="text-center"><span class="badge bg-light text-dark border px-2 py-1"><?= (int) $rk['jml_wajib'] ?></span></td>
                            <td class="text-center"><span class="badge bg-light text-dark border px-2 py-1"><?= (int) $rk['jml_sunnah'] ?></span></td>
                            <td class="text-center"><span class="badge bg-light text-dark border px-2 py-1"><?= (int) $rk['jml_halaqoh'] ?></span></td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold"><?= $ya ?></span></td>
                            <td class="text-center">
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fw-semibold"><?= $tdk ?></span>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 fw-semibold"><?= $uzr ?> U</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1 rounded-pill" style="height: 8px; background:#e2e8f0;">
                                        <div class="progress-bar rounded-pill <?= $bar ?>" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="fw-bold text-dark" style="min-width:44px; font-size:0.85rem;"><?= $pct ?>%</span>
                                </div>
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
    function syncSelectColor(sel) {
        sel.classList.remove('val-ya', 'val-tidak', 'val-uzur', 'val-empty');
        if (sel.value === 'Ya') sel.classList.add('val-ya');
        else if (sel.value === 'Tidak') sel.classList.add('val-tidak');
        else if (sel.value === 'Uzur') sel.classList.add('val-uzur');
        else sel.classList.add('val-empty');
    }

    function updateRowCount(santriId) {
        const badge = document.getElementById('cnt_row_' + santriId);
        if (!badge) return;
        const selects = document.querySelectorAll('.mtb-select[data-santri="' + santriId + '"]');
        let cnt = 0;
        selects.forEach(function (s) { if (s.value === 'Ya') cnt++; });
        badge.textContent = cnt + '/' + selects.length;
        badge.className = 'badge rounded-pill border fw-bold row-ya-badge ' +
            (cnt >= 16 ? 'bg-success-subtle text-success border-success-subtle' :
             cnt > 0   ? 'bg-primary-subtle text-primary border-primary-subtle' :
                         'bg-light text-secondary');
    }

    const allSelects = document.querySelectorAll('.mtb-select');
    const santriIds = new Set();
    allSelects.forEach(function (sel) {
        santriIds.add(sel.dataset.santri);
        sel.addEventListener('change', function () {
            syncSelectColor(this);
            updateRowCount(this.dataset.santri);
        });
    });

    function refreshAllCounts() {
        santriIds.forEach(updateRowCount);
    }

    const btnAllYa = document.getElementById('btnPilihSemuaYa');
    if (btnAllYa) {
        btnAllYa.addEventListener('click', function () {
            allSelects.forEach(function (sel) {
                sel.value = 'Ya';
                syncSelectColor(sel);
            });
            refreshAllCounts();
        });
    }

    const btnWajib = document.getElementById('btnPilihWajibHalaqoh');
    if (btnWajib) {
        btnWajib.addEventListener('click', function () {
            allSelects.forEach(function (sel) {
                const grp = sel.dataset.group;
                if (grp === 'wajib' || grp === 'halaqoh' || grp === 'adab') {
                    sel.value = 'Ya';
                    syncSelectColor(sel);
                }
            });
            refreshAllCounts();
        });
    }

    const btnReset = document.getElementById('btnResetKosong');
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            allSelects.forEach(function (sel) {
                sel.value = '';
                syncSelectColor(sel);
            });
            refreshAllCounts();
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
