<?php
/**
 * FILE: modules/pelanggaran/jenis_pelanggaran.php
 * Modul Master Jenis Pelanggaran & Bobot Poin Kedisiplinan (Tanpa Kode PLG + Card Besar Gaya SIATA)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin', 'pengajar']);

$page_title = 'Master Jenis Pelanggaran & Poin';
$alert_msg  = '';
$alert_type = 'success';

$daftar_kategori = ['Ringan', 'Sedang', 'Berat'];

// Proses CRUD Jenis Pelanggaran (Kode otomatis di belakang layar, tanpa membebani UI)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id               = (int) ($_POST['id'] ?? 0);
        $kode_pelanggaran = trim($_POST['kode_pelanggaran'] ?? '');
        $nama_pelanggaran = trim($_POST['nama_pelanggaran'] ?? '');
        $kategori         = in_array($_POST['kategori'] ?? '', $daftar_kategori, true) ? $_POST['kategori'] : 'Ringan';
        $poin             = max(1, (int) ($_POST['poin'] ?? 5));
        $sanksi_pembinaan = trim($_POST['sanksi_pembinaan'] ?? '');

        if ($kode_pelanggaran === '') {
            $next_no          = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM jenis_pelanggaran", 1);
            $kode_pelanggaran = 'PLG-' . str_pad((string) $next_no, 2, '0', STR_PAD_LEFT);
        }

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, "INSERT INTO jenis_pelanggaran (kode_pelanggaran, nama_pelanggaran, kategori, poin, sanksi_pembinaan) VALUES (?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'sssis', $kode_pelanggaran, $nama_pelanggaran, $kategori, $poin, $sanksi_pembinaan);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Jenis pelanggaran \"$nama_pelanggaran\" berhasil ditambahkan!";
            } else {
                $alert_msg  = 'Gagal menambah jenis pelanggaran: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE jenis_pelanggaran SET kode_pelanggaran=?, nama_pelanggaran=?, kategori=?, poin=?, sanksi_pembinaan=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'sssisi', $kode_pelanggaran, $nama_pelanggaran, $kategori, $poin, $sanksi_pembinaan, $id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_msg = "Jenis pelanggaran \"$nama_pelanggaran\" berhasil diperbarui!";
            } else {
                $alert_msg  = 'Gagal memperbarui jenis pelanggaran: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM jenis_pelanggaran WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $alert_msg = 'Master jenis pelanggaran berhasil dihapus!';
    }
}

// Statistik Ringkas per Kategori
$kat_counts  = array_fill_keys($daftar_kategori, 0);
$total_jenis = 0;
$res_stat = mysqli_query($conn, "SELECT kategori, COUNT(*) AS jml FROM jenis_pelanggaran GROUP BY kategori");
if ($res_stat) {
    while ($rs = mysqli_fetch_assoc($res_stat)) {
        $kk = $rs['kategori'];
        $jm = (int) $rs['jml'];
        $total_jenis += $jm;
        if (isset($kat_counts[$kk])) {
            $kat_counts[$kk] += $jm;
        }
    }
}

// Filter Kategori
$filter_kategori = trim($_GET['kategori'] ?? '');
$where_sql = "WHERE 1=1";
if (in_array($filter_kategori, $daftar_kategori, true)) {
    $where_sql .= " AND kategori = '" . mysqli_real_escape_string($conn, $filter_kategori) . "'";
}

$res_jenis = mysqli_query($conn, "SELECT * FROM jenis_pelanggaran $where_sql ORDER BY poin ASC, id ASC");

$next_plg_no   = hitung_total($conn, "SELECT COALESCE(MAX(id), 0) + 1 FROM jenis_pelanggaran", 1);
$next_plg_kode = 'PLG-' . str_pad((string) $next_plg_no, 2, '0', STR_PAD_LEFT);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<!-- HEADER BAR GAYA SIATA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color:#0b2220;">
            <i class="fa-solid fa-scale-balanced me-2" style="color:#236a6e;"></i>Master Jenis Pelanggaran &amp; Poin
        </h3>
        <div class="text-muted">Daftar aturan tata tertib santri, klasifikasi pelanggaran, bobot poin, dan sanksi pembinaan (ta'zir)</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-siata-teal shadow-sm" id="btnOpenNewJenis">
            <i class="fa-solid fa-circle-plus me-2"></i>New Jenis Pelanggaran
        </button>
        <a href="pelanggaran_input.php" class="btn btn-gold-siata shadow-sm">
            <i class="fa-solid fa-file-circle-exclamation me-2"></i>Input Pelanggaran Santri
        </a>
        <a href="jenis_pelanggaran.php" class="btn btn-outline-siata-teal">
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
                <div class="siata-kpi-title">Total Aturan Tata Tertib</div>
                <div class="siata-kpi-value"><?= $total_jenis ?></div>
                <div class="siata-kpi-sub">Jenis pelanggaran terdaftar</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e6f4f5; color:#236a6e;">
                <i class="fa-solid fa-gavel"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#0284c7;">
            <div>
                <div class="siata-kpi-title">Kategori Ringan</div>
                <div class="siata-kpi-value" style="color:#0284c7;"><?= (int) $kat_counts['Ringan'] ?></div>
                <div class="siata-kpi-sub">Bobot 5 – 10 Poin</div>
            </div>
            <div class="siata-kpi-icon" style="background:#e0f2fe; color:#0284c7;">
                <i class="fa-solid fa-circle-info"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#d97706;">
            <div>
                <div class="siata-kpi-title">Kategori Sedang</div>
                <div class="siata-kpi-value" style="color:#d97706;"><?= (int) $kat_counts['Sedang'] ?></div>
                <div class="siata-kpi-sub">Bobot 15 – 25 Poin</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="siata-kpi-card" style="--kpi-accent:#dc2626;">
            <div>
                <div class="siata-kpi-title">Kategori Berat</div>
                <div class="siata-kpi-value text-danger"><?= (int) $kat_counts['Berat'] ?></div>
                <div class="siata-kpi-sub">Bobot &ge; 30 Poin</div>
            </div>
            <div class="siata-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-shield-exclamation"></i>
            </div>
        </div>
    </div>
</div>

<!-- FILTER PILLS KATEGORI -->
<div class="card-siata p-4 mb-4">
    <div class="status-pill-bar">
        <a href="jenis_pelanggaran.php" class="status-pill-link <?= $filter_kategori === '' ? 'active' : '' ?>">
            Semua Kategori <span class="badge bg-secondary rounded-pill"><?= $total_jenis ?></span>
        </a>
        <?php
        $k_badges = [
            'Ringan' => 'bg-info text-dark',
            'Sedang' => 'bg-warning text-dark',
            'Berat'  => 'bg-danger',
        ];
        foreach ($daftar_kategori as $kat):
        ?>
        <a href="jenis_pelanggaran.php?kategori=<?= urlencode($kat) ?>"
           class="status-pill-link <?= $filter_kategori === $kat ? 'active' : '' ?>">
            Pelanggaran <?= e($kat) ?>
            <span class="badge <?= $k_badges[$kat] ?> rounded-pill"><?= (int) ($kat_counts[$kat] ?? 0) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- TABEL BERSIH & LEGA (TANPA KODE PLG) -->
<div class="card-siata">
    <div class="p-4 table-responsive">
        <table class="table table-hover table-striped table-siata-teal datatable-siata align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 58px;" class="text-center">No</th>
                    <th>Nama Pelanggaran Tata Tertib</th>
                    <th>Kategori</th>
                    <th class="text-center">Bobot Poin</th>
                    <th>Sanksi Pembinaan / Ta'zir</th>
                    <th class="text-center" style="width: 120px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($res_jenis)): ?>
                <?php
                    $badge_kat = match ($row['kategori']) {
                        'Ringan' => 'bg-info text-dark',
                        'Sedang' => 'bg-warning text-dark',
                        default  => 'bg-danger',
                    };
                ?>
                <tr>
                    <td class="text-center fw-bold"><?= $no++ ?></td>
                    <td class="fw-bold text-dark" style="font-size:1rem;"><?= e($row['nama_pelanggaran']) ?></td>
                    <td><span class="badge <?= $badge_kat ?> px-3 py-2"><?= e($row['kategori']) ?></span></td>
                    <td class="text-center">
                        <span class="badge bg-danger-subtle text-danger border border-danger fw-bold px-3 py-2">
                            +<?= (int) $row['poin'] ?> Poin
                        </span>
                    </td>
                    <td class="fw-medium text-secondary"><?= e($row['sanksi_pembinaan']) ?></td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn-circle-action btn-act-edit btn-edit-jenis"
                                    data-jenis='<?= e(json_encode($row)) ?>'
                                    title="Edit Jenis Pelanggaran">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn-circle-action btn-act-delete btn-hapus-jenis"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_pelanggaran']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusJenis"
                                    title="Hapus Jenis Pelanggaran">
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

<!-- MODAL FORM JENIS PELANGGARAN (TANPA INPUT KODE PLG) -->
<div class="modal fade" id="modalFormJenis" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="jenis_pelanggaran.php" id="formJenisPelanggaran">
                <input type="hidden" name="aksi" id="jp_aksi" value="tambah">
                <input type="hidden" name="id" id="jp_id" value="0">
                <input type="hidden" name="kode_pelanggaran" id="jp_kode" value="<?= e($next_plg_kode) ?>">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" id="jpModalTitle">
                        <i class="fa-solid fa-circle-plus me-2"></i>New Jenis Pelanggaran
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="siata-wizard-box">
                        <div class="siata-wizard-box-header">Rincian Pelanggaran Tata Tertib &amp; Sanksi</div>
                        <div class="siata-wizard-box-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Nama Pelanggaran Tata Tertib <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_pelanggaran" id="jp_nama" class="form-control" placeholder="Contoh: Terlambat mengikuti halaqah Subuh tanpa uzur" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Kategori Pelanggaran</label>
                                    <select name="kategori" id="jp_kat" class="form-select fw-semibold" required>
                                        <option value="Ringan">Ringan (Teguran &amp; Pembinaan)</option>
                                        <option value="Sedang">Sedang (Peringatan &amp; Ta'zir)</option>
                                        <option value="Berat">Berat (Panggilan Orang Tua / SP)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Bobot Poin Pelanggaran</label>
                                    <input type="number" name="poin" id="jp_poin" class="form-control fw-bold text-danger" value="5" min="1" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Sanksi Pembinaan / Ta'zir <span class="text-danger">*</span></label>
                                    <textarea name="sanksi_pembinaan" id="jp_sanksi" class="form-control" rows="3" placeholder="Contoh: Teguran lisan & muraja'ah tambahan 2 halaman di masjid..." required></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-siata-teal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal"><i class="fa-solid fa-check me-2"></i>Simpan Jenis Pelanggaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS JENIS PELANGGARAN -->
<div class="modal fade" id="modalHapusJenis" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="jenis_pelanggaran.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hj_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Hapus Jenis Pelanggaran</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus jenis pelanggaran:</p>
                    <h6 class="fw-bold text-danger" id="hj_nama"></h6>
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
    const nextKode = <?= json_encode($next_plg_kode) ?>;
    const modalEl  = document.getElementById('modalFormJenis');
    const modalJp  = modalEl ? new bootstrap.Modal(modalEl) : null;
    const formJp   = document.getElementById('formJenisPelanggaran');

    // Otomatis sarankan bobot poin saat kategori diubah pada mode tambah
    const selKat  = document.getElementById('jp_kat');
    const inpPoin = document.getElementById('jp_poin');
    if (selKat && inpPoin) {
        selKat.addEventListener('change', function () {
            if (document.getElementById('jp_aksi').value === 'tambah') {
                inpPoin.value = (this.value === 'Berat') ? 35 : ((this.value === 'Sedang') ? 15 : 5);
            }
        });
    }

    const btnNew = document.getElementById('btnOpenNewJenis');
    if (btnNew && modalJp) {
        btnNew.addEventListener('click', function () {
            formJp.reset();
            document.getElementById('jp_aksi').value = 'tambah';
            document.getElementById('jp_id').value   = '0';
            document.getElementById('jp_kode').value = nextKode;
            document.getElementById('jp_poin').value = '5';
            document.getElementById('jpModalTitle').innerHTML = '<i class="fa-solid fa-circle-plus me-2"></i>New Jenis Pelanggaran';
            modalJp.show();
        });
    }

    document.querySelectorAll('.btn-edit-jenis').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-jenis'));
            document.getElementById('jp_aksi').value   = 'edit';
            document.getElementById('jp_id').value     = d.id;
            document.getElementById('jpModalTitle').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Jenis Pelanggaran';
            document.getElementById('jp_kode').value   = d.kode_pelanggaran;
            document.getElementById('jp_nama').value   = d.nama_pelanggaran;
            document.getElementById('jp_kat').value    = d.kategori;
            document.getElementById('jp_poin').value   = d.poin;
            document.getElementById('jp_sanksi').value = d.sanksi_pembinaan || '';
            modalJp.show();
        });
    });

    document.querySelectorAll('.btn-hapus-jenis').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hj_id').value = this.getAttribute('data-id');
            document.getElementById('hj_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
