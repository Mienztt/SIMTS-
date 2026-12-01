<?php
/**
 * FILE: modules/laporan/evaluasi_tahfidz.php
 * Modul Laporan Evaluasi Ziyadah & Muroja'ah Santri (Desain Besar, Fokus & Lega Gaya SIATA + Cetak Laporan)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$f_jenis   = in_array($_GET['jenis'] ?? '', ['Ziyadah', 'Murajaah', 'Semua'], true) ? $_GET['jenis'] : 'Ziyadah';
$f_halaqah = (int) ($_GET['halaqah_id'] ?? 0);
$f_tgl_1   = !empty($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-01-01');
$f_tgl_2   = !empty($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-12-31');

$label_jenis = $f_jenis === 'Murajaah' ? "Muroja'ah" : ($f_jenis === 'Semua' ? "Ziyadah & Muroja'ah" : 'Ziyadah');
$page_title  = 'Laporan Evaluasi ' . $label_jenis;
$role        = $_SESSION['role'] ?? 'admin';
$user_id     = (int) ($_SESSION['user_id'] ?? 0);

$nama_lembaga_default = "Rumah Qur'an Qurthuba";
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $nama_lembaga_default = $rl['nama_lembaga'] ?: $nama_lembaga_default;
}

// Ambil Daftar Halaqah untuk Filter (Tanpa Kode HLQ yang tidak perlu)
$list_halaqah = [];
$res_hlq = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
while ($r = mysqli_fetch_assoc($res_hlq)) {
    $list_halaqah[] = $r;
}

// Query Rekapitulasi Evaluasi per Santri
$esc_t1     = mysqli_real_escape_string($conn, $f_tgl_1);
$esc_t2     = mysqli_real_escape_string($conn, $f_tgl_2);
$where_hlq  = $f_halaqah > 0 ? "AND s.halaqah_id = $f_halaqah" : "";
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";

$order_col = $f_jenis === 'Murajaah' ? 'hal_murajaah DESC' : 'hal_ziyadah DESC';

$sql_eval = "SELECT s.id, s.nama_santri, s.foto, s.jenis_kelamin, s.target_juz, s.total_hafalan_juz,
                    h.nama_halaqah, p.nama_pengajar,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Ziyadah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN st.jumlah_halaman ELSE 0 END), 0) AS hal_ziyadah,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Ziyadah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN 1 ELSE 0 END), 0) AS sesi_ziyadah,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Murajaah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN st.jumlah_halaman ELSE 0 END), 0) AS hal_murajaah,
                    COALESCE(SUM(CASE WHEN st.jenis_setoran='Murajaah' AND st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN 1 ELSE 0 END), 0) AS sesi_murajaah,
                    COALESCE(AVG(CASE WHEN st.tanggal BETWEEN '$esc_t1' AND '$esc_t2' THEN (st.nilai_kelancaran + st.nilai_tajwid + st.nilai_makhraj)/3 END), 90) AS rata_nilai,
                    (SELECT COUNT(*) FROM ujian_tasmi ut WHERE ut.santri_id = s.id AND ut.status_lulus = 'Lulus') AS jml_tasmi_lulus,
                    (SELECT CONCAT('Juz ', st2.juz, ' - ', st2.surah_awal, ' : ', st2.ayat_awal, '-', st2.ayat_akhir)
                     FROM setoran_tahfidz st2
                     WHERE st2.santri_id = s.id " . ($f_jenis !== 'Semua' ? "AND st2.jenis_setoran = '" . mysqli_real_escape_string($conn, $f_jenis) . "'" : "") . "
                     ORDER BY st2.tanggal DESC, st2.id DESC LIMIT 1) AS materi_terakhir
             FROM santri s
             LEFT JOIN halaqah h ON s.halaqah_id = h.id
             LEFT JOIN pengajar p ON s.pengajar_id = p.id
             LEFT JOIN setoran_tahfidz st ON st.santri_id = s.id
             WHERE s.status_santri = 'Aktif' $where_hlq $where_ortu
             GROUP BY s.id
             ORDER BY $order_col, s.total_hafalan_juz DESC, s.id ASC";
$res_eval = mysqli_query($conn, $sql_eval);

$rows_eval     = [];
$chart_names   = [];
$chart_ziy     = [];
$chart_mur     = [];
$total_ziy_all = 0.0;
$total_mur_all = 0.0;
$total_sesi_ziy = 0;
$total_sesi_mur = 0;
$jml_mumtaz    = 0;

while ($r = mysqli_fetch_assoc($res_eval)) {
    $avg_val = round((float) $r['rata_nilai'], 1);
    $pred    = $avg_val >= 90 ? 'Mumtaz' : ($avg_val >= 80 ? 'Jayyid Jiddan' : 'Jayyid');
    if ($pred === 'Mumtaz') {
        $jml_mumtaz++;
    }
    $r['predikat_eval'] = $pred;
    $r['foto_url_resolved'] = foto_santri_url($r['foto'] ?? null, $r['jenis_kelamin'] ?? 'L');

    $rows_eval[]     = $r;
    $total_ziy_all  += (float) $r['hal_ziyadah'];
    $total_mur_all  += (float) $r['hal_murajaah'];
    $total_sesi_ziy += (int) $r['sesi_ziyadah'];
    $total_sesi_mur += (int) $r['sesi_murajaah'];

    if (count($chart_names) < 10) {
        $chart_names[] = $r['nama_santri'];
        $chart_ziy[]   = (float) $r['hal_ziyadah'];
        $chart_mur[]   = (float) $r['hal_murajaah'];
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-chart-pie me-2" style="color:#236a6e;"></i>Laporan Evaluasi <?= e($label_jenis) ?>
        </h3>
        <div class="text-muted">Analisis grafik capaian hafalan santri &amp; rekapitulasi evaluasi siap cetak (PDF / Excel / Print)</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <a href="<?= e(base_url('modules/tahfidz/' . ($f_jenis === 'Murajaah' ? 'setoran_murajaah.php' : 'setoran_ziyadah.php'))) ?>"
           class="btn btn-siata-teal shadow-sm">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Setoran <?= $f_jenis === 'Murajaah' ? "Muroja'ah" : 'Ziyadah' ?>
        </a>
        <?php endif; ?>
        <a href="evaluasi_tahfidz.php?jenis=<?= urlencode($f_jenis) ?>" class="btn btn-outline-siata-teal">
            <i class="fa-solid fa-arrows-rotate me-2"></i>Refresh
        </a>
    </div>
</div>

<!-- 4 CARD STATISTIK BESAR & GAGAH -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#236a6e;">
            <div>
                <div class="siata-kpi-title">Santri Dievaluasi</div>
                <div class="siata-kpi-value"><?= count($rows_eval) ?> <span class="fs-5 fw-bold text-muted">Santri</span></div>
                <div class="siata-kpi-sub">Santri aktif periode ini</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Total Capaian Ziyadah</div>
                <div class="siata-kpi-value text-success"><?= rtrim(rtrim(number_format($total_ziy_all, 1), '0'), '.') ?> <span class="fs-5 fw-bold">Hal</span></div>
                <div class="siata-kpi-sub"><?= $total_sesi_ziy ?> Sesi setoran baru</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-book-quran"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Total Capaian Muroja'ah</div>
                <div class="siata-kpi-value" style="color:#d97706;"><?= rtrim(rtrim(number_format($total_mur_all, 1), '0'), '.') ?> <span class="fs-5 fw-bold">Hal</span></div>
                <div class="siata-kpi-sub"><?= $total_sesi_mur ?> Sesi pengulangan</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-repeat"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#2563eb;">
            <div>
                <div class="siata-kpi-title">Predikat Mumtaz</div>
                <div class="siata-kpi-value text-primary"><?= $jml_mumtaz ?> <span class="fs-5 fw-bold text-muted">Santri</span></div>
                <div class="siata-kpi-sub">Kualitas bacaan sangat baik</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                <i class="fa-solid fa-award"></i>
            </div>
        </div>
    </div>
</div>

<!-- CARD FILTER PILLS MODE EVALUASI & RENTANG TANGGAL -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="evaluasi_tahfidz.php?jenis=Ziyadah&amp;halaqah_id=<?= $f_halaqah ?>&amp;tgl_awal=<?= e($f_tgl_1) ?>&amp;tgl_akhir=<?= e($f_tgl_2) ?>"
               class="status-pill-link <?= $f_jenis === 'Ziyadah' ? 'active' : '' ?>">
                <i class="fa-solid fa-book-quran"></i> Evaluasi Ziyadah (Hafalan Baru)
            </a>
            <a href="evaluasi_tahfidz.php?jenis=Murajaah&amp;halaqah_id=<?= $f_halaqah ?>&amp;tgl_awal=<?= e($f_tgl_1) ?>&amp;tgl_akhir=<?= e($f_tgl_2) ?>"
               class="status-pill-link <?= $f_jenis === 'Murajaah' ? 'active' : '' ?>">
                <i class="fa-solid fa-repeat"></i> Evaluasi Muroja'ah (Ulang Hafalan)
            </a>
            <a href="evaluasi_tahfidz.php?jenis=Semua&amp;halaqah_id=<?= $f_halaqah ?>&amp;tgl_awal=<?= e($f_tgl_1) ?>&amp;tgl_akhir=<?= e($f_tgl_2) ?>"
               class="status-pill-link <?= $f_jenis === 'Semua' ? 'active' : '' ?>">
                <i class="fa-solid fa-layer-group"></i> Gabungan Ziyadah &amp; Muroja'ah
            </a>
        </div>
    </div>

    <form method="GET" action="evaluasi_tahfidz.php" class="row g-3 align-items-end">
        <input type="hidden" name="jenis" value="<?= e($f_jenis) ?>">
        <div class="col-md-5">
            <label class="form-label mb-1">Kelompok Halaqah</label>
            <select name="halaqah_id" class="form-select">
                <option value="0">-- Semua Kelompok Halaqah --</option>
                <?php foreach ($list_halaqah as $hlq): ?>
                    <option value="<?= (int) $hlq['id'] ?>" <?= ($f_halaqah === (int) $hlq['id']) ? 'selected' : '' ?>>
                        <?= e($hlq['nama_halaqah']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Dari Tanggal</label>
            <input type="date" name="tgl_awal" class="form-control" value="<?= e($f_tgl_1) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label mb-1">Sampai Tanggal</label>
            <input type="date" name="tgl_akhir" class="form-control" value="<?= e($f_tgl_2) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="evaluasi_tahfidz.php?jenis=<?= urlencode($f_jenis) ?>" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- GRAFIK VISUAL CAPAIAN (10 SANTRI TERATAS) -->
<div class="card-siata mb-4">
    <div class="card-header-siata">
        <h5>
            <i class="fa-solid fa-chart-column"></i>
            Grafik Capaian <?= e($label_jenis) ?> (10 Santri Teratas)
        </h5>
        <span class="badge bg-warning text-dark">Periode: <?= e(date('d-m-Y', strtotime($f_tgl_1))) ?> s/d <?= e(date('d-m-Y', strtotime($f_tgl_2))) ?></span>
    </div>
    <div class="p-4">
        <canvas id="chartEvaluasiTahfidz" height="90"></canvas>
    </div>
</div>

<!-- TABEL REKAPITULASI SIAP CETAK (FOKUS & LEGA GAYA SIATA) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Santri &amp; Kelompok Halaqah</th>
                    <th style="width: 210px;">Total Hafalan &amp; Target</th>
                    <?php if ($f_jenis === 'Ziyadah' || $f_jenis === 'Semua'): ?>
                    <th class="text-center">Capaian Ziyadah</th>
                    <?php endif; ?>
                    <?php if ($f_jenis === 'Murajaah' || $f_jenis === 'Semua'): ?>
                    <th class="text-center">Capaian Muroja'ah</th>
                    <?php endif; ?>
                    <th>Setoran Terakhir</th>
                    <th>Predikat</th>
                    <th class="text-center" style="width: 90px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($rows_eval as $row): ?>
                <?php
                    $pred = $row['predikat_eval'];
                    $badge_p = $pred === 'Mumtaz' ? 'bg-success' : ($pred === 'Jayyid Jiddan' ? 'bg-primary' : 'bg-info text-dark');
                    $tgt_juz = max(1, (int) $row['target_juz']);
                    $cap_juz = (float) $row['total_hafalan_juz'];
                    $pct_juz = min(100, round(($cap_juz / $tgt_juz) * 100));
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($row['foto_url_resolved']) ?>" alt="Foto" class="santri-photo-thumb">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b; font-size:1rem;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-success fw-medium"><?= e($row['nama_halaqah'] ?? '-') ?></small>
                                <small class="text-muted d-block"><i class="fa-solid fa-user-tie me-1"></i><?= e($row['nama_pengajar'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark"><?= $cap_juz ?> Juz</span>
                            <span class="text-muted small">Target: <?= $tgt_juz ?> Juz</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-success" style="width: <?= $pct_juz ?>%"></div>
                        </div>
                    </td>
                    <?php if ($f_jenis === 'Ziyadah' || $f_jenis === 'Semua'): ?>
                    <td class="text-center">
                        <span class="fs-5 fw-bold text-success">+<?= rtrim(rtrim(number_format((float) $row['hal_ziyadah'], 1), '0'), '.') ?> Hal</span>
                        <small class="text-muted d-block"><?= (int) $row['sesi_ziyadah'] ?>x Setoran</small>
                    </td>
                    <?php endif; ?>
                    <?php if ($f_jenis === 'Murajaah' || $f_jenis === 'Semua'): ?>
                    <td class="text-center">
                        <span class="fs-5 fw-bold" style="color:#d97706;"><?= rtrim(rtrim(number_format((float) $row['hal_murajaah'], 1), '0'), '.') ?> Hal</span>
                        <small class="text-muted d-block"><?= (int) $row['sesi_murajaah'] ?>x Ulang</small>
                    </td>
                    <?php endif; ?>
                    <td>
                        <?php if (!empty($row['materi_terakhir'])): ?>
                            <div class="fw-semibold" style="color:#236a6e;"><?= e($row['materi_terakhir']) ?></div>
                        <?php else: ?>
                            <span class="text-muted">Belum ada setoran periode ini</span>
                        <?php endif; ?>
                        <?php if ((int) $row['jml_tasmi_lulus'] > 0): ?>
                            <span class="badge bg-warning text-dark mt-1"><i class="fa-solid fa-award me-1"></i><?= (int) $row['jml_tasmi_lulus'] ?>x Lulus Tasmi'</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $badge_p ?> px-3 py-2"><?= e($pred) ?></span></td>
                    <td class="text-center text-nowrap">
                        <button type="button" class="btn-circle-action btn-act-print btn-print-eval"
                                data-eval='<?= e(json_encode($row)) ?>'
                                title="Cetak Kartu Laporan Evaluasi Santri">
                            <i class="fa-solid fa-print"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart.js 4.4 -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const namaLembaga = <?= json_encode($nama_lembaga_default) ?>;
    const jenisMode   = <?= json_encode($f_jenis) ?>;
    const periodeStr  = <?= json_encode(date('d-m-Y', strtotime($f_tgl_1)) . ' s/d ' . date('d-m-Y', strtotime($f_tgl_2))) ?>;

    const ctx = document.getElementById('chartEvaluasiTahfidz');
    if (ctx) {
        const datasets = [];
        if (jenisMode === 'Ziyadah' || jenisMode === 'Semua') {
            datasets.push({
                label: 'Capaian Ziyadah (Halaman)',
                data: <?= json_encode($chart_ziy) ?>,
                backgroundColor: '#1f5c5e',
                borderRadius: 7
            });
        }
        if (jenisMode === 'Murajaah' || jenisMode === 'Semua') {
            datasets.push({
                label: 'Capaian Muroja\'ah (Halaman)',
                data: <?= json_encode($chart_mur) ?>,
                backgroundColor: '#d97706',
                borderRadius: 7
            });
        }

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart_names) ?>,
                datasets: datasets
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    // Cetak Kartu Evaluasi Individual Santri
    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    document.querySelectorAll('.btn-print-eval').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-eval'));
            const w = window.open('', '_blank', 'width=840,height=660');
            w.document.write(`<!DOCTYPE html><html><head><title>Laporan Evaluasi Tahfidz - ${esc(d.nama_santri)}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>body{padding:34px;font-family:sans-serif;}.eval-box{border:3px solid #1f5c5e;padding:28px;border-radius:10px;}</style>
                </head><body onload="setTimeout(()=>window.print(),400)">
                <div class="eval-box">
                    <div class="text-center border-bottom pb-3 mb-4">
                        <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo" style="width:72px;height:72px;object-fit:contain;margin-bottom:6px;">
                        <h4 class="fw-bold mb-1" style="color:#1f5c5e;">${esc(namaLembaga.toUpperCase())}</h4>
                        <div class="fw-semibold">LAPORAN EVALUASI CAPAIAN ZIYADAH &amp; MUROJA'AH SANTRI</div>
                        <small class="text-muted">Periode Evaluasi: ${esc(periodeStr)}</small>
                    </div>
                    <table class="table table-bordered mb-4">
                        <tr><th style="width:35%;background:#f8fafc;">Nama Santri</th><td class="fw-bold text-uppercase">${esc(d.nama_santri)}</td></tr>
                        <tr><th style="background:#f8fafc;">Kelompok Halaqah</th><td>${esc(d.nama_halaqah || '-')}</td></tr>
                        <tr><th style="background:#f8fafc;">Musyrif Pembimbing</th><td>${esc(d.nama_pengajar || '-')}</td></tr>
                        <tr><th style="background:#f8fafc;">Total Hafalan / Target</th><td><strong>${esc(d.total_hafalan_juz)} Juz</strong> dari Target ${esc(d.target_juz)} Juz</td></tr>
                        <tr><th style="background:#f8fafc;">Capaian Ziyadah (Hafalan Baru)</th><td><strong>+${esc(d.hal_ziyadah)} Halaman</strong> (${esc(d.sesi_ziyadah)}x Setoran)</td></tr>
                        <tr><th style="background:#f8fafc;">Capaian Muroja'ah (Ulang Hafalan)</th><td><strong>${esc(d.hal_murajaah)} Halaman</strong> (${esc(d.sesi_murajaah)}x Ulang)</td></tr>
                        <tr><th style="background:#f8fafc;">Materi Setoran Terakhir</th><td>${esc(d.materi_terakhir || '-')}</td></tr>
                        <tr><th style="background:#f8fafc;">Predikat Evaluasi</th><td class="fw-bold text-success">${esc(d.predikat_eval)}</td></tr>
                    </table>
                    <div class="text-end mt-4">Musyrif Pembimbing,<br><br><br><strong>${esc(d.nama_pengajar || '-')}</strong></div>
                </div>
                </body></html>`);
            w.document.close();
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
