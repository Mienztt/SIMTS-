<?php
/**
 * FILE: config/koneksi.php
 * Konfigurasi Koneksi Database & Helper Fungsi Utama
 * Aplikasi SIMS (Sistem Informasi Manajemen Santri) - Rumah Qur'an Qurthuba (PHP 8+ & MySQL)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Normalisasi legacy role 'wali' menjadi 'orang_tua'
if (isset($_SESSION['role']) && $_SESSION['role'] === 'wali') {
    $_SESSION['role'] = 'orang_tua';
}

date_default_timezone_set('Asia/Jakarta');

// Konfigurasi Kredensial Database
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_simts_qurtuba';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die('
    <div style="font-family:sans-serif;max-width:600px;margin:80px auto;padding:30px;border-radius:12px;background:#fff3f3;border:1px solid #f5c2c7;color:#842029;">
        <h3 style="margin-top:0;">Koneksi Database Gagal!</h3>
        <p>Pastikan MySQL (XAMPP/Laragon) sudah berjalan dan database <strong>' . htmlspecialchars($db_name) . '</strong> sudah di-import dari file <code>database/database.sql</code>.</p>
        <hr style="border:none;border-top:1px solid #f5c2c7;">
        <small>Detail Error: ' . htmlspecialchars(mysqli_connect_error()) . '</small>
    </div>');
}

mysqli_set_charset($conn, 'utf8mb4');

// Otomatisasi penyederhanaan penomoran santri (1, 2, 3...) & kolom sesuai dokumen Rumah Qur'an Qurthuba
$chk_col = mysqli_query($conn, "SHOW COLUMNS FROM santri LIKE 'asal_sekolah'");
if ($chk_col && mysqli_num_rows($chk_col) === 0) {
    @mysqli_query($conn, "ALTER TABLE santri ADD COLUMN asal_sekolah VARCHAR(100) DEFAULT 'SMP / MTs Sederajat' AFTER jenjang");
    @mysqli_query($conn, "ALTER TABLE santri ADD COLUMN status_berkas VARCHAR(60) DEFAULT 'Lengkap (7 Berkas)' AFTER alamat");
    @mysqli_query($conn, "UPDATE santri SET nis = CAST(id AS CHAR), nisn = '-' WHERE nis LIKE 'QRT-%'");
    @mysqli_query($conn, "UPDATE lembaga SET nama_lembaga='Rumah Qur\'an Qurthuba', mudir_pimpinan='Ustadz Ridwan Kamal', alamat='Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek, Kab. Bandung', kota='Kab. Bandung', telepon='+62 896-3986-8831 (Ust. Dicky)' WHERE id=1");
}

// Migrasi otomatis fitur Foto Santri, 5-Step Biodata SIATA & Multi-Status (Aktif, Tidak Aktif, Lulus, Cuti, Berhenti, Mutasi)
$chk_foto = mysqli_query($conn, "SHOW COLUMNS FROM santri LIKE 'foto'");
if ($chk_foto && mysqli_num_rows($chk_foto) === 0) {
    @mysqli_query($conn, "ALTER TABLE santri MODIFY COLUMN status_santri VARCHAR(30) NOT NULL DEFAULT 'Aktif'");
    @mysqli_query($conn, "UPDATE santri SET status_santri = 'Lulus' WHERE status_santri = 'Alumni'");
    @mysqli_query($conn, "UPDATE santri SET status_santri = 'Berhenti' WHERE status_santri = 'Keluar'");
    @mysqli_query($conn, "ALTER TABLE santri
        ADD COLUMN foto VARCHAR(255) DEFAULT NULL AFTER nama_santri,
        ADD COLUMN nama_panggilan VARCHAR(60) DEFAULT NULL AFTER foto,
        ADD COLUMN nik VARCHAR(30) DEFAULT NULL AFTER nama_panggilan,
        ADD COLUMN anak_ke INT DEFAULT 1 AFTER usia,
        ADD COLUMN jml_saudara INT DEFAULT 2 AFTER anak_ke,
        ADD COLUMN status_anak VARCHAR(20) DEFAULT 'KANDUNG' AFTER jml_saudara,
        ADD COLUMN kota_alamat VARCHAR(80) DEFAULT 'Kab. Bandung' AFTER alamat,
        ADD COLUMN kecamatan VARCHAR(80) DEFAULT 'Rancaekek' AFTER kota_alamat,
        ADD COLUMN kelurahan VARCHAR(80) DEFAULT 'Jelegong' AFTER kecamatan,
        ADD COLUMN alamat_sekolah VARCHAR(150) DEFAULT NULL AFTER asal_sekolah,
        ADD COLUMN hafalan_lancar DECIMAL(4,1) DEFAULT 0.0 AFTER total_hafalan_juz,
        ADD COLUMN jalur_pendaftaran VARCHAR(50) DEFAULT 'Reguler' AFTER status_berkas,
        ADD COLUMN data_ortu_json TEXT DEFAULT NULL AFTER no_hp_orang_tua");
}

// Migrasi otomatis fitur Foto Asatidzah, Penomoran Otomatis & Multi-Status pada tabel pengajar
$chk_foto_pgj = mysqli_query($conn, "SHOW COLUMNS FROM pengajar LIKE 'foto'");
if ($chk_foto_pgj && mysqli_num_rows($chk_foto_pgj) === 0) {
    @mysqli_query($conn, "ALTER TABLE pengajar MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'Aktif'");
    @mysqli_query($conn, "UPDATE pengajar SET status = 'Tidak Aktif' WHERE status = 'Nonaktif'");
    @mysqli_query($conn, "UPDATE pengajar SET nip = CAST(id AS CHAR) WHERE nip LIKE 'QRT-%' OR nip LIKE 'AST-%'");
    @mysqli_query($conn, "ALTER TABLE pengajar
        ADD COLUMN foto VARCHAR(255) DEFAULT NULL AFTER nama_pengajar,
        ADD COLUMN nik VARCHAR(30) DEFAULT NULL AFTER foto,
        ADD COLUMN email VARCHAR(100) DEFAULT NULL AFTER no_hp,
        ADD COLUMN kota_alamat VARCHAR(80) DEFAULT 'Kab. Bandung' AFTER alamat");
}

// Migrasi otomatis relasi Alumni Santri -> Pengurus / Musyrif pada tabel pengajar
$chk_al_pgj = mysqli_query($conn, "SHOW COLUMNS FROM pengajar LIKE 'santri_id'");
if ($chk_al_pgj && mysqli_num_rows($chk_al_pgj) === 0) {
    @mysqli_query($conn, "ALTER TABLE pengajar ADD COLUMN santri_id INT DEFAULT NULL AFTER user_id");
    // Sinkronkan 4 alumni yang kini mengabdi sebagai Pengurus / Musyrif
    @mysqli_query($conn, "UPDATE pengajar SET santri_id = 3, tempat_lahir = 'Kab. Bandung', pendidikan_terakhir = 'Alumni Santri Angkatan 1 / Musyrif' WHERE id = 6 AND nama_pengajar = 'Muhammad Ridwan'");
    @mysqli_query($conn, "UPDATE pengajar SET santri_id = 1, tempat_lahir = 'Kab. Bandung', pendidikan_terakhir = 'Alumni Santri Angkatan 1 / Musyrif' WHERE id = 7 AND nama_pengajar = 'Raihan Muhammad Hikam'");
    @mysqli_query($conn, "UPDATE pengajar SET santri_id = 2, tempat_lahir = 'Kab. Bandung', pendidikan_terakhir = 'Alumni Santri Angkatan 1 / Musyrif' WHERE id = 8 AND nama_pengajar = 'Riski Ramadani'");
    @mysqli_query($conn, "UPDATE pengajar SET santri_id = 6, tempat_lahir = 'Kab. Bandung', pendidikan_terakhir = 'Alumni Santri Angkatan 2 / Tim Multimedia' WHERE id = 9 AND nama_pengajar = 'Sayid Abdul Aziz'");
}

// Pastikan kolom predikat di setoran_tahfidz mendukung 'Mengulang' tanpa batasan ENUM lama
$chk_pred_st = mysqli_query($conn, "SHOW COLUMNS FROM setoran_tahfidz LIKE 'predikat'");
if ($chk_pred_st && ($row_pred = mysqli_fetch_assoc($chk_pred_st))) {
    if (stripos($row_pred['Type'] ?? '', 'enum') !== false) {
        @mysqli_query($conn, "ALTER TABLE setoran_tahfidz MODIFY COLUMN predikat VARCHAR(30) NOT NULL DEFAULT 'Mumtaz'");
        @mysqli_query($conn, "UPDATE setoran_tahfidz SET predikat = 'Mengulang' WHERE predikat = 'Rosib'");
    }
}

// Normalisasi otomatis nama lembaga 'Rumah Qur\'an Qurthuba', logo resmi, dan ejaan 'Qurthuba' di database
$chk_logo_lbg = mysqli_query($conn, "SELECT nama_lembaga, logo FROM lembaga WHERE id=1 LIMIT 1");
if ($chk_logo_lbg && ($row_lbg = mysqli_fetch_assoc($chk_logo_lbg))) {
    if ($row_lbg['nama_lembaga'] !== "Rumah Qur'an Qurthuba" || $row_lbg['logo'] !== 'assets/img/logo-qurthuba.png') {
        @mysqli_query($conn, "UPDATE lembaga SET
            nama_lembaga = 'Rumah Qur\'an Qurthuba',
            mudir_pimpinan = 'Ustadz Ridwan Kamal',
            alamat = 'Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek, Kab. Bandung',
            kota = 'Kab. Bandung',
            telepon = '+62 896-3986-8831 (Ust. Dicky)',
            email = 'info@qurthuba.sch.id',
            website = 'https://qurthuba.sch.id',
            logo = 'assets/img/logo-qurthuba.png'
            WHERE id = 1");
        @mysqli_query($conn, "UPDATE santri SET jilid_tahsin = REPLACE(jilid_tahsin, 'Qurtuba', 'Qurthuba') WHERE jilid_tahsin LIKE '%Qurtuba%'");
        @mysqli_query($conn, "UPDATE setoran_tahsin SET jilid_tahsin = REPLACE(jilid_tahsin, 'Qurtuba', 'Qurthuba') WHERE jilid_tahsin LIKE '%Qurtuba%'");
        @mysqli_query($conn, "UPDATE ujian_tahsin SET jilid_asal = REPLACE(jilid_asal, 'Qurtuba', 'Qurthuba'), jilid_tujuan = REPLACE(jilid_tujuan, 'Qurtuba', 'Qurthuba') WHERE jilid_asal LIKE '%Qurtuba%' OR jilid_tujuan LIKE '%Qurtuba%'");
    }
}

/**
 * Fungsi Helper Menghasilkan Path Relatif ke Root Proyek SIMTS
 */
