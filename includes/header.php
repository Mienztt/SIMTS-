<?php
/**
 * FILE: includes/header.php
 * Header Utama, Topbar & Global Stylesheet (DataTables + SIATA Card Theme)
 * Aplikasi SIMS (Sistem Informasi Manajemen Santri) - Rumah Qur'an Qurthuba
 */
require_once __DIR__ . '/../config/koneksi.php';
cek_login();

$current_page  = basename($_SERVER['PHP_SELF']);
$nama_user     = $_SESSION['nama_lengkap'] ?? 'Admin Lembaga';
$role_user     = $_SESSION['role'] ?? 'admin';
$jabatan_label = $_SESSION['jabatan_label'] ?? 'Admin Lembaga';

// Jika role adalah Orang Tua Santri, arahkan semua halaman modul internal ke Portal Sederhana Orang Tua
if ($role_user === 'orang_tua' && $current_page !== 'cetak_rapor.php') {
    $map_menu_ortu = [
        'target_tahfidz.php'   => 'hafalan',
        'setoran_ziyadah.php'  => 'hafalan',
        'setoran_murajaah.php' => 'hafalan',
        'ujian_tasmi.php'      => 'hafalan',
        'setoran_tahsin.php'   => 'hafalan',
        'ujian_tahsin.php'     => 'hafalan',
        'evaluasi_tahfidz.php' => 'hafalan',
        'presensi.php'         => 'kehadiran',
        'mutabaah_santri.php'  => 'ibadah',
        'pelanggaran_rekap.php'=> 'ibadah',
        'rapor.php'            => 'rapor',
    ];
    $target_menu = $map_menu_ortu[$current_page] ?? 'beranda';
    header('Location: ' . base_url('index.php?menu=' . $target_menu));
    exit;
}

// Label yang tampil di Topbar kanan (Contoh: "Admin Lembaga")
$topbar_user_label = ($role_user === 'admin') ? 'Admin Lembaga' : $nama_user;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? e($page_title) . " - SIMS Rumah Qur'an Qurthuba" : "SIMS - Rumah Qur'an Qurthuba" ?></title>
    <!-- Favicon Logo Resmi Rumah Qur'an Qurthuba -->
    <link rel="icon" type="image/png" href="<?= e(logo_lembaga_url()) ?>">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 & Buttons CSS -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans & Inter (Clean Modern SIATA UI Font) -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Inter:wght@400;500;600;700&family=Montserrat:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom SIMS Stylesheet -->
    <link href="<?= e(base_url('assets/css/style.css')) ?>?v=2.5" rel="stylesheet">
</head>
<body>

    <!-- TOPBAR ATAS -->
    <header class="simts-topbar">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn-hamburger d-lg-none" id="btnToggleSidebar" aria-label="Buka Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="d-none d-sm-flex align-items-center gap-2">
                <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo Rumah Qur'an Qurthuba"
                     style="width:36px;height:36px;object-fit:contain;border-radius:8px;background:#fff;padding:2px;border:1px solid #e2e8f0;">
                <div class="lh-1">
                    <div class="fw-extrabold text-dark" style="font-size:0.92rem;">Rumah Qur'an Qurthuba</div>
                    <small class="text-muted" style="font-size:0.74rem;">Sistem Informasi Manajemen Santri</small>
                </div>
            </div>
        </div>

        <div class="dropdown">
            <a href="#" class="user-profile-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar-ring">
                    <span class="avatar-inner" style="background:#ffffff;overflow:hidden;">
                        <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo" style="width:100%;height:100%;object-fit:contain;padding:2px;">
                    </span>
                </span>
                <span class="topbar-username">
                    <?= e($topbar_user_label) ?>
                    <i class="fa-solid fa-chevron-down ms-1" style="font-size: 0.7rem;"></i>
                </span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="min-width: 225px; border-radius: 12px;">
                <li class="px-3 py-2 border-bottom d-flex align-items-center gap-2">
                    <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo" style="width:34px;height:34px;object-fit:contain;border-radius:6px;border:1px solid #e2e8f0;padding:2px;">
                    <div>
                        <div class="fw-bold small text-dark"><?= e($nama_user) ?></div>
                        <div class="text-muted" style="font-size: 0.72rem;"><?= e($role_user === 'orang_tua' ? 'Orang Tua Santri' : ucfirst($role_user)) ?> &bull; <?= e($jabatan_label) ?></div>
                    </div>
                </li>
                <li>
                    <a class="dropdown-item small py-2" href="<?= e(base_url('index.php')) ?>">
                        <i class="fa-solid fa-gauge-high me-2 text-secondary"></i> Dashboard Utama
                    </a>
                </li>
                <?php if (in_array($role_user, ['admin', 'pengajar'], true)): ?>
                <li>
                    <a class="dropdown-item small py-2" href="<?= e(base_url('modules/pengaturan/lembaga.php')) ?>">
                        <i class="fa-solid fa-building-columns me-2 text-secondary"></i> Profil Lembaga
                    </a>
                </li>
                <?php endif; ?>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item small py-2 text-danger fw-medium" href="<?= e(base_url('logout.php')) ?>">
                        <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </header>
