<?php
/**
 * FILE: modules/tahsin/setoran_tahsin.php
 * Modul Setoran Harian Tahsin Tilawah (Otomatisasi Jilid & Halaman Lanjutan + Card Besar Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Setoran Tahsin';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$alert_msg  = '';
$alert_type = 'success';

$daftar_jilid = [
    'Iqra 1',
    'Iqra 2',
    'Iqra 3',
    'Iqra 4',
    'Iqra 5',
    'Iqra 6',
    'Pelancaran Baca Al-Qur\'an',
    'Talaqqi Al-Qur\'an',
    'Al-Qur\'an / Tajwid',
    'Al-Qur\'an / Gharib',
];

$daftar_predikat_tahsin = ['Lancar', 'Kurang Lancar', 'Mengulang'];

// Proses CRUD Setoran Tahsin (Simpel: Pilih Predikat Langsung + Catatan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_role(['admin', 'pengajar']);
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id           = (int) ($_POST['id'] ?? 0);
        $santri_id    = (int) ($_POST['santri_id'] ?? 1);
        $pengajar_id  = (int) ($_POST['pengajar_id'] ?? 1);
        $tanggal      = !empty($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
        $metode_jilid = trim($_POST['metode_jilid'] ?? 'Iqra 1') ?: 'Iqra 1';
        $halaman      = trim($_POST['halaman'] ?? '1') ?: '1';
        $baris        = trim($_POST['baris'] ?? '1-15') ?: '1-15';
        $predikat     = in_array($_POST['predikat'] ?? '', $daftar_predikat_tahsin, true) ? $_POST['predikat'] : 'Lancar';
        $catatan      = trim($_POST['catatan'] ?? '');

        // Nilai angka otomatis terisi dari predikat agar database & rapor tetap sinkron
        $skor_auto = match ($predikat) {
            'Lancar'        => 90,
            'Kurang Lancar' => 76,
            default         => 62,
        };

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO setoran_tahsin (santri_id, pengajar_id, tanggal, metode_jilid, halaman, baris, nilai_makhraj, nilai_mad, nilai_ghunnah, predikat, catatan) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iissssiiiss', $santri_id, $pengajar_id, $tanggal, $metode_jilid, $halaman, $baris, $skor_auto, $skor_auto, $skor_auto, $predikat, $catatan);
            if (mysqli_stmt_execute($stmt)) {
                // Sinkronkan tahap jilid_tahsin terbaru pada tabel santri
                $up_s = mysqli_prepare($conn, "UPDATE santri SET jilid_tahsin=? WHERE id=?");
                if ($up_s) {
                    mysqli_stmt_bind_param($up_s, 'si', $metode_jilid, $santri_id);
                    mysqli_stmt_execute($up_s);
                    mysqli_stmt_close($up_s);
                }
                $alert_msg = 'Setoran Tahsin berhasil disimpan & tahap bacaan santri tersinkron!';
            } else {
                $alert_msg  = 'Gagal menyimpan setoran tahsin: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE setoran_tahsin SET santri_id=?, pengajar_id=?, tanggal=?, metode_jilid=?, halaman=?, baris=?, nilai_makhraj=?, nilai_mad=?, nilai_ghunnah=?, predikat=?, catatan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'iissssiiissi', $santri_id, $pengajar_id, $tanggal, $metode_jilid, $halaman, $baris, $skor_auto, $skor_auto, $skor_auto, $predikat, $catatan, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = 'Data setoran Tahsin berhasil diperbarui!';
            } else {
                $alert_msg  = 'Gagal memperbarui setoran tahsin: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM setoran_tahsin WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Data setoran Tahsin berhasil dihapus!';
    }
}

// Daftar Santri, Pengajar, Halaqah & Setoran Tahsin Terakhir Tiap Santri
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$list_santri = [];
$res_s = mysqli_query($conn, "SELECT id, nama_santri, jilid_tahsin, pengajar_id FROM santri s WHERE status_santri='Aktif' $where_ortu ORDER BY nama_santri ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $list_santri[] = $r;
}

$last_tahsin_map = [];
$res_last = mysqli_query($conn, "SELECT st1.santri_id, st1.metode_jilid, st1.halaman, st1.predikat
                                 FROM setoran_tahsin st1
                                 INNER JOIN (
                                     SELECT santri_id, MAX(id) AS max_id
                                     FROM setoran_tahsin
                                     GROUP BY santri_id
                                 ) st2 ON st1.id = st2.max_id");
if ($res_last) {
    while ($rl = mysqli_fetch_assoc($res_last)) {
        $last_tahsin_map[(int) $rl['santri_id']] = [
            'jilid'    => $rl['metode_jilid'],
            'halaman'  => $rl['halaman'],
            'predikat' => $rl['predikat'],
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

// Hitung Statistik Ringkas Tahsin
$pred_counts = array_fill_keys($daftar_predikat_tahsin, 0);
$total_sesi  = 0;
$res_stat = mysqli_query($conn, "SELECT st.predikat, COUNT(*) AS jml FROM setoran_tahsin st JOIN santri s ON st.santri_id = s.id WHERE 1=1 $where_ortu GROUP BY st.predikat");
if ($res_stat) {
    while ($rs = mysqli_fetch_assoc($res_stat)) {
        $pk = $rs['predikat'];
        $jm = (int) $rs['jml'];
        $total_sesi += $jm;
        if (isset($pred_counts[$pk])) {
            $pred_counts[$pk] += $jm;
        }
    }
}

// Filter Parameter
$filter_predikat = trim($_GET['predikat'] ?? '');
$filter_jilid    = trim($_GET['jilid'] ?? '');
$filter_halaqah  = (int) ($_GET['halaqah_id'] ?? 0);

$where_parts = ["1=1"];
if ($role === 'orang_tua') {
    $where_parts[] = "s.id_user_orang_tua = $user_id";
}
if (in_array($filter_predikat, $daftar_predikat_tahsin, true)) {
    $where_parts[] = "st.predikat = '" . mysqli_real_escape_string($conn, $filter_predikat) . "'";
}
if (in_array($filter_jilid, $daftar_jilid, true)) {
    $where_parts[] = "st.metode_jilid = '" . mysqli_real_escape_string($conn, $filter_jilid) . "'";
}
if ($filter_halaqah > 0) {
    $where_parts[] = "s.halaqah_id = $filter_halaqah";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

$sql_tahsin = "SELECT st.*, s.nama_santri, s.foto, s.jenis_kelamin, h.nama_halaqah, p.nama_pengajar
               FROM setoran_tahsin st
               JOIN santri s ON st.santri_id = s.id
               LEFT JOIN halaqah h ON s.halaqah_id = h.id
               LEFT JOIN pengajar p ON st.pengajar_id = p.id
               $where_sql
               ORDER BY st.tanggal DESC, st.id DESC";
$res_tahsin = mysqli_query($conn, $sql_tahsin);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-spell-check me-2" style="color:#236a6e;"></i>Setoran Tahsin Tilawah
        </h3>
        <div class="text-muted">Pencatatan harian bacaan Jilid Qurtuba &amp; Al-Qur'an — otomatis menyesuaikan tingkat jilid santri</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewTahsin">
            <i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Tahsin
        </button>
        <?php endif; ?>
        <a href="ujian_tahsin.php" class="btn btn-gold-siata shadow-sm">
            <i class="fa-solid fa-graduation-cap me-2"></i>Ujian Kenaikan Jilid
        </a>
        <a href="setoran_tahsin.php" class="btn btn-outline-siata-teal">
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
                <div class="siata-kpi-title">Total Sesi Tahsin</div>
                <div class="siata-kpi-value"><?= $total_sesi ?></div>
                <div class="siata-kpi-sub">Setoran tahsin tercatat</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-book-open"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Bacaan Lancar</div>
                <div class="siata-kpi-value text-success"><?= (int) $pred_counts['Lancar'] ?></div>
                <div class="siata-kpi-sub">Siap lanjut halaman baru</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Kurang Lancar</div>
                <div class="siata-kpi-value" style="color:#d97706;"><?= (int) $pred_counts['Kurang Lancar'] ?></div>
                <div class="siata-kpi-sub">Perlu pemantapan makhraj</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Wajib Mengulang</div>
                <div class="siata-kpi-value text-danger"><?= (int) $pred_counts['Mengulang'] ?></div>
                <div class="siata-kpi-sub">Ulang halaman yang sama</div>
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
            <a href="setoran_tahsin.php" class="status-pill-link <?= $filter_predikat === '' ? 'active' : '' ?>">
                Semua <span class="badge bg-secondary rounded-pill"><?= $total_sesi ?></span>
            </a>
            <?php
            $p_badges = [
                'Lancar'        => 'bg-success',
                'Kurang Lancar' => 'bg-warning text-dark',
                'Mengulang'     => 'bg-danger',
            ];
            foreach ($daftar_predikat_tahsin as $pr):
            ?>
            <a href="setoran_tahsin.php?predikat=<?= urlencode($pr) ?>"
               class="status-pill-link <?= $filter_predikat === $pr ? 'active' : '' ?>">
                <?= e($pr) ?>
                <span class="badge <?= $p_badges[$pr] ?> rounded-pill"><?= (int) ($pred_counts[$pr] ?? 0) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="GET" action="setoran_tahsin.php" class="row g-3 align-items-end">
        <div class="col-md-4">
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
            <label class="form-label mb-1">Tingkat / Jilid Tahsin</label>
            <select name="jilid" class="form-select">
                <option value="">-- Semua Jilid --</option>
                <?php foreach ($daftar_jilid as $jld): ?>
                    <option value="<?= e($jld) ?>" <?= ($filter_jilid === $jld) ? 'selected' : '' ?>><?= e($jld) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Predikat</label>
            <select name="predikat" class="form-select">
                <option value="">-- Semua --</option>
                <?php foreach ($daftar_predikat_tahsin as $pr): ?>
                    <option value="<?= e($pr) ?>" <?= ($filter_predikat === $pr) ? 'selected' : '' ?>><?= e($pr) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-siata-teal w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="setoran_tahsin.php" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- TABEL BERSIH & LEGA (7 KOLOM FOKUS TAHSIN) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 55px;" class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Nama Santri</th>
                    <th>Tingkat / Metode Jilid</th>
                    <th>Halaman &amp; Baris</th>
                    <th>Predikat</th>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <th class="text-center" style="width: 115px;">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_tahsin)): ?>
                <?php
                    $badge_pr = match ($row['predikat']) {
                        'Lancar'        => 'bg-success',
                        'Kurang Lancar' => 'bg-warning text-dark',
                        default         => 'bg-danger',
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
                                <small class="text-muted"><i class="fa-solid fa-user-tie me-1"></i><?= e($row['nama_pengajar'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge bg-info text-dark px-3 py-2"><?= e($row['metode_jilid']) ?></span>
                        <?php if (!empty($row['catatan'])): ?>
                            <small class="text-muted d-block mt-1"><i class="fa-regular fa-comment-dots me-1"></i><?= e($row['catatan']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="fw-bold" style="color:#236a6e; font-size:1.02rem;">Halaman <?= e($row['halaman']) ?></div>
                        <small class="text-muted">Baris: <?= e($row['baris'] ?: '1-15') ?></small>
                    </td>
                    <td><span class="badge <?= $badge_pr ?> px-3 py-2"><?= e($row['predikat']) ?></span></td>
                    <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-tahsin"
                                    data-tahsin='<?= e(json_encode($row)) ?>'
                                    title="Edit Setoran Tahsin">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-tahsin"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_santri']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusTahsin"
                                    title="Hapus Setoran Tahsin">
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

<!-- MODAL BESAR & LEGA: OTOMATIS JILID & HALAMAN LANJUTAN SANTRI -->
<div class="modal fade" id="modalFormTahsin" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-siata-wide modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="setoran_tahsin.php" id="formTahsin">
                <input type="hidden" name="aksi" id="ts_aksi" value="tambah">
                <input type="hidden" name="id" id="ts_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="tsModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Tahsin Harian
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <!-- Card Kiri: Santri, Pengajar & Predikat -->
                        <div class="col-lg-5">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-user-graduate me-2" style="color:#236a6e;"></i>1. Santri &amp; Evaluasi Bacaan
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Santri <span class="text-danger">*</span></label>
                                        <select name="santri_id" id="ts_santri" class="form-select" required>
                                            <?php foreach ($list_santri as $s): ?>
                                                <option value="<?= (int) $s['id'] ?>"
                                                        data-pengajar="<?= (int) $s['pengajar_id'] ?>"
                                                        data-jilid="<?= e($s['jilid_tahsin']) ?>">
                                                    <?= e($s['nama_santri']) ?> (<?= e($s['jilid_tahsin']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-success fw-medium d-block mt-1" id="ts_last_info"></small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Pengajar / Musyrif Tahsin</label>
                                        <select name="pengajar_id" id="ts_pengajar" class="form-select" required>
                                            <?php foreach ($list_pengajar as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>"><?= e($p['nama_pengajar']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Setoran</label>
                                        <input type="date" name="tanggal" id="ts_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Predikat Bacaan Tahsin</label>
                                        <select name="predikat" id="ts_predikat" class="form-select fw-semibold">
                                            <option value="Lancar">Lancar (Makhraj, Mad &amp; Ghunnah Tepat)</option>
                                            <option value="Kurang Lancar">Kurang Lancar (Perlu Pemantapan)</option>
                                            <option value="Mengulang">Mengulang (Wajib Ulang Halaman)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Kanan: Jilid Otomatis, Halaman & Baris -->
                        <div class="col-lg-7">
                            <div class="siata-wizard-box">
                                <div class="siata-wizard-box-header">
                                    <i class="fa-solid fa-book-open me-2" style="color:#236a6e;"></i>2. Materi Jilid, Halaman &amp; Catatan
                                </div>
                                <div class="siata-wizard-box-body">
                                    <div class="quran-live-banner mb-4" id="ts_preview_banner">
                                        <i class="fa-solid fa-spell-check me-2"></i>Materi Tahsin Santri
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Metode / Tingkat Jilid (Otomatis dari Data Santri)</label>
                                            <select name="metode_jilid" id="ts_jilid" class="form-select fw-bold" required>
                                                <?php foreach ($daftar_jilid as $j): ?>
                                                    <option value="<?= e($j) ?>"><?= e($j) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Halaman / Surah <span class="text-danger">*</span></label>
                                            <input type="text" name="halaman" id="ts_halaman" class="form-control fw-semibold" value="1" placeholder="Contoh: 18 atau Hal 582" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Rentang Baris / Ayat</label>
                                            <input type="text" name="baris" id="ts_baris" class="form-control" value="1-15" placeholder="Contoh: 1-15" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Catatan Perbaikan Makhraj / Tajwid <span class="text-muted fw-normal">(Opsional)</span></label>
                                            <textarea name="catatan" id="ts_catatan" class="form-control" rows="3" placeholder="Contoh: Perhatikan dengung ikhfa dan makhraj huruf 'ain..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Setoran Tahsin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS SETORAN TAHSIN -->
<div class="modal fade" id="modalHapusTahsin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="setoran_tahsin.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hts_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Setoran</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus data setoran Tahsin santri:</p>
                    <h6 class="fw-bold text-danger" id="hts_nama"></h6>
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
    const lastTahsinMap = <?= json_encode($last_tahsin_map) ?>;
    const modalEl = document.getElementById('modalFormTahsin');
    const modalTs = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formTs  = document.getElementById('formTahsin');

    const selSantri   = document.getElementById('ts_santri');
    const selPengajar = document.getElementById('ts_pengajar');
    const selJilid    = document.getElementById('ts_jilid');
    const inpHalaman  = document.getElementById('ts_halaman');
    const inpBaris    = document.getElementById('ts_baris');
    const previewEl   = document.getElementById('ts_preview_banner');
    const lastInfoEl  = document.getElementById('ts_last_info');

    function updateTahsinPreview() {
        if (!previewEl) return;
        previewEl.innerHTML =
            '<i class="fa-solid fa-spell-check me-2"></i>' +
            'Tingkat: <strong>' + (selJilid.value || '-') + '</strong> &bull; ' +
            'Halaman <strong>' + (inpHalaman.value || '1') + '</strong> (Baris <strong>' + (inpBaris.value || '1-15') + '</strong>)';
    }

    function autoFillFromSantri() {
        if (!selSantri) return;
        const sid = selSantri.value;
        const opt = selSantri.options[selSantri.selectedIndex];
        if (opt && opt.dataset.pengajar && selPengajar) {
            selPengajar.value = opt.dataset.pengajar;
        }

        if (document.getElementById('ts_aksi').value === 'tambah') {
            const jilidSantri = opt ? opt.dataset.jilid : '';
            if (jilidSantri) selJilid.value = jilidSantri;

            const last = lastTahsinMap[sid];
            if (last) {
                if (last.jilid) selJilid.value = last.jilid;
                const halNum = parseInt(last.halaman, 10);
                if (!isNaN(halNum)) {
                    inpHalaman.value = (last.predikat === 'Lancar') ? (halNum + 1) : halNum;
                } else {
                    inpHalaman.value = last.halaman || '1';
                }
                lastInfoEl.innerHTML = '<i class="fa-solid fa-clock-rotate-left me-1"></i>Terakhir: ' + last.jilid + ' Hal. ' + last.halaman + ' (' + last.predikat + ')';
            } else {
                inpHalaman.value = '1';
                lastInfoEl.textContent = '';
            }
        }
        updateTahsinPreview();
    }

    if (selSantri) selSantri.addEventListener('change', autoFillFromSantri);
    [selJilid, inpHalaman, inpBaris].forEach(function (el) {
        if (el) el.addEventListener('input', updateTahsinPreview);
        if (el) el.addEventListener('change', updateTahsinPreview);
    });

    const btnNew = document.getElementById('btnOpenNewTahsin');
    if (btnNew && modalTs) {
        btnNew.addEventListener('click', function () {
            formTs.reset();
            document.getElementById('ts_aksi').value = 'tambah';
            document.getElementById('ts_id').value   = '0';
            document.getElementById('tsModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>Input Setoran Tahsin Harian';
            autoFillFromSantri();
            modalTs.show();
        });
    }

    document.querySelectorAll('.btn-edit-tahsin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-tahsin'));
            document.getElementById('ts_aksi').value     = 'edit';
            document.getElementById('ts_id').value       = d.id;
            document.getElementById('tsModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Setoran Tahsin';
            document.getElementById('ts_santri').value   = d.santri_id;
            document.getElementById('ts_pengajar').value = d.pengajar_id;
            document.getElementById('ts_tanggal').value  = d.tanggal;
            document.getElementById('ts_jilid').value    = d.metode_jilid;
            document.getElementById('ts_halaman').value  = d.halaman;
            document.getElementById('ts_baris').value    = d.baris || '1-15';
            document.getElementById('ts_predikat').value = d.predikat || 'Lancar';
            document.getElementById('ts_catatan').value  = d.catatan || '';
            lastInfoEl.textContent = '';
            updateTahsinPreview();
            modalTs.show();
        });
    });

    document.querySelectorAll('.btn-hapus-tahsin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hts_id').value = this.getAttribute('data-id');
            document.getElementById('hts_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
