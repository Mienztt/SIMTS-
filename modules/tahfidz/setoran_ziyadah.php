<?php
/**
 * FILE: modules/tahfidz/setoran_ziyadah.php
 * Modul Khusus Setoran Ziyadah (Otomatisasi 114 Surah & 30 Juz + Card Besar & Lega Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title   = 'Setoran Ziyadah';
$role         = $_SESSION['role'] ?? 'admin';
$user_id      = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg    = '';
$alert_type   = 'success';
$tasmi_notice = '';

$daftar_predikat = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Mengulang'];

// Proses CRUD Setoran Ziyadah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id             = (int) ($_POST['id'] ?? 0);
        $santri_id      = (int) ($_POST['santri_id'] ?? 1);
        $pengajar_id    = (int) ($_POST['pengajar_id'] ?? 1);
        $tanggal        = !empty($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
        $jenis_setoran  = 'Ziyadah';
        $juz            = max(1, min(30, (int) ($_POST['juz'] ?? 30)));
        $surah_awal     = trim($_POST['surah_awal'] ?? "An-Naba'");
        $ayat_awal      = max(1, (int) ($_POST['ayat_awal'] ?? 1));
        $surah_akhir    = trim($_POST['surah_akhir'] ?? '') ?: $surah_awal;
        $ayat_akhir     = max(1, (int) ($_POST['ayat_akhir'] ?? 10));
        $jumlah_halaman = max(0.5, (float) ($_POST['jumlah_halaman'] ?? 1.0));
        $jumlah_baris   = max(1, (int) round($jumlah_halaman * 15));

        $predikat = in_array($_POST['predikat'] ?? '', $daftar_predikat, true) ? $_POST['predikat'] : 'Mumtaz';
        $catatan  = trim($_POST['catatan'] ?? '');

        $skor_auto = match ($predikat) {
            'Mumtaz'        => 95,
            'Jayyid Jiddan' => 85,
            'Jayyid'        => 76,
            default         => 60,
        };

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO setoran_tahfidz (santri_id, pengajar_id, tanggal, jenis_setoran, juz, surah_awal, ayat_awal, surah_akhir, ayat_akhir, jumlah_halaman, jumlah_baris, nilai_kelancaran, nilai_tajwid, nilai_makhraj, predikat, catatan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iissisisidiiiiss', $santri_id, $pengajar_id, $tanggal, $jenis_setoran, $juz, $surah_awal, $ayat_awal, $surah_akhir, $ayat_akhir, $jumlah_halaman, $jumlah_baris, $skor_auto, $skor_auto, $skor_auto, $predikat, $catatan);
            if (mysqli_stmt_execute($stmt)) {
                if ($predikat !== 'Mengulang') {
                    sinkron_progres_ziyadah($conn, $santri_id, $jumlah_halaman);
                }
                $alert_msg = 'Setoran Ziyadah berhasil disimpan & progres Target Tahfidz otomatis diperbarui!';

                $q_akum = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_halaman),0) AS tot_hal, (SELECT nama_santri FROM santri WHERE id=$santri_id) AS nm FROM setoran_tahfidz WHERE santri_id=$santri_id AND jenis_setoran='Ziyadah'");
                if ($q_akum && ($r_akum = mysqli_fetch_assoc($q_akum))) {
                    $tot_hal = (float) $r_akum['tot_hal'];
                    if ($tot_hal >= 10 && fmod($tot_hal, 10.0) < $jumlah_halaman) {
                        $tasmi_notice = "Alhamdulillah! Akumulasi Ziyadah <strong>" . e($r_akum['nm']) . "</strong> telah mencapai <strong>" . $tot_hal . " Halaman</strong>. Santri siap dijadwalkan mengikuti <strong>Evaluasi 10 Halaman</strong>.";
                    }
                }
            } else {
                $alert_msg  = 'Gagal menyimpan setoran ziyadah: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            // Ambil data lama untuk hitung selisih sinkronisasi ke Target Tahfidz
            $old_res = mysqli_query($conn, "SELECT santri_id, jumlah_halaman, predikat FROM setoran_tahfidz WHERE id=$id LIMIT 1");
            $old_row = $old_res ? mysqli_fetch_assoc($old_res) : null;

            $stmt = mysqli_prepare($conn, "UPDATE setoran_tahfidz SET santri_id=?, pengajar_id=?, tanggal=?, jenis_setoran=?, juz=?, surah_awal=?, ayat_awal=?, surah_akhir=?, ayat_akhir=?, jumlah_halaman=?, jumlah_baris=?, nilai_kelancaran=?, nilai_tajwid=?, nilai_makhraj=?, predikat=?, catatan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'iissisisidiiiissi', $santri_id, $pengajar_id, $tanggal, $jenis_setoran, $juz, $surah_awal, $ayat_awal, $surah_akhir, $ayat_akhir, $jumlah_halaman, $jumlah_baris, $skor_auto, $skor_auto, $skor_auto, $predikat, $catatan, $id);
            if (mysqli_stmt_execute($stmt)) {
                $old_sid = (int) ($old_row['santri_id'] ?? 0);
                $old_eff = ($old_row && ($old_row['predikat'] ?? '') !== 'Mengulang') ? (float) $old_row['jumlah_halaman'] : 0.0;
                $new_eff = ($predikat !== 'Mengulang') ? $jumlah_halaman : 0.0;
                if ($old_sid > 0 && $old_sid !== $santri_id) {
                    if ($old_eff > 0) sinkron_progres_ziyadah($conn, $old_sid, -$old_eff);
                    if ($new_eff > 0) sinkron_progres_ziyadah($conn, $santri_id, $new_eff);
                } else {
                    sinkron_progres_ziyadah($conn, $santri_id, $new_eff - $old_eff);
                }
                $alert_msg = 'Data setoran Ziyadah berhasil diperbarui & progres Target Tahfidz disinkronkan!';
            } else {
                $alert_msg  = 'Gagal memperbarui setoran: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $old_res = mysqli_query($conn, "SELECT santri_id, jumlah_halaman, predikat FROM setoran_tahfidz WHERE id=$id AND jenis_setoran='Ziyadah' LIMIT 1");
        $old_row = $old_res ? mysqli_fetch_assoc($old_res) : null;

        $stmt = mysqli_prepare($conn, "DELETE FROM setoran_tahfidz WHERE id=? AND jenis_setoran='Ziyadah'");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt) && $old_row && ($old_row['predikat'] ?? '') !== 'Mengulang') {
            sinkron_progres_ziyadah($conn, (int) $old_row['santri_id'], -(float) $old_row['jumlah_halaman']);
        }
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data setoran Ziyadah berhasil dihapus & progres Target Tahfidz diperbarui!';
    }
}

// Daftar Santri, Pengajar, Halaqah & Setoran Terakhir Tiap Santri (untuk Auto-Resume Surah & Juz)
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nama_santri, pengajar_id FROM santri s WHERE status_santri='Aktif' AND kategori_halaqah='Tahfidz Lanjutan' $where_ortu ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$last_ziyadah_map = [];
$res_last = mysqli_query($conn, "SELECT st1.santri_id, st1.juz, st1.surah_akhir, st1.ayat_akhir
                                 FROM setoran_tahfidz st1
                                 INNER JOIN (
                                     SELECT santri_id, MAX(id) AS max_id
                                     FROM setoran_tahfidz
                                     WHERE jenis_setoran = 'Ziyadah'
                                     GROUP BY santri_id
                                 ) st2 ON st1.id = st2.max_id");
if ($res_last) {
    while ($rl = mysqli_fetch_assoc($res_last)) {
        $last_ziyadah_map[(int) $rl['santri_id']] = [
            'juz'        => (int) $rl['juz'],
            'surah'      => $rl['surah_akhir'],
            'ayat_akhir' => (int) $rl['ayat_akhir'],
        ];
    }
}

$list_pengajar = [];
$res_p = mysqli_query($conn, "SELECT id, nama_pengajar FROM pengajar WHERE status='Aktif' ORDER BY nama_pengajar ASC");
while ($r = mysqli_fetch_assoc($res_p)) {
    $list_pengajar[] = $r;
}

$list_halaqah = [];
$res_h = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
while ($rh = mysqli_fetch_assoc($res_h)) {
    $list_halaqah[] = $rh;
}

// Akumulasi Ziyadah per Santri & Statistik Ringkas
$akumulasi_ziyadah = [];
$santri_siap_10hal = 0;
$res_akum = mysqli_query($conn, "SELECT st.santri_id, SUM(st.jumlah_halaman) AS tot_hal FROM setoran_tahfidz st JOIN santri s ON st.santri_id = s.id WHERE st.jenis_setoran='Ziyadah' $where_ortu GROUP BY st.santri_id");
if ($res_akum) {
    while ($ra = mysqli_fetch_assoc($res_akum)) {
        $tot_h = (float) $ra['tot_hal'];
        $akumulasi_ziyadah[(int) $ra['santri_id']] = $tot_h;
        if ($tot_h >= 10) {
            $santri_siap_10hal++;
        }
    }
}

$pred_counts = array_fill_keys($daftar_predikat, 0);
$total_sesi  = 0;
$total_hal   = 0.0;
$res_stat = mysqli_query($conn, "SELECT st.predikat, COUNT(*) AS jml, COALESCE(SUM(st.jumlah_halaman),0) AS sum_hal FROM setoran_tahfidz st JOIN santri s ON st.santri_id = s.id WHERE st.jenis_setoran='Ziyadah' $where_ortu GROUP BY st.predikat");
if ($res_stat) {
    while ($rs = mysqli_fetch_assoc($res_stat)) {
        $pk = ($rs['predikat'] === 'Rosib' || $rs['predikat'] === 'Maqbul') ? 'Mengulang' : $rs['predikat'];
        $jm = (int) $rs['jml'];
        $total_sesi += $jm;
        $total_hal  += (float) $rs['sum_hal'];
        if (isset($pred_counts[$pk])) {
            $pred_counts[$pk] += $jm;
        }
    }
}

// Filter Parameter
$filter_predikat = trim($_GET['predikat'] ?? '');
$filter_halaqah  = (int) ($_GET['halaqah_id'] ?? 0);
$filter_tanggal  = trim($_GET['tanggal'] ?? '');

$where_parts = ["st.jenis_setoran = 'Ziyadah'"];
if ($role === 'orang_tua') {
    $where_parts[] = "s.id_user_orang_tua = $user_id";
}
if (in_array($filter_predikat, $daftar_predikat, true)) {
    if ($filter_predikat === 'Mengulang') {
        $where_parts[] = "st.predikat IN ('Mengulang', 'Rosib', 'Maqbul')";
    } else {
        $where_parts[] = "st.predikat = '" . mysqli_real_escape_string($conn, $filter_predikat) . "'";
    }
}
if ($filter_halaqah > 0) {
    $where_parts[] = "s.halaqah_id = $filter_halaqah";
}
if ($filter_tanggal !== '') {
    $where_parts[] = "st.tanggal = '" . mysqli_real_escape_string($conn, $filter_tanggal) . "'";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

$sql_ziyadah = "SELECT st.*, s.nama_santri, s.foto, s.jenis_kelamin, h.nama_halaqah, p.nama_pengajar
                FROM setoran_tahfidz st
                JOIN santri s ON st.santri_id = s.id
                LEFT JOIN halaqah h ON s.halaqah_id = h.id
                LEFT JOIN pengajar p ON st.pengajar_id = p.id
                $where_sql
                ORDER BY st.tanggal DESC, st.id DESC";
$res_ziyadah = mysqli_query($conn, $sql_ziyadah);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-book-quran me-2" style="color:#236a6e;"></i>Setoran Ziyadah (Hafalan Baru)
        </h3>
        <div class="text-muted">Pencatatan hafalan baru harian santri — otomatis memilih Juz &amp; 114 Surah Al-Qur'an</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewZiyadah">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Ziyadah Baru
        </button>
        <?php endif; ?>
        <a href="setoran_ziyadah.php" class="btn btn-outline-siata-teal">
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

<?php if ($tasmi_notice !== ''): ?>
<div class="alert alert-warning alert-dismissible fade show shadow-sm border-start border-4 border-warning" role="alert">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div><i class="fa-solid fa-award fa-lg text-warning me-2"></i><?= $tasmi_notice ?></div>
        <a href="ujian_tasmi.php" class="btn btn-dark"><i class="fa-solid fa-arrow-right me-1"></i> Jadwalkan Evaluasi 10 Hal</a>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- 4 CARD STATISTIK BESAR & GAGAH -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#236a6e;">
            <div>
                <div class="siata-kpi-title">Total Sesi Ziyadah</div>
                <div class="siata-kpi-value"><?= $total_sesi ?></div>
                <div class="siata-kpi-sub">Setoran hafalan tercatat</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-book-quran"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Total Halaman Baru</div>
                <div class="siata-kpi-value text-success"><?= rtrim(rtrim(number_format($total_hal, 1), '0'), '.') ?> <span class="fs-5 fw-bold">Hal</span></div>
                <div class="siata-kpi-sub">Akumulasi seluruh santri</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-file-circle-plus"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#2563eb;">
            <div>
                <div class="siata-kpi-title">Predikat Mumtaz</div>
                <div class="siata-kpi-value text-primary"><?= (int) $pred_counts['Mumtaz'] ?></div>
                <div class="siata-kpi-sub">Bacaan sangat lancar &amp; tartil</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                <i class="fa-solid fa-star"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Siap Evaluasi 10 Hal</div>
                <div class="siata-kpi-value" style="color:#d97706;"><?= $santri_siap_10hal ?> <span class="fs-5 fw-bold text-dark">Santri</span></div>
                <div class="siata-kpi-sub">
                    <a href="ujian_tasmi.php" class="text-decoration-none fw-bold" style="color:#236a6e;">Ke Menu Evaluasi &rarr;</a>
                </div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-award"></i>
            </div>
        </div>
    </div>
</div>

<!-- CARD FILTER LEGA -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="setoran_ziyadah.php" class="status-pill-link <?= $filter_predikat === '' ? 'active' : '' ?>">
                Semua <span class="badge bg-secondary rounded-pill"><?= $total_sesi ?></span>
            </a>
            <?php
            $p_badges = [
                'Mumtaz'        => 'bg-success',
                'Jayyid Jiddan' => 'bg-primary',
                'Jayyid'        => 'bg-info text-dark',
                'Mengulang'     => 'bg-danger',
            ];
            foreach ($daftar_predikat as $pr):
            ?>
            <a href="setoran_ziyadah.php?predikat=<?= urlencode($pr) ?>"
               class="status-pill-link <?= $filter_predikat === $pr ? 'active' : '' ?>">
                <?= e($pr) ?>
                <span class="badge <?= $p_badges[$pr] ?> rounded-pill"><?= (int) ($pred_counts[$pr] ?? 0) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" action="setoran_ziyadah.php" class="row g-3 align-items-end">
        <div class="col-md-5">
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
        <div class="col-md-3">
            <label class="form-label mb-1">Predikat</label>
            <select name="predikat" class="form-select">
                <option value="">-- Semua Predikat --</option>
                <?php foreach ($daftar_predikat as $pr): ?>
                    <option value="<?= e($pr) ?>" <?= ($filter_predikat === $pr) ? 'selected' : '' ?>><?= e($pr) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Tanggal</label>
            <input type="date" name="tanggal" class="form-control" value="<?= e($filter_tanggal) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="setoran_ziyadah.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL BERSIH & LEGA (7 KOLOM FOKUS ZIYADAH) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Nama Santri</th>
                    <th>Materi Ziyadah (Juz, Surah &amp; Ayat)</th>
                    <th class="text-center">Capaian</th>
                    <th>Predikat</th>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <th class="text-center" style="width: 115px;">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_ziyadah)): ?>
                <?php
                    $sid       = (int) $row['santri_id'];
                    $tot_ziy   = $akumulasi_ziyadah[$sid] ?? 0;
                    $pred_norm = in_array($row['predikat'], ['Rosib', 'Maqbul'], true) ? 'Mengulang' : $row['predikat'];
                    $badge_pr  = match ($pred_norm) {
                        'Mumtaz'        => 'bg-success',
                        'Jayyid Jiddan' => 'bg-primary',
                        'Jayyid'        => 'bg-info text-dark',
                        default         => 'bg-danger',
                    };
                    $foto_url = foto_santri_url($row['foto'] ?? null, $row['jenis_kelamin'] ?? 'L');
                    $tgl_fmt  = !empty($row['tanggal']) ? date('d-m-Y', strtotime($row['tanggal'])) : '-';
                    $row['predikat_norm'] = $pred_norm;
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td class="fw-semibold text-nowrap"><?= e($tgl_fmt) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e($foto_url) ?>" alt="Foto" class="santri-photo-thumb">
                            <div>
                                <div class="fw-bold text-uppercase" style="color:#1e293b; font-size:1rem;"><?= e($row['nama_santri']) ?></div>
                                <small class="text-muted"><i class="fa-solid fa-user-tie me-1"></i><?= e($row['nama_pengajar'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold" style="color:#236a6e; font-size:1.02rem;">
                            Juz <?= (int) $row['juz'] ?> &bull; QS. <?= e($row['surah_awal']) ?> : Ayat <?= (int) $row['ayat_awal'] ?> – <?= (int) $row['ayat_akhir'] ?>
                        </div>
                        <?php if (!empty($row['catatan'])): ?>
                            <small class="text-muted d-block mt-1"><i class="fa-regular fa-comment-dots me-1"></i><?= e($row['catatan']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="fs-5 fw-bold text-dark">+<?= (float) $row['jumlah_halaman'] ?> Hal</span>
                        <?php if ($tot_ziy >= 10): ?>
                            <a href="ujian_tasmi.php?santri_id=<?= $sid ?>" class="badge bg-warning text-dark text-decoration-none d-block mt-1">
                                Total <?= $tot_ziy ?> Hal (Siap Ujian)
                            </a>
                        <?php else: ?>
                            <small class="text-muted d-block">Total: <?= $tot_ziy ?> / 10 Hal</small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $badge_pr ?> px-3 py-2"><?= e($pred_norm) ?></span></td>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-ziyadah"
                                    data-setoran='<?= e(json_encode($row)) ?>'
                                    title="Edit Setoran Ziyadah">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-ziyadah"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusZiyadah"
                                    title="Hapus Setoran">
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

<!-- MODAL BESAR & LEGA: OTOMATIS PILIH JUZ (1-30) & 114 SURAH AL-QUR'AN -->
<div class="modal fade" id="modalFormZiyadah" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="setoran_ziyadah.php" id="formZiyadah">
                <input type="hidden" name="aksi" id="zy_aksi" value="tambah">
                <input type="hidden" name="id" id="zy_id" value="0">
                <input type="hidden" name="surah_akhir" id="zy_s_akhir" value="">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="zyModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Ziyadah Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <!-- Card Kiri: Santri, Musyrif & Penilaian -->
                        <div class="col-lg-5">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-user-graduate me-2" style="color:#236a6e;"></i>1. Santri &amp; Penilaian
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Santri <span class="text-danger">*</span></label>
                                        <select name="santri_id" id="zy_santri" class="form-select" required>
                                            <?php foreach ($list_santri as $s): ?>
                                                <option value="<?= (int) $s['id'] ?>" data-pengajar="<?= (int) $s['pengajar_id'] ?>">
                                                    <?= e($s['nama_santri']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-success fw-medium d-block mt-1" id="zy_last_info"></small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Musyrif Penyimak</label>
                                        <select name="pengajar_id" id="zy_pengajar" class="form-select" required>
                                            <?php foreach ($list_pengajar as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Setoran</label>
                                        <input type="date" name="tanggal" id="zy_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Predikat Bacaan</label>
                                        <select name="predikat" id="zy_predikat" class="form-select fw-semibold">
                                            <option value="Mumtaz">Mumtaz (Sangat Lancar &amp; Tartil)</option>
                                            <option value="Jayyid Jiddan">Jayyid Jiddan (Lancar)</option>
                                            <option value="Jayyid">Jayyid (Cukup Baik)</option>
                                            <option value="Mengulang">Mengulang (Perlu Perbaikan)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Kanan: Otomatisasi Juz, Surah & Ayat -->
                        <div class="col-lg-7">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span><i class="fa-solid fa-book-open me-2" style="color:#236a6e;"></i>2. Materi Juz &amp; Surah Al-Qur'an (Otomatis)</span>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="zy_filter_juz" checked>
                                        <label class="form-check-label small fw-semibold" for="zy_filter_juz">Filter Surah sesuai Juz</label>
                                    </div>
                                </div>
                                <div class="siata-wizard-box-body">
                                    <!-- Live Banner Materi -->
                                    <div class="quran-live-banner mb-4" id="zy_quran_preview">
                                        <i class="fa-solid fa-book-open-reader me-2"></i>Pilih Juz atau Surah...
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Pilih Juz</label>
                                            <select name="juz" id="zy_juz" class="form-select fw-bold" required>
                                                <?php for ($j = 1; $j <= 30; $j++): ?>
                                                    <option value="<?= $j ?>" <?= $j === 30 ? 'selected' : '' ?>>Juz <?= $j ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label">Pilih Surah Al-Qur'an <span class="text-danger">*</span></label>
                                            <select name="surah_awal" id="zy_s_awal" class="form-select fw-semibold" required></select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Mulai Ayat</label>
                                            <input type="number" name="ayat_awal" id="zy_a_awal" class="form-control" value="1" min="1" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Sampai Ayat</label>
                                            <input type="number" name="ayat_akhir" id="zy_a_akhir" class="form-control" value="20" min="1" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Jumlah Halaman</label>
                                            <input type="number" step="0.5" name="jumlah_halaman" id="zy_hal" class="form-control" value="1" min="0.5" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Catatan Musyrif <span class="text-muted fw-normal">(Opsional)</span></label>
                                            <textarea name="catatan" id="zy_catatan" class="form-control" rows="2" placeholder="Contoh: Makhraj dan tajwid bagus, lanjut halaman berikutnya..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Setoran Ziyadah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS ZIYADAH -->
<div class="modal fade" id="modalHapusZiyadah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="setoran_ziyadah.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hz_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Ziyadah</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus setoran Ziyadah santri:</p>
                    <h6 class="fw-bold text-danger" id="hz_nama"></h6>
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
    const lastZiyadahMap = <?= json_encode($last_ziyadah_map) ?>;
    const modalEl = document.getElementById('modalFormZiyadah');
    const modalZy = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formZy  = document.getElementById('formZiyadah');

    const quranCtrl = window.initQuranSelector({
        juzId:         'zy_juz',
        surahId:       'zy_s_awal',
        surahEndId:    'zy_s_akhir',
        ayatAwalId:    'zy_a_awal',
        ayatAkhirId:   'zy_a_akhir',
        previewId:     'zy_quran_preview',
        filterByJuzId: 'zy_filter_juz'
    });

    const selSantri   = document.getElementById('zy_santri');
    const selPengajar = document.getElementById('zy_pengajar');
    const lastInfoEl  = document.getElementById('zy_last_info');

    // Otomatis isi Musyrif + Lanjutan Surah & Juz terakhir santri!
    function autoFillFromSantri() {
        if (!selSantri) return;
        const sid = selSantri.value;
        const opt = selSantri.options[selSantri.selectedIndex];
        if (opt && opt.dataset.pengajar && selPengajar) {
            selPengajar.value = opt.dataset.pengajar;
        }

        if (document.getElementById('zy_aksi').value === 'tambah' && quranCtrl) {
            const last = lastZiyadahMap[sid];
            if (last && last.surah) {
                const sObj = quranCtrl.findSurah(last.surah);
                if (sObj && last.ayat_akhir < sObj.ayat) {
                    const nextStart = last.ayat_akhir + 1;
                    const nextEnd   = Math.min(sObj.ayat, nextStart + 14);
                    quranCtrl.setValues(last.juz, sObj.nama, nextStart, nextEnd);
                    lastInfoEl.innerHTML = '<i class="fa-solid fa-clock-rotate-left me-1"></i>Melanjutkan setoran terakhir: ' + sObj.nama + ' ayat ' + last.ayat_akhir;
                } else if (sObj && sObj.no < 114) {
                    const nextSurah = window.SIMTS_QURAN_SURAHS[sObj.no]; // index 0-based = surah berikutnya
                    quranCtrl.setValues(nextSurah.juz[0], nextSurah.nama, 1, Math.min(nextSurah.ayat, 20));
                    lastInfoEl.innerHTML = '<i class="fa-solid fa-forward-step me-1"></i>Lanjut ke surah berikutnya setelah ' + sObj.nama;
                } else {
                    quranCtrl.setValues(last.juz, last.surah, 1, 20);
                    lastInfoEl.textContent = '';
                }
            } else {
                quranCtrl.setValues(30, "An-Naba'", 1, 20);
                lastInfoEl.textContent = '';
            }
        }
    }

    if (selSantri) {
        selSantri.addEventListener('change', autoFillFromSantri);
    }

    const btnNew = document.getElementById('btnOpenNewZiyadah');
    if (btnNew && modalZy) {
        btnNew.addEventListener('click', function () {
            formZy.reset();
            document.getElementById('zy_aksi').value = 'tambah';
            document.getElementById('zy_id').value   = '0';
            document.getElementById('zy_filter_juz').checked = true;
            document.getElementById('zyModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Ziyadah Baru';
            autoFillFromSantri();
            modalZy.show();
        });
    }

    document.querySelectorAll('.btn-edit-ziyadah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-setoran'));
            document.getElementById('zy_aksi').value     = 'edit';
            document.getElementById('zy_id').value       = d.id;
            document.getElementById('zyModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Setoran Ziyadah';
            document.getElementById('zy_santri').value   = d.santri_id;
            document.getElementById('zy_pengajar').value = d.pengajar_id;
            document.getElementById('zy_tanggal').value  = d.tanggal;
            document.getElementById('zy_hal').value      = d.jumlah_halaman;
            document.getElementById('zy_predikat').value = d.predikat_norm || 'Mumtaz';
            document.getElementById('zy_catatan').value  = d.catatan || '';
            lastInfoEl.textContent = '';
            if (quranCtrl) {
                quranCtrl.setValues(d.juz, d.surah_awal, d.ayat_awal, d.ayat_akhir);
            }
            modalZy.show();
        });
    });

    document.querySelectorAll('.btn-hapus-ziyadah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hz_id').value = this.getAttribute('data-id');
            document.getElementById('hz_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
