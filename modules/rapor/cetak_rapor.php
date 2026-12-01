<?php
/**
 * FILE: modules/rapor/cetak_rapor.php
 * Cetak & Unduh PDF Laporan Perkembangan Santri Berformat Kertas A4
 * Yayasan Islamic Qurthuba Bandung — Rumah Qur'an Qurthuba (SIMS)
 */
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/rapor_helper.php';
cek_login();

$role     = $_SESSION['role'] ?? 'admin';
$user_id  = (int) ($_SESSION['user_id'] ?? 0);
$id_rapor = (int) ($_GET['id'] ?? 1);

// Ambil Data Lembaga
$res_lembaga = mysqli_query($conn, "SELECT * FROM lembaga ORDER BY id ASC LIMIT 1");
$lembaga     = mysqli_fetch_assoc($res_lembaga) ?: [
    'nama_lembaga'   => "Rumah Qur'an Qurthuba",
    'mudir_pimpinan' => 'Ust. Ridwan Kamal',
    'alamat'         => 'Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek',
    'kota'           => 'Kab. Bandung',
    'telepon'        => '081394352631',
];

// Ambil Data Rapor & Santri (Filter Orang Tua jika login sebagai orang_tua)
$where_ortu = ($role === 'orang_tua') ? "AND s.id_user_orang_tua = $user_id AND r.status_publikasi = 'Terbit'" : "";
$sql = "SELECT r.*, s.id AS sid_real, s.nis, s.nama_santri, s.tahun_angkatan, s.jenjang, s.kelas_program,
               s.jilid_tahsin, s.target_juz, s.nama_orang_tua, h.nama_halaqah, p.nama_pengajar
        FROM rapor_semester r
        JOIN santri s ON r.santri_id = s.id
        LEFT JOIN halaqah h ON s.halaqah_id = h.id
        LEFT JOIN pengajar p ON r.pengajar_id = p.id
        WHERE r.id = $id_rapor $where_ortu
        LIMIT 1";
$res   = mysqli_query($conn, $sql);
$rapor = $res ? mysqli_fetch_assoc($res) : null;

