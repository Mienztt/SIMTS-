<?php
/**
 * FILE: modules/rapor/rapor.php
 * Modul Laporan Perkembangan Santri (Rapor Semester 6 Bulanan) - Rumah Qur'an Qurthuba
 * Terintegrasi Penuh dengan Standar Rubrik Yayasan Islamic Qurthuba Bandung (Bagian I s.d. V)
 */
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/rapor_helper.php';
cek_login();

$page_title = 'Laporan Perkembangan Santri (Rapor)';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg  = '';
$alert_type = 'success';

$aspek_quran_list    = rapor_aspek_quran_list();
$aspek_akhlak_list   = rapor_aspek_akhlak_list();
$aspek_disiplin_list = rapor_aspek_disiplin_list();

// Proses Simpan Baru / Edit / Hapus Rapor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'simpan_rapor') {
        $id                      = (int) ($_POST['id'] ?? 0);
        $santri_id               = (int) ($_POST['santri_id'] ?? 1);
        $pengajar_id             = (int) ($_POST['pengajar_id'] ?? 1);
        $semester                = ($_POST['semester'] ?? 'Ganjil') === 'Genap' ? 'Genap' : 'Ganjil';
        $tahun_ajaran            = trim($_POST['tahun_ajaran'] ?? '2025/2026');
        $periode_laporan         = trim($_POST['periode_laporan'] ?? '');
        if ($periode_laporan === '') {
            $periode_laporan = rapor_default_periode($semester, $tahun_ajaran);
        }

        $total_hafalan_juz       = (float) ($_POST['total_hafalan_juz'] ?? 1.0);
        $capaian_ziyadah_halaman = (int) ($_POST['capaian_ziyadah_halaman'] ?? 20);
        $jumlah_hadir            = (int) ($_POST['jumlah_hadir'] ?? 110);
        $jumlah_sakit            = (int) ($_POST['jumlah_sakit'] ?? 0);
        $jumlah_izin             = (int) ($_POST['jumlah_izin'] ?? 0);
        $jumlah_alpa             = (int) ($_POST['jumlah_alpa'] ?? 0);
        $total_poin_pelanggaran  = (int) ($_POST['total_poin_pelanggaran'] ?? 0);
        $catatan_muhaffizh       = trim($_POST['catatan_muhaffizh'] ?? '');
        $saran_orang_tua         = trim($_POST['saran_orang_tua'] ?? '');
        $catatan_mudir           = trim($_POST['catatan_mudir'] ?? '');
        $status_publikasi        = ($_POST['status_publikasi'] ?? 'Terbit') === 'Draft' ? 'Draft' : 'Terbit';
        $tanggal_terbit          = $_POST['tanggal_terbit'] ?: date('Y-m-d');

        // Rangkai JSON Detail Penilaian Bagian I, III.A, III.B, dan IV
        $post_q_nilai  = $_POST['quran_nilai'] ?? [];
        $post_q_status = $_POST['quran_status'] ?? [];
        $json_quran    = [];
        $sum_quran     = 0;
        foreach ($aspek_quran_list as $k => $lbl) {
            $v   = isset($post_q_nilai[$k]) ? max(0, min(100, (int) $post_q_nilai[$k])) : 80;
            $st  = isset($post_q_status[$k]) && in_array($post_q_status[$k], ['Tercapai', 'Belum'], true)
                ? $post_q_status[$k]
                : ($v >= 70 ? 'Tercapai' : 'Belum');
            $json_quran[$k] = ['nilai' => $v, 'status' => $st];
            $sum_quran += $v;
        }

        $post_akhlak = $_POST['akhlak_predikat'] ?? [];
        $json_akhlak = [];
        $skor_akhlak_map = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1];
        $sum_skor_akhlak = 0;
        foreach ($aspek_akhlak_list as $k => $lbl) {
            $pr = isset($post_akhlak[$k]) && in_array($post_akhlak[$k], ['A', 'B', 'C', 'D'], true) ? $post_akhlak[$k] : 'A';
            $json_akhlak[$k] = $pr;
            $sum_skor_akhlak += $skor_akhlak_map[$pr];
        }
        $avg_skor_akhlak = $sum_skor_akhlak / count($aspek_akhlak_list);
        $nilai_akhlak    = $avg_skor_akhlak >= 3.5 ? 'A' : ($avg_skor_akhlak >= 2.5 ? 'B' : 'C');

        $post_disiplin = $_POST['disiplin_status'] ?? [];
        $json_disiplin = [];
        $cnt_disiplin_ok = 0;
        foreach ($aspek_disiplin_list as $k => $lbl) {
            $ds = isset($post_disiplin[$k]) && in_array($post_disiplin[$k], ['Tercapai', 'Belum'], true) ? $post_disiplin[$k] : 'Tercapai';
            $json_disiplin[$k] = $ds;
            if ($ds === 'Tercapai') {
                $cnt_disiplin_ok++;
            }
        }

        $plg_jenis     = $_POST['plg_jenis'] ?? [];
        $plg_tindakan  = $_POST['plg_tindakan'] ?? [];
        $plg_perbaikan = $_POST['plg_perbaikan'] ?? [];
        $json_plg      = [];
        if (is_array($plg_jenis)) {
            foreach ($plg_jenis as $idx => $jns_raw) {
                $j = trim((string) $jns_raw);
                $t = trim((string) ($plg_tindakan[$idx] ?? ''));
                $p = trim((string) ($plg_perbaikan[$idx] ?? ''));
                if ($j !== '') {
                    $json_plg[] = [
                        'jenis'     => $j,
                        'tindakan'  => $t !== '' ? $t : 'Teguran lisan',
                        'perbaikan' => $p !== '' ? $p : '-',
                    ];
                }
            }
        }

        // Sinkronisasi 3 kolom nilai ringkasan otomatis dari rubrik
        $nilai_tahfidz = round((
            $json_quran['kecepatan_talaqqi']['nilai'] +
            $json_quran['ketepatan_talaqqi']['nilai'] +
            $json_quran['kekuatan_hafalan']['nilai'] +
            $json_quran['murajaah']['nilai']
        ) / 4, 2);
        $nilai_tahsin = (float) $json_quran['tajwid_makhraj']['nilai'];
        $nilai_mutabaah = round((
            $json_quran['kedisiplinan_setoran']['nilai'] +
            $json_quran['adab_halaqah']['nilai'] +
            (($cnt_disiplin_ok / count($aspek_disiplin_list)) * 100)
        ) / 3, 2);

        $detail_json = json_encode([
            'quran'       => $json_quran,
            'akhlak'      => $json_akhlak,
            'disiplin'    => $json_disiplin,
            'pelanggaran' => $json_plg,
        ], JSON_UNESCAPED_UNICODE);

        if ($id === 0) {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO rapor_semester (
                    santri_id, pengajar_id, semester, tahun_ajaran, periode_laporan,
                    total_hafalan_juz, capaian_ziyadah_halaman, nilai_tahfidz, nilai_tahsin, nilai_mutabaah, nilai_akhlak,
                    jumlah_hadir, jumlah_sakit, jumlah_izin, jumlah_alpa, total_poin_pelanggaran,
                    catatan_muhaffizh, saran_orang_tua, catatan_mudir, detail_penilaian_json, status_publikasi, tanggal_terbit
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            mysqli_stmt_bind_param(
                $stmt,
                'iisssdidddsiiiiissssss',
                $santri_id, $pengajar_id, $semester, $tahun_ajaran, $periode_laporan,
                $total_hafalan_juz, $capaian_ziyadah_halaman, $nilai_tahfidz, $nilai_tahsin, $nilai_mutabaah, $nilai_akhlak,
                $jumlah_hadir, $jumlah_sakit, $jumlah_izin, $jumlah_alpa, $total_poin_pelanggaran,
                $catatan_muhaffizh, $saran_orang_tua, $catatan_mudir, $detail_json, $status_publikasi, $tanggal_terbit
            );
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Laporan Perkembangan Santri (Rapor) berhasil disimpan & diterbitkan!';
            } else {
                $alert_msg  = 'Gagal menyimpan rapor: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "
                UPDATE rapor_semester SET
                    santri_id=?, pengajar_id=?, semester=?, tahun_ajaran=?, periode_laporan=?,
                    total_hafalan_juz=?, capaian_ziyadah_halaman=?, nilai_tahfidz=?, nilai_tahsin=?, nilai_mutabaah=?, nilai_akhlak=?,
                    jumlah_hadir=?, jumlah_sakit=?, jumlah_izin=?, jumlah_alpa=?, total_poin_pelanggaran=?,
                    catatan_muhaffizh=?, saran_orang_tua=?, catatan_mudir=?, detail_penilaian_json=?, status_publikasi=?, tanggal_terbit=?
                WHERE id=?
            ");
            mysqli_stmt_bind_param(
                $stmt,
                'iisssdidddsiiiiissssssi',
                $santri_id, $pengajar_id, $semester, $tahun_ajaran, $periode_laporan,
                $total_hafalan_juz, $capaian_ziyadah_halaman, $nilai_tahfidz, $nilai_tahsin, $nilai_mutabaah, $nilai_akhlak,
                $jumlah_hadir, $jumlah_sakit, $jumlah_izin, $jumlah_alpa, $total_poin_pelanggaran,
                $catatan_muhaffizh, $saran_orang_tua, $catatan_mudir, $detail_json, $status_publikasi, $tanggal_terbit, $id
            );
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Laporan Perkembangan Santri berhasil diperbarui!';
            } else {
                $alert_msg  = 'Gagal memperbarui rapor: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM rapor_semester WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data rapor santri berhasil dihapus!';
    }
}

