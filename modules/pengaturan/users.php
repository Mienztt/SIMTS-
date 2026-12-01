<?php
/**
 * FILE: modules/pengaturan/users.php
 * Modul Manajemen Data User & Hak Akses Role - Rumah Qur'an Qurthuba
 * Mendukung Kebijakan 1 Akun Orang Tua = 1 Anak (1-to-1 Santri Binding)
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin']);

$page_title = 'Manajemen Data User';
$alert_msg  = '';
$alert_type = 'success';

// Proses CRUD User & Hubungan 1 Akun Orang Tua = 1 Anak
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id            = (int) ($_POST['id'] ?? 0);
        $nama_lengkap  = trim($_POST['nama_lengkap'] ?? '');
        $username      = trim($_POST['username'] ?? '');
        $password_raw  = trim($_POST['password'] ?? '');
        $role_u        = in_array($_POST['role'] ?? '', ['admin', 'pengajar', 'orang_tua'], true) ? $_POST['role'] : 'orang_tua';
        $santri_id     = (int) ($_POST['santri_id'] ?? 0);
        $jabatan_label = trim($_POST['jabatan_label'] ?? ($role_u === 'orang_tua' ? 'Orang Tua Santri' : ucfirst($role_u)));
        $no_hp         = trim($_POST['no_hp'] ?? '');
        $status_aktif  = ($_POST['status_aktif'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

        if ($role_u === 'orang_tua' && $santri_id > 0) {
            $res_sn = mysqli_query($conn, "SELECT nama_santri FROM santri WHERE id = $santri_id LIMIT 1");
            if ($res_sn && ($rsn = mysqli_fetch_assoc($res_sn))) {
                $jabatan_label = 'Orang Tua: ' . $rsn['nama_santri'];
            }
        }

        if ($aksi === 'tambah') {
            $pass_hash = password_hash($password_raw ?: '123456', PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role, jabatan_label, no_hp, status_aktif) VALUES (?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'sssssss', $nama_lengkap, $username, $pass_hash, $role_u, $jabatan_label, $no_hp, $status_aktif);
            if (mysqli_stmt_execute($stmt)) {
                $new_uid = (int) mysqli_insert_id($conn);
                if ($role_u === 'orang_tua' && $santri_id > 0 && $new_uid > 0) {
                    mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = NULL WHERE id_user_orang_tua = $new_uid");
                    mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = $new_uid WHERE id = $santri_id");
                }
                $alert_msg = "Akun pengguna '$username' berhasil ditambahkan!";
            } else {
                $alert_msg  = 'Gagal menambah user (username mungkin sudah digunakan): ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        } else {
            if ($password_raw !== '') {
                $pass_hash = password_hash($password_raw, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap=?, username=?, password=?, role=?, jabatan_label=?, no_hp=?, status_aktif=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, 'sssssssi', $nama_lengkap, $username, $pass_hash, $role_u, $jabatan_label, $no_hp, $status_aktif, $id);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap=?, username=?, role=?, jabatan_label=?, no_hp=?, status_aktif=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, 'ssssssi', $nama_lengkap, $username, $role_u, $jabatan_label, $no_hp, $status_aktif, $id);
            }

            if (mysqli_stmt_execute($stmt)) {
                if ($role_u === 'orang_tua') {
                    mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = NULL WHERE id_user_orang_tua = $id");
                    if ($santri_id > 0) {
                        mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = $id WHERE id = $santri_id");
                    }
                } else {
                    mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = NULL WHERE id_user_orang_tua = $id");
                }
                $alert_msg = "Data akun '$username' berhasil diperbarui!";
            } else {
                $alert_msg  = 'Gagal memperbarui akun: ' . mysqli_error($conn);
                $alert_type = 'danger';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            $alert_msg  = 'Anda tidak dapat menghapus akun yang sedang digunakan login!';
            $alert_type = 'warning';
        } else {
            mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = NULL WHERE id_user_orang_tua = $id");
            $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $alert_msg = 'Akun pengguna berhasil dihapus!';
        }
    }
}

$f_role = trim($_GET['role'] ?? '');
$where_role = ($f_role !== '' && in_array($f_role, ['admin', 'pengajar', 'orang_tua'], true))
    ? "WHERE u.role = '" . mysqli_real_escape_string($conn, $f_role) . "'"
    : "";

$sql_users = "SELECT u.*, s.id AS anak_id, s.nama_santri AS nama_anak, s.foto AS foto_anak, s.jenis_kelamin AS jk_anak, s.tahun_angkatan AS angkatan_anak
              FROM users u
              LEFT JOIN santri s ON s.id_user_orang_tua = u.id
              $where_role
              ORDER BY FIELD(u.role, 'admin', 'pengajar', 'orang_tua'), u.id ASC";
$res_users  = mysqli_query($conn, $sql_users);
$rows_users = [];
while ($r = mysqli_fetch_assoc($res_users)) {
    $rows_users[] = $r;
}

// Daftar Santri untuk pilihan 1 Akun = 1 Anak
$list_santri_opt = [];
$res_so = mysqli_query($conn, "SELECT id, nama_santri, nama_orang_tua, no_hp_orang_tua, status_santri, id_user_orang_tua FROM santri WHERE status_santri = 'Aktif' ORDER BY nama_santri ASC");
while ($so = mysqli_fetch_assoc($res_so)) {
    $list_santri_opt[] = $so;
}

$cnt_total = hitung_total($conn, "SELECT COUNT(*) FROM users", count($rows_users));
$cnt_admin = hitung_total($conn, "SELECT COUNT(*) FROM users WHERE role='admin'", 1);
$cnt_pgj   = hitung_total($conn, "SELECT COUNT(*) FROM users WHERE role='pengajar'", 1);
$cnt_ortu  = hitung_total($conn, "SELECT COUNT(*) FROM users WHERE role='orang_tua'", 1);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-extrabold mb-1" style="color:#0b2220;font-size:1.42rem;">
            <i class="fa-solid fa-users-gear me-2" style="color:#1b4d47;"></i>Manajemen Data User &amp; Akun Orang Tua (1 Akun = 1 Anak)
        </h4>
        <p class="text-muted mb-0" style="font-size:0.92rem;">
            Kelola akun Admin, Musyrif, dan akun khusus Orang Tua Santri (setiap 1 akun orang tua terhubung eksklusif ke 1 anak)
        </p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="cetak_rekapan_akun.php" target="_blank" class="btn btn-outline-danger px-3 py-2 shadow-sm fw-semibold bg-white">
            <i class="fa-solid fa-file-pdf me-2"></i> Cetak / PDF Rekapan Akun
        </a>
        <button class="btn btn-siata px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            <i class="fa-solid fa-user-plus me-2"></i> Tambah User Baru
        </button>
    </div>
</div>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
    <i class="fa-solid fa-circle-info me-2"></i> <?= e($alert_msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- 4 KARTU STATISTIK USER -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-teal">
            <div class="siata-kpi-icon"><i class="fa-solid fa-users"></i></div>
            <div>
                <div class="siata-kpi-label">Total Akun Pengguna</div>
                <div class="siata-kpi-value"><?= $cnt_total ?> <small class="fs-6 fw-semibold text-muted">Akun</small></div>
                <div class="siata-kpi-sub">Terdaftar di sistem SIMS</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-gold">
            <div class="siata-kpi-icon"><i class="fa-solid fa-user-shield"></i></div>
            <div>
                <div class="siata-kpi-label">Admin Lembaga</div>
                <div class="siata-kpi-value"><?= $cnt_admin ?> <small class="fs-6 fw-semibold text-muted">Admin</small></div>
                <div class="siata-kpi-sub">Hak akses penuh sistem</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-emerald">
            <div class="siata-kpi-icon"><i class="fa-solid fa-user-tie"></i></div>
            <div>
                <div class="siata-kpi-label">Asatidz / Musyrif</div>
                <div class="siata-kpi-value"><?= $cnt_pgj ?> <small class="fs-6 fw-semibold text-muted">Pengajar</small></div>
                <div class="siata-kpi-sub">Input setoran &amp; evaluasi</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="siata-kpi-card kpi-indigo">
            <div class="siata-kpi-icon"><i class="fa-solid fa-child-reaching"></i></div>
            <div>
                <div class="siata-kpi-label">Akun Orang Tua (1:1)</div>
                <div class="siata-kpi-value"><?= $cnt_ortu ?> <small class="fs-6 fw-semibold text-muted">Akun</small></div>
                <div class="siata-kpi-sub">1 Akun = 1 Anak (Pass default: 123456)</div>
            </div>
        </div>
    </div>
</div>

<!-- FILTER ROLE PILLS -->
<div class="card-siata p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold text-secondary small me-2"><i class="fa-solid fa-filter me-1"></i>Filter Role Akses:</span>
            <a href="users.php" class="btn btn-sm rounded-pill px-3 fw-semibold <?= $f_role === '' ? 'btn-siata' : 'btn-outline-secondary' ?>">Semua Role (<?= $cnt_total ?>)</a>
            <a href="users.php?role=admin" class="btn btn-sm rounded-pill px-3 fw-semibold <?= $f_role === 'admin' ? 'btn-dark' : 'btn-outline-dark' ?>">Admin Lembaga (<?= $cnt_admin ?>)</a>
            <a href="users.php?role=pengajar" class="btn btn-sm rounded-pill px-3 fw-semibold <?= $f_role === 'pengajar' ? 'btn-primary' : 'btn-outline-primary' ?>">Asatidz / Musyrif (<?= $cnt_pgj ?>)</a>
            <a href="users.php?role=orang_tua" class="btn btn-sm rounded-pill px-3 fw-semibold <?= $f_role === 'orang_tua' ? 'btn-success' : 'btn-outline-success' ?>">Orang Tua Santri — 1 Akun 1 Anak (<?= $cnt_ortu ?>)</a>
        </div>
        <span class="small text-muted"><i class="fa-solid fa-key text-warning me-1"></i>Password awal: Admin <code>admin123</code> &bull; Pengajar &amp; Orang Tua <code>123456</code></span>
    </div>
</div>

<div class="card-siata">
    <div class="card-header-siata">
        <h5><i class="fa-solid fa-user-shield me-1"></i> Daftar Akun Pengguna Sistem SIMS</h5>
        <span class="badge bg-light text-dark px-3 py-1 rounded-pill"><?= count($rows_users) ?> Akun</span>
    </div>
    <div class="p-4 table-responsive">
        <table class="table table-hover table-siata-teal datatable-siata align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nama Pengguna</th>
                    <th>Username Login</th>
                    <th>Role Akses</th>
                    <th>Anak / Jabatan (1 Akun = 1 Anak)</th>
                    <th>No. HP / WhatsApp</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($rows_users as $row): ?>
                <?php
                    $badge_role = match ($row['role']) {
                        'admin'    => 'bg-dark',
                        'pengajar' => 'bg-primary',
                        default    => 'bg-success'
                    };
                ?>
                <tr>
                    <td class="fw-bold text-secondary"><?= $no++ ?></td>
                    <td class="fw-bold text-dark"><?= e($row['nama_lengkap']) ?></td>
                    <td><code class="px-2 py-1 bg-light rounded border fw-bold text-dark"><?= e($row['username']) ?></code></td>
                    <td><span class="badge <?= $badge_role ?> rounded-pill px-3 py-1"><?= e($row['role'] === 'orang_tua' ? 'ORANG TUA' : strtoupper($row['role'])) ?></span></td>
                    <td>
                        <?php if ($row['role'] === 'orang_tua' && !empty($row['anak_id'])): ?>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(foto_santri_url($row['foto_anak'] ?? null, $row['jk_anak'] ?? 'L')) ?>" alt="Foto" class="santri-avatar-sm" style="width:34px;height:34px;">
                                <div>
                                    <div class="fw-bold text-success small"><?= e($row['nama_anak']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;">Angkatan <?= e($row['angkatan_anak'] ?? '-') ?></div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?= e($row['jabatan_label']) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= e($row['no_hp'] ?: '-') ?></td>
                    <td class="text-center">
                        <span class="badge <?= $row['status_aktif'] === 'Aktif' ? 'bg-success' : 'bg-danger' ?> rounded-pill px-3 py-1">
                            <?= e($row['status_aktif']) ?>
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center gap-1">
                            <button type="button" class="btn-circle-action btn-circle-amber btn-edit-user"
                                    data-user='<?= e(json_encode($row)) ?>'
                                    data-bs-toggle="modal" data-bs-target="#modalEditUser" title="Edit / Hubungkan Anak / Reset Password">
                                <i class="fa-solid fa-key"></i>
                            </button>
                            <?php if ((int) $row['id'] !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                            <button type="button" class="btn-circle-action btn-circle-red btn-hapus-user"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-nama="<?= e($row['nama_lengkap']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusUser" title="Hapus Akun">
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

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="users.php">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header modal-header-siata">
                    <h5 class="modal-title"><i class="fa-solid fa-user-plus me-2"></i>Tambah Akun Pengguna Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Role Akses</label>
                            <select name="role" id="tu_role" class="form-select" required>
                                <option value="orang_tua" selected>Orang Tua Santri (1 Akun = 1 Anak)</option>
                                <option value="pengajar">Asatidz / Musyrif (pengajar)</option>
                                <option value="admin">Admin Lembaga (admin)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status Akun</label>
                            <select name="status_aktif" class="form-select">
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12" id="tu_wrap_santri">
                            <label class="form-label fw-semibold text-success">Pilih Anak / Santri (Khusus 1 Akun = 1 Anak)</label>
                            <select name="santri_id" id="tu_santri_id" class="form-select">
                                <option value="0">-- Pilih 1 Santri --</option>
                                <?php foreach ($list_santri_opt as $so): ?>
                                    <option value="<?= (int) $so['id'] ?>"
                                            data-ortu="<?= e($so['nama_orang_tua'] ?? '') ?>"
                                            data-hp="<?= e($so['no_hp_orang_tua'] ?? '') ?>">
                                        <?= e($so['nama_santri']) ?> (<?= e($so['status_santri']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Nama Lengkap Orang Tua / Pengguna</label>
                            <input type="text" name="nama_lengkap" id="tu_nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Username Login</label>
                            <input type="text" name="username" id="tu_username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password</label>
                            <input type="text" name="password" class="form-control" value="123456" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Label Jabatan</label>
                            <input type="text" name="jabatan_label" id="tu_jabatan" class="form-control" value="Orang Tua Santri" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" id="tu_hp" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata px-4"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User & Reset Password -->
<div class="modal fade" id="modalEditUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="users.php">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" id="eu_id">
                <div class="modal-header modal-header-siata">
                    <h5 class="modal-title"><i class="fa-solid fa-user-pen me-2"></i>Edit Akun &amp; Reset Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Role Akses</label>
                            <select name="role" id="eu_role" class="form-select" required>
                                <option value="admin">Admin Lembaga (admin)</option>
                                <option value="pengajar">Asatidz / Musyrif (pengajar)</option>
                                <option value="orang_tua">Orang Tua Santri (1 Akun = 1 Anak)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status Akun</label>
                            <select name="status_aktif" id="eu_status" class="form-select">
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12" id="eu_wrap_santri">
                            <label class="form-label fw-semibold text-success">Anak yang Dipantau (1 Akun = 1 Anak)</label>
                            <select name="santri_id" id="eu_santri_id" class="form-select">
                                <option value="0">-- Pilih 1 Santri --</option>
                                <?php foreach ($list_santri_opt as $so): ?>
                                    <option value="<?= (int) $so['id'] ?>"><?= e($so['nama_santri']) ?> (<?= e($so['status_santri']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" id="eu_nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Username Login</label>
                            <input type="text" name="username" id="eu_username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password Baru (Opsional)</label>
                            <input type="text" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Label Jabatan</label>
                            <input type="text" name="jabatan_label" id="eu_jabatan" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" id="eu_hp" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata px-4"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus User -->
<div class="modal fade" id="modalHapusUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="users.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" id="hu_id">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title">Hapus Akun</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1">Hapus akun pengguna:</p>
                    <h6 class="fw-bold text-danger" id="hu_nama"></h6>
                </div>
                <div class="modal-footer bg-light justify-content-center">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tuRole   = document.getElementById('tu_role');
    const tuWrap   = document.getElementById('tu_wrap_santri');
    const tuSantri = document.getElementById('tu_santri_id');
    const euRole   = document.getElementById('eu_role');
    const euWrap   = document.getElementById('eu_wrap_santri');

    function syncRoleWrap(sel, wrap) {
        if (sel && wrap) {
            wrap.style.display = (sel.value === 'orang_tua') ? '' : 'none';
        }
    }

    if (tuRole) {
        tuRole.addEventListener('change', function () { syncRoleWrap(tuRole, tuWrap); });
        syncRoleWrap(tuRole, tuWrap);
    }
    if (euRole) {
        euRole.addEventListener('change', function () { syncRoleWrap(euRole, euWrap); });
    }

    if (tuSantri) {
        tuSantri.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || this.value === '0') return;
            const namaOrtu = opt.getAttribute('data-ortu') || '';
            const hpOrtu   = opt.getAttribute('data-hp') || '';
            const namaAnak = opt.text.split(' (')[0].trim();
            const slug     = namaAnak.split(' ')[0].toLowerCase().replace(/[^a-z]/g, '') + this.value;
            if (namaOrtu && namaOrtu !== '-') document.getElementById('tu_nama').value = namaOrtu;
            else document.getElementById('tu_nama').value = 'Orang Tua ' + namaAnak;
            document.getElementById('tu_username').value = 'ortu_' + slug;
            document.getElementById('tu_jabatan').value  = 'Orang Tua: ' + namaAnak;
            if (hpOrtu && hpOrtu !== '-') document.getElementById('tu_hp').value = hpOrtu;
        });
    }

    document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.getAttribute('data-user'));
            document.getElementById('eu_id').value        = d.id;
            document.getElementById('eu_nama').value      = d.nama_lengkap;
            document.getElementById('eu_username').value  = d.username;
            document.getElementById('eu_role').value      = d.role;
            document.getElementById('eu_santri_id').value = d.anak_id || 0;
            document.getElementById('eu_jabatan').value   = d.jabatan_label || '';
            document.getElementById('eu_hp').value        = d.no_hp || '';
            document.getElementById('eu_status').value    = d.status_aktif;
            syncRoleWrap(euRole, euWrap);
        });
    });

    document.querySelectorAll('.btn-hapus-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('hu_id').value = this.getAttribute('data-id');
            document.getElementById('hu_nama').textContent = this.getAttribute('data-nama');
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