if (!$rapor) {
    $res_first = mysqli_query($conn, "
        SELECT r.*, s.id AS sid_real, s.nis, s.nama_santri, s.tahun_angkatan, s.jenjang, s.kelas_program,
               s.jilid_tahsin, s.target_juz, s.nama_orang_tua, h.nama_halaqah, p.nama_pengajar
        FROM rapor_semester r
        JOIN santri s ON r.santri_id = s.id
        LEFT JOIN halaqah h ON s.halaqah_id = h.id
        LEFT JOIN pengajar p ON r.pengajar_id = p.id
        WHERE 1=1 $where_ortu
        ORDER BY r.id ASC LIMIT 1
    ");
    $rapor = $res_first ? mysqli_fetch_assoc($res_first) : null;
}

$back_url = ($role === 'orang_tua') ? base_url('index.php?menu=rapor') : 'rapor.php';

if (!$rapor) {
    die('<div style="font-family:Calibri,sans-serif;padding:48px;text-align:center;">Data laporan perkembangan santri belum tersedia atau belum diterbitkan. Silakan <a href="' . e($back_url) . '">kembali</a>.</div>');
}

// Ambil Riwayat Pelanggaran Santri sebagai fallback Bagian III.B & IV
$sid_santri = (int) $rapor['santri_id'];
$plg_rows   = [];
$res_plg    = mysqli_query($conn, "
    SELECT ps.kronologi, ps.tindakan_pembinaan, jp.nama_pelanggaran
    FROM pelanggaran_santri ps
    LEFT JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
    WHERE ps.santri_id = $sid_santri
    ORDER BY ps.tanggal DESC, ps.id DESC
");
if ($res_plg) {
    while ($rp = mysqli_fetch_assoc($res_plg)) {
        $plg_rows[] = $rp;
    }
}

$detail          = rapor_parse_detail($rapor, $plg_rows);
$periode_tampil  = !empty($rapor['periode_laporan'])
    ? $rapor['periode_laporan']
    : rapor_default_periode($rapor['semester'], $rapor['tahun_ajaran']);

// Nomor Induk Santri (3 digit rapi seperti pada dokumen asli: 006 / 019)
$raw_nis = trim((string) ($rapor['nis'] ?? ''));
if ($raw_nis !== '' && ctype_digit($raw_nis)) {
    $nis_tampil = str_pad($raw_nis, 3, '0', STR_PAD_LEFT);
} elseif ($raw_nis !== '') {
    $nis_tampil = $raw_nis;
} else {
    $nis_tampil = str_pad((string) $sid_santri, 3, '0', STR_PAD_LEFT);
}

// Kelas Halaqah bersih
$raw_halaqah = trim((string) ($rapor['nama_halaqah'] ?? ''));
if (preg_match('/\(([^)]+)\)/', $raw_halaqah, $m_hlq)) {
    $kelas_halaqah = trim($m_hlq[1]);
} elseif ($raw_halaqah !== '') {
    $kelas_halaqah = $raw_halaqah;
} else {
    $kelas_halaqah = $rapor['kelas_program'] ?: 'Reguler Tahfidz';
}

$catatan_musyrif = trim((string) ($rapor['catatan_muhaffizh'] ?? ''));
if ($catatan_musyrif === '') {
    $catatan_musyrif = 'Alhamdulillah ananda ' . $rapor['nama_santri'] . ' menunjukkan potensi dan kesungguhan yang baik dalam menghafal serta memperbaiki bacaan Al-Qur\'an selama halaqah berlangsung.';
}

$saran_ortu = trim((string) ($rapor['saran_orang_tua'] ?? ''));
if ($saran_ortu === '') {
    $saran_ortu = 'Mohon bantuan dan doa dari orang tua/wali ananda ' . $rapor['nama_santri'] . ' agar selalu mengingatkan tentang kewajibannya mengikuti kegiatan pesantren dan menyemangati ananda supaya dapat mencapai target hariannya dengan baik dan maksimal.';
}

$catatan_pimpinan = trim((string) ($rapor['catatan_mudir'] ?? ''));

function format_tgl_cetak_indo(?string $tgl): string
{
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = $tgl ? strtotime($tgl) : time();
    if (!$ts) $ts = time();
    return date('j', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
}

/**
 * Simbol Ceklis Berongga (Hollow Outlined Checkmark) & Silang (X) Persis Dokumen Asli Qurthuba
 */
function simbol_status_qurthuba(string $status): string
{
    if ($status === 'Tercapai') {
        return '<svg class="chk-hollow" width="18" height="18" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-label="Tercapai">'
             . '<path d="M9.2 18.6L3.6 13l2.2-2.2 3.4 3.4 8.9-8.9 2.2 2.2-11.1 11.1z" fill="none" stroke="#111111" stroke-width="1.65" stroke-linejoin="round"/>'
             . '</svg>';
    }
    return '<span class="simbol-silang">X</span>';
}

$logo_url       = logo_lembaga_url();
$safe_file_name = 'Laporan_Perkembangan_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $rapor['nama_santri']) . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $periode_tampil);

/**
 * Fungsi Render Kop Surat Resmi Yayasan Islamic Qurthuba Bandung di Setiap Halaman A4
 */
function render_kop_qurthuba(string $logo_url): void
{
    ?>
    <div class="kop-qurthuba">
        <div class="kop-logo-col">
            <img src="<?= e($logo_url) ?>" alt="Logo Yayasan Islamic Qurthuba Bandung" crossorigin="anonymous">
        </div>
        <div class="kop-text-col">
            <div class="kop-yayasan-nama">Yayasan Islamic Qurthuba Bandung</div>
            <div class="kop-yayasan-alamat">
                Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek<br>
                Kab. Bandung 40394 Telp. 081394352631
            </div>
        </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Perkembangan Santri - <?= e($rapor['nama_santri']) ?> | SIMS Rumah Qur'an Qurthuba</title>
    <link rel="icon" type="image/png" href="<?= e($logo_url) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Carlito: Padanan Metrik Identik Microsoft Calibri untuk Web & PDF -->
    <link href="https://fonts.googleapis.com/css2?family=Carlito:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        body {
            background-color: #cbd5e1;
            font-family: 'Calibri', 'Carlito', 'Segoe UI', Arial, sans-serif;
            color: #111111;
            margin: 0;
            padding: 24px 0 40px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Toolbar Aksi di Atas (Tidak Ikut Tercetak) */
        .toolbar-no-print {
            width: 210mm;
            max-width: 96%;
            margin: 0 auto 18px;
            background: linear-gradient(90deg, #0b2220 0%, #145345 100%);
            color: #ffffff;
            padding: 13px 20px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            box-shadow: 0 6px 18px rgba(11, 34, 32, 0.25);
        }

        /* Container Dokumen Multi-Halaman A4 */
        #dokumenRaporPdf {
            width: 210mm;
            margin: 0 auto;
        }

        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            background: #ffffff;
            padding: 15mm 20mm 16mm;
            margin: 0 auto 22px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.18);
            position: relative;
            box-sizing: border-box;
            page-break-after: always;
            break-after: page;
        }

        .a4-sheet:last-child {
            margin-bottom: 0;
            page-break-after: auto;
            break-after: auto;
        }

        /* Kop Surat Resmi Yayasan Islamic Qurthuba Bandung (Font Serif Times New Roman) */
        .kop-qurthuba {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px;
        }

        .kop-logo-col {
            width: 74px;
            flex-shrink: 0;
            text-align: center;
        }

        .kop-logo-col img {
            width: 68px;
            height: 68px;
            object-fit: contain;
        }

        .kop-text-col {
            flex-grow: 1;
            text-align: center;
            font-family: 'Times New Roman', Times, serif;
            border-bottom: 1.6px solid #111111;
            padding-bottom: 7px;
        }

        .kop-yayasan-nama {
            font-size: 18.5pt;
            font-weight: 700;
            color: #111111;
            line-height: 1.15;
            letter-spacing: 0.2px;
        }

        .kop-yayasan-alamat {
            font-size: 10.5pt;
            font-weight: 400;
            color: #111111;
            line-height: 1.35;
            margin-top: 2px;
        }

        /* Judul Laporan & Biodata Bullet Persis Dokumen Asli */
        .judul-laporan {
            text-align: center;
            font-weight: 700;
            font-size: 11.5pt;
            line-height: 1.55;
            text-transform: uppercase;
            margin-top: 6px;
            margin-bottom: 14px;
            color: #111111;
        }

        .periode-baris {
            font-size: 11pt;
            margin-bottom: 6px;
            color: #111111;
        }

        .biodata-list {
            list-style-type: disc;
            padding-left: 26px;
            margin-bottom: 18px;
            font-size: 11pt;
            line-height: 1.65;
        }

        .biodata-list li {
            margin-bottom: 2px;
        }

        /* Heading Bagian Romawi & Sub-Bagian */
        .bab-heading {
            font-size: 12pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 16px;
            margin-bottom: 10px;
            color: #111111;
            letter-spacing: 0.15px;
        }

        .sub-heading {
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 10px;
            margin-bottom: 8px;
            color: #111111;
        }

        .pemisah-halus {
            border: 0;
            border-top: 1px solid #cbd5e1;
            margin: 18px 0 14px;
        }

        /* Tabel Garis Hitam Tegas & Bersih (Gaya Microsoft Word Qurthuba) */
        .tabel-qurthuba {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10.8pt;
            color: #111111;
        }

        .tabel-qurthuba th,
        .tabel-qurthuba td {
            border: 1px solid #1f2937;
            padding: 9px 12px;
            vertical-align: middle;
        }

        .tabel-qurthuba thead th {
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
            background-color: #ffffff;
            padding: 10px 12px;
            font-size: 10.5pt;
        }

        .tabel-qurthuba td.aspek-teks {
            font-weight: 700;
        }

        .chk-hollow {
            display: inline-block;
            vertical-align: middle;
        }

        .simbol-silang {
            font-weight: 700;
            font-size: 11pt;
            color: #111111;
        }

        /* Paragraf Catatan Musyrif & Saran Orang Tua (Bagian V) */
        .label-catatan {
            font-size: 11pt;
            font-weight: 700;
            margin-top: 12px;
            margin-bottom: 6px;
            color: #111111;
        }

        .isi-catatan {
            font-size: 11pt;
            line-height: 1.75;
            text-align: justify;
            margin-bottom: 14px;
            color: #111111;
            white-space: pre-line;
        }

        .garis-penutup {
            border-bottom: 1.5px solid #111111;
            margin: 18px 0 22px;
        }

        /* Tabel Tanda Tangan Resmi */
        .tabel-ttd {
            width: 100%;
            margin-top: 14px;
            font-size: 10.8pt;
            text-align: center;
            color: #111111;
        }

        .tabel-ttd td {
            vertical-align: top;
            padding: 4px 8px;
        }

        .ruang-ttd {
            height: 64px;
        }

        /* Mode Export PDF Langsung (Menghilangkan Bayangan & Margin Antar Lembar) */
        body.pdf-export-mode {
            background: #ffffff !important;
            padding: 0 !important;
        }
        body.pdf-export-mode .a4-sheet {
            margin: 0 !important;
            box-shadow: none !important;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar-no-print {
                display: none !important;
            }
            #dokumenRaporPdf {
                width: 100%;
            }
            .a4-sheet {
                box-shadow: none;
                margin: 0;
                width: 210mm;
                min-height: 296mm;
                padding: 14mm 19mm 15mm;
            }
        }
    </style>
</head>
<body>

    <!-- TOOLBAR AKSI CETAK & UNDUH PDF -->
    <div class="toolbar-no-print">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= e($logo_url) ?>" alt="Logo" style="width:38px;height:38px;object-fit:contain;background:#fff;border-radius:8px;padding:3px;">
            <div>
                <div class="fw-bold" style="font-size:0.98rem;">Laporan Perkembangan Santri — Rumah Qur'an Qurthuba</div>
                <div class="small text-light opacity-75">
                    <?= e($rapor['nama_santri']) ?> &bull; NIS: <?= e($nis_tampil) ?> &bull; Periode: <?= e($periode_tampil) ?> (3 Halaman A4)
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e($back_url) ?>" class="btn btn-outline-light btn-sm px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
            <button type="button" id="btnUnduhPdfLangsung" class="btn btn-light btn-sm fw-bold text-success px-3">
                <i class="fa-solid fa-file-arrow-down me-1"></i> Unduh PDF Langsung
            </button>
            <button type="button" onclick="window.print()" class="btn btn-warning btn-sm fw-bold text-dark px-3">
                <i class="fa-solid fa-print me-1"></i> Cetak / Simpan PDF (A4)
            </button>
        </div>
    </div>

    <!-- DOKUMEN 3 LEMBAR A4 RESMI -->
    <div id="dokumenRaporPdf">

        <!-- ==================================================================
             HALAMAN 1: KOP, IDENTITAS, BAGIAN I (AL-QUR'AN) & BAGIAN II (CAPAIAN)
             ================================================================== -->
        <section class="a4-sheet">
            <?php render_kop_qurthuba($logo_url); ?>

            <div class="judul-laporan">
                LAPORAN PERKEMBANGAN SANTRI<br>
                RUMAH QUR'AN QURTHUBA
            </div>

            <div class="periode-baris">
                <strong>Periode Laporan :</strong> <?= e($periode_tampil) ?>
            </div>

            <ul class="biodata-list">
                <li><strong>Nama Santri :</strong> <?= e($rapor['nama_santri']) ?></li>
                <li><strong>Nomor Induk Santri :</strong> <?= e($nis_tampil) ?></li>
                <li><strong>Kelas Halaqah :</strong> <?= e($kelas_halaqah) ?></li>
            </ul>

            <div class="bab-heading">I. PENILAIAN PEMBELAJARAN AL-QUR'AN</div>
            <table class="tabel-qurthuba">
                <thead>
                    <tr>
                        <th style="width: 54%;">ASPEK</th>
                        <th style="width: 16%;">NILAI</th>
                        <th style="width: 30%;">STATUS (TERCAPAI/BELUM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detail['quran'] as $item): ?>
                    <tr>
                        <td class="aspek-teks"><?= e($item['label']) ?></td>
                        <td class="text-center"><?= (int) $item['nilai'] ?></td>
                        <td class="text-center"><?= simbol_status_qurthuba($item['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="bab-heading" style="margin-top:18px;">II. CAPAIAN HAFALAN DAN KEHADIRAN HALAQAH</div>
            <table class="tabel-qurthuba">
                <thead>
                    <tr>
                        <th style="width: 54%;">KOMPONEN CAPAIAN &amp; PRESENSI</th>
                        <th style="width: 46%;">CAPAIAN PERIODE INI</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="aspek-teks">Total Akumulasi Hafalan Al-Qur'an</td>
                        <td class="text-center"><strong><?= (float) $rapor['total_hafalan_juz'] ?> Juz</strong> (Target Program: <?= (int) ($rapor['target_juz'] ?: 30) ?> Juz)</td>
                    </tr>
                    <tr>
                        <td class="aspek-teks">Capaian Setoran Ziyadah &amp; Metode Tahsin</td>
                        <td class="text-center"><strong><?= (int) $rapor['capaian_ziyadah_halaman'] ?> Halaman</strong> &bull; <?= e($rapor['jilid_tahsin'] ?: 'Al-Qur\'an') ?></td>
                    </tr>
                    <tr>
                        <td class="aspek-teks">Rekapitulasi Kehadiran Halaqah</td>
                        <td class="text-center">
                            Hadir: <strong><?= (int) $rapor['jumlah_hadir'] ?></strong> &bull;
                            Sakit: <?= (int) $rapor['jumlah_sakit'] ?> &bull;
                            Izin: <?= (int) $rapor['jumlah_izin'] ?> &bull;
                            Alpa: <?= (int) $rapor['jumlah_alpa'] ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- ==================================================================
             HALAMAN 2: KOP & BAGIAN III (A. AKHLAK SANTRI + B. DISIPLIN SANTRI)
             ================================================================== -->
        <section class="a4-sheet">
            <?php render_kop_qurthuba($logo_url); ?>

            <div class="bab-heading" style="margin-top:6px;">III. PENILAIAN AKHLAK DAN DISIPLIN</div>

            <div class="sub-heading">A. AKHLAK SANTRI</div>
            <table class="tabel-qurthuba">
                <thead>
                    <tr>
                        <th style="width: 8%;">NO</th>
                        <th style="width: 57%;">ASPEK PENILAIAN</th>
                        <th style="width: 35%;">PREDIKAT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no_a = 1; foreach ($detail['akhlak'] as $item): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= $no_a++ ?></td>
                        <td class="aspek-teks"><?= e($item['label']) ?></td>
                        <td class="text-center fw-bold"><?= e($item['predikat']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <hr class="pemisah-halus">

            <div class="sub-heading">B. DISIPLIN SANTRI</div>
            <table class="tabel-qurthuba">
                <thead>
                    <tr>
                        <th style="width: 8%;">NO</th>
                        <th style="width: 57%;">JENIS KEDISIPLINAN</th>
                        <th style="width: 35%;">STATUS (TERCAPAI/BELUM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no_d = 1; foreach ($detail['disiplin'] as $item): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= $no_d++ ?></td>
                        <td class="aspek-teks"><?= e($item['label']) ?></td>
                        <td class="text-center"><?= simbol_status_qurthuba($item['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <!-- ==================================================================
             HALAMAN 3: KOP, BAGIAN IV (PELANGGARAN), BAGIAN V (REKOMENDASI) & TTD
             ================================================================== -->
        <section class="a4-sheet">
            <?php render_kop_qurthuba($logo_url); ?>

            <div class="bab-heading" style="margin-top:6px;">IV. CATATAN PELANGGARAN DAN TINDAKAN</div>
            <table class="tabel-qurthuba">
                <thead>
                    <tr>
                        <th style="width: 8%;">NO</th>
                        <th style="width: 40%;">JENIS PELANGGARAN</th>
                        <th style="width: 22%;">TINDAKAN</th>
                        <th style="width: 30%;">PERBAIKAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($detail['pelanggaran'])): ?>
                    <tr>
                        <td class="text-center fw-bold">-</td>
                        <td colspan="3" class="text-center" style="padding:14px 12px;">
                            Alhamdulillah, tidak terdapat catatan pelanggaran pada periode laporan ini.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php $no_p = 1; foreach ($detail['pelanggaran'] as $plg): ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $no_p++ ?></td>
                            <td class="aspek-teks"><?= e($plg['jenis']) ?></td>
                            <td class="fw-bold"><?= e($plg['tindakan']) ?></td>
                            <td class="fw-bold"><?= e($plg['perbaikan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="bab-heading" style="margin-top:22px;">V. KESIMPULAN DAN REKOMENDASI</div>

            <div class="label-catatan">Catatan Musyrif/Musyrifah:</div>
            <div class="isi-catatan"><?= e($catatan_musyrif) ?></div>

            <div class="label-catatan">Saran untuk Orang Tua/Wali:</div>
            <div class="isi-catatan"><?= e($saran_ortu) ?></div>

            <?php if ($catatan_pimpinan !== ''): ?>
                <div class="label-catatan">Pesan Pimpinan Rumah Qur'an Qurthuba:</div>
                <div class="isi-catatan"><?= e($catatan_pimpinan) ?></div>
            <?php endif; ?>

            <div class="garis-penutup"></div>

            <table class="tabel-ttd">
                <tr>
                    <td style="width: 33%;">
                        Mengetahui,<br>Orang Tua / Wali Santri
                        <div class="ruang-ttd"></div>
                        <strong><u>( <?= e($rapor['nama_orang_tua'] ?: '....................................') ?> )</u></strong>
                    </td>
                    <td style="width: 33%;">
                        <br>Musyrif / Musyrifah Halaqah
                        <div class="ruang-ttd"></div>
                        <strong><u><?= e($rapor['nama_pengajar'] ?: '....................................') ?></u></strong>
                    </td>
                    <td style="width: 34%;">
                        <?= e($lembaga['kota'] ?: 'Bandung') ?>, <?= e(format_tgl_cetak_indo($rapor['tanggal_terbit'] ?? null)) ?><br>
                        Pimpinan <?= e($lembaga['nama_lembaga']) ?>
                        <div class="ruang-ttd"></div>
                        <strong><u><?= e($lembaga['mudir_pimpinan'] ?: 'Ust. Ridwan Kamal') ?></u></strong>
                    </td>
                </tr>
            </table>
        </section>

    </div>

    <!-- Library html2pdf.js untuk Unduh File PDF 1-Klik -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnPdf = document.getElementById('btnUnduhPdfLangsung');
        if (!btnPdf) return;

        btnPdf.addEventListener('click', function () {
            if (typeof html2pdf === 'undefined') {
                window.print();
                return;
            }
            const originalHtml = btnPdf.innerHTML;
            btnPdf.disabled = true;
            btnPdf.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyiapkan PDF...';
            document.body.classList.add('pdf-export-mode');

            const element = document.getElementById('dokumenRaporPdf');
            const opt = {
                margin:       0,
                filename:     <?= json_encode($safe_file_name . '.pdf') ?>,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, scrollY: 0 },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak:    { mode: ['css', 'legacy'] }
            };

            html2pdf().set(opt).from(element).save().then(function () {
                document.body.classList.remove('pdf-export-mode');
                btnPdf.disabled = false;
                btnPdf.innerHTML = originalHtml;
            }).catch(function () {
                document.body.classList.remove('pdf-export-mode');
                btnPdf.disabled = false;
                btnPdf.innerHTML = originalHtml;
                window.print();
            });
        });
    });
    </script>
</body>
</html>