// Ambil Riwayat Pelanggaran per Santri untuk Auto-Pull Bagian III.B & IV
$pelanggaran_per_santri = [];
$res_plg_all = mysqli_query($conn, "
    SELECT ps.santri_id, ps.kronologi, ps.tindakan_pembinaan, ps.poin_saat_itu, jp.nama_pelanggaran
    FROM pelanggaran_santri ps
    LEFT JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
    ORDER BY ps.tanggal DESC, ps.id DESC
");
if ($res_plg_all) {
    while ($rp = mysqli_fetch_assoc($res_plg_all)) {
        $pelanggaran_per_santri[(int) $rp['santri_id']][] = $rp;
    }
}

// Ambil Ringkasan Otomatis per Santri untuk Auto-Pull
$auto_summary = [];
$sql_auto = "SELECT s.id, s.nis, s.nama_santri, s.jenis_kelamin, s.foto, s.tahun_angkatan, s.jenjang, s.pengajar_id, s.total_hafalan_juz, s.target_juz, s.jilid_tahsin,
                    h.nama_halaqah, p.nama_pengajar,
                    COALESCE((SELECT SUM(jumlah_halaman) FROM setoran_tahfidz st WHERE st.santri_id = s.id AND st.jenis_setoran='Ziyadah'), 20) AS ziyadah_hal,
                    COALESCE((SELECT ROUND(AVG((nilai_kelancaran+nilai_tajwid+nilai_makhraj)/3), 0) FROM setoran_tahfidz st WHERE st.santri_id = s.id), 82) AS avg_tahfidz,
                    COALESCE((SELECT ROUND(AVG((nilai_makhraj+nilai_mad+nilai_ghunnah)/3), 0) FROM setoran_tahsin th WHERE th.santri_id = s.id), 80) AS avg_tahsin,
                    COALESCE((SELECT SUM(CASE WHEN status_kehadiran='Hadir' THEN 1 ELSE 0 END) FROM presensi_halaqah pr WHERE pr.santri_id = s.id), 112) AS jml_hadir,
                    COALESCE((SELECT SUM(CASE WHEN status_kehadiran='Sakit' THEN 1 ELSE 0 END) FROM presensi_halaqah pr WHERE pr.santri_id = s.id), 0) AS jml_sakit,
                    COALESCE((SELECT SUM(CASE WHEN status_kehadiran='Izin'  THEN 1 ELSE 0 END) FROM presensi_halaqah pr WHERE pr.santri_id = s.id), 1) AS jml_izin,
                    COALESCE((SELECT SUM(CASE WHEN status_kehadiran='Alpa'  THEN 1 ELSE 0 END) FROM presensi_halaqah pr WHERE pr.santri_id = s.id), 0) AS jml_alpa,
                    COALESCE((SELECT SUM(poin_saat_itu) FROM pelanggaran_santri ps WHERE ps.santri_id = s.id), 0) AS tot_poin
             FROM santri s
             LEFT JOIN halaqah h ON s.halaqah_id = h.id
             LEFT JOIN pengajar p ON s.pengajar_id = p.id
             WHERE s.status_santri = 'Aktif'
             ORDER BY s.nama_santri ASC";
$res_auto = mysqli_query($conn, $sql_auto);
$list_santri = [];
while ($r = mysqli_fetch_assoc($res_auto)) {
    $sid = (int) $r['id'];
    $r['foto_url'] = foto_santri_url($r['foto'] ?? null, $r['jenis_kelamin'] ?? 'L');
    $fake_rapor = [
        'nilai_tahfidz'  => $r['avg_tahfidz'],
        'nilai_tahsin'   => $r['avg_tahsin'],
        'nilai_mutabaah' => 85,
        'nilai_akhlak'   => ((int) $r['tot_poin'] >= 30) ? 'C' : (((int) $r['tot_poin'] >= 15) ? 'B' : 'A'),
        'jumlah_alpa'    => $r['jml_alpa'],
    ];
    $r['default_detail'] = rapor_parse_detail($fake_rapor, $pelanggaran_per_santri[$sid] ?? []);
    $list_santri[]       = $r;
    $auto_summary[$sid]  = $r;
}

$list_pengajar = [];
$res_p = mysqli_query($conn, "SELECT id, nama_pengajar FROM pengajar WHERE status='Aktif' ORDER BY nama_pengajar ASC");
while ($r = mysqli_fetch_assoc($res_p)) {
    $list_pengajar[] = $r;
}

// Filter Status & Semester
$f_status   = trim($_GET['status'] ?? '');
$f_semester = trim($_GET['semester'] ?? '');

$conds = [];
if ($role === 'orang_tua') {
    $conds[] = "s.id_user_orang_tua = $user_id";
    $conds[] = "r.status_publikasi = 'Terbit'";
} elseif ($f_status !== '' && in_array($f_status, ['Terbit', 'Draft'], true)) {
    $conds[] = "r.status_publikasi = '" . mysqli_real_escape_string($conn, $f_status) . "'";
}
if ($f_semester !== '' && in_array($f_semester, ['Ganjil', 'Genap'], true)) {
    $conds[] = "r.semester = '" . mysqli_real_escape_string($conn, $f_semester) . "'";
}
$where_sql = count($conds) > 0 ? 'WHERE ' . implode(' AND ', $conds) : '';

$sql_rapor = "SELECT r.*, s.nis, s.nama_santri, s.jenis_kelamin, s.foto, s.tahun_angkatan, s.jenjang, s.target_juz, h.nama_halaqah, p.nama_pengajar
              FROM rapor_semester r
              JOIN santri s ON r.santri_id = s.id
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN pengajar p ON r.pengajar_id = p.id
              $where_sql
              ORDER BY r.id DESC";
$res_rapor = mysqli_query($conn, $sql_rapor);

$rows_rapor  = [];
$cnt_terbit  = 0;
$sum_rata    = 0.0;
$sum_hafalan = 0.0;

while ($row = mysqli_fetch_assoc($res_rapor)) {
    $sid_r = (int) $row['santri_id'];
    $row['parsed_detail'] = rapor_parse_detail($row, $pelanggaran_per_santri[$sid_r] ?? []);
    $row['periode_laporan'] = rapor_bersih_periode($row['periode_laporan'] ?? '', $row['semester'], $row['tahun_ajaran']);
    if (empty($row['saran_orang_tua'])) {
        $row['saran_orang_tua'] = 'Mohon bantuan dan doa dari orang tua/wali untuk senantiasa mengingatkan serta menyemangati ananda agar dapat mencapai target hafalan dan mengikuti kegiatan pesantren dengan baik.';
    }
    $sum_q = 0;
    foreach ($row['parsed_detail']['quran'] as $item_q) {
        $sum_q += (int) $item_q['nilai'];
    }
    $row['rata_nilai'] = round($sum_q / count($row['parsed_detail']['quran']), 1);
    $rows_rapor[] = $row;
    if ($row['status_publikasi'] === 'Terbit') {
        $cnt_terbit++;
    }
    $sum_rata    += $row['rata_nilai'];
    $sum_hafalan += (float) $row['total_hafalan_juz'];
}
$total_rapor  = count($rows_rapor);
$avg_akademik = $total_rapor > 0 ? round($sum_rata / $total_rapor, 1) : 0.0;
$avg_hafalan  = $total_rapor > 0 ? round($sum_hafalan / $total_rapor, 1) : 0.0;

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<style>
    .rpr-hero {
        background: linear-gradient(120deg, #123336 0%, #1d575b 62%, #266c71 100%);
        border-radius: 16px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 28px rgba(18, 51, 54, 0.16);
        border-bottom: 3px solid #c4ab82;
        margin-bottom: 20px;
    }
    .rpr-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: rgba(255, 255, 255, 0.13);
        border: 1px solid rgba(255, 255, 255, 0.22);
        padding: 4px 13px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #f1f5f9;
    }
    .rpr-mini-stat {
        background: rgba(255, 255, 255, 0.11);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 12px;
        padding: 10px 18px;
        min-width: 128px;
        backdrop-filter: blur(4px);
    }
    .rpr-mini-stat .num { font-size: 1.38rem; font-weight: 800; line-height: 1.15; }
    .rpr-mini-stat .lbl { font-size: 0.8rem; color: rgba(255, 255, 255, 0.82); margin-top: 2px; }

    .rpr-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .rpr-pill-group {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        gap: 4px;
    }
    .rpr-pill-group a {
        text-decoration: none;
        padding: 7px 15px;
        border-radius: 7px;
        font-size: 0.9rem;
        font-weight: 600;
        color: #475569;
        transition: all 0.15s ease;
    }
    .rpr-pill-group a.active {
        background: #1b5e63;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(27, 94, 99, 0.24);
    }
    .rpr-table {
        font-size: 0.96rem;
    }
    .rpr-table thead th {
        font-size: 0.9rem !important;
        padding: 14px 12px !important;
    }
    .rpr-table tbody td {
        padding: 15px 12px !important;
    }
    #modalFormRapor .form-label {
        font-size: 0.95rem;
    }
    #modalFormRapor .form-control,
    #modalFormRapor .form-select {
        font-size: 0.96rem;
    }
