<?php
/**
 * FILE: modules/pelanggaran/pelanggaran_rekap.php
 * Modul Rekap Akumulasi Poin Kedisiplinan & Status Sanksi Otomatis (Card Besar + Pas Foto Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Rekap Pelanggaran & Poin Kedisiplinan';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);

$nama_lembaga_default = "Rumah Qur'an Qurthuba";
$res_lbg = mysqli_query($conn, "SELECT nama_lembaga FROM lembaga LIMIT 1");
if ($res_lbg && $rl = mysqli_fetch_assoc($res_lbg)) {
    $nama_lembaga_default = $rl['nama_lembaga'] ?: $nama_lembaga_default;
}

// Daftar Halaqah untuk Filter
$list_halaqah = [];
$res_h = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
while ($rh = mysqli_fetch_assoc($res_h)) {
    $list_halaqah[] = $rh;
}

$f_sanksi  = trim($_GET['sanksi'] ?? '');
$f_halaqah = (int) ($_GET['halaqah_id'] ?? 0);

$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$where_hlq  = ($f_halaqah > 0) ? "AND s.halaqah_id = $f_halaqah" : "";

$sql_rekap = "SELECT s.id, s.nama_santri, s.foto, s.jenis_kelamin, s.nama_orang_tua, s.no_hp_orang_tua,
                     h.nama_halaqah, p.nama_pengajar,
                     COUNT(ps.id) AS jml_kasus,
                     COALESCE(SUM(ps.poin_saat_itu), 0) AS total_poin,
                     MAX(ps.tanggal) AS tgl_terakhir
              FROM santri s
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN pengajar p ON s.pengajar_id = p.id
              LEFT JOIN pelanggaran_santri ps ON ps.santri_id = s.id
              WHERE s.status_santri = 'Aktif' $where_ortu $where_hlq
              GROUP BY s.id
              ORDER BY total_poin DESC, s.id ASC";
$res_rekap = mysqli_query($conn, $sql_rekap);

$data_rekap = [];
$jml_aman   = 0;
$jml_tegur  = 0;
$jml_sp1    = 0;
$jml_merah  = 0;

while ($r = mysqli_fetch_assoc($res_rekap)) {
    $poin = (int) $r['total_poin'];
    if ($poin >= 50) {
        $r['kode_sanksi']   = 'MERAH';
        $r['status_sanksi'] = 'Kartu Merah / Evaluasi Beasiswa';
        $r['badge_class']   = 'bg-danger';
        $r['rekomendasi']   = 'Kartu Merah, pemanggilan Orang Tua Santri, serta evaluasi oleh dewan asatidz & pimpinan pesantren';
        $jml_merah++;
    } elseif ($poin >= 30) {
        $r['kode_sanksi']   = 'SP1';
        $r['status_sanksi'] = 'Kartu Kuning / SP-1';
        $r['badge_class']   = 'bg-warning text-dark';
        $r['rekomendasi']   = 'Pemanggilan oleh musyrif, pembinaan kedisiplinan khusus, dan Kartu Kuning / SP-1';
        $jml_sp1++;
    } elseif ($poin >= 15) {
        $r['kode_sanksi']   = 'TEGURAN';
        $r['status_sanksi'] = 'Teguran Lisan';
        $r['badge_class']   = 'bg-info text-dark';
        $r['rekomendasi']   = 'Teguran lisan dan tugas pembinaan adab bersama musyrif';
        $jml_tegur++;
    } else {
        $r['kode_sanksi']   = 'AMAN';
        $r['status_sanksi'] = 'Aman';
        $r['badge_class']   = 'bg-success';
        $r['rekomendasi']   = 'Pertahankan Adab & Kedisiplinan Santri';
        $jml_aman++;
    }

    $r['foto_url_resolved'] = foto_santri_url($r['foto'] ?? null, $r['jenis_kelamin'] ?? 'L');

    if ($f_sanksi === '' || $f_sanksi === $r['kode_sanksi']) {
        $data_rekap[] = $r;
    }
}

$total_all = $jml_aman + $jml_tegur + $jml_sp1 + $jml_merah;

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-shield-halved me-2" style="color:#236a6e;"></i>Rekapitulasi Poin Kedisiplinan &amp; Status Sanksi
        </h3>
        <div class="text-muted">Akumulasi poin pelanggaran santri dengan penentuan status sanksi otomatis berbasis ambang batas</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <a href="pelanggaran_input.php" class="btn btn-siata-teal shadow-sm">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Pelanggaran Baru
        </a>
        <?php endif; ?>
        <a href="pelanggaran_rekap.php" class="btn btn-outline-siata-teal">
            <i class="fa-solid fa-arrows-rotate me-2"></i>Refresh
        </a>
    </div>
</div>

<!-- 4 CARD STATISTIK AMBANG BATAS STATUS SANKSI BESAR & GAGAH -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Aman (0 – 14 Poin)</div>
                <div class="siata-kpi-value text-success"><?= $jml_aman ?> <span class="fs-5 fw-bold text-muted">Santri</span></div>
                <div class="siata-kpi-sub">Disiplin &amp; tertib terjaga</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-shield-heart"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#0284c7;">
            <div>
                <div class="siata-kpi-title">Teguran Lisan (15 – 29 Poin)</div>
                <div class="siata-kpi-value" style="color:#0284c7;"><?= $jml_tegur ?> <span class="fs-5 fw-bold text-muted">Santri</span></div>
                <div class="siata-kpi-sub">Pembinaan oleh musyrif</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e0f2fe; color:#0284c7;">
                <i class="fa-solid fa-comment-medical"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Kartu Kuning / SP-1 (30 – 49)</div>
                <div class="siata-kpi-value" style="color:#d97706;"><?= $jml_sp1 ?> <span class="fs-5 fw-bold text-muted">Santri</span></div>
                <div class="siata-kpi-sub">Peringatan resmi tertulis</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-file-circle-exclamation"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Kartu Merah (&ge; 50 Poin)</div>
                <div class="siata-kpi-value text-danger"><?= $jml_merah ?> <span class="fs-5 fw-bold text-muted">Santri</span></div>
                <div class="siata-kpi-sub">Panggilan wali &amp; evaluasi</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>
</div>

<!-- CARD FILTER PILLS STATUS SANKSI & HALAQAH -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="pelanggaran_rekap.php?halaqah_id=<?= $f_halaqah ?>" class="status-pill-link <?= $f_sanksi === '' ? 'active' : '' ?>">
                Semua Santri <span class="badge bg-secondary rounded-pill"><?= $total_all ?></span>
            </a>
            <a href="pelanggaran_rekap.php?sanksi=AMAN&amp;halaqah_id=<?= $f_halaqah ?>" class="status-pill-link <?= $f_sanksi === 'AMAN' ? 'active' : '' ?>">
                Aman <span class="badge bg-success rounded-pill"><?= $jml_aman ?></span>
            </a>
            <a href="pelanggaran_rekap.php?sanksi=TEGURAN&amp;halaqah_id=<?= $f_halaqah ?>" class="status-pill-link <?= $f_sanksi === 'TEGURAN' ? 'active' : '' ?>">
                Teguran Lisan <span class="badge bg-info text-dark rounded-pill"><?= $jml_tegur ?></span>
            </a>
            <a href="pelanggaran_rekap.php?sanksi=SP1&amp;halaqah_id=<?= $f_halaqah ?>" class="status-pill-link <?= $f_sanksi === 'SP1' ? 'active' : '' ?>">
                Kartu Kuning / SP-1 <span class="badge bg-warning text-dark rounded-pill"><?= $jml_sp1 ?></span>
            </a>
            <a href="pelanggaran_rekap.php?sanksi=MERAH&amp;halaqah_id=<?= $f_halaqah ?>" class="status-pill-link <?= $f_sanksi === 'MERAH' ? 'active' : '' ?>">
                Kartu Merah <span class="badge bg-danger rounded-pill"><?= $jml_merah ?></span>
            </a>
        </div>
    </div>

    <form method="GET" action="pelanggaran_rekap.php" class="row g-3 align-items-end">
        <div class="col-md-6">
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
        <div class="col-md-4">
            <label class="form-label mb-1">Status Kedisiplinan</label>
            <select name="sanksi" class="form-select">
                <option value="">-- Semua Status Sanksi --</option>
                <option value="AMAN" <?= $f_sanksi === 'AMAN' ? 'selected' : '' ?>>Aman (0 – 14 Poin)</option>
                <option value="TEGURAN" <?= $f_sanksi === 'TEGURAN' ? 'selected' : '' ?>>Teguran Lisan (15 – 29 Poin)</option>
                <option value="SP1" <?= $f_sanksi === 'SP1' ? 'selected' : '' ?>>Kartu Kuning / SP-1 (30 – 49 Poin)</option>
                <option value="MERAH" <?= $f_sanksi === 'MERAH' ? 'selected' : '' ?>>Kartu Merah (&ge; 50 Poin)</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="pelanggaran_rekap.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL REKAPITULASI AKUMULASI POIN KEDISIPLINAN (BERSIH & LEGA GAYA SIATA) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Santri &amp; Orang Tua / Wali</th>
                    <th>Halaqah &amp; Musyrif</th>
                    <th class="text-center">Frekuensi Kasus</th>
                    <th class="text-center">Total Poin</th>
                    <th>Status Sanksi Otomatis</th>
                    <th>Rekomendasi Pembinaan</th>
                    <th class="text-center" style="width: 90px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($data_rekap as $row): ?>
                <?php
                    $poin_val = (int) $row['total_poin'];
                    $poin_clr = $poin_val >= 30 ? 'text-danger' : ($poin_val >= 15 ? 'text-warning-emphasis' : 'text-success');
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($row['foto_url_resolved']) ?>" alt="Foto" class="santri-photo-thumb">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b; font-size:1rem;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-muted">Wali: <strong><?= e($row['nama_orang_tua'] ?: '-') ?></strong> (<?= e($row['no_hp_orang_tua'] ?: '-') ?>)</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-semibold text-success"><?= e($row['nama_halaqah'] ?? '-') ?></div>
                        <small class="text-muted"><i class="fa-solid fa-user-tie me-1"></i><?= e($row['nama_pengajar'] ?? '-') ?></small>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary px-3 py-2"><?= (int) $row['jml_kasus'] ?>x Kasus</span>
                    </td>
                    <td class="text-center">
                        <span class="fs-5 fw-bold <?= $poin_clr ?>"><?= $poin_val ?> Poin</span>
                    </td>
                    <td>
                        <span class="badge <?= e($row['badge_class']) ?> px-3 py-2"><?= e($row['status_sanksi']) ?></span>
                    </td>
                    <td class="text-secondary"><?= e($row['rekomendasi']) ?></td>
                    <td class="text-center">
                        <button type="button" class="btn-circle-action btn-act-print btn-print-rekap"
                                data-rekap='<?= e(json_encode($row)) ?>'
                                title="Cetak Kartu Kedisiplinan / Surat Peringatan">
                            <i class="fa-solid fa-print"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const namaLembaga = <?= json_encode($nama_lembaga_default) ?>;

    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '-' : String(s);
        return div.innerHTML;
    }

    document.querySelectorAll('.btn-print-rekap').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-rekap'));
            const w = window.open('', '_blank', 'width=840,height=660');
            w.document.write(`<!DOCTYPE html><html><head><title>Kartu Kedisiplinan Santri - ${esc(d.nama_santri)}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>body{padding:36px;font-family:sans-serif;}.sp-box{border:3px solid #1f5c5e;padding:30px;border-radius:10px;}</style>
                </head><body onload="setTimeout(()=>window.print(),400)">
                <div class="sp-box">
                    <div class="text-center border-bottom pb-3 mb-4">
                        <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo" style="width:72px;height:72px;object-fit:contain;margin-bottom:6px;">
                        <h4 class="fw-bold mb-1" style="color:#1f5c5e;">${esc(namaLembaga.toUpperCase())}</h4>
                        <div class="fw-semibold">LAPORAN EVALUASI KEDISIPLINAN &amp; AKUMULASI POIN SANTRI</div>
                    </div>
                    <table class="table table-bordered mb-4">
                        <tr><th style="width:36%;background:#f8fafc;">Nama Santri</th><td class="fw-bold text-uppercase">${esc(d.nama_santri)}</td></tr>
                        <tr><th style="background:#f8fafc;">Orang Tua / Wali</th><td>${esc(d.nama_orang_tua || '-')} (${esc(d.no_hp_orang_tua || '-')})</td></tr>
                        <tr><th style="background:#f8fafc;">Kelompok Halaqah &amp; Musyrif</th><td>${esc(d.nama_halaqah || '-')} — ${esc(d.nama_pengajar || '-')}</td></tr>
                        <tr><th style="background:#f8fafc;">Frekuensi Kejadian</th><td><strong>${esc(d.jml_kasus)}x</strong> Kejadian Pelanggaran</td></tr>
                        <tr><th style="background:#f8fafc;">Total Akumulasi Poin</th><td class="fs-5 fw-bold text-danger">${esc(d.total_poin)} Poin</td></tr>
                        <tr><th style="background:#f8fafc;">Status Sanksi Saat Ini</th><td class="fw-bold">${esc(d.status_sanksi)}</td></tr>
                        <tr><th style="background:#f8fafc;">Rekomendasi Tindak Lanjut</th><td>${esc(d.rekomendasi)}</td></tr>
                    </table>
                    <div class="text-end mt-4">Musyrif Pembinaan &amp; Kedisiplinan,<br><br><br><strong>${esc(d.nama_pengajar || '-')}</strong></div>
                </div>
                </body></html>`);
            w.document.close();
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
