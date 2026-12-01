<?php
/**
 * FILE: modules/mutabaah/mutabaah_santri.php
 * Modul Checklist & Rekap Mutaba'ah Yaumiyah Santri (Auto-Load Santri + Live Skor + Card Besar Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_login();

$page_title = 'Isi & Rekap Mutaba\'ah Santri';
$role       = $_SESSION['role'] ?? 'admin';
$user_id    = (int) ($_SESSION['user_id'] ?? 0);
$nama_user  = $_SESSION['nama_lengkap'] ?? 'Musyrif / Pengajar';
$active_tab = $_GET['tab'] ?? ($role === 'orang_tua' ? 'rekap' : 'input');
$alert_msg  = '';
$alert_type = 'success';

// Filter Santri berdasarkan Role
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id" : "";
$list_santri = [];
$list_santri_ids = [];
$map_santri_info = [];
$res_s = mysqli_query($conn, "SELECT s.id, s.nis, s.nama_santri, s.foto, s.jenis_kelamin, s.tahun_angkatan, h.nama_halaqah, p.nama_pengajar
                              FROM santri s
                              LEFT JOIN halaqah h ON s.halaqah_id = h.id
                              LEFT JOIN pengajar p ON s.pengajar_id = p.id
                              WHERE s.status_santri='Aktif' $where_ortu
                              ORDER BY s.id ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $sid = (int) $r['id'];
    $list_santri[] = $r;
    $list_santri_ids[] = $sid;
    $map_santri_info[$sid] = $r;
}

$f_santri_id = (int) ($_GET['santri_id'] ?? ($list_santri[0]['id'] ?? 1));
if ($role === 'orang_tua' && !empty($list_santri_ids) && !in_array($f_santri_id, $list_santri_ids, true)) {
    $f_santri_id = $list_santri_ids[0];
}
$f_tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$f_bulan   = $_GET['bulan'] ?? date('Y-m');
$f_halaqah = (int) ($_GET['halaqah_id'] ?? 0);

// Proses Simpan Checklist Mutaba'ah Harian (Otomatis isi jumlah_capaian berdasarkan Ya/Tidak/Uzur)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'simpan_mutabaah') {
    cek_role(['admin', 'pengajar']);
    $p_santri_id = (int) ($_POST['santri_id'] ?? 1);
    $p_tanggal   = !empty($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
    $status_arr  = $_POST['status_pelaksanaan'] ?? [];
    $target_arr  = $_POST['target_default'] ?? [];
    $ket_arr     = $_POST['keterangan'] ?? [];

    $jml_simpan = 0;
    foreach ($status_arr as $master_id => $status_pel) {
        $master_id  = (int) $master_id;
        $status_pel = in_array($status_pel, ['Ya', 'Tidak', 'Uzur'], true) ? $status_pel : 'Ya';
        $tgt_def    = trim($target_arr[$master_id] ?? 'Setiap Hari');
        $capaian    = match ($status_pel) {
            'Ya'    => "Tuntas ($tgt_def)",
            'Uzur'  => 'Uzur Syar\'i',
            default => 'Belum Terlaksana',
        };
        $ket = trim($ket_arr[$master_id] ?? '');

        $cek = mysqli_prepare($conn, "SELECT id FROM mutabaah_santri WHERE santri_id=? AND tanggal=? AND master_mutabaah_id=? LIMIT 1");
        mysqli_stmt_bind_param($cek, 'isi', $p_santri_id, $p_tanggal, $master_id);
        mysqli_stmt_execute($cek);
        $res_c = mysqli_stmt_get_result($cek);

        if ($row_c = mysqli_fetch_assoc($res_c)) {
            $id_ms = (int) $row_c['id'];
            $upd = mysqli_prepare($conn, "UPDATE mutabaah_santri SET status_pelaksanaan=?, jumlah_capaian=?, keterangan=?, diinput_oleh=? WHERE id=?");
            mysqli_stmt_bind_param($upd, 'ssssi', $status_pel, $capaian, $ket, $nama_user, $id_ms);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        } else {
            $ins = mysqli_prepare($conn, "INSERT INTO mutabaah_santri (santri_id, tanggal, master_mutabaah_id, status_pelaksanaan, jumlah_capaian, keterangan, diinput_oleh) VALUES (?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($ins, 'isissss', $p_santri_id, $p_tanggal, $master_id, $status_pel, $capaian, $ket, $nama_user);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }
        mysqli_stmt_close($cek);
        $jml_simpan++;
    }

    $f_santri_id = $p_santri_id;
    $f_tanggal   = $p_tanggal;
    $nm_s = $map_santri_info[$f_santri_id]['nama_santri'] ?? 'Santri';
    $alert_msg = "Checklist Mutaba'ah Yaumiyah \"$nm_s\" tanggal " . date('d-m-Y', strtotime($p_tanggal)) . " berhasil disimpan ($jml_simpan butir amalan)!";
}

// Ambil seluruh item master_mutabaah yang Aktif beserta isian santri pada tanggal terpilih
$esc_tgl = mysqli_real_escape_string($conn, $f_tanggal);
$sql_checklist = "SELECT m.*, ms.status_pelaksanaan, ms.jumlah_capaian, ms.keterangan, ms.diinput_oleh
                  FROM master_mutabaah m
                  LEFT JOIN mutabaah_santri ms ON (ms.master_mutabaah_id = m.id AND ms.santri_id = $f_santri_id AND ms.tanggal = '$esc_tgl')
                  WHERE m.status_aktif = 'Aktif'
                  ORDER BY m.id ASC";
$res_checklist = mysqli_query($conn, $sql_checklist);
$checklist_items = [];
$poin_hari_ini   = 0;
$poin_maks_hari  = 0;
$ya_hari_ini     = 0;
$sudah_diisi_db  = false;
while ($it = mysqli_fetch_assoc($res_checklist)) {
    if ($it['status_pelaksanaan'] !== null) {
        $sudah_diisi_db = true;
    }
    $st_p = $it['status_pelaksanaan'] ?: 'Ya';
    $p_am = (int) $it['poin_amalan'];
    $poin_maks_hari += $p_am;
    if ($st_p === 'Ya') {
        $poin_hari_ini += $p_am;
        $ya_hari_ini++;
    }
    $checklist_items[] = $it;
}

// Daftar Halaqah untuk Filter Rekap
$list_halaqah = [];
$res_hlq = mysqli_query($conn, "SELECT id, nama_halaqah FROM halaqah ORDER BY id ASC");
while ($rh = mysqli_fetch_assoc($res_hlq)) {
    $list_halaqah[] = $rh;
}

// Query Rekap Mutaba'ah Yaumiyah per Santri
$esc_bulan = mysqli_real_escape_string($conn, $f_bulan);
$where_rekap_hlq = ($f_halaqah > 0) ? "AND s.halaqah_id = $f_halaqah" : "";
$sql_rekap = "SELECT s.id, s.nis, s.nama_santri, s.foto, s.jenis_kelamin, h.nama_halaqah,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' THEN 1 ELSE 0 END) AS jml_ya,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Tidak' THEN 1 ELSE 0 END) AS jml_tidak,
                     SUM(CASE WHEN ms.status_pelaksanaan = 'Uzur' THEN 1 ELSE 0 END) AS jml_uzur,
                     COALESCE(SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' THEN m.poin_amalan ELSE 0 END), 0) AS total_poin_amalan,
                     COUNT(ms.id) AS total_isian
              FROM santri s
              LEFT JOIN halaqah h ON s.halaqah_id = h.id
              LEFT JOIN mutabaah_santri ms ON (ms.santri_id = s.id AND DATE_FORMAT(ms.tanggal, '%Y-%m') = '$esc_bulan')
              LEFT JOIN master_mutabaah m ON ms.master_mutabaah_id = m.id
              WHERE s.status_santri = 'Aktif' $where_ortu $where_rekap_hlq
              GROUP BY s.id
              ORDER BY total_poin_amalan DESC, s.id ASC";
$res_rekap = mysqli_query($conn, $sql_rekap);

$santri_aktif_info = $map_santri_info[$f_santri_id] ?? ($list_santri[0] ?? null);
$foto_santri_aktif = foto_santri_url($santri_aktif_info['foto'] ?? null, $santri_aktif_info['jenis_kelamin'] ?? 'L');

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-square-check me-2" style="color:#236a6e;"></i>Mutaba'ah Yaumiyah Santri
        </h3>
        <div class="text-muted">Pencatatan checklist ibadah harian santri secara cepat &amp; rekapitulasi ketaatan ibadah bulanan</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array($role, ['admin', 'pengajar'], true)): ?>
        <a href="master_mutabaah.php" class="btn btn-gold-siata shadow-sm">
            <i class="fa-solid fa-sliders me-2"></i>Kelola Butir Amalan
        </a>
        <?php endif; ?>
        <a href="mutabaah_santri.php?tab=<?= e($active_tab) ?>" class="btn btn-outline-siata-teal">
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
                <div class="siata-kpi-title">Butir Amalan Aktif</div>
                <div class="siata-kpi-value"><?= count($checklist_items) ?></div>
                <div class="siata-kpi-sub">Target ibadah setiap hari</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-list-check"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Terlaksana Hari Ini</div>
                <div class="siata-kpi-value text-success"><span id="kpi_ya_count"><?= $ya_hari_ini ?></span> <span class="fs-5 text-muted">/ <?= count($checklist_items) ?></span></div>
                <div class="siata-kpi-sub">Amalan santri terpilih</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-hands-praying"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#2563eb;">
            <div>
                <div class="siata-kpi-title">Poin Ibadah Hari Ini</div>
                <div class="siata-kpi-value text-primary">+<span id="kpi_poin_count"><?= $poin_hari_ini ?></span></div>
                <div class="siata-kpi-sub">Dari maksimal +<?= $poin_maks_hari ?> Poin</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                <i class="fa-solid fa-star"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Status Lembar Hari Ini</div>
                <div class="siata-kpi-value fs-4 mt-1 <?= $sudah_diisi_db ? 'text-success' : 'text-warning' ?>">
                    <?= $sudah_diisi_db ? 'Sudah Tersimpan' : 'Siap Disimpan' ?>
                </div>
                <div class="siata-kpi-sub">Tanggal: <?= e(date('d-m-Y', strtotime($f_tanggal))) ?></div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>
    </div>
</div>

<!-- NAVIGASI 2 TAB LEGA -->
<ul class="nav nav-tabs nav-tabs-siata mb-4 bg-white rounded-3 px-3 pt-2 border shadow-sm" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $active_tab === 'input' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#paneInputMutabaah" type="button" role="tab">
            <i class="fa-solid fa-square-check me-2"></i><?= ($role === 'orang_tua') ? "Pantau Checklist Harian" : "Isi Checklist Mutaba'ah Harian" ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $active_tab === 'rekap' ? 'active' : '' ?>"
                data-bs-toggle="tab" data-bs-target="#paneRekapMutabaah" type="button" role="tab">
            <i class="fa-solid fa-chart-simple me-2"></i>Rekapitulasi Bulanan Santri
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- ==================== TAB 1: CHECKLIST MUTABA'AH HARIAN ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'input' ? 'show active' : '' ?>" id="paneInputMutabaah" role="tabpanel">
        <!-- Bar Pilih Santri & Tanggal (Otomatis Muat Saat Diganti + Kartu Profil Santri) -->
        <div class="card-siata p-4 mb-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5 border-end-lg">
                    <?php if ($santri_aktif_info): ?>
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= e($foto_santri_aktif) ?>" alt="Foto Santri" class="santri-photo-thumb" style="width:62px;height:78px;">
                        <div>
                            <span class="badge bg-success mb-1">Santri Terpilih (#<?= (int) $santri_aktif_info['id'] ?>)</span>
                            <h5 class="fw-bold text-uppercase mb-1" style="color:#1e293b;"><?= e($santri_aktif_info['nama_santri']) ?></h5>
                            <div class="text-muted small">
                                <i class="fa-solid fa-people-group me-1 text-success"></i><?= e($santri_aktif_info['nama_halaqah'] ?? '-') ?>
                                &bull; Musyrif: <strong><?= e($santri_aktif_info['nama_pengajar'] ?? '-') ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-7">
                    <form method="GET" action="mutabaah_santri.php" id="formFilterChecklist" class="row g-3 align-items-end">
                        <input type="hidden" name="tab" value="input">
                        <div class="col-md-7">
                            <label class="form-label mb-1">Ganti Santri (Otomatis Membuka Checklist)</label>
                            <select name="santri_id" id="sel_santri_auto" class="form-select fw-semibold" required>
                                <?php foreach ($list_santri as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= ($f_santri_id === (int) $s['id']) ? 'selected' : '' ?>>
                                        #<?= (int) $s['id'] ?> — <?= e($s['nama_santri']) ?> (<?= e($s['nama_halaqah'] ?? '-') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label mb-1">Tanggal Pelaksanaan</label>
                            <input type="date" name="tanggal" id="sel_tanggal_auto" class="form-control fw-semibold" value="<?= e($f_tanggal) ?>" required>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Lembar Checklist Harian (Simpel & Cepat) -->
        <div class="card-siata">
            <form method="POST" action="mutabaah_santri.php?tab=input&santri_id=<?= $f_santri_id ?>&tanggal=<?= e($f_tanggal) ?>">
                <input type="hidden" name="aksi" value="simpan_mutabaah">
                <input type="hidden" name="santri_id" value="<?= $f_santri_id ?>">
                <input type="hidden" name="tanggal" value="<?= e($f_tanggal) ?>">

                <div class="card-header-siata">
                    <h5>
                        <i class="fa-solid fa-hands-praying"></i>
                        Lembar Checklist Ibadah Harian — <?= e(date('d F Y', strtotime($f_tanggal))) ?>
                    </h5>
                    <?php if ($role === 'orang_tua'): ?>
                    <span class="badge bg-warning text-dark px-3 py-2">
                        <i class="fa-solid fa-eye me-1"></i> Mode Pantau Orang Tua Santri
                    </span>
                    <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-warning fw-bold" id="btnSetSemuaYa">
                            <i class="fa-solid fa-check-double me-2"></i>Tandai Semua "Ya"
                        </button>
                        <button type="submit" class="btn btn-success fw-bold">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Checklist
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="p-4 table-responsive">
                    <table class="table table-hover table-striped table-siata-teal align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 55px;" class="text-center">No</th>
                                <th>Amalan / Ibadah Harian</th>
                                <th>Kategori &amp; Target</th>
                                <th class="text-center" style="width: 110px;">Poin</th>
                                <th class="text-center" style="width: 280px;">Pelaksanaan Hari Ini</th>
                                <th style="width: 250px;">Catatan (Opsional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $is_ro = ($role === 'orang_tua') ? 'disabled' : ''; ?>
                            <?php $no = 1; foreach ($checklist_items as $item): ?>
                            <?php
                                $mid    = (int) $item['id'];
                                $st_pel = $item['status_pelaksanaan'] ?: 'Ya';
                                $poin_i = (int) $item['poin_amalan'];
                                $badge_kat = match ($item['kategori']) {
                                    'Ibadah Wajib'     => 'bg-success',
                                    'Ibadah Sunnah'    => 'bg-primary',
                                    'Tilawah & Dzikir' => 'bg-info text-dark',
                                    default            => 'bg-warning text-dark',
                                };
                            ?>
                            <tr>
                                <td class="text-center fw-bold"><?= $no++ ?></td>
                                <td>
                                    <input type="hidden" name="target_default[<?= $mid ?>]" value="<?= e($item['target_harian']) ?>">
                                    <div class="fw-bold text-dark" style="font-size:1rem;">
                                        <?= e($item['nama_amalan']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $badge_kat ?> mb-1"><?= e($item['kategori']) ?></span>
                                    <small class="text-muted d-block">Target: <strong><?= e($item['target_harian']) ?></strong></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success-subtle text-success border border-success fw-bold px-3 py-2">
                                        +<?= $poin_i ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check radio-mutabaah radio-ya"
                                               data-poin="<?= $poin_i ?>"
                                               name="status_pelaksanaan[<?= $mid ?>]" id="ya_<?= $mid ?>"
                                               value="Ya" <?= $st_pel === 'Ya' ? 'checked' : '' ?> <?= $is_ro ?>>
                                        <label class="btn btn-outline-success fw-bold" for="ya_<?= $mid ?>">
                                            <i class="fa-solid fa-check me-1"></i>Ya
                                        </label>

                                        <input type="radio" class="btn-check radio-mutabaah"
                                               data-poin="0"
                                               name="status_pelaksanaan[<?= $mid ?>]" id="tdk_<?= $mid ?>"
                                               value="Tidak" <?= $st_pel === 'Tidak' ? 'checked' : '' ?> <?= $is_ro ?>>
                                        <label class="btn btn-outline-danger fw-bold" for="tdk_<?= $mid ?>">
                                            <i class="fa-solid fa-xmark me-1"></i>Tidak
                                        </label>

                                        <input type="radio" class="btn-check radio-mutabaah"
                                               data-poin="0"
                                               name="status_pelaksanaan[<?= $mid ?>]" id="uzr_<?= $mid ?>"
                                               value="Uzur" <?= $st_pel === 'Uzur' ? 'checked' : '' ?> <?= $is_ro ?>>
                                        <label class="btn btn-outline-warning fw-bold" for="uzr_<?= $mid ?>">
                                            Uzur
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?= $mid ?>]" class="form-control"
                                           placeholder="Catatan tambahan..." value="<?= e($item['keterangan'] ?? '') ?>" <?= $is_ro ?>>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($role !== 'orang_tua'): ?>
                <div class="p-4 bg-light border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted">
                        <i class="fa-solid fa-circle-info me-1 text-success"></i>
                        Klik <strong>Simpan Checklist Mutaba'ah Harian</strong> untuk mencatat seluruh poin amalan santri.
                    </div>
                    <button type="submit" class="btn btn-siata-teal shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Checklist Mutaba'ah Harian
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- ==================== TAB 2: REKAP MUTABA'AH YAUMIYAH ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'rekap' ? 'show active' : '' ?>" id="paneRekapMutabaah" role="tabpanel">
        <div class="card-siata p-4 mb-4">
            <form method="GET" action="mutabaah_santri.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="rekap">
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
                <div class="col-md-4">
                    <label class="form-label mb-1">Periode Bulan</label>
                    <input type="month" name="bulan" class="form-control" value="<?= e($f_bulan) ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-siata-teal w-100">
                        <i class="fa-solid fa-filter me-1"></i> Tampilkan Rekap
                    </button>
                    <a href="mutabaah_santri.php?tab=rekap" class="btn btn-outline-secondary" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <div class="card-siata">
            <div class="p-4 table-responsive">
                <table class="table table-hover table-striped table-siata-teal datatable-export align-middle w-100">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">No</th>
                            <th>Santri &amp; Halaqah</th>
                            <th class="text-center">Terlaksana (Ya)</th>
                            <th class="text-center">Tidak</th>
                            <th class="text-center">Uzur</th>
                            <th class="text-center">Total Poin Ibadah</th>
                            <th style="width: 220px;">% Ketaatan Ibadah</th>
                            <th class="text-center" style="width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($rk = mysqli_fetch_assoc($res_rekap)): ?>
                        <?php
                            $tot = (int) $rk['total_isian'];
                            $ya  = (int) $rk['jml_ya'];
                            $uzr = (int) $rk['jml_uzur'];
                            $pct = $tot > 0 ? round((($ya + $uzr) / $tot) * 100, 1) : 100.0;
                            $bar = $pct >= 85 ? 'bg-success' : ($pct >= 65 ? 'bg-info' : 'bg-warning');
                            $foto_rk = foto_santri_url($rk['foto'] ?? null, $rk['jenis_kelamin'] ?? 'L');
                        ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e($foto_rk) ?>" alt="Foto" class="santri-photo-thumb">
                                    <div>
                                        <div class="fw-bold text-uppercase" style="color:#1e293b; font-size:1rem;"><?= e($rk['nama_santri']) ?></div>
                                        <small class="text-success fw-medium"><?= e($rk['nama_halaqah'] ?? '-') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center"><span class="badge bg-success px-3 py-2"><?= $ya ?></span></td>
                            <td class="text-center"><span class="badge bg-danger px-3 py-2"><?= (int) $rk['jml_tidak'] ?></span></td>
                            <td class="text-center"><span class="badge bg-warning text-dark px-3 py-2"><?= $uzr ?></span></td>
                            <td class="text-center"><span class="badge bg-primary px-3 py-2">+<?= (int) $rk['total_poin_amalan'] ?> Poin</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 12px;">
                                        <div class="progress-bar <?= $bar ?>" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="fw-bold text-dark"><?= $pct ?>%</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="mutabaah_santri.php?tab=input&santri_id=<?= (int) $rk['id'] ?>&tanggal=<?= e($f_tanggal) ?>"
                                   class="btn-circle-action btn-act-detail"
                                   title="Buka Lembar Checklist Harian Santri Ini">
                                    <i class="fa-solid fa-square-check"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Otomatis muat checklist saat ganti Santri atau Tanggal
    const formFilter = document.getElementById('formFilterChecklist');
    ['sel_santri_auto', 'sel_tanggal_auto'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el && formFilter) {
            el.addEventListener('change', function () {
                formFilter.submit();
            });
        }
    });

    // Hitung ulang Live Skor Poin & Jumlah Ya saat klik tombol Ya/Tidak/Uzur
    function recalcLiveMutabaah() {
        let yaCount = 0;
        let poinSum = 0;
        document.querySelectorAll('.radio-ya').forEach(function (r) {
            if (r.checked) {
                yaCount++;
                poinSum += parseInt(r.dataset.poin || '0', 10);
            }
        });
        const elYa   = document.getElementById('kpi_ya_count');
        const elPoin = document.getElementById('kpi_poin_count');
        if (elYa) elYa.textContent = yaCount;
        if (elPoin) elPoin.textContent = poinSum;
    }

    document.querySelectorAll('.radio-mutabaah').forEach(function (r) {
        r.addEventListener('change', recalcLiveMutabaah);
    });

    const btnAllYa = document.getElementById('btnSetSemuaYa');
    if (btnAllYa) {
        btnAllYa.addEventListener('click', function () {
            document.querySelectorAll('.radio-ya').forEach(function (r) {
                r.checked = true;
            });
            recalcLiveMutabaah();
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