</style>

<!-- HERO HEADER PREMIUM RAPOR -->
<div class="rpr-hero">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo Rumah Qur'an Qurthuba"
                 style="width:58px;height:58px;object-fit:contain;background:#fff;border-radius:14px;padding:5px;box-shadow:0 4px 14px rgba(0,0,0,0.18);">
            <div>
                <div class="rpr-hero-badge mb-2">
                    <i class="fa-solid fa-file-signature text-warning"></i>
                    <span>Rumah Qur'an Qurthuba &middot; Evaluasi 6 Bulanan</span>
                </div>
                <h3 class="fw-bold mb-1 text-white" style="font-size:1.55rem;">Laporan Perkembangan Santri (Rapor)</h3>
                <div style="color:rgba(255,255,255,0.82); font-size:0.95rem;">
                    Pembelajaran Al-Qur'an, Akhlak &amp; Disiplin, Catatan Pelanggaran, serta Rekomendasi Musyrif siap cetak PDF A4
                </div>
            </div>
        </div>
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-light fw-bold px-4 py-2 rounded-3 shadow-sm" style="color:#123336; font-size:0.95rem;" id="btnBukaTambahRapor">
            <i class="fa-solid fa-file-circle-plus me-2"></i>Buat Rapor Baru
        </button>
        <?php endif; ?>
    </div>

    <div class="d-flex flex-wrap gap-3 mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.16);">
        <div class="rpr-mini-stat">
            <div class="num"><?= $total_rapor ?></div>
            <div class="lbl">Total Laporan Rapor</div>
        </div>
        <div class="rpr-mini-stat">
            <div class="num"><?= $cnt_terbit ?></div>
            <div class="lbl">Status Terbit (Resmi)</div>
        </div>
        <div class="rpr-mini-stat">
            <div class="num"><?= number_format($avg_akademik, 1) ?></div>
            <div class="lbl">Rata-Rata Al-Qur'an</div>
        </div>
        <div class="rpr-mini-stat">
            <div class="num"><?= number_format($avg_hafalan, 1) ?> Juz</div>
            <div class="lbl">Rata-Rata Hafalan</div>
        </div>
    </div>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0 mb-4 fw-semibold" style="font-size:0.95rem;" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- FILTER BAR CLEAN -->
