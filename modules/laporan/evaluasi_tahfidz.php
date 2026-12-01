<?php
/**
 * FILE: modules/laporan/evaluasi_tahfidz.php
 * Laporan Evaluasi Tahfidz (Ziyadah, Muroja'ah, Progres Target & Ujian Tasmi')
 * Tampilan Clean tanpa kotak KPI menumpuk + Sinkron lintas menu Tahfidz + Cetak Resmi
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$f_jenis    = in_array($_GET['jenis'] ?? '', ['Ziyadah', 'Murajaah', 'Semua'], true) ? $_GET['jenis'] : 'Semua';
$f_angkatan = trim($_GET['angkatan'] ?? '');
$f_tgl_1    = !empty($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-01-01');
$f_tgl_2    = !empty($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-12-31');

$label_jenis = $f_jenis === 'Murajaah' ? "Muroja'ah" : ($f_jenis === 'Ziyadah' ? 'Ziyadah' : "Ziyadah & Muroja'ah");
$page_title  = 'Laporan Evaluasi ' . $label_jenis;
$role        = $_SESSION['role'] ?? 'admin';
$user_id     = (int) ($_SESSION['user_id'] ?? 0);

// Data Lembaga untuk Kop Cetak Resmi
$lembaga_info = [
    'nama_lembaga'   => "Rumah Qur'an Qurthuba",
    'mudir_pimpinan' => 'Ustadz Ridwan Kamal',
    'alamat'         => 'Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek, Kab. Bandung',
    'kota'           => 'Kab. Bandung',
];
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga, mudir_pimpinan, alamat, kota FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $lembaga_info = array_merge($lembaga_info, array_filter($rl));
}

// Daftar Angkatan Santri Tahfidz Aktif
$daftar_angkatan = [];
$res_akt = mysqli_query($conn, "SELECT DISTINCT tahun_angkatan FROM santri WHERE status_santri='Aktif' AND kategori_halaqah='Tahfidz Lanjutan' ORDER BY tahun_angkatan ASC");
if ($res_akt) {
    while ($ra = mysqli_fetch_assoc($res_akt)) {
        $daftar_angkatan[] = $ra['tahun_angkatan'];
    }
}

// Query Rekapitulasi Evaluasi per Santri (Sinkron: Setoran Ziyadah, Muraja'ah, Target Tahfidz & Ujian Tasmi')
$esc_t1     = mysqli_real_escape_string($conn, $f_tgl_1);
$esc_t2     = mysqli_real_escape_string($conn, $f_tgl_2);
$where_akt  = $f_angkatan !== '' ? "AND s.tahun_angkatan = '" . mysqli_real_escape_string($conn, $f_angkatan) . "'" : "";
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$order_col  = $f_jenis === 'Murajaah' ? 'hal_murajaah DESC' : 'hal_ziyadah DESC';

$sql_eval = "SELECT s.id, s.nama_santri, s.nama_panggilan, s.tahun_angkatan, s.foto, s.jenis_kelamin, s.target_juz, s.total_hafalan_juz,
                    p.nama_pengajar,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Ziyadah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN st.jumlah_halaman ELSE 0 END), 0) AS hal_ziyadah,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Ziyadah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN 1 ELSE 0 END), 0) AS sesi_ziyadah,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Murajaah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN st.jumlah_halaman ELSE 0 END), 0) AS hal_murajaah,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Murajaah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN 1 ELSE 0 END), 0) AS sesi_murajaah,
                    AVG(CASE WHEN st.jenis_setoran IN ('Ziyadah','Murajaah') AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN (st.nilai_kelancaran + st.nilai_tajwid + st.nilai_makhraj)/3 END) AS rata_nilai,
                    (SELECT COUNT(*) FROM ujian_tasmi ut WHERE ut.santri_id = s.id AND ut.status_lulus = 'Lulus') AS jml_tasmi_lulus,
                    (SELECT CONCAT(t.tercapai_halaman, '/', t.target_halaman, ' Hal (', ROUND(t.persentase_capaian, 0), '%)')
                     FROM target_tahfidz t WHERE t.santri_id = s.id ORDER BY t.id DESC LIMIT 1) AS progres_target,
                    (SELECT t.juz_target FROM target_tahfidz t WHERE t.santri_id = s.id ORDER BY t.id DESC LIMIT 1) AS label_target,
                    (SELECT CONCAT('Juz ', st2.juz, ' — ', st2.surah_awal, ' : ', st2.ayat_awal, '-', st2.ayat_akhir)
                     FROM setoran_tahfidz st2
                     WHERE st2.santri_id = s.id " . ($f_jenis !== 'Semua' ? "AND st2.jenis_setoran = '" . mysqli_real_escape_string($conn, $f_jenis) . "'" : "AND st2.jenis_setoran IN ('Ziyadah','Murajaah')") . "
                     ORDER BY st2.tanggal DESC, st2.id DESC LIMIT 1) AS materi_terakhir
             FROM santri s
             LEFT JOIN pengajar p ON s.pengajar_id = p.id
             LEFT JOIN setoran_tahfidz st ON st.santri_id = s.id
             WHERE s.status_santri = 'Aktif' AND s.kategori_halaqah = 'Tahfidz Lanjutan' $where_akt $where_ortu
             GROUP BY s.id
             ORDER BY $order_col, s.total_hafalan_juz DESC, s.nama_santri ASC";
$res_eval = mysqli_query($conn, $sql_eval);

$rows_eval      = [];
$chart_names    = [];
$chart_ziy      = [];
$chart_mur      = [];
$total_ziy_all  = 0.0;
$total_mur_all  = 0.0;
$total_sesi_ziy = 0;
$total_sesi_mur = 0;
$jml_mumtaz     = 0;

if ($res_eval) {
    while ($r = mysqli_fetch_assoc($res_eval)) {
        $total_sesi = (int) $r['sesi_ziyadah'] + (int) $r['sesi_murajaah'];
        if ($total_sesi === 0 || $r['rata_nilai'] === null) {
            $pred = 'Belum Ada Setoran';
            $r['rata_nilai_fmt'] = '-';
        } else {
            $avg_val = round((float) $r['rata_nilai'], 1);
            $r['rata_nilai_fmt'] = number_format($avg_val, 1);
            $pred = $avg_val >= 90 ? 'Mumtaz' : ($avg_val >= 80 ? 'Jayyid Jiddan' : ($avg_val >= 70 ? 'Jayyid' : 'Perlu Bimbingan'));
            if ($pred === 'Mumtaz') {
                $jml_mumtaz++;
            }
        }
        $r['predikat_eval']     = $pred;
        $r['foto_url_resolved'] = foto_santri_url($r['foto'] ?? null, $r['jenis_kelamin'] ?? 'L');

        $rows_eval[]     = $r;
        $total_ziy_all  += (float) $r['hal_ziyadah'];
        $total_mur_all  += (float) $r['hal_murajaah'];
        $total_sesi_ziy += (int) $r['sesi_ziyadah'];
        $total_sesi_mur += (int) $r['sesi_murajaah'];

        if (count($chart_names) < 10) {
            $chart_names[] = $r['nama_panggilan'] ?: $r['nama_santri'];
            $chart_ziy[]   = (float) $r['hal_ziyadah'];
            $chart_mur[]   = (float) $r['hal_murajaah'];
        }
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<style>
    .eval-top-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .eval-metric-inline {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        padding-top: 14px;
        margin-top: 14px;
        border-top: 1px solid #f1f5f9;
    }
    .eval-metric-item .val {
        font-size: 1.2rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .eval-metric-item .lbl {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 500;
    }
    .eval-mode-pills {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        gap: 3px;
    }
    .eval-mode-pills a {
        text-decoration: none;
        padding: 6px 14px;
        border-radius: 7px;
        font-size: 0.83rem;
        font-weight: 600;
        color: #475569;
        transition: all 0.15s ease;
    }
    .eval-mode-pills a.active {
        background: #1b5e63;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(27, 94, 99, 0.22);
    }
</style>

<!-- HEADER CLEAN & RINGKASAN INLINE (TANPA 4 KOTAK KPI BESAR) -->
<div class="eval-top-bar">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1" style="color:#0f172a; font-size:1.4rem;">
                <i class="fa-solid fa-file-lines me-2" style="color:#1b5e63;"></i>Laporan Evaluasi <?= e($label_jenis) ?>
            </h3>
            <div class="text-muted small">
                Rekap terpadu khusus santri Talaqqi Al-Qur'an &middot; Periode
                <strong class="text-dark"><?= e(date('d M Y', strtotime($f_tgl_1))) ?> – <?= e(date('d M Y', strtotime($f_tgl_2))) ?></strong>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="eval-mode-pills">
                <a href="evaluasi_tahfidz.php?jenis=Semua&amp;angkatan=<?= urlencode($f_angkatan) ?>&amp;tgl_awal=<?= e($f_tgl_1) ?>&amp;tgl_akhir=<?= e($f_tgl_2) ?>"
                   class="<?= $f_jenis === 'Semua' ? 'active' : '' ?>">Gabungan</a>
                <a href="evaluasi_tahfidz.php?jenis=Ziyadah&amp;angkatan=<?= urlencode($f_angkatan) ?>&amp;tgl_awal=<?= e($f_tgl_1) ?>&amp;tgl_akhir=<?= e($f_tgl_2) ?>"
                   class="<?= $f_jenis === 'Ziyadah' ? 'active' : '' ?>">Ziyadah</a>
                <a href="evaluasi_tahfidz.php?jenis=Murajaah&amp;angkatan=<?= urlencode($f_angkatan) ?>&amp;tgl_awal=<?= e($f_tgl_1) ?>&amp;tgl_akhir=<?= e($f_tgl_2) ?>"
                   class="<?= $f_jenis === 'Murajaah' ? 'active' : '' ?>">Muroja'ah</a>
            </div>
            <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
            <a href="<?= e(base_url('modules/tahfidz/' . ($f_jenis === 'Murajaah' ? 'setoran_murajaah.php' : 'setoran_ziyadah.php'))) ?>"
               class="btn btn-siata-teal btn-sm px-3 rounded-2 fw-semibold">
                <i class="fa-solid fa-plus me-1"></i>Input Setoran
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Strip Ringkasan Angka Inline (Clean, Tanpa Kotak Menumpuk) -->
    <div class="eval-metric-inline">
        <div class="eval-metric-item">
            <div class="val"><?= count($rows_eval) ?> Santri</div>
            <div class="lbl">Santri Talaqqi Aktif</div>
        </div>
        <div class="eval-metric-item">
            <div class="val text-success">+<?= rtrim(rtrim(number_format($total_ziy_all, 1), '0'), '.') ?> Hal</div>
            <div class="lbl">Total Ziyadah (<?= $total_sesi_ziy ?> sesi)</div>
        </div>
        <div class="eval-metric-item">
            <div class="val" style="color:#d97706;"><?= rtrim(rtrim(number_format($total_mur_all, 1), '0'), '.') ?> Hal</div>
            <div class="lbl">Total Muroja'ah (<?= $total_sesi_mur ?> sesi)</div>
        </div>
        <div class="eval-metric-item">
            <div class="val text-primary"><?= $jml_mumtaz ?> Santri</div>
            <div class="lbl">Predikat Mumtaz</div>
        </div>
    </div>

    <!-- Filter Bar Ringkas -->
    <form method="GET" action="evaluasi_tahfidz.php" class="row g-2 align-items-end mt-3 pt-3 border-top">
        <input type="hidden" name="jenis" value="<?= e($f_jenis) ?>">
        <div class="col-md-4">
            <label class="form-label small text-secondary fw-semibold mb-1">Angkatan</label>
            <select name="angkatan" class="form-select form-select-sm">
                <option value="">Semua Angkatan</option>
                <?php foreach ($daftar_angkatan as $akt): ?>
                    <option value="<?= e($akt) ?>" <?= ($f_angkatan === $akt) ? 'selected' : '' ?>>Angkatan <?= e($akt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="tgl_awal" class="form-control form-control-sm" value="<?= e($f_tgl_1) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="tgl_akhir" class="form-control form-control-sm" value="<?= e($f_tgl_2) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal btn-sm w-100"><i class="fa-solid fa-filter me-1"></i>Filter</button>
            <a href="evaluasi_tahfidz.php?jenis=<?= urlencode($f_jenis) ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL REKAPITULASI UTAMA (CLEAN & SIAP EXPORT EXCEL/PDF/PRINT) -->
<div class="card-siata mb-4">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 44px;" class="text-center">No</th>
                    <th>Santri</th>
                    <th>Total Hafalan &amp; Target Semester</th>
                    <?php if ($f_jenis === 'Ziyadah' || $f_jenis === 'Semua'): ?>
                    <th class="text-center">Ziyadah</th>
                    <?php endif; ?>
                    <?php if ($f_jenis === 'Murajaah' || $f_jenis === 'Semua'): ?>
                    <th class="text-center">Muroja'ah</th>
                    <?php endif; ?>
                    <th>Setoran Terakhir</th>
                    <th class="text-center">Predikat</th>
                    <th class="text-center" style="width: 72px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($rows_eval as $row): ?>
                <?php
                    $pred = $row['predikat_eval'];
                    $badge_p = match ($pred) {
                        'Mumtaz'            => 'bg-success-subtle text-success border border-success-subtle',
                        'Jayyid Jiddan'     => 'bg-primary-subtle text-primary border border-primary-subtle',
                        'Jayyid'            => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                        'Belum Ada Setoran' => 'bg-light text-secondary border',
                        default             => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                    };
                ?>
                <tr>
                    <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($row['foto_url_resolved']) ?>" alt="Foto" class="santri-photo-thumb rounded-circle" style="width:38px;height:38px;object-fit:cover;">
                            <div>
                                <div class="fw-bold text-dark"><?= e($row['nama_santri']) ?></div>
                                <div class="text-muted" style="font-size:0.78rem;">
                                    Angkatan <?= e($row['tahun_angkatan']) ?> &middot; <?= e($row['nama_pengajar'] ?? '-') ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold text-dark"><?= (float) $row['total_hafalan_juz'] ?> Juz</div>
                        <div class="text-muted" style="font-size:0.78rem;">
                            <?php if (!empty($row['progres_target'])): ?>
                                Target <?= e($row['label_target']) ?>: <strong><?= e($row['progres_target']) ?></strong>
                            <?php else: ?>
                                Belum ada target semester
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php if ($f_jenis === 'Ziyadah' || $f_jenis === 'Semua'): ?>
                    <td class="text-center">
                        <div class="fw-bold text-success">+<?= rtrim(rtrim(number_format((float) $row['hal_ziyadah'], 1), '0'), '.') ?> Hal</div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= (int) $row['sesi_ziyadah'] ?>x setor</div>
                    </td>
                    <?php endif; ?>
                    <?php if ($f_jenis === 'Murajaah' || $f_jenis === 'Semua'): ?>
                    <td class="text-center">
                        <div class="fw-bold" style="color:#d97706;"><?= rtrim(rtrim(number_format((float) $row['hal_murajaah'], 1), '0'), '.') ?> Hal</div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= (int) $row['sesi_murajaah'] ?>x ulang</div>
                    </td>
                    <?php endif; ?>
                    <td>
                        <?php if (!empty($row['materi_terakhir'])): ?>
                            <div class="fw-medium text-dark" style="font-size:0.86rem;"><?= e($row['materi_terakhir']) ?></div>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                        <?php if ((int) $row['jml_tasmi_lulus'] > 0): ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mt-1" style="font-size:0.72rem;">
                                <i class="fa-solid fa-award me-1"></i><?= (int) $row['jml_tasmi_lulus'] ?>x Lulus Tasmi'
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill <?= $badge_p ?> px-3 py-1 fw-semibold"><?= e($pred) ?></span>
                    </td>
                    <td class="text-center text-nowrap">
                        <button type="button" class="btn-circle-action btn-act-print btn-print-eval"
                                data-eval='<?= e(json_encode($row)) ?>'
                                title="Cetak Laporan Resmi Santri">
                            <i class="fa-solid fa-print"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- GRAFIK RINGKAS (COLLAPSIBLE / BERSIH DI BAWAH TABEL) -->
<div class="card-siata p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-chart-column me-2" style="color:#1b5e63;"></i>Grafik Capaian <?= e($label_jenis) ?> (10 Santri Teratas)
        </h6>
        <span class="text-muted small">Satuan: Halaman</span>
    </div>
    <canvas id="chartEvaluasiTahfidz" height="75"></canvas>
</div>

<!-- Chart.js 4.4 -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lembaga    = <?= json_encode($lembaga_info) ?>;
    const jenisMode  = <?= json_encode($f_jenis) ?>;
    const periodeStr = <?= json_encode(date('d M Y', strtotime($f_tgl_1)) . ' – ' . date('d M Y', strtotime($f_tgl_2))) ?>;
    const tglCetak   = new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

    const ctx = document.getElementById('chartEvaluasiTahfidz');
    if (ctx) {
        const datasets = [];
        if (jenisMode === 'Ziyadah' || jenisMode === 'Semua') {
            datasets.push({
                label: 'Ziyadah (Halaman)',
                data: <?= json_encode($chart_ziy) ?>,
                backgroundColor: '#1b5e63',
                borderRadius: 6
            });
        }
        if (jenisMode === 'Murajaah' || jenisMode === 'Semua') {
            datasets.push({
                label: "Muroja'ah (Halaman)",
                data: <?= json_encode($chart_mur) ?>,
                backgroundColor: '#d97706',
                borderRadius: 6
            });
        }
        new Chart(ctx, {
            type: 'bar',
            data: { labels: <?= json_encode($chart_names) ?>, datasets: datasets },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    // Cetak Kartu Laporan Resmi Individual Santri (Format Premium & Rapi)
    document.querySelectorAll('.btn-print-eval').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-eval'));
            const w = window.open('', '_blank', 'width=880,height=720');
            w.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Evaluasi Tahfidz — ${esc(d.nama_santri)}</title>
<style>
    @page { size: A4 portrait; margin: 16mm; }
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; margin: 0; padding: 24px; background: #fff; }
    .sheet { max-width: 760px; margin: 0 auto; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 28px 32px; }
    .kop { display: flex; align-items: center; gap: 16px; padding-bottom: 14px; border-bottom: 3px double #1b5e63; margin-bottom: 20px; }
    .kop img { width: 64px; height: 64px; object-fit: contain; }
    .kop-text { flex: 1; text-align: center; padding-right: 64px; }
    .kop-yayasan { font-size: 10px; font-weight: 700; letter-spacing: 0.1em; color: #1b5e63; text-transform: uppercase; }
    .kop-nama { font-size: 18px; font-weight: 800; color: #123336; margin: 2px 0; }
    .kop-alamat { font-size: 10.5px; color: #64748b; }
    .doc-title { text-align: center; margin-bottom: 20px; }
    .doc-title h2 { font-size: 14px; font-weight: 800; letter-spacing: 0.05em; margin: 0 0 4px; color: #0f172a; text-transform: uppercase; }
    .doc-title div { font-size: 11.5px; color: #475569; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px; font-size: 12px; }
    .info-row { display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding: 3px 0; }
    .info-row span:first-child { color: #64748b; }
    .info-row span:last-child { font-weight: 700; color: #0f172a; }
    .kpi-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
    .kpi-box { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; text-align: center; }
    .kpi-box .num { font-size: 18px; font-weight: 800; color: #1b5e63; }
    .kpi-box .lbl { font-size: 10.5px; color: #64748b; margin-top: 2px; }
    table.detail { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 24px; }
    table.detail th, table.detail td { border: 1px solid #cbd5e1; padding: 8px 12px; text-align: left; }
    table.detail th { width: 38%; background: #f1f5f9; color: #334155; font-weight: 700; }
    .ttd { display: flex; justify-content: space-between; margin-top: 28px; font-size: 12px; text-align: center; }
    .ttd-col { width: 42%; }
    .ttd-space { height: 64px; }
    .ttd-name { font-weight: 700; text-decoration: underline; }
    @media print { body { padding: 0; } .sheet { border: none; padding: 0; } }
</style>
</head>
<body onload="setTimeout(()=>window.print(), 350)">
<div class="sheet">
    <div class="kop">
        <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo">
        <div class="kop-text">
            <div class="kop-yayasan">Yayasan Islamic Qurthuba Bandung</div>
            <div class="kop-nama">${esc((lembaga.nama_lembaga || "Rumah Qur'an Qurthuba").toUpperCase())}</div>
            <div class="kop-alamat">${esc(lembaga.alamat)}</div>
        </div>
    </div>

    <div class="doc-title">
        <h2>Laporan Evaluasi Capaian Tahfidz Santri</h2>
        <div>Periode Evaluasi: ${esc(periodeStr)}</div>
    </div>

    <div class="info-grid">
        <div class="info-row"><span>Nama Santri</span><span>${esc(d.nama_santri)}</span></div>
        <div class="info-row"><span>Angkatan</span><span>${esc(d.tahun_angkatan)}</span></div>
        <div class="info-row"><span>Jalur Pembinaan</span><span>Talaqqi Al-Qur'an (Setoran)</span></div>
        <div class="info-row"><span>Musyrif Pembimbing</span><span>${esc(d.nama_pengajar || '-')}</span></div>
    </div>

    <div class="kpi-row">
        <div class="kpi-box">
            <div class="num">${esc(d.total_hafalan_juz)} Juz</div>
            <div class="lbl">Total Hafalan Saat Ini</div>
        </div>
        <div class="kpi-box">
            <div class="num">+${esc(d.hal_ziyadah)} Hal</div>
            <div class="lbl">Ziyadah (${esc(d.sesi_ziyadah)}x Setoran)</div>
        </div>
        <div class="kpi-box">
            <div class="num">${esc(d.hal_murajaah)} Hal</div>
            <div class="lbl">Muroja'ah (${esc(d.sesi_murajaah)}x Ulang)</div>
        </div>
    </div>

    <table class="detail">
        <tr><th>Progres Target Semester</th><td>${d.progres_target ? esc(d.label_target + ' — ' + d.progres_target) : 'Belum ditetapkan'}</td></tr>
        <tr><th>Materi Setoran Terakhir</th><td>${esc(d.materi_terakhir || 'Belum ada setoran periode ini')}</td></tr>
        <tr><th>Kelulusan Ujian Tasmi'</th><td>${esc(d.jml_tasmi_lulus)}x Lulus Ujian Tasmi'</td></tr>
        <tr><th>Rata-Rata Nilai &amp; Predikat</th><td><strong>${esc(d.predikat_eval)}</strong> ${d.rata_nilai_fmt && d.rata_nilai_fmt !== '-' ? '(Skor: ' + esc(d.rata_nilai_fmt) + ')' : ''}</td></tr>
    </table>

    <div class="ttd">
        <div class="ttd-col">
            <div>Mengetahui,<br>Pimpinan / Mudir</div>
            <div class="ttd-space"></div>
            <div class="ttd-name">${esc(lembaga.mudir_pimpinan || 'Ustadz Ridwan Kamal')}</div>
        </div>
        <div class="ttd-col">
            <div>${esc(lembaga.kota || 'Kab. Bandung')}, ${esc(tglCetak)}<br>Musyrif Pembimbing</div>
            <div class="ttd-space"></div>
            <div class="ttd-name">${esc(d.nama_pengajar || 'Musyrif Halaqah')}</div>
        </div>
    </div>
</div>
</body>
</html>`);
            w.document.close();
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
