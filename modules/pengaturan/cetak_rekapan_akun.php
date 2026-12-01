<?php
/**
 * FILE: modules/pengaturan/cetak_rekapan_akun.php
 * Cetak / Ekspor PDF Rekapan Semua Akun & Password SIMS - Rumah Qur'an Qurthuba
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin']);

$lembaga = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM lembaga LIMIT 1")) ?: [
    'nama_lembaga'       => "Rumah Qur'an Qurthuba",
    'alamat'             => 'Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek, Kab. Bandung',
    'telepon'            => '+62 896-3986-8831 (Ust. Dicky)',
    'mudir_pimpinan'     => 'Ustadz Ridwan Kamal',
    'tahun_ajaran_aktif' => '2025/2026',
    'semester_aktif'     => 'Genap',
    'logo'               => 'assets/img/logo-qurthuba.png',
];

function password_display_rekapan(array $u): string {
    $raw = (string) ($u['password'] ?? '');
    // Jika password tersimpan plaintext (bukan hash bcrypt/argon), tampilkan langsung
    if ($raw !== '' && !preg_match('/^\$(2y|2a|2b|argon2)/', $raw)) {
        return $raw;
    }
    $uname = strtolower(trim((string) ($u['username'] ?? '')));
    if ($uname === 'admin' || ($u['role'] ?? '') === 'admin') {
        return 'admin123';
    }
    return '123456';
}

$sql = "
    SELECT u.id, u.username, u.password, u.nama_lengkap, u.role, u.jabatan_label, u.no_hp, u.status_aktif,
           s.nis, s.nama_santri, s.tahun_angkatan, s.kelas_program, s.jilid_tahsin,
           h_s.nama_halaqah AS halaqah_santri,
           GROUP_CONCAT(DISTINCT h_p.nama_halaqah SEPARATOR ', ') AS halaqah_pengajar
    FROM users u
    LEFT JOIN santri s ON s.id_user_orang_tua = u.id AND s.status_santri = 'Aktif'
    LEFT JOIN halaqah h_s ON s.halaqah_id = h_s.id
    LEFT JOIN pengajar p ON p.user_id = u.id
    LEFT JOIN halaqah h_p ON h_p.pengajar_id = p.id
    GROUP BY u.id
    ORDER BY FIELD(u.role, 'admin', 'pengajar', 'orang_tua'), u.id ASC
";
$res = mysqli_query($conn, $sql);
$akun_staff = [];
$akun_ortu  = [];
while ($row = mysqli_fetch_assoc($res)) {
    $row['pw_tampil'] = password_display_rekapan($row);
    if ($row['role'] === 'orang_tua') {
        $akun_ortu[] = $row;
    } else {
        $akun_staff[] = $row;
    }
}

$cnt_total = count($akun_staff) + count($akun_ortu);
$cnt_admin = count(array_filter($akun_staff, fn($x) => $x['role'] === 'admin'));
$cnt_pgj   = count(array_filter($akun_staff, fn($x) => $x['role'] === 'pengajar'));
$cnt_ortu  = count($akun_ortu);

$logo_path = __DIR__ . '/../../' . ($lembaga['logo'] ?: 'assets/img/logo-qurthuba.png');
$logo_src  = '../../' . ($lembaga['logo'] ?: 'assets/img/logo-qurthuba.png');
if (is_file($logo_path)) {
    $mime = mime_content_type($logo_path) ?: 'image/png';
    $logo_src = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logo_path));
}

$bulan_id = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$tgl_cetak = date('j') . ' ' . $bulan_id[(int) date('n')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapan Akun &amp; Password SIMS — <?= e($lembaga['nama_lembaga']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 13mm 13mm 13mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
            background: #eef3f2;
            color: #132624;
            margin: 0;
            padding: 20px;
            font-size: 11.5px;
            line-height: 1.45;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: #0f3d38;
            color: #fff;
            padding: 12px 18px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(15, 61, 56, 0.18);
        }
        .toolbar-title {
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
        }
        .btn-act {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-print {
            background: #c8a252;
            color: #102a27;
        }
        .btn-back {
            background: rgba(255,255,255,0.14);
            color: #fff;
        }
        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #fff;
            padding: 14mm 14mm 15mm 14mm;
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(15, 61, 56, 0.09);
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 11px;
            border-bottom: 2.5px solid #164842;
            margin-bottom: 12px;
        }
        .kop img {
            width: 58px;
            height: 58px;
            object-fit: contain;
        }
        .kop-text {
            flex: 1;
        }
        .kop-sub {
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.9px;
            color: #9e7a2e;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .kop-name {
            font-size: 18px;
            font-weight: 800;
            color: #0f3d38;
            margin: 0;
            line-height: 1.15;
        }
        .kop-addr {
            font-size: 10px;
            color: #4b5e5c;
            margin-top: 3px;
        }
        .kop-meta {
            text-align: right;
            font-size: 10px;
            color: #36504d;
        }
        .kop-badge {
            display: inline-block;
            background: #e9f4f2;
            color: #144d46;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid #c5e0dc;
            margin-bottom: 4px;
        }
        .doc-title-box {
            text-align: center;
            margin: 8px 0 12px 0;
        }
        .doc-title {
            font-size: 14.5px;
            font-weight: 800;
            color: #0f3d38;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin: 0 0 3px 0;
        }
        .doc-subtitle {
            font-size: 10.5px;
            color: #546967;
            margin: 0;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .sum-card {
            border: 1px solid #dce9e7;
            background: #f7fbfa;
            border-radius: 8px;
            padding: 8px 10px;
            text-align: center;
        }
        .sum-num {
            font-size: 16px;
            font-weight: 800;
            color: #0f3d38;
            line-height: 1.1;
        }
        .sum-lbl {
            font-size: 9.5px;
            color: #556b68;
            margin-top: 2px;
            font-weight: 600;
        }
        .section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #144d46;
            color: #fff;
            padding: 6px 11px;
            border-radius: 6px;
            margin: 12px 0 6px 0;
            font-size: 11px;
            font-weight: 700;
        }
        .section-head .sec-count {
            background: rgba(255,255,255,0.18);
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 9.5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        th {
            background: #edf5f4;
            color: #103a35;
            font-weight: 700;
            font-size: 10px;
            text-align: left;
            padding: 6px 7px;
            border: 1px solid #cde0dd;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        td {
            padding: 5.5px 7px;
            border: 1px solid #d9e6e4;
            vertical-align: middle;
            font-size: 10.5px;
        }
        tbody tr:nth-child(even) {
            background: #fafdfc;
        }
        .text-center { text-align: center; }
        .fw-bold { font-weight: 700; }
        .sub-text {
            font-size: 9.2px;
            color: #5f7471;
            display: block;
            margin-top: 1px;
        }
        .code-pill {
            font-family: Consolas, 'Courier New', monospace;
            font-weight: 700;
            font-size: 10.5px;
            background: #eef6f5;
            color: #0e3d38;
            border: 1px solid #c9e1dd;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
        }
        .pw-pill {
            font-family: Consolas, 'Courier New', monospace;
            font-weight: 700;
            font-size: 10.5px;
            background: #fdf6e7;
            color: #7c560b;
            border: 1px solid #ebd4a2;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
        }
        .role-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 9.2px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .role-admin { background: #1e293b; color: #fff; }
        .role-pengajar { background: #dbeafe; color: #1d4ed8; }
        .note-box {
            margin-top: 10px;
            padding: 9px 12px;
            background: #f8fbfa;
            border-left: 3.5px solid #c8a252;
            border-top: 1px solid #e1ecea;
            border-right: 1px solid #e1ecea;
            border-bottom: 1px solid #e1ecea;
            border-radius: 4px;
            font-size: 9.8px;
            color: #3a4f4d;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .note-box ul {
            margin: 4px 0 0 16px;
            padding: 0;
        }
        .note-box li {
            margin-bottom: 2px;
        }
        .sign-row {
            display: flex;
            justify-content: flex-end;
            margin-top: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sign-box {
            width: 210px;
            text-align: center;
            font-size: 10.5px;
        }
        .sign-space {
            height: 46px;
        }
        .sign-name {
            font-weight: 800;
            color: #0f3d38;
            text-decoration: underline;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                max-width: none;
                margin: 0;
                padding: 0;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <div class="toolbar-title">
        <i class="fa-solid fa-file-pdf"></i>
        Rekapan Akun &amp; Password SIMS — <?= e($lembaga['nama_lembaga']) ?>
    </div>
    <div class="toolbar-actions">
        <button type="button" class="btn-act btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
        </button>
        <a href="users.php" class="btn-act btn-back">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="sheet">
    <!-- KOP LEMBAGA -->
    <div class="kop">
        <img src="<?= $logo_src ?>" alt="Logo <?= e($lembaga['nama_lembaga']) ?>">
        <div class="kop-text">
            <div class="kop-sub">Sistem Informasi Manajemen Santri (SIMS)</div>
            <h1 class="kop-name"><?= e($lembaga['nama_lembaga']) ?></h1>
            <div class="kop-addr">
                <?= e($lembaga['alamat']) ?> &bull; Telp/WA: <?= e($lembaga['telepon']) ?>
            </div>
        </div>
        <div class="kop-meta">
            <div class="kop-badge">TA <?= e($lembaga['tahun_ajaran_aktif']) ?> &bull; <?= e($lembaga['semester_aktif']) ?></div>
            <div>Dicetak: <?= e($tgl_cetak) ?></div>
            <div>Sifat: <strong>Internal / Rahasia</strong></div>
        </div>
    </div>

    <div class="doc-title-box">
        <h2 class="doc-title">Rekapan Daftar Akun &amp; Password Pengguna SIMS</h2>
        <p class="doc-subtitle">Daftar resmi kredensial login Administrator, Pengajar Halaqah, dan Orang Tua / Wali Santri (Kebijakan 1 Akun = 1 Anak)</p>
    </div>

    <!-- RINGKASAN -->
    <div class="summary-grid">
        <div class="sum-card">
            <div class="sum-num"><?= $cnt_total ?></div>
            <div class="sum-lbl">Total Akun Aktif</div>
        </div>
        <div class="sum-card">
            <div class="sum-num"><?= $cnt_admin ?></div>
            <div class="sum-lbl">Admin Lembaga</div>
        </div>
        <div class="sum-card">
            <div class="sum-num"><?= $cnt_pgj ?></div>
            <div class="sum-lbl">Pengajar (2 Halaqah)</div>
        </div>
        <div class="sum-card">
            <div class="sum-num"><?= $cnt_ortu ?></div>
            <div class="sum-lbl">Akun Orang Tua (1:1)</div>
        </div>
    </div>

    <!-- BAGIAN 1: ADMIN & PENGAJAR -->
    <div class="section-head">
        <span>A. Akun Administrator &amp; Pengajar Halaqah</span>
        <span class="sec-count"><?= count($akun_staff) ?> Akun</span>
    </div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 82px;">Role</th>
                <th>Nama Lengkap</th>
                <th style="width: 115px;">Username</th>
                <th style="width: 95px;">Password</th>
                <th>Halaqah / Keterangan Akses</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($akun_staff as $st): ?>
            <tr>
                <td class="text-center fw-bold"><?= $no++ ?></td>
                <td>
                    <?php if ($st['role'] === 'admin'): ?>
                        <span class="role-badge role-admin">Admin</span>
                    <?php else: ?>
                        <span class="role-badge role-pengajar">Pengajar</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="fw-bold"><?= e($st['nama_lengkap']) ?></span>
                    <?php if (!empty($st['no_hp'])): ?>
                        <span class="sub-text">HP/WA: <?= e($st['no_hp']) ?></span>
                    <?php endif; ?>
                </td>
                <td><span class="code-pill"><?= e($st['username']) ?></span></td>
                <td><span class="pw-pill"><?= e($st['pw_tampil']) ?></span></td>
                <td>
                    <?php if ($st['role'] === 'admin'): ?>
                        <?= e($st['jabatan_label'] ?: 'Administrator / Pimpinan Lembaga') ?>
                    <?php else: ?>
                        <?= e($st['halaqah_pengajar'] ?: $st['jabatan_label'] ?: 'Pengajar Halaqah') ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- BAGIAN 2: ORANG TUA SANTRI -->
    <div class="section-head">
        <span>B. Akun Orang Tua / Wali Santri Aktif (1 Akun = 1 Anak)</span>
        <span class="sec-count"><?= count($akun_ortu) ?> Akun</span>
    </div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th>Nama Santri &amp; NIS</th>
                <th style="width: 145px;">Halaqah / Program</th>
                <th style="width: 58px;" class="text-center">Angk.</th>
                <th>Nama Akun Wali</th>
                <th style="width: 112px;">Username</th>
                <th style="width: 78px;">Password</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($akun_ortu as $ot): ?>
            <tr>
                <td class="text-center fw-bold"><?= $no++ ?></td>
                <td>
                    <span class="fw-bold"><?= e($ot['nama_santri'] ?: '-') ?></span>
                    <?php if (!empty($ot['nis'])): ?>
                        <span class="sub-text">NIS: <?= e($ot['nis']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?= e($ot['halaqah_santri'] ?: '-') ?>
                    <?php if (!empty($ot['kelas_program'])): ?>
                        <span class="sub-text"><?= e($ot['kelas_program']) ?><?= !empty($ot['jilid_tahsin']) ? ' (' . e($ot['jilid_tahsin']) . ')' : '' ?></span>
                    <?php endif; ?>
                </td>
                <td class="text-center"><?= e($ot['tahun_angkatan'] ?: '-') ?></td>
                <td><?= e($ot['nama_lengkap']) ?></td>
                <td><span class="code-pill"><?= e($ot['username']) ?></span></td>
                <td><span class="pw-pill"><?= e($ot['pw_tampil']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- CATATAN & TANDA TANGAN -->
    <div class="note-box">
        <strong>Catatan Penting Penggunaan Akun:</strong>
        <ul>
            <li>Setiap akun <strong>Orang Tua</strong> terhubung eksklusif ke <strong>1 data santri</strong> untuk menjaga privasi capaian hafalan, tahsin, presensi, mutaba'ah, dan rapor anak.</li>
            <li>Akun <strong>Pengajar</strong> terdiri dari 2 akun sesuai 2 halaqah utama: <code>dicky</code> (Tahsin Dasar / Iqra) dan <code>fatah</code> (Talaqqi Al-Qur'an / Setoran).</li>
            <li>Mohon jaga kerahasiaan dokumen ini. Pengguna disarankan mengganti password awal secara berkala melalui Administrator lembaga.</li>
        </ul>
    </div>

    <div class="sign-row">
        <div class="sign-box">
            <div>Bandung, <?= e($tgl_cetak) ?></div>
            <div>Pimpinan / Mudir <?= e($lembaga['nama_lembaga']) ?></div>
            <div class="sign-space"></div>
            <div class="sign-name"><?= e($lembaga['mudir_pimpinan']) ?></div>
        </div>
    </div>
</div>

</body>
</html>