<div class="rpr-filter-bar">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold text-secondary me-1" style="font-size:0.9rem;"><i class="fa-solid fa-filter me-1"></i>Semester:</span>
            <div class="rpr-pill-group">
                <a href="rapor.php?status=<?= urlencode($f_status) ?>" class="<?= $f_semester === '' ? 'active' : '' ?>">Semua</a>
                <a href="rapor.php?semester=Ganjil&status=<?= urlencode($f_status) ?>" class="<?= $f_semester === 'Ganjil' ? 'active' : '' ?>">Ganjil (Jul–Des)</a>
                <a href="rapor.php?semester=Genap&status=<?= urlencode($f_status) ?>" class="<?= $f_semester === 'Genap' ? 'active' : '' ?>">Genap (Jan–Jun)</a>
            </div>
        </div>
        <?php if ($role !== 'orang_tua'): ?>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold text-secondary me-1" style="font-size:0.9rem;">Publikasi:</span>
            <div class="rpr-pill-group">
                <a href="rapor.php?semester=<?= urlencode($f_semester) ?>" class="<?= $f_status === '' ? 'active' : '' ?>">Semua</a>
                <a href="rapor.php?semester=<?= urlencode($f_semester) ?>&status=Terbit" class="<?= $f_status === 'Terbit' ? 'active' : '' ?>">Terbit</a>
                <a href="rapor.php?semester=<?= urlencode($f_semester) ?>&status=Draft" class="<?= $f_status === 'Draft' ? 'active' : '' ?>">Draft</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- TABEL DAFTAR RAPOR (FONT LEBIH BESAR & BERSIH) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-siata-teal datatable-siata rpr-table align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 50px;" class="text-center">No</th>
                    <th>Santri &amp; Pembimbing</th>
                    <th>Periode Laporan</th>
                    <th class="text-center">Capaian Hafalan</th>
                    <th class="text-center">Nilai Al-Qur'an</th>
                    <th class="text-center">Akhlak &amp; Disiplin</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" style="width: 215px;">Cetak PDF / Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($rows_rapor as $row): ?>
                <?php
                    $foto_url = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $rata     = (float) $row['rata_nilai'];
                    $cnt_dsp_ok = 0;
                    foreach ($row['parsed_detail']['disiplin'] as $d_it) {
                        if ($d_it['status'] === 'Tercapai') $cnt_dsp_ok++;
                    }
                ?>
                <tr>
                    <td class="text-center fw-bold text-muted"><?= $no++ ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-avatar-sm" style="width:46px;height:46px;">
                            <div>
                                <div class="fw-bold text-dark" style="font-size:1.06rem;"><?= e($row['nama_santri']) ?></div>
                                <div style="font-size:0.88rem;color:#475569;font-weight:500;">
                                    <?= e($row['nama_halaqah'] ?? '-') ?> &middot; <?= e($row['nama_pengajar'] ?? '-') ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold text-dark" style="font-size:0.98rem;"><?= e($row['periode_laporan']) ?></div>
                        <span class="badge rounded-pill px-3 py-1 mt-1" style="background:#e0f2fe;color:#075985;font-weight:700;font-size:0.84rem;">
                            Semester <?= e($row['semester']) ?> &bull; <?= e($row['tahun_ajaran']) ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#dcfce7;color:#166534;font-size:0.94rem;">
                            <?= (float) $row['total_hafalan_juz'] ?> / <?= (int) ($row['target_juz'] ?: 30) ?> Juz
                        </span>
                        <div style="font-size:0.88rem;color:#334155;margin-top:4px;">Ziyadah: <strong><?= (int) $row['capaian_ziyadah_halaman'] ?> Hal</strong></div>
                    </td>
                    <td class="text-center">
                        <div class="fw-extrabold text-dark" style="font-size:1.22rem;"><?= number_format($rata, 1) ?></div>
                        <div style="font-size:0.84rem;color:#475569;font-weight:600;">7 Aspek Al-Qur'an</div>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill px-3 py-1 mb-1" style="background:#fef3c7;color:#92400e;font-weight:700;font-size:0.86rem;">
                            Akhlak: <?= e($row['nilai_akhlak']) ?>
                        </span>
                        <div style="font-size:0.88rem;color:#334155;font-weight:600;">
                            Disiplin: <?= $cnt_dsp_ok ?>/8 Tercapai
                        </div>
                    </td>
                    <td class="text-center">
                        <?php if ($row['status_publikasi'] === 'Terbit'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold" style="font-size:0.86rem;">
                                <i class="fa-solid fa-check me-1"></i>Terbit
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary border px-3 py-2 rounded-pill fw-bold" style="font-size:0.86rem;">Draft</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center gap-2">
                            <a href="cetak_rapor.php?id=<?= (int) $row['id'] ?>" target="_blank"
                               class="btn btn-siata-teal btn-sm rounded-pill px-3 py-1 fw-semibold" style="font-size:0.88rem;" title="Buka & Unduh PDF Laporan Perkembangan Santri">
                                <i class="fa-solid fa-file-pdf me-1"></i> Cetak / PDF
                            </a>
                            <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                            <button type="button" class="btn-circle-action btn-circle-amber btn-edit-rapor"
                                    data-rapor='<?= e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'
                                    title="Edit Penilaian Rapor">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-circle-red btn-hapus-rapor"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusRapor" title="Hapus Rapor">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================================================
     MODAL FORM LENGKAP LAPORAN PERKEMBANGAN SANTRI (BAGIAN I s.d. V QURTHUBA)
     ========================================================================== -->
<div class="modal fade" id="modalFormRapor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-siata-wide">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="rapor.php" id="formRaporQurthuba">
                <input type="hidden" name="aksi" value="simpan_rapor">
                <input type="hidden" name="id" id="f_rapor_id" value="0">

                <div class="modal-header modal-header-siata">
                    <h5 class="modal-title" id="judulModalRapor">
                        <i class="fa-solid fa-file-signature me-2"></i>Form Laporan Perkembangan Santri — Rumah Qur'an Qurthuba
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- Navigasi 4 Tab Rubrik Sesuai Dokumen Rapor Asli -->
                    <ul class="nav nav-pills-presensi mb-4 w-100 justify-content-start flex-wrap" id="tabRaporNav" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="btnTabIdentitas" data-bs-toggle="tab" data-bs-target="#paneRprIdentitas" type="button" role="tab">
                                1. Identitas &amp; Capaian
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#paneRprQuran" type="button" role="tab">
                                2. I. Pembelajaran Al-Qur'an (7 Aspek)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#paneRprAkhlakDisiplin" type="button" role="tab">
                                3. III. Akhlak &amp; Disiplin Santri
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#paneRprCatatan" type="button" role="tab">
                                4. IV–V. Pelanggaran &amp; Rekomendasi
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- TAB 1: IDENTITAS PERIODE, CAPAIAN JUZ & PRESENSI -->
                        <div class="tab-pane fade show active" id="paneRprIdentitas" role="tabpanel">
                            <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-3"
                                 style="background:#f0fdf4;border:1.5px solid #86efac;">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e(logo_lembaga_url()) ?>" id="f_preview_foto" alt="Foto"
                                         style="width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid #145345;background:#fff;">
                                    <div>
                                        <span class="badge bg-success mb-1"><i class="fa-solid fa-bolt me-1"></i>Data Otomatis Terintegrasi SIMS</span>
                                        <h6 class="fw-extrabold text-dark mb-0" id="f_preview_nama">Pilih Santri</h6>
                                        <small class="text-dark fw-semibold" id="f_preview_info">-</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="small text-dark fw-semibold">Rata-Rata Pembelajaran Al-Qur'an</div>
                                    <div class="fs-3 fw-extrabold text-success" id="f_preview_rata">80.0</div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-bold text-dark">Pilih Santri <span class="text-danger">*</span></label>
                                    <select name="santri_id" id="f_santri_id" class="form-select fw-semibold" required>
                                        <?php foreach ($list_santri as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>"><?= e($s['nama_santri']) ?> — <?= e($s['nama_halaqah'] ?? 'Halaqah') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Musyrif / Musyrifah Pembimbing</label>
                                    <select name="pengajar_id" id="f_pengajar_id" class="form-select" required>
                                        <?php foreach ($list_pengajar as $p): ?>
                                            <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Status Publikasi</label>
                                    <select name="status_publikasi" id="f_status_publikasi" class="form-select">
                                        <option value="Terbit">Terbit (Resmi)</option>
                                        <option value="Draft">Draft (Internal)</option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Semester</label>
                                    <select name="semester" id="f_semester" class="form-select">
                                        <option value="Ganjil">Ganjil</option>
                                        <option value="Genap">Genap</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Tahun Ajaran</label>
                                    <input type="text" name="tahun_ajaran" id="f_tahun_ajaran" class="form-control" value="2025/2026" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Periode Laporan (Tampil di Kop)</label>
                                    <input type="text" name="periode_laporan" id="f_periode_laporan" class="form-control fw-semibold" placeholder="Juli – Desember 2025" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Tanggal Terbit</label>
                                    <input type="date" name="tanggal_terbit" id="f_tanggal_terbit" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Total Hafalan (Juz)</label>
                                    <input type="number" step="0.5" name="total_hafalan_juz" id="f_hafalan_juz" class="form-control fw-bold text-success" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-dark">Capaian Ziyadah (Hal)</label>
                                    <input type="number" name="capaian_ziyadah_halaman" id="f_ziyadah_hal" class="form-control fw-bold" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Rekap Kehadiran Halaqah (Hadir / Sakit / Izin / Alpa &amp; Poin)</label>
                                    <div class="row g-2">
                                        <div class="col"><input type="number" name="jumlah_hadir" id="f_hadir" class="form-control form-control-sm" placeholder="Hadir" title="Hadir" required></div>
                                        <div class="col"><input type="number" name="jumlah_sakit" id="f_sakit" class="form-control form-control-sm" placeholder="Sakit" title="Sakit" required></div>
                                        <div class="col"><input type="number" name="jumlah_izin" id="f_izin" class="form-control form-control-sm" placeholder="Izin" title="Izin" required></div>
                                        <div class="col"><input type="number" name="jumlah_alpa" id="f_alpa" class="form-control form-control-sm" placeholder="Alpa" title="Alpa" required></div>
                                        <div class="col"><input type="number" name="total_poin_pelanggaran" id="f_poin" class="form-control form-control-sm" placeholder="Poin" title="Total Poin Pelanggaran" required></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: I. PENILAIAN PEMBELAJARAN AL-QUR'AN (7 ASPEK ASLI QURTHUBA) -->
                        <div class="tab-pane fade" id="paneRprQuran" role="tabpanel">
                            <div class="table-responsive border rounded-3">
                                <table class="table table-bordered align-middle mb-0">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th style="width:55px;">NO</th>
                                            <th class="text-start">ASPEK PENILAIAN PEMBELAJARAN AL-QUR'AN</th>
                                            <th style="width:150px;">NILAI (0–100)</th>
                                            <th style="width:220px;">STATUS (TERCAPAI / BELUM)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $nq = 1; foreach ($aspek_quran_list as $k => $lbl): ?>
                                        <tr>
                                            <td class="text-center fw-bold"><?= $nq++ ?></td>
                                            <td class="fw-bold text-dark"><?= e($lbl) ?></td>
                                            <td>
                                                <input type="number" min="0" max="100" name="quran_nilai[<?= e($k) ?>]"
                                                       id="q_nilai_<?= e($k) ?>" class="form-control text-center fw-extrabold inp-nilai-quran"
                                                       data-key="<?= e($k) ?>" value="80" required>
                                            </td>
                                            <td>
                                                <select name="quran_status[<?= e($k) ?>]" id="q_status_<?= e($k) ?>" class="form-select fw-semibold text-center">
                                                    <option value="Tercapai">&#10003; Tercapai</option>
                                                    <option value="Belum">X Belum Tercapai</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-muted d-block mt-2">
                                <i class="fa-solid fa-circle-info me-1"></i>Nilai &ge; 70 otomatis bertanda <strong>&#10003; Tercapai</strong>, namun tetap dapat disesuaikan langsung oleh Musyrif/Musyrifah.
                            </small>
                        </div>

                        <!-- TAB 3: III. PENILAIAN AKHLAK (7 ITEM) & DISIPLIN SANTRI (8 ITEM) -->
                        <div class="tab-pane fade" id="paneRprAkhlakDisiplin" role="tabpanel">
                            <div class="row g-4">
                                <div class="col-lg-6">
                                    <h6 class="fw-extrabold text-dark mb-2">A. AKHLAK SANTRI (Predikat A / B / C / D)</h6>
                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-bordered align-middle mb-0">
                                            <thead class="table-light text-center">
                                                <tr>
                                                    <th style="width:45px;">NO</th>
                                                    <th class="text-start">ASPEK PENILAIAN</th>
                                                    <th style="width:120px;">PREDIKAT</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $na = 1; foreach ($aspek_akhlak_list as $k => $lbl): ?>
                                                <tr>
                                                    <td class="text-center fw-bold"><?= $na++ ?></td>
                                                    <td class="fw-semibold text-dark"><?= e($lbl) ?></td>
                                                    <td>
                                                        <select name="akhlak_predikat[<?= e($k) ?>]" id="akhlak_<?= e($k) ?>" class="form-select form-select-sm fw-bold text-center">
                                                            <option value="A">A</option>
                                                            <option value="B">B</option>
                                                            <option value="C">C</option>
                                                            <option value="D">D</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    <h6 class="fw-extrabold text-dark mb-2">B. DISIPLIN SANTRI (Tercapai &#10003; / Belum X)</h6>
                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-bordered align-middle mb-0">
                                            <thead class="table-light text-center">
                                                <tr>
                                                    <th style="width:45px;">NO</th>
                                                    <th class="text-start">JENIS KEDISIPLINAN</th>
                                                    <th style="width:155px;">STATUS</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $nd = 1; foreach ($aspek_disiplin_list as $k => $lbl): ?>
                                                <tr>
                                                    <td class="text-center fw-bold"><?= $nd++ ?></td>
                                                    <td class="fw-semibold text-dark"><?= e($lbl) ?></td>
                                                    <td>
                                                        <select name="disiplin_status[<?= e($k) ?>]" id="disiplin_<?= e($k) ?>" class="form-select form-select-sm fw-bold text-center">
                                                            <option value="Tercapai">&#10003; Tercapai</option>
                                                            <option value="Belum">X Belum</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: IV. CATATAN PELANGGARAN & V. KESIMPULAN DAN REKOMENDASI -->
                        <div class="tab-pane fade" id="paneRprCatatan" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-extrabold text-dark mb-0">IV. CATATAN PELANGGARAN DAN TINDAKAN</h6>
                                <button type="button" class="btn btn-outline-siata-teal btn-sm py-1 px-3" id="btnTambahBarisPlg">
                                    <i class="fa-solid fa-plus me-1"></i> Tambah Baris Catatan
                                </button>
                            </div>
                            <div class="table-responsive border rounded-3 mb-4">
                                <table class="table table-bordered align-middle mb-0">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th>JENIS PELANGGARAN / CATATAN KEDISIPLINAN</th>
                                            <th style="width:24%;">TINDAKAN</th>
                                            <th style="width:32%;">PERBAIKAN</th>
                                            <th style="width:52px;">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCatatanPelanggaran">
                                    </tbody>
                                </table>
                            </div>

                            <h6 class="fw-extrabold text-dark mb-3">V. KESIMPULAN DAN REKOMENDASI</h6>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Catatan Musyrif/Musyrifah:</label>
                                    <textarea name="catatan_muhaffizh" id="f_catatan_muhaffizh" class="form-control" rows="3" required
                                              placeholder="Contoh: Alhamdulillah ananda salah satu santri yang punya potensi besar, sebaiknya mulai bulan depan ditargetkan 1 juz ziyadah..."></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Saran untuk Orang Tua/Wali:</label>
                                    <textarea name="saran_orang_tua" id="f_saran_orang_tua" class="form-control" rows="3" required
                                              placeholder="Contoh: Mohon bantuan untuk orang tua ananda agar selalu mengingatkan tentang kewajibannya mengikuti kegiatan pesantren..."></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Catatan Tambahan Pimpinan Lembaga (Opsional):</label>
                                    <input type="text" name="catatan_mudir" id="f_catatan_mudir" class="form-control"
                                           placeholder="Catatan apresiasi atau penguatan dari Pimpinan Rumah Qur'an Qurthuba">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 d-flex justify-content-between">
                    <span class="small text-secondary fw-semibold">
                        <i class="fa-solid fa-print me-1"></i>Hasil simpan dapat langsung dicetak A4 atau diunduh PDF sesuai format resmi Yayasan Islamic Qurthuba Bandung.
                    </span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-siata px-4">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Laporan Rapor
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS RAPOR -->
<div class="modal fade" id="modalHapusRapor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="rapor.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hr_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-triangle-exclamation me-2"></i>Hapus Laporan Rapor</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus laporan perkembangan santri milik:</p>
                    <h6 class="fw-bold text-danger" id="hr_nama"></h6>
                </div>
                <div class="modal-footer bg-light justify-content-center">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const autoSummaryRapor = <?= json_encode($auto_summary, JSON_UNESCAPED_UNICODE) ?>;

document.addEventListener('DOMContentLoaded', function () {
    const modalEl      = document.getElementById('modalFormRapor');
    const bsModal      = modalEl ? new bootstrap.Modal(modalEl) : null;
    const selSantri    = document.getElementById('f_santri_id');
    const selSemester  = document.getElementById('f_semester');
    const inpTA        = document.getElementById('f_tahun_ajaran');
    const inpPeriode   = document.getElementById('f_periode_laporan');
    const tbodyPlg     = document.getElementById('tbodyCatatanPelanggaran');

    function buatPeriodeOtomatis() {
        const sem = selSemester.value;
        const parts = (inpTA.value || '2025/2026').split('/');
        const th1 = (parts[0] || '2025').trim();
        const th2 = (parts[1] || String(parseInt(th1, 10) + 1)).trim();
        inpPeriode.value = (sem === 'Ganjil') ? ('Juli - Desember ' + th1) : ('Januari - Juni ' + th2);
    }

    function hitungRataQuran() {
        let total = 0, count = 0;
        document.querySelectorAll('.inp-nilai-quran').forEach(function (inp) {
            total += (parseFloat(inp.value) || 0);
            count++;
        });
        const avg = count > 0 ? (total / count).toFixed(1) : '0.0';
        const el = document.getElementById('f_preview_rata');
        if (el) el.textContent = avg;
    }

    function tambahBarisPelanggaran(jenis = '', tindakan = 'Teguran lisan', perbaikan = '') {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="plg_jenis[]" class="form-control form-control-sm" placeholder="Contoh: Sering terlambat / mengantuk saat halaqah" value=""></td>
            <td><input type="text" name="plg_tindakan[]" class="form-control form-control-sm" placeholder="Teguran lisan" value=""></td>
            <td><input type="text" name="plg_perbaikan[]" class="form-control form-control-sm" placeholder="Harus jelas target harian..." value=""></td>
            <td class="text-center">
                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2 btn-hapus-baris-plg" title="Hapus Baris">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </td>
        `;
        const inputs = tr.querySelectorAll('input');
        inputs[0].value = jenis;
        inputs[1].value = tindakan;
        inputs[2].value = perbaikan;
        tr.querySelector('.btn-hapus-baris-plg').addEventListener('click', function () {
            tr.remove();
        });
        tbodyPlg.appendChild(tr);
    }

    function isiDetailRubrik(detail) {
        if (!detail) return;
        if (detail.quran) {
            Object.keys(detail.quran).forEach(function (k) {
                const elN = document.getElementById('q_nilai_' + k);
                const elS = document.getElementById('q_status_' + k);
                if (elN) elN.value = detail.quran[k].nilai;
                if (elS) elS.value = detail.quran[k].status;
            });
        }
        if (detail.akhlak) {
            Object.keys(detail.akhlak).forEach(function (k) {
                const elA = document.getElementById('akhlak_' + k);
                if (elA) elA.value = detail.akhlak[k].predikat || detail.akhlak[k];
            });
        }
        if (detail.disiplin) {
            Object.keys(detail.disiplin).forEach(function (k) {
                const elD = document.getElementById('disiplin_' + k);
                if (elD) elD.value = detail.disiplin[k].status || detail.disiplin[k];
            });
        }
        tbodyPlg.innerHTML = '';
        if (detail.pelanggaran && detail.pelanggaran.length > 0) {
            detail.pelanggaran.forEach(function (p) {
                tambahBarisPelanggaran(p.jenis || '', p.tindakan || 'Teguran lisan', p.perbaikan || '');
            });
        } else {
            tambahBarisPelanggaran('', 'Teguran lisan', '');
        }
        hitungRataQuran();
    }

    function applyAutoPullSantri(sid) {
        const d = autoSummaryRapor[sid];
        if (!d) return;
        document.getElementById('f_pengajar_id').value = d.pengajar_id || 1;
        document.getElementById('f_hafalan_juz').value = d.total_hafalan_juz || 1.0;
        document.getElementById('f_ziyadah_hal').value = d.ziyadah_hal || 20;
        document.getElementById('f_hadir').value       = d.jml_hadir || 110;
        document.getElementById('f_sakit').value       = d.jml_sakit || 0;
        document.getElementById('f_izin').value        = d.jml_izin || 0;
        document.getElementById('f_alpa').value        = d.jml_alpa || 0;
        document.getElementById('f_poin').value        = d.tot_poin || 0;

        document.getElementById('f_preview_foto').src        = d.foto_url || '';
        document.getElementById('f_preview_nama').textContent = d.nama_santri;
        document.getElementById('f_preview_info').textContent = (d.nama_halaqah || 'Halaqah') + ' • NIS: ' + (d.nis || d.id) + ' • Target ' + (d.target_juz || 30) + ' Juz';

        document.getElementById('f_catatan_muhaffizh').value =
            'Alhamdulillah ananda ' + d.nama_santri + ' memiliki potensi yang baik dalam menghafal Al-Qur\'an dan telah menyelesaikan capaian ' + (d.total_hafalan_juz || 1) + ' juz. Sebaiknya periode berikutnya lebih konsisten menjaga waktu muraja\'ah dan menuntaskan target ziyadah bulanan secara maksimal.';
        document.getElementById('f_saran_orang_tua').value =
            'Mohon bantuan dan doa untuk orang tua/wali ananda ' + d.nama_santri + ' agar selalu mengingatkan serta menyemangati ananda dalam menjalankan kewajiban kegiatan pesantren dan menjaga target hariannya dengan baik.';
        document.getElementById('f_catatan_mudir').value =
            'Pertahankan keistiqamahan dalam menjaga Al-Qur\'an dan amalkan adab penghafal Al-Qur\'an di mana pun berada.';

        isiDetailRubrik(d.default_detail);
    }

    const btnTambahRapor = document.getElementById('btnBukaTambahRapor');
    if (btnTambahRapor && bsModal) {
        btnTambahRapor.addEventListener('click', function () {
            document.getElementById('f_rapor_id').value = '0';
            document.getElementById('judulModalRapor').innerHTML = '<i class="fa-solid fa-file-circle-plus me-2"></i>Buat Laporan Perkembangan Santri Baru';
            document.getElementById('f_semester').value = 'Ganjil';
            document.getElementById('f_tahun_ajaran').value = '2025/2026';
            buatPeriodeOtomatis();
            if (selSantri) {
                applyAutoPullSantri(selSantri.value);
            }
            const firstTab = document.getElementById('btnTabIdentitas');
            if (firstTab) bootstrap.Tab.getOrCreateInstance(firstTab).show();
            bsModal.show();
        });
    }

    if (selSantri) {
        selSantri.addEventListener('change', function () {
            if (document.getElementById('f_rapor_id').value === '0') {
                applyAutoPullSantri(this.value);
            }
        });
    }

    if (selSemester) selSemester.addEventListener('change', buatPeriodeOtomatis);
    if (inpTA) inpTA.addEventListener('input', buatPeriodeOtomatis);

    document.querySelectorAll('.inp-nilai-quran').forEach(function (inp) {
        inp.addEventListener('input', function () {
            const k = this.getAttribute('data-key');
            const v = parseInt(this.value || '0', 10);
            const selSt = document.getElementById('q_status_' + k);
            if (selSt) {
                selSt.value = v >= 70 ? 'Tercapai' : 'Belum';
            }
            hitungRataQuran();
        });
    });

    const btnAddPlg = document.getElementById('btnTambahBarisPlg');
    if (btnAddPlg) {
        btnAddPlg.addEventListener('click', function () {
            tambahBarisPelanggaran('', 'Teguran lisan', '');
        });
    }

    document.querySelectorAll('.btn-edit-rapor').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-rapor'));
            document.getElementById('f_rapor_id').value         = d.id;
            document.getElementById('judulModalRapor').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Laporan Perkembangan Santri — ' + (d.nama_santri || '');
            document.getElementById('f_santri_id').value        = d.santri_id;
            document.getElementById('f_pengajar_id').value      = d.pengajar_id;
            document.getElementById('f_status_publikasi').value = d.status_publikasi;
            document.getElementById('f_semester').value         = d.semester;
            document.getElementById('f_tahun_ajaran').value     = d.tahun_ajaran;
            document.getElementById('f_periode_laporan').value  = d.periode_laporan || '';
            document.getElementById('f_tanggal_terbit').value   = d.tanggal_terbit || '<?= date('Y-m-d') ?>';
            document.getElementById('f_hafalan_juz').value      = d.total_hafalan_juz;
            document.getElementById('f_ziyadah_hal').value      = d.capaian_ziyadah_halaman;
            document.getElementById('f_hadir').value            = d.jumlah_hadir;
            document.getElementById('f_sakit').value            = d.jumlah_sakit;
            document.getElementById('f_izin').value             = d.jumlah_izin;
            document.getElementById('f_alpa').value             = d.jumlah_alpa;
            document.getElementById('f_poin').value             = d.total_poin_pelanggaran;
            document.getElementById('f_catatan_muhaffizh').value= d.catatan_muhaffizh || '';
            document.getElementById('f_saran_orang_tua').value  = d.saran_orang_tua || '';
            document.getElementById('f_catatan_mudir').value    = d.catatan_mudir || '';

            const sInfo = autoSummaryRapor[d.santri_id];
            if (sInfo) {
                document.getElementById('f_preview_foto').src = sInfo.foto_url || '';
                document.getElementById('f_preview_nama').textContent = sInfo.nama_santri;
                document.getElementById('f_preview_info').textContent = (sInfo.nama_halaqah || 'Halaqah') + ' • NIS: ' + (sInfo.nis || sInfo.id);
            }
            isiDetailRubrik(d.parsed_detail);

            const firstTab = document.getElementById('btnTabIdentitas');
            if (firstTab) bootstrap.Tab.getOrCreateInstance(firstTab).show();
            if (bsModal) bsModal.show();
        });
    });

    document.querySelectorAll('.btn-hapus-rapor').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hr_id').value = this.getAttribute('data-id');
            document.getElementById('hr_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