function base_url(string $path = ''): string
{
    $root_dir   = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $script_dir = isset($_SERVER['SCRIPT_FILENAME'])
        ? str_replace('\\', '/', dirname(realpath($_SERVER['SCRIPT_FILENAME']) ?: $_SERVER['SCRIPT_FILENAME']))
        : $root_dir;

    $prefix = '';
    if (str_starts_with($script_dir, $root_dir) && $script_dir !== $root_dir) {
        $rel = trim(substr($script_dir, strlen($root_dir)), '/');
        if ($rel !== '') {
            $depth  = substr_count($rel, '/') + 1;
            $prefix = str_repeat('../', $depth);
        }
    }

    $path = ltrim($path, '/');
    return $prefix . $path;
}

/**
 * Fungsi Helper Escape String HTML (Mencegah XSS)
 */
function e(?string $str): string
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Fungsi Proteksi Halaman (Wajib Login)
 */
function cek_login(): void
{
    if (!isset($_SESSION['login_simts']) || $_SESSION['login_simts'] !== true) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Fungsi Cek Hak Akses Role (admin, pengajar, orang_tua)
 */
function cek_role(array $allowed_roles): void
{
    cek_login();
    $user_role = $_SESSION['role'] ?? '';
    if (!in_array($user_role, $allowed_roles, true)) {
        header('Location: ' . base_url('index.php?pesan=akses_ditolak'));
        exit;
    }
}

/**
 * Fungsi Helper Menghitung Jumlah Baris Tabel secara Dinamis
 */
function hitung_total(mysqli $conn, string $sql, int $default = 0): int
{
    $res = mysqli_query($conn, $sql);
    if ($res && $row = mysqli_fetch_row($res)) {
        return (int) $row[0];
    }
    return $default;
}

/**
 * Fungsi Helper Mendapatkan URL Pas Foto Santri (atau Avatar Default Putra/Putri)
 */
function foto_santri_url(?string $foto, string $jk = 'L'): string
{
    if (!empty($foto)) {
        $clean_name = basename($foto);
        $full_path  = dirname(__DIR__) . '/assets/uploads/santri/' . $clean_name;
        if (is_file($full_path)) {
            $ver = (int) @filemtime($full_path);
            return base_url('assets/uploads/santri/' . $clean_name) . ($ver ? '?v=' . $ver : '');
        }
    }
    $svg = ($jk === 'P') ? 'assets/img/default-santri-p.svg' : 'assets/img/default-santri-l.svg';
    return base_url($svg);
}

/**
 * Fungsi Helper Mendapatkan URL Pas Foto Asatidz/Guru (atau Avatar Default Ustadz/Ustadzah)
 */
function foto_pengajar_url(?string $foto, string $jk = 'L'): string
{
    if (!empty($foto)) {
        $clean_name = basename($foto);
        $full_path  = dirname(__DIR__) . '/assets/uploads/pengajar/' . $clean_name;
        if (is_file($full_path)) {
            $ver = (int) @filemtime($full_path);
            return base_url('assets/uploads/pengajar/' . $clean_name) . ($ver ? '?v=' . $ver : '');
        }
    }
    $svg = ($jk === 'P') ? 'assets/img/default-ustadzah.svg' : 'assets/img/default-ustadz.svg';
    return base_url($svg);
}

/**
 * Fungsi Helper Mendapatkan URL Logo Resmi Rumah Qur'an Qurthuba
 */
function logo_lembaga_url(): string
{
    return base_url('assets/img/logo-qurthuba.png');
}

/**
 * Fungsi Helper Membuat Akun Orang Tua (1 Akun = 1 Anak) secara Otomatis
 */
function buat_akun_ortu_untuk_santri(mysqli $conn, int $santri_id, string $nama_santri, ?string $nama_ortu = null, ?string $no_hp = null): array
{
    $kata_awal = strtolower(preg_replace('/[^a-zA-Z]/', '', strtok($nama_santri, ' ') ?: 'santri'));
    $kata_awal = substr($kata_awal ?: 'santri', 0, 10);
    $base_user = 'ortu_' . $kata_awal . $santri_id;
    $username  = $base_user;

    $suffix = 1;
    while (true) {
        $esc_u = mysqli_real_escape_string($conn, $username);
        $cek_u = mysqli_query($conn, "SELECT id FROM users WHERE username = '$esc_u' LIMIT 1");
        if (!$cek_u || mysqli_num_rows($cek_u) === 0) {
            break;
        }
        $username = $base_user . '_' . $suffix++;
    }

    $nama_lengkap  = trim((string) $nama_ortu);
    if ($nama_lengkap === '' || $nama_lengkap === '-') {
        $nama_lengkap = 'Orang Tua ' . $nama_santri;
    }
    $jabatan_label = 'Orang Tua: ' . $nama_santri;
    $hp_clean      = trim((string) $no_hp);
    $pass_default  = '123456';
    $pass_hash     = password_hash($pass_default, PASSWORD_DEFAULT);

    $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role, jabatan_label, no_hp, status_aktif) VALUES (?, ?, ?, 'orang_tua', ?, ?, 'Aktif')");
    mysqli_stmt_bind_param($stmt, 'sssss', $nama_lengkap, $username, $pass_hash, $jabatan_label, $hp_clean);
    if (mysqli_stmt_execute($stmt)) {
        $new_uid = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        if ($new_uid > 0 && $santri_id > 0) {
            mysqli_query($conn, "UPDATE santri SET id_user_orang_tua = $new_uid WHERE id = $santri_id");
        }
        return ['id' => $new_uid, 'username' => $username, 'password' => $pass_default];
    }
    mysqli_stmt_close($stmt);
    return ['id' => 0, 'username' => '', 'password' => ''];
}

