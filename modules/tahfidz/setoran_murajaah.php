<?php
/**
 * FILE: modules/tahfidz/setoran_murajaah.php
 * Modul Khusus Setoran Muraja'ah (Otomatisasi 114 Surah & 30 Juz + Card Besar & Lega Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Setoran Muraja\'ah';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg  = '';
$alert_type = 'success';

$daftar_predikat = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Mengulang'];

// Proses CRUD Setoran Muraja'ah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id             = (int) ($_POST['id'] ?? 0);
        $santri_id      = (int) ($_POST['santri_id'] ?? 1);
        $pengajar_id    = (int) ($_POST['pengajar_id'] ?? 1);
        $tanggal        = !empty($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
        $jenis_setoran  = 'Murajaah';
        $juz            = max(1, min(30, (int) ($_POST['juz'] ?? 30)));
        $surah_awal     = trim($_POST['surah_awal'] ?? "An-Naba'");
        $ayat_awal      = max(1, (int) ($_POST['ayat_awal'] ?? 1));
        $surah_akhir    = trim($_POST['surah_akhir'] ?? '') ?: $surah_awal;
        $ayat_akhir     = max(1, (int) ($_POST['ayat_akhir'] ?? 30));
        $jumlah_halaman = max(0.5, (float) ($_POST['jumlah_halaman'] ?? 2.0));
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
                $alert_msg = 'Setoran Muraja\'ah berhasil disimpan!';
            } else {
                $alert_msg  = 'Gagal menyimpan muraja\'ah: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE setoran_tahfidz SET santri_id=?, pengajar_id=?, tanggal=?, jenis_setoran=?, juz=?, surah_awal=?, ayat_awal=?, surah_akhir=?, ayat_akhir=?, jumlah_halaman=?, jumlah_baris=?, nilai_kelancaran=?, nilai_tajwid=?, nilai_makhraj=?, predikat=?, catatan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'iissisisidiiiissi', $santri_id, $pengajar_id, $tanggal, $jenis_setoran, $juz, $surah_awal, $ayat_awal, $surah_akhir, $ayat_akhir, $jumlah_halaman, $jumlah_baris, $skor_auto, $skor_auto, $skor_auto, $predikat, $catatan, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Data setoran Muraja\'ah berhasil diperbarui!';
            } else {
                $alert_msg  = 'Gagal memperbarui muraja\'ah: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM setoran_tahfidz WHERE id=? AND jenis_setoran='Murajaah'");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data setoran Muraja\'ah berhasil dihapus!';
    }
}

// Daftar Santri, Pengajar, Halaqah & Riwayat Terakhir Santri
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nama_santri, pengajar_id, total_hafalan_juz FROM santri s WHERE status_santri='Aktif' AND kategori_halaqah='Tahfidz Lanjutan' $where_ortu ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$last_murajaah_map = [];
$res_last = mysqli_query($conn, "SELECT st1.santri_id, st1.juz, st1.surah_awal, st1.ayat_awal, st1.ayat_akhir
                                 FROM setoran_tahfidz st1
                                 INNER JOIN (
                                     SELECT santri_id, MAX(id) AS max_id
                                     FROM setoran_tahfidz
                                     WHERE jenis_setoran IN ('Murajaah', 'Ziyadah')
                                     GROUP BY santri_id
                                 ) st2 ON st1.id = st2.max_id");
if ($res_last) {
    while ($rl = mysqli_fetch_assoc($res_last)) {
        $last_murajaah_map[(int) $rl['santri_id']] = [
            'juz'   => (int) $rl['juz'],
            'surah' => $rl['surah_awal'],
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

// Statistik Ringkas Muraja'ah
$pred_counts = array_fill_keys($daftar_predikat, 0);
$total_sesi  = 0;
$total_hal   = 0.0;
$res_stat = mysqli_query($conn, "SELECT st.predikat, COUNT(*) AS jml, COALESCE(SUM(st.jumlah_halaman),0) AS sum_hal FROM setoran_tahfidz st JOIN santri s ON st.santri_id = s.id WHERE st.jenis_setoran='Murajaah' $where_ortu GROUP BY st.predikat");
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

$where_parts = ["st.jenis_setoran = 'Murajaah'"];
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

$sql_murajaah = "SELECT st.*, s.nama_santri, s.foto, s.jenis_kelamin, s.total_hafalan_juz, h.nama_halaqah, p.nama_pengajar
                 FROM setoran_tahfidz st
                 JOIN santri s ON st.santri_id = s.id
                 LEFT JOIN halaqah h ON s.halaqah_id = h.id
                 LEFT JOIN pengajar p ON st.pengajar_id = p.id
                 $where_sql
                 ORDER BY st.tanggal DESC, st.id DESC";
$res_murajaah = mysqli_query($conn, $sql_murajaah);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-repeat me-2" style="color:#236a6e;"></i>Setoran Muraja'ah (Ulang Hafalan)
        </h3>
        <div class="text-muted">Pemeliharaan hafalan lama santri agar tetap mutqin — otomatis terhubung 30 Juz &amp; 114 Surah Al-Qur'an</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewMurajaah">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Muraja'ah Baru
        </button>
        <?php endif; ?>
        <a href="setoran_murajaah.php" class="btn btn-outline-siata-teal">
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
                <div class="siata-kpi-title">Total Sesi Muraja'ah</div>
                <div class="siata-kpi-value"><?= $total_sesi ?></div>
                <div class="siata-kpi-sub">Pengulangan hafalan tercatat</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-repeat"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Total Halaman Diulang</div>
                <div class="siata-kpi-value text-success"><?= rtrim(rtrim(number_format($total_hal, 1), '0'), '.') ?> <span class="fs-5 fw-bold">Hal</span></div>
                <div class="siata-kpi-sub">Terjaga kelancarannya</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-book-open-reader"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#2563eb;">
            <div>
                <div class="siata-kpi-title">Muraja'ah Mumtaz</div>
                <div class="siata-kpi-value text-primary"><?= (int) $pred_counts['Mumtaz'] ?></div>
                <div class="siata-kpi-sub">Lancar mutqin tanpa teguran</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                <i class="fa-solid fa-medal"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Perlu Diulang Lagi</div>
                <div class="siata-kpi-value text-danger"><?= (int) $pred_counts['Mengulang'] ?></div>
                <div class="siata-kpi-sub">Butuh penguatan hafalan</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-rotate-right"></i>
            </div>
        </div>
    </div>
</div>

<!-- CARD FILTER LEGA -->
<div class="card-siata p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div class="status-pill-bar">
            <a href="setoran_murajaah.php" class="status-pill-link <?= $filter_predikat === '' ? 'active' : '' ?>">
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
            <a href="setoran_murajaah.php?predikat=<?= urlencode($pr) ?>"
               class="status-pill-link <?= $filter_predikat === $pr ? 'active' : '' ?>">
                <?= e($pr) ?>
                <span class="badge <?= $p_badges[$pr] ?> rounded-pill"><?= (int) ($pred_counts[$pr] ?? 0) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" action="setoran_murajaah.php" class="row g-3 align-items-end">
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
            <label class="form-label mb-1">Predikat Kelancaran</label>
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
            <a href="setoran_murajaah.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL BERSIH & LEGA (7 KOLOM FOKUS MURAJA'AH) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Nama Santri</th>
                    <th>Materi Muraja'ah (Juz, Surah &amp; Ayat)</th>
                    <th class="text-center">Jml Diulang</th>
                    <th>Predikat</th>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <th class="text-center" style="width: 115px;">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_murajaah)): ?>
                <?php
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
                        <span class="fs-5 fw-bold text-dark"><?= (float) $row['jumlah_halaman'] ?> Hal</span>
                        <small class="text-muted d-block">Hafalan: <?= (float) $row['total_hafalan_juz'] ?> Juz</small>
                    </td>
                    <td><span class="badge <?= $badge_pr ?> px-3 py-2"><?= e($pred_norm) ?></span></td>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-murajaah"
                                    data-setoran='<?= e(json_encode($row)) ?>'
                                    title="Edit Setoran Muraja'ah">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-murajaah"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusMurajaah"
                                    title="Hapus Muraja'ah">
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
<div class="modal fade" id="modalFormMurajaah" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="setoran_murajaah.php" id="formMurajaah">
                <input type="hidden" name="aksi" id="mr_aksi" value="tambah">
                <input type="hidden" name="id" id="mr_id" value="0">
                <input type="hidden" name="surah_akhir" id="mr_s_akhir" value="">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="mrModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Muraja'ah Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <!-- Card Kiri: Santri, Musyrif & Predikat -->
                        <div class="col-lg-5">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-user-graduate me-2" style="color:#236a6e;"></i>1. Santri &amp; Kelancaran
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Santri <span class="text-danger">*</span></label>
                                        <select name="santri_id" id="mr_santri" class="form-select" required>
                                            <?php foreach ($list_santri as $s): ?>
                                                <option value="<?= (int) $s['id'] ?>" data-pengajar="<?= (int) $s['pengajar_id'] ?>">
                                                    <?= e($s['nama_santri']) ?> (<?= (float) $s['total_hafalan_juz'] ?> Juz)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Musyrif Penyimak</label>
                                        <select name="pengajar_id" id="mr_pengajar" class="form-select" required>
                                            <?php foreach ($list_pengajar as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Muraja'ah</label>
                                        <input type="date" name="tanggal" id="mr_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Predikat Kelancaran</label>
                                        <select name="predikat" id="mr_predikat" class="form-select fw-semibold">
                                            <option value="Mumtaz">Mumtaz (Sangat Lancar Tanpa Teguran)</option>
                                            <option value="Jayyid Jiddan">Jayyid Jiddan (Lancar, 1–2 Teguran)</option>
                                            <option value="Jayyid">Jayyid (Cukup Lancar)</option>
                                            <option value="Mengulang">Mengulang (Belum Lancar)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Kanan: Otomatisasi Juz, Surah & Ayat -->
                        <div class="col-lg-7">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span><i class="fa-solid fa-book-open me-2" style="color:#236a6e;"></i>2. Materi Juz &amp; Surah yang Diulang (Otomatis)</span>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="mr_filter_juz" checked>
                                        <label class="form-check-label small fw-semibold" for="mr_filter_juz">Filter Surah sesuai Juz</label>
                                    </div>
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="quran-live-banner mb-4" id="mr_quran_preview">
                                        <i class="fa-solid fa-book-open-reader me-2"></i>Pilih Juz atau Surah...
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Pilih Juz</label>
                                            <select name="juz" id="mr_juz" class="form-select fw-bold" required>
                                                <?php for ($j = 1; $j <= 30; $j++): ?>
                                                    <option value="<?= $j ?>" <?= $j === 30 ? 'selected' : '' ?>>Juz <?= $j ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label">Pilih Surah Al-Qur'an <span class="text-danger">*</span></label>
                                            <select name="surah_awal" id="mr_s_awal" class="form-select fw-semibold" required></select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Mulai Ayat</label>
                                            <input type="number" name="ayat_awal" id="mr_a_awal" class="form-control" value="1" min="1" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Sampai Ayat</label>
                                            <input type="number" name="ayat_akhir" id="mr_a_akhir" class="form-control" value="40" min="1" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Jml Halaman Diulang</label>
                                            <input type="number" step="0.5" name="jumlah_halaman" id="mr_hal" class="form-control" value="2" min="0.5" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Catatan Musyrif <span class="text-muted fw-normal">(Opsional)</span></label>
                                            <textarea name="catatan" id="mr_catatan" class="form-control" rows="2" placeholder="Contoh: Muraja'ah sesi Subuh sangat mutqin..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Setoran Muraja'ah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS MURAJA'AH -->
<div class="modal fade" id="modalHapusMurajaah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="setoran_murajaah.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hm_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Muraja'ah</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus setoran Muraja'ah santri:</p>
                    <h6 class="fw-bold text-danger" id="hm_nama"></h6>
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
    const lastMurajaahMap = <?= json_encode($last_murajaah_map) ?>;
    const modalEl = document.getElementById('modalFormMurajaah');
    const modalMr = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formMr  = document.getElementById('formMurajaah');

    const quranCtrl = window.initQuranSelector({
        juzId:         'mr_juz',
        surahId:       'mr_s_awal',
        surahEndId:    'mr_s_akhir',
        ayatAwalId:    'mr_a_awal',
        ayatAkhirId:   'mr_a_akhir',
        previewId:     'mr_quran_preview',
        filterByJuzId: 'mr_filter_juz'
    });

    const selSantri   = document.getElementById('mr_santri');
    const selPengajar = document.getElementById('mr_pengajar');

    function autoFillFromSantri() {
        if (!selSantri) return;
        const sid = selSantri.value;
        const opt = selSantri.options[selSantri.selectedIndex];
        if (opt && opt.dataset.pengajar && selPengajar) {
            selPengajar.value = opt.dataset.pengajar;
        }
        if (document.getElementById('mr_aksi').value === 'tambah' && quranCtrl) {
            const last = lastMurajaahMap[sid];
            if (last && last.surah) {
                const sObj = quranCtrl.findSurah(last.surah);
                quranCtrl.setValues(last.juz, sObj ? sObj.nama : last.surah, 1, sObj ? sObj.ayat : 30);
            } else {
                quranCtrl.setValues(30, "An-Naba'", 1, 40);
            }
        }
    }

    if (selSantri) {
        selSantri.addEventListener('change', autoFillFromSantri);
    }

    const btnNew = document.getElementById('btnOpenNewMurajaah');
    if (btnNew && modalMr) {
        btnNew.addEventListener('click', function () {
            formMr.reset();
            document.getElementById('mr_aksi').value = 'tambah';
            document.getElementById('mr_id').value   = '0';
            document.getElementById('mr_filter_juz').checked = true;
            document.getElementById('mrModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Muraja\'ah Baru';
            autoFillFromSantri();
            modalMr.show();
        });
    }

    document.querySelectorAll('.btn-edit-murajaah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-setoran'));
            document.getElementById('mr_aksi').value     = 'edit';
            document.getElementById('mr_id').value       = d.id;
            document.getElementById('mrModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Setoran Muraja\'ah';
            document.getElementById('mr_santri').value   = d.santri_id;
            document.getElementById('mr_pengajar').value = d.pengajar_id;
            document.getElementById('mr_tanggal').value  = d.tanggal;
            document.getElementById('mr_hal').value      = d.jumlah_halaman;
            document.getElementById('mr_predikat').value = d.predikat_norm || 'Mumtaz';
            document.getElementById('mr_catatan').value  = d.catatan || '';
            if (quranCtrl) {
                quranCtrl.setValues(d.juz, d.surah_awal, d.ayat_awal, d.ayat_akhir);
            }
            modalMr.show();
        });
    });

    document.querySelectorAll('.btn-hapus-murajaah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hm_id').value = this.getAttribute('data-id');
            document.getElementById('hm_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
