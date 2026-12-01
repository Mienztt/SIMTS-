<?php
/**
 * FILE: modules/mutabaah/master_mutabaah.php
 * Modul Kelola Master Butir Amalan Mutaba'ah Yaumiyah (Kode Otomatis + Card Besar Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin', 'pengajar']);

$page_title = 'Master Data Mutaba\'ah Yaumiyah';
$alert_msg  = '';
$alert_type = 'success';

$daftar_kategori = [
    'Ibadah Wajib',
    'Ibadah Sunnah',
    'Tilawah & Dzikir',
    'Adab & Akhlak',
];

// Proses CRUD Master Mutaba'ah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id            = (int) ($_POST['id'] ?? 0);
        $kode_amalan   = trim($_POST['kode_amalan'] ?? '');
        $nama_amalan   = trim($_POST['nama_amalan'] ?? '');
        $kategori      = in_array($_POST['kategori'] ?? '', $daftar_kategori, true) ? $_POST['kategori'] : 'Ibadah Sunnah';
        $target_harian = trim($_POST['target_harian'] ?? 'Dilaksanakan setiap hari') ?: 'Setiap Hari';
        $poin_amalan   = max(1, (int) ($_POST['poin_amalan'] ?? 10));
        $status_aktif  = ($_POST['status_aktif'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

        if ($kode_amalan === '') {
            $next_no     = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM master_mutabaah", 1);
            $kode_amalan = 'MTB-' . str_pad((string) $next_no, 2, '0', STR_PAD_LEFT);
        }

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO master_mutabaah (kode_amalan, nama_amalan, kategori, target_harian, poin_amalan, status_aktif) VALUES (?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'ssssis', $kode_amalan, $nama_amalan, $kategori, $target_harian, $poin_amalan, $status_aktif);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Butir amalan \"$nama_amalan\" berhasil ditambahkan!";
            } else {
                $alert_msg  = 'Gagal menambah amalan: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE master_mutabaah SET kode_amalan=?, nama_amalan=?, kategori=?, target_harian=?, poin_amalan=?, status_aktif=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'ssssisi', $kode_amalan, $nama_amalan, $kategori, $target_harian, $poin_amalan, $status_aktif, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Butir amalan \"$nama_amalan\" berhasil diperbarui!";
            } else {
                $alert_msg  = 'Gagal memperbarui amalan: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM master_mutabaah WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $alert_msg = 'Butir amalan mutaba\'ah berhasil dihapus!';
        } else {
            $alert_msg  = 'Gagal menghapus amalan: ' . mysqli_error($conn);
            $alert_type = 'danger';
        }
        mysqli_stmt_close($stmt);
    }
}

// Statistik Ringkas Master Mutaba'ah
$kat_counts     = array_fill_keys($daftar_kategori, 0);
$total_amalan   = 0;
$total_max_poin = 0;
$res_stat = mysqli_query($conn, "SELECT kategori, status_aktif, COUNT(*) AS jml, COALESCE(SUM(poin_amalan),0) AS sum_poin FROM master_mutabaah GROUP BY kategori, status_aktif");
if ($res_stat) {
    while ($rs = mysqli_fetch_assoc($res_stat)) {
        $kk = $rs['kategori'];
        $jm = (int) $rs['jml'];
        $total_amalan += $jm;
        if (isset($kat_counts[$kk])) {
            $kat_counts[$kk] += $jm;
        }
        if ($rs['status_aktif'] === 'Aktif') {
            $total_max_poin += (int) $rs['sum_poin'];
        }
    }
}

// Filter Kategori
$filter_kategori = trim($_GET['kategori'] ?? '');
$where_sql = "WHERE 1=1";
if (in_array($filter_kategori, $daftar_kategori, true)) {
    $where_sql .= " AND kategori = '" . mysqli_real_escape_string($conn, $filter_kategori) . "'";
}

$res_mutabaah = mysqli_query($conn, "SELECT * FROM master_mutabaah $where_sql ORDER BY id ASC");

$next_mtb_no   = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM master_mutabaah", 1);
$next_mtb_kode = 'MTB-' . str_pad((string) $next_mtb_no, 2, '0', STR_PAD_LEFT);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-list-check me-2" style="color:#236a6e;"></i>Master Data Mutaba'ah Yaumiyah
        </h3>
        <div class="text-muted">Kelola daftar butir ibadah harian santri beserta target pelaksanaan dan bobot poin amalan</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewAmalan">
            <i class="fa-solid fa-circle-plus me-2"></i>New Butir Amalan
        </button>
        <a href="mutabaah_santri.php" class="btn btn-gold-siata shadow-sm">
            <i class="fa-solid fa-square-check me-2"></i>Isi Checklist Santri
        </a>
        <a href="master_mutabaah.php" class="btn btn-outline-siata-teal">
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
                <div class="siata-kpi-title">Total Butir Amalan</div>
                <div class="siata-kpi-value"><?= $total_amalan ?></div>
                <div class="siata-kpi-sub">Standar mutaba'ah harian</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-list-check"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#16a34a;">
            <div>
                <div class="siata-kpi-title">Ibadah Wajib &amp; Sunnah</div>
                <div class="siata-kpi-value text-success"><?= (int) $kat_counts['Ibadah Wajib'] + (int) $kat_counts['Ibadah Sunnah'] ?></div>
                <div class="siata-kpi-sub">Shalat berjamaah, tahajud, dhuha</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                <i class="fa-solid fa-mosque"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#2563eb;">
            <div>
                <div class="siata-kpi-title">Tilawah, Dzikir &amp; Adab</div>
                <div class="siata-kpi-value text-primary"><?= (int) $kat_counts['Tilawah & Dzikir'] + (int) $kat_counts['Adab & Akhlak'] ?></div>
                <div class="siata-kpi-sub">Al-Ma'tsurat, wirid &amp; akhlak</div>
            </div>
            <div class="siata-kpi-icon" style="background:#dbeafe; color:#2563eb;">
                <i class="fa-solid fa-hands-praying"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Maksimal Poin / Hari</div>
                <div class="siata-kpi-value" style="color:#d97706;">+<?= $total_max_poin ?></div>
                <div class="siata-kpi-sub">Jika seluruh amalan tuntas</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-star"></i>
            </div>
        </div>
    </div>
</div>

<!-- FILTER PILLS KATEGORI IBADAH -->
<div class="card-siata p-4 mb-4">
    <div class="status-pill-bar">
        <a href="master_mutabaah.php" class="status-pill-link <?= $filter_kategori === '' ? 'active' : '' ?>">
            Semua Kategori <span class="badge bg-secondary rounded-pill"><?= $total_amalan ?></span>
        </a>
        <?php
        $k_badges = [
            'Ibadah Wajib'     => 'bg-success',
            'Ibadah Sunnah'    => 'bg-primary',
            'Tilawah & Dzikir' => 'bg-info text-dark',
            'Adab & Akhlak'    => 'bg-warning text-dark',
        ];
        foreach ($daftar_kategori as $kat):
        ?>
        <a href="master_mutabaah.php?kategori=<?= urlencode($kat) ?>"
           class="status-pill-link <?= $filter_kategori === $kat ? 'active' : '' ?>">
            <?= e($kat) ?>
            <span class="badge <?= $k_badges[$kat] ?> rounded-pill"><?= (int) ($kat_counts[$kat] ?? 0) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- TABEL UTAMA MASTER MUTABA'AH GAYA SIATA -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-siata align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 58px;" class="text-center">No</th>
                    <th>Nama Amalan / Ibadah Harian</th>
                    <th>Kategori</th>
                    <th>Target Harian</th>
                    <th class="text-center">Bobot Poin</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 120px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_mutabaah)): ?>
                <?php
                    $badge_kat = match ($row['kategori']) {
                        'Ibadah Wajib'     => 'bg-success',
                        'Ibadah Sunnah'    => 'bg-primary',
                        'Tilawah & Dzikir' => 'bg-info text-dark',
                        default            => 'bg-warning text-dark',
                    };
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td class="fw-bold text-dark" style="font-size:1rem;"><?= e($row['nama_amalan']) ?></td>
                    <td><span class="badge <?= $badge_kat ?> px-3 py-2"><?= e($row['kategori']) ?></span></td>
                    <td class="fw-medium text-secondary"><?= e($row['target_harian']) ?></td>
                    <td class="text-center">
                        <span class="badge bg-success-subtle text-success border border-success fw-bold px-3 py-2">
                            +<?= (int) $row['poin_amalan'] ?> Poin
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $row['status_aktif'] === 'Aktif' ? 'bg-success' : 'bg-secondary' ?> px-3 py-1">
                            <?= e($row['status_aktif']) ?>
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-amalan"
                                    data-amalan='<?= e(json_encode($row)) ?>'
                                    title="Edit Butir Amalan">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-amalan"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_amalan']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusAmalan"
                                    title="Hapus Butir Amalan">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL FORM MASTER AMALAN (TAMBAH & EDIT GAYA SIATA) -->
<div class="modal fade" id="modalFormAmalan" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="master_mutabaah.php" id="formMasterAmalan">
                <input type="hidden" name="aksi" id="am_aksi" value="tambah">
                <input type="hidden" name="id" id="am_id" value="0">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="amModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>New Butir Amalan Mutaba'ah
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="siata-wizard-box">
                        <div class="siata-wizard-box-header">Rincian Butir Ibadah &amp; Bobot Poin</div>
                        <div class="siata-wizard-box-body">
                            <input type="hidden" name="kode_amalan" id="am_kode" value="<?= e($next_mtb_kode) ?>">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">Nama Amalan / Ibadah Harian <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_amalan" id="am_nama" class="form-control" placeholder="Contoh: Shalat Tahajud & Witir Berjamaah" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">Kategori Ibadah</label>
                                    <select name="kategori" id="am_kat" class="form-select fw-semibold" required>
                                        <?php foreach ($daftar_kategori as $k): ?>
                                            <option value="<?= e($k) ?>"><?= e($k) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label">Target Harian</label>
                                    <input type="text" name="target_harian" id="am_target" class="form-control" value="Setiap Hari" placeholder="Contoh: 5 Waktu / 8 Rakaat" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Bobot Poin</label>
                                    <input type="number" name="poin_amalan" id="am_poin" class="form-control fw-bold" value="15" min="1" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select name="status_aktif" id="am_status" class="form-select">
                                        <option value="Aktif">Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Amalan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS AMALAN -->
<div class="modal fade" id="modalHapusAmalan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="master_mutabaah.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hm_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Butir Amalan</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus butir amalan:</p>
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
    const nextKode = <?= json_encode($next_mtb_kode) ?>;
    const modalEl  = document.getElementById('modalFormAmalan');
    const modalAm  = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formAm   = document.getElementById('formMasterAmalan');

    const btnNew = document.getElementById('btnOpenNewAmalan');
    if (btnNew && modalAm) {
        btnNew.addEventListener('click', function () {
            formAm.reset();
            document.getElementById('am_aksi').value = 'tambah';
            document.getElementById('am_id').value   = '0';
            document.getElementById('am_kode').value = nextKode;
            document.getElementById('amModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>New Butir Amalan Mutaba\'ah';
            modalAm.show();
        });
    }

    document.querySelectorAll('.btn-edit-amalan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-amalan'));
            document.getElementById('am_aksi').value   = 'edit';
            document.getElementById('am_id').value     = d.id;
            document.getElementById('amModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Butir Amalan Mutaba\'ah';
            document.getElementById('am_kode').value   = d.kode_amalan;
            document.getElementById('am_nama').value   = d.nama_amalan;
            document.getElementById('am_kat').value    = d.kategori;
            document.getElementById('am_target').value = d.target_harian;
            document.getElementById('am_poin').value   = d.poin_amalan;
            document.getElementById('am_status').value = d.status_aktif;
            modalAm.show();
        });
    });

    document.querySelectorAll('.btn-hapus-amalan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hm_id').value = this.getAttribute('data-id');
            document.getElementById('hm_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