// Migrasi otomatis kebijakan 1 Akun Orang Tua = 1 Anak (khusus santri Aktif)
$chk_1to1 = mysqli_query($conn, "
    SELECT s.id, s.nama_santri, s.nama_orang_tua, s.no_hp_orang_tua, s.id_user_orang_tua
    FROM santri s
    WHERE s.status_santri = 'Aktif'
      AND (
          s.id_user_orang_tua IS NULL
          OR s.id_user_orang_tua IN (
              SELECT id_user_orang_tua FROM santri
              WHERE id_user_orang_tua IS NOT NULL
              GROUP BY id_user_orang_tua HAVING COUNT(*) > 1
          )
      )
    ORDER BY s.id ASC
");
if ($chk_1to1 && mysqli_num_rows($chk_1to1) > 0) {
    $used_ortu_ids = [];
    while ($sr = mysqli_fetch_assoc($chk_1to1)) {
        $sid  = (int) $sr['id'];
        $ouid = (int) ($sr['id_user_orang_tua'] ?? 0);
        if ($ouid > 0 && !isset($used_ortu_ids[$ouid])) {
            $used_ortu_ids[$ouid] = $sid;
            continue;
        }
        buat_akun_ortu_untuk_santri($conn, $sid, $sr['nama_santri'], $sr['nama_orang_tua'], $sr['no_hp_orang_tua']);
    }
}

// Migrasi otomatis kolom tambahan Rapor Perkembangan Santri (periode_laporan, saran_orang_tua, detail_penilaian_json)
$chk_rpr_col = @mysqli_query($conn, "SHOW COLUMNS FROM `rapor_semester` LIKE 'detail_penilaian_json'");
if ($chk_rpr_col && mysqli_num_rows($chk_rpr_col) === 0) {
    @mysqli_query($conn, "ALTER TABLE `rapor_semester` ADD COLUMN `periode_laporan` VARCHAR(80) DEFAULT NULL AFTER `tahun_ajaran`");
    @mysqli_query($conn, "ALTER TABLE `rapor_semester` ADD COLUMN `saran_orang_tua` TEXT DEFAULT NULL AFTER `catatan_muhaffizh`");
    @mysqli_query($conn, "ALTER TABLE `rapor_semester` ADD COLUMN `detail_penilaian_json` LONGTEXT DEFAULT NULL AFTER `catatan_mudir`");
}

/**
 * Sinkronisasi otomatis perubahan halaman Setoran Ziyadah ke:
 * 1. Progres target_tahfidz terbaru santri (tercapai_halaman, persentase_capaian, status_target)
 * 2. Total hafalan juz pada tabel santri (1 Juz = 20 Halaman)
 */
function sinkron_progres_ziyadah(mysqli $conn, int $santri_id, float $delta_halaman): void
{
    if ($santri_id <= 0 || abs($delta_halaman) < 0.001) {
        return;
    }

    // 1. Update Target Tahfidz terbaru milik santri
    $res_t = mysqli_query($conn, "SELECT id, target_halaman, tercapai_halaman FROM target_tahfidz WHERE santri_id = $santri_id ORDER BY id DESC LIMIT 1");
    if ($res_t && ($rt = mysqli_fetch_assoc($res_t))) {
        $tid       = (int) $rt['id'];
        $tgt_hal   = max(1, (int) $rt['target_halaman']);
        $cap_baru  = max(0, (int) round(((float) $rt['tercapai_halaman']) + $delta_halaman));
        $pct_baru  = min(100.0, round(($cap_baru / $tgt_hal) * 100, 2));
        $st_baru   = $pct_baru >= 100 ? 'Tercapai' : ($pct_baru > 0 ? 'Proses' : 'Belum Tercapai');

        $up_t = mysqli_prepare($conn, "UPDATE target_tahfidz SET tercapai_halaman=?, persentase_capaian=?, status_target=? WHERE id=?");
        if ($up_t) {
            mysqli_stmt_bind_param($up_t, 'idsi', $cap_baru, $pct_baru, $st_baru, $tid);
            mysqli_stmt_execute($up_t);
            mysqli_stmt_close($up_t);
        }
    }

    // 2. Update Total Hafalan Juz santri (1 Juz = 20 Halaman)
    $res_s = mysqli_query($conn, "SELECT total_hafalan_juz FROM santri WHERE id = $santri_id LIMIT 1");
    if ($res_s && ($rs = mysqli_fetch_assoc($res_s))) {
        $juz_baru = max(0.0, min(30.0, round(((float) $rs['total_hafalan_juz']) + ($delta_halaman / 20.0), 1)));
        $up_s = mysqli_prepare($conn, "UPDATE santri SET total_hafalan_juz=? WHERE id=?");
        if ($up_s) {
            mysqli_stmt_bind_param($up_s, 'di', $juz_baru, $santri_id);
            mysqli_stmt_execute($up_s);
            mysqli_stmt_close($up_s);
        }
    }
}
