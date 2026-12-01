<?php
/**
 * FILE: includes/portal_orang_tua.php
 * Portal Khusus Orang Tua / Wali Santri (1 Akun = 1 Anak)
 * Rumah Qur'an Qurthuba — Premium, Ramah Orang Tua & Tersinkron Penuh dengan Modul Admin/Pengajar
 */
if (!isset($conn)) {
    require_once __DIR__ . '/../config/koneksi.php';
}
require_once __DIR__ . '/rapor_helper.php';
cek_login();

$user_id      = (int) ($_SESSION['user_id'] ?? 0);
$nama_session = trim((string) ($_SESSION['nama_lengkap'] ?? 'Orang Tua Santri'));
$menu_ortu    = $_GET['menu'] ?? 'beranda';
if (!in_array($menu_ortu, ['beranda', 'hafalan', 'kehadiran', 'ibadah', 'rapor'], true)) {
    $menu_ortu = 'beranda';
}

// Data Lembaga
$res_lbg = mysqli_query($conn, "SELECT * FROM lembaga ORDER BY id ASC LIMIT 1");
$lembaga = ($res_lbg && ($rl = mysqli_fetch_assoc($res_lbg))) ? $rl : [
    'nama_lembaga'       => "Rumah Qur'an Qurthuba",
    'mudir_pimpinan'     => 'Ustadz Ridwan Kamal',
    'telepon'            => '+62 896-3986-8831',
    'kota'               => 'Kab. Bandung',
    'tahun_ajaran_aktif' => '2025/2026',
    'semester_aktif'     => 'Genap',
];

// 1 Akun = 1 Anak: Ambil profil terbaru santri beserta halaqah & pembimbing
$sql_anak = "SELECT s.*, h.nama_halaqah, h.ruangan, p.nama_pengajar, p.no_hp AS hp_pengajar
             FROM santri s
             LEFT JOIN halaqah h ON s.halaqah_id = h.id
             LEFT JOIN pengajar p ON s.pengajar_id = p.id
             WHERE s.id_user_orang_tua = $user_id
             ORDER BY (s.status_santri = 'Aktif') DESC, s.id ASC
             LIMIT 1";
$res_anak = mysqli_query($conn, $sql_anak);
$anak     = $res_anak ? mysqli_fetch_assoc($res_anak) : null;

// Sapaan natural tanpa duplikasi "Bapak/Ibu"
$nama_ortu_raw = ($anak && !empty($anak['nama_orang_tua']) && $anak['nama_orang_tua'] !== '-')
    ? trim($anak['nama_orang_tua'])
    : $nama_session;
if (preg_match('/^(bpk\.?|bapak|ibu|ust\.?|ustadz|ustadzah|h\.|hj\.|orang tua)/i', $nama_ortu_raw)) {
    $sapaan_ortu = $nama_ortu_raw;
} else {
    $sapaan_ortu = 'Bapak/Ibu ' . $nama_ortu_raw;
}

// Helper format tanggal ramah Bahasa Indonesia
function tgl_indo_ramah(?string $tgl): string
{
    if (!$tgl || $tgl === '0000-00-00') {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($tgl);
    if (!$ts) {
        return $tgl;
    }
    return date('j', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
}

// Helper terjemahan predikat ke bahasa mudah dipahami orang tua
function arti_predikat(?string $pred): array
{
    $p = trim((string) $pred);
    return match ($p) {
        'Mumtaz'                                => ['label' => 'Istimewa (Mumtaz)', 'cls' => 'pill-emerald'],
        'Jayyid Jiddan'                         => ['label' => 'Sangat Baik (Jayyid Jiddan)', 'cls' => 'pill-teal'],
        'Jayyid'                                => ['label' => 'Baik (Jayyid)', 'cls' => 'pill-blue'],
        'Lancar'                                => ['label' => 'Lancar & Baik', 'cls' => 'pill-emerald'],
        'Maqbul', 'Kurang Lancar'               => ['label' => 'Cukup Baik', 'cls' => 'pill-amber'],
        'Mengulang', 'Rosib', 'Belum Naik / Mengulang' => ['label' => 'Diulang Agar Lebih Lancar', 'cls' => 'pill-slate'],
        default                                 => ['label' => ($p ?: 'Baik'), 'cls' => 'pill-emerald'],
    };
}

// Helper label komponen ujian tahsin sesuai level (sinkron dengan modules/tahsin/ujian_tahsin.php)
function label_komponen_tahsin(?string $jilid): array
{
    $j = strtolower(trim((string) $jilid));
    if (str_starts_with($j, 'iqra')) {
        return ['Pengenalan Huruf / Makhraj', 'Harakat & Panjang Pendek', 'Kelancaran Baca', 'Ketepatan & Adab'];
    }
    if (str_contains($j, 'pelancaran') || str_contains($j, 'talaqqi')) {
        return ['Makharijul Huruf', 'Hukum Bacaan / Tajwid', 'Mad & Waqaf', 'Kelancaran Tilawah'];
    }
    return ['Makharijul Huruf', 'Shifatul Huruf', 'Ahkamul Huruf', 'Mad & Waqaf'];
}

// Identitas & deteksi jalur program anak (Tahsin Dasar vs Tahfidz Lanjutan)
$sid             = $anak ? (int) $anak['id'] : 0;
$foto_anak       = $anak ? foto_santri_url($anak['foto'] ?? null, $anak['jenis_kelamin'] ?? 'L') : logo_lembaga_url();
$hafalan_juz     = $anak ? (float) $anak['total_hafalan_juz'] : 0.0;
$target_juz      = $anak ? max(1, (int) $anak['target_juz']) : 5;
$persen_hafalan  = min(100, (int) round(($hafalan_juz / $target_juz) * 100));
$is_tahsin_dasar = $anak && (
    stripos((string) ($anak['kategori_halaqah'] ?? ''), 'Tahsin') !== false ||
    stripos((string) ($anak['nama_halaqah'] ?? ''), 'Tahsin') !== false
);

// WhatsApp Pembimbing
$raw_wa = ($anak && !empty($anak['hp_pengajar'])) ? $anak['hp_pengajar'] : ($lembaga['telepon'] ?? '6289639868831');
$wa_num = preg_replace('/[^0-9]/', '', $raw_wa);
if (str_starts_with($wa_num, '0')) {
    $wa_num = '62' . substr($wa_num, 1);
}
$wa_pesan = $anak
    ? rawurlencode("Assalamu'alaikum Ustadz/Pengurus Rumah Qur'an Qurthuba, saya orang tua dari ananda " . $anak['nama_santri'] . " ingin menanyakan perkembangan ananda.")
    : '';
$wa_link = "https://wa.me/{$wa_num}?text={$wa_pesan}";

// Variabel Data Sinkron dari Database
$setoran_terakhir   = null;
$list_ziyadah       = [];
$list_murajaah      = [];
$list_tasmi         = [];
$list_tahsin        = [];
$list_ujian_tahsin  = [];
$target_aktif       = null;

$periode_absen      = $_GET['periode_absen'] ?? 'semua';
if (!in_array($periode_absen, ['semua', '7hari', '30hari', 'bulan'], true)) {
    $periode_absen = 'semua';
}
$rekap_absen        = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'total' => 0, 'persen' => 100];
$list_absen         = [];

$mode_ibadah        = $_GET['mode_ibadah'] ?? 'harian';
if (!in_array($mode_ibadah, ['harian', 'mingguan', 'bulanan'], true)) {
    $mode_ibadah = 'harian';
}
$tgl_ibadah         = $_GET['tgl_ibadah'] ?? date('Y-m-d');
$list_ibadah        = [];
$ibadah_per_kat     = [];
$ibadah_ya          = 0;
$ibadah_uzur        = 0;
$ibadah_tidak       = 0;
$ibadah_belum       = 0;
$rekap_ibadah_periode = [];
$ibadah_periode_persen = 0;
$ibadah_periode_hari   = 0;
$ibadah_periode_label  = '';

$total_poin         = 0;
$list_pelanggaran   = [];
$list_rapor         = [];

if ($sid > 0) {
    // 1. Target Tahfidz Aktif
    $res_tgt = mysqli_query($conn, "SELECT * FROM target_tahfidz WHERE santri_id = $sid ORDER BY id DESC LIMIT 1");
    if ($res_tgt) {
        $target_aktif = mysqli_fetch_assoc($res_tgt);
    }

    // 2. Setoran Tahfidz (Ziyadah & Muraja'ah)
    $latest_tahfidz = null;
    $res_st = mysqli_query($conn, "SELECT st.*, p.nama_pengajar FROM setoran_tahfidz st LEFT JOIN pengajar p ON st.pengajar_id = p.id WHERE st.santri_id = $sid ORDER BY st.tanggal DESC, st.id DESC LIMIT 25");
    if ($res_st) {
        while ($r = mysqli_fetch_assoc($res_st)) {
            if ($latest_tahfidz === null) {
                $latest_tahfidz = $r;
            }
            if ($r['jenis_setoran'] === 'Murajaah') {
                $list_murajaah[] = $r;
            } else {
                $list_ziyadah[] = $r;
            }
        }
    }

    // 3. Ujian Evaluasi 10 Hal / Tasmi'
    $res_ut = mysqli_query($conn, "SELECT ut.*, p.nama_pengajar FROM ujian_tasmi ut LEFT JOIN pengajar p ON ut.penguji_id = p.id WHERE ut.santri_id = $sid ORDER BY ut.tanggal_ujian DESC, ut.id DESC LIMIT 10");
    if ($res_ut) {
        while ($r = mysqli_fetch_assoc($res_ut)) {
            $list_tasmi[] = $r;
        }
    }

    // 4. Setoran Tahsin (Iqra / Al-Qur'an / Tajwid)
    $latest_tahsin = null;
    $res_ths = mysqli_query($conn, "SELECT th.*, p.nama_pengajar FROM setoran_tahsin th LEFT JOIN pengajar p ON th.pengajar_id = p.id WHERE th.santri_id = $sid ORDER BY th.tanggal DESC, th.id DESC LIMIT 20");
    if ($res_ths) {
        while ($r = mysqli_fetch_assoc($res_ths)) {
            $list_tahsin[] = $r;
            if ($latest_tahsin === null) {
                $latest_tahsin = [
                    'tanggal'       => $r['tanggal'],
                    'jenis_setoran' => 'Tahsin (' . $r['metode_jilid'] . ')',
                    'surah_awal'    => $r['metode_jilid'] . ' Hal. ' . $r['halaman'] . (!empty($r['baris']) ? ' (' . $r['baris'] . ')' : ''),
                    'ayat_awal'     => '',
                    'ayat_akhir'    => '',
                    'predikat'      => $r['predikat'],
                    'nama_pengajar' => $r['nama_pengajar'],
                    'catatan'       => $r['catatan'],
                ];
            }
        }
    }

    // Pilih setoran terakhir yang paling baru berdasarkan tanggal (sinkron Tahfidz & Tahsin)
    if ($latest_tahfidz && $latest_tahsin) {
        $setoran_terakhir = (strtotime($latest_tahsin['tanggal']) >= strtotime($latest_tahfidz['tanggal']))
            ? $latest_tahsin
            : $latest_tahfidz;
    } else {
        $setoran_terakhir = $latest_tahfidz ?: $latest_tahsin;
    }

    // 5. Ujian Kenaikan Jilid / Tahsin (Sinkron penuh dengan modules/tahsin/ujian_tahsin.php)
    $res_uth = mysqli_query($conn, "SELECT ut.*, p.nama_pengajar FROM ujian_tahsin ut LEFT JOIN pengajar p ON ut.penguji_id = p.id WHERE ut.santri_id = $sid ORDER BY ut.tanggal_ujian DESC, ut.id DESC LIMIT 10");
    if ($res_uth) {
        while ($r = mysqli_fetch_assoc($res_uth)) {
            $list_ujian_tahsin[] = $r;
        }
    }

    // 6. Presensi Halaqah (dengan filter periode & nama pengajar)
    $where_abs_tgl = '';
    if ($periode_absen === '7hari') {
        $where_abs_tgl = "AND ph.tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)";
    } elseif ($periode_absen === '30hari') {
        $where_abs_tgl = "AND ph.tanggal >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)";
    } elseif ($periode_absen === 'bulan') {
        $where_abs_tgl = "AND DATE_FORMAT(ph.tanggal, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
    }

    $res_rk_abs = mysqli_query($conn, "
        SELECT
            SUM(CASE WHEN ph.status_kehadiran='Hadir' THEN 1 ELSE 0 END) AS hadir,
            SUM(CASE WHEN ph.status_kehadiran='Sakit' THEN 1 ELSE 0 END) AS sakit,
            SUM(CASE WHEN ph.status_kehadiran='Izin'  THEN 1 ELSE 0 END) AS izin,
            SUM(CASE WHEN ph.status_kehadiran='Alpa'  THEN 1 ELSE 0 END) AS alpa,
            COUNT(*) AS total
        FROM presensi_halaqah ph
        WHERE ph.santri_id = $sid $where_abs_tgl
    ");
    if ($res_rk_abs && ($rka = mysqli_fetch_assoc($res_rk_abs))) {
        $tot_a = (int) $rka['total'];
        $hdr_a = (int) $rka['hadir'];
        $rekap_absen = [
            'hadir'  => $hdr_a,
            'sakit'  => (int) $rka['sakit'],
            'izin'   => (int) $rka['izin'],
            'alpa'   => (int) $rka['alpa'],
            'total'  => $tot_a,
            'persen' => $tot_a > 0 ? (int) round(($hdr_a / $tot_a) * 100) : 100,
        ];
    }

    $res_la = mysqli_query($conn, "
        SELECT ph.*, p.nama_pengajar
        FROM presensi_halaqah ph
        LEFT JOIN pengajar p ON ph.pengajar_id = p.id
        WHERE ph.santri_id = $sid $where_abs_tgl
        ORDER BY ph.tanggal DESC, ph.id DESC
        LIMIT 35
    ");
    if ($res_la) {
        while ($r = mysqli_fetch_assoc($res_la)) {
            $list_absen[] = $r;
        }
    }

    // 7. Mutaba'ah Yaumiyah (FIXED: master_mutabaah_id & keterangan — Sinkron 21 Amalan & Rekap Harian/Mingguan/Bulanan)
    if (!isset($_GET['tgl_ibadah'])) {
        $res_last_mtb = mysqli_query($conn, "SELECT MAX(tanggal) AS tgl_akhir FROM mutabaah_santri WHERE santri_id = $sid");
        if ($res_last_mtb && ($rlm = mysqli_fetch_assoc($res_last_mtb)) && !empty($rlm['tgl_akhir'])) {
            $tgl_ibadah = $rlm['tgl_akhir'];
        }
    }
    $esc_tgl_ibd = mysqli_real_escape_string($conn, $tgl_ibadah);
    $res_mtb = mysqli_query($conn, "
        SELECT mm.id AS master_id, mm.nama_amalan, mm.kategori, mm.target_harian,
               ms.status_pelaksanaan, ms.keterangan, ms.diinput_oleh
        FROM master_mutabaah mm
        LEFT JOIN mutabaah_santri ms
               ON (ms.master_mutabaah_id = mm.id AND ms.santri_id = $sid AND ms.tanggal = '$esc_tgl_ibd')
        WHERE mm.status_aktif = 'Aktif'
        ORDER BY FIELD(mm.kategori, 'Ibadah Wajib', 'Ibadah Sunnah', 'Tilawah & Dzikir', 'Adab & Akhlak'), mm.id ASC
    ");
    if ($res_mtb) {
        while ($r = mysqli_fetch_assoc($res_mtb)) {
            $st = $r['status_pelaksanaan'] ?? '';
            if ($st === 'Ya') {
                $ibadah_ya++;
            } elseif ($st === 'Uzur') {
                $ibadah_uzur++;
            } elseif ($st === 'Tidak') {
                $ibadah_tidak++;
            } else {
                $ibadah_belum++;
            }
            $list_ibadah[] = $r;
            $kat = $r['kategori'] ?: 'Lainnya';
            $ibadah_per_kat[$kat][] = $r;
        }
    }

    // Rekap Mutaba'ah Mingguan / Bulanan
    if ($mode_ibadah === 'mingguan' || $mode_ibadah === 'bulanan') {
        if ($mode_ibadah === 'mingguan') {
            $tgl_mulai_ib = date('Y-m-d', strtotime($tgl_ibadah . ' -6 days'));
            $tgl_akhir_ib = $tgl_ibadah;
            $ibadah_periode_label = tgl_indo_ramah($tgl_mulai_ib) . ' - ' . tgl_indo_ramah($tgl_akhir_ib) . ' (7 Hari)';
        } else {
            $tgl_mulai_ib = date('Y-m-01', strtotime($tgl_ibadah));
            $tgl_akhir_ib = date('Y-m-t', strtotime($tgl_ibadah));
            $bulan_nama = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            $ts_b = strtotime($tgl_ibadah);
            $ibadah_periode_label = ($bulan_nama[(int) date('n', $ts_b)] ?? '') . ' ' . date('Y', $ts_b) . ' (Bulanan)';
        }
        $esc_m = mysqli_real_escape_string($conn, $tgl_mulai_ib);
        $esc_a = mysqli_real_escape_string($conn, $tgl_akhir_ib);

        $res_hc = mysqli_query($conn, "SELECT COUNT(DISTINCT tanggal) AS jml_hari FROM mutabaah_santri WHERE santri_id = $sid AND tanggal BETWEEN '$esc_m' AND '$esc_a'");
        if ($res_hc && ($rhc = mysqli_fetch_assoc($res_hc))) {
            $ibadah_periode_hari = (int) $rhc['jml_hari'];
        }

        $res_rp = mysqli_query($conn, "
            SELECT mm.id AS master_id, mm.nama_amalan, mm.kategori, mm.target_harian,
                   SUM(CASE WHEN ms.status_pelaksanaan = 'Ya' THEN 1 ELSE 0 END) AS jml_ya,
                   SUM(CASE WHEN ms.status_pelaksanaan = 'Uzur' THEN 1 ELSE 0 END) AS jml_uzur,
                   SUM(CASE WHEN ms.status_pelaksanaan = 'Tidak' THEN 1 ELSE 0 END) AS jml_tidak,
                   COUNT(ms.id) AS jml_catat
            FROM master_mutabaah mm
            LEFT JOIN mutabaah_santri ms
                   ON (ms.master_mutabaah_id = mm.id AND ms.santri_id = $sid AND ms.tanggal BETWEEN '$esc_m' AND '$esc_a')
            WHERE mm.status_aktif = 'Aktif'
            GROUP BY mm.id
            ORDER BY FIELD(mm.kategori, 'Ibadah Wajib', 'Ibadah Sunnah', 'Tilawah & Dzikir', 'Adab & Akhlak'), mm.id ASC
        ");
        $sum_ya_all = 0;
        $sum_tot_all = 0;
        if ($res_rp) {
            while ($r = mysqli_fetch_assoc($res_rp)) {
                $sum_ya_all  += (int) $r['jml_ya'];
                $sum_tot_all += (int) $r['jml_catat'];
                $rekap_ibadah_periode[] = $r;
            }
        }
        $ibadah_periode_persen = $sum_tot_all > 0 ? (int) round(($sum_ya_all / $sum_tot_all) * 100) : 0;
    }

    // 8. Pelanggaran & Poin Kedisiplinan (FIXED: pelapor_id & tindakan_pembinaan)
    $res_plg = mysqli_query($conn, "
        SELECT ps.*, jp.nama_pelanggaran, jp.kategori, p.nama_pengajar AS nama_pelapor
        FROM pelanggaran_santri ps
        LEFT JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
        LEFT JOIN pengajar p ON ps.pelapor_id = p.id
        WHERE ps.santri_id = $sid
        ORDER BY ps.tanggal DESC, ps.id DESC
    ");
    if ($res_plg) {
        while ($r = mysqli_fetch_assoc($res_plg)) {
            $total_poin += (int) $r['poin_saat_itu'];
            $list_pelanggaran[] = $r;
        }
    }

    // 9. Rapor Semester Terbit (dengan pembersih periode bebas mojibake)
    $res_rpr = mysqli_query($conn, "
        SELECT r.*, p.nama_pengajar
        FROM rapor_semester r
        LEFT JOIN pengajar p ON r.pengajar_id = p.id
        WHERE r.santri_id = $sid AND r.status_publikasi = 'Terbit'
        ORDER BY r.id DESC
    ");
    if ($res_rpr) {
        while ($r = mysqli_fetch_assoc($res_rpr)) {
            $r['periode_bersih'] = rapor_bersih_periode($r['periode_laporan'] ?? '', $r['semester'], $r['tahun_ajaran']);
            $list_rapor[] = $r;
        }
    }
}

// Status Sikap & Kedisiplinan
if ($total_poin >= 50) {
    $info_sikap = [
        'judul' => 'Perlu Perhatian Khusus (Kartu Merah)',
        'pesan' => 'Mohon Bapak/Ibu berkenan berkomunikasi dengan pembimbing terkait evaluasi pembinaan ananda.',
        'bg'    => '#fef2f2', 'border' => '#fecaca', 'teks' => '#991b1b', 'icon' => 'fa-circle-exclamation'
    ];
} elseif ($total_poin >= 30) {
    $info_sikap = [
        'judul' => 'Dalam Pembinaan Disiplin (Kartu Kuning)',
        'pesan' => 'Ananda sedang dalam pendampingan agar lebih tertib mengikuti aturan pesantren.',
        'bg'    => '#fffbeb', 'border' => '#fde68a', 'teks' => '#92400e', 'icon' => 'fa-triangle-exclamation'
    ];
} elseif ($total_poin >= 15) {
    $info_sikap = [
        'judul' => 'Cukup Baik (Ada Pengingat Lisan)',
        'pesan' => 'Secara umum baik, terdapat pengingat ringan ketertiban harian.',
        'bg'    => '#eff6ff', 'border' => '#bfdbfe', 'teks' => '#1e40af', 'icon' => 'fa-circle-info'
    ];
} else {
    $info_sikap = [
        'judul' => 'Baik & Tertib',
        'pesan' => 'Alhamdulillah, ananda mengikuti kegiatan dan aturan pesantren dengan sangat baik.',
        'bg'    => '#ecfdf5', 'border' => '#a7f3d0', 'teks' => '#065f46', 'icon' => 'fa-shield-heart'
    ];
}

// Helper persentase ibadah hari ini
$total_amalan_aktif = count($list_ibadah);
$persen_ibadah_hari = $total_amalan_aktif > 0 ? (int) round(($ibadah_ya / $total_amalan_aktif) * 100) : 0;

// Format identitas santri
$is_aktif_santri = $anak && (($anak['status_santri'] ?? 'Aktif') === 'Aktif');
$nis_tampil      = $anak ? (trim((string) ($anak['nis'] ?? '')) ?: '-') : '-';
$label_kelompok  = $anak ? ($anak['nama_halaqah'] ?: ($anak['kelas_program'] ?: ($anak['kelompok_musyrif'] ?: '-'))) : '-';
$level_tahsin    = $anak ? (trim((string) ($anak['jilid_tahsin'] ?? '')) ?: ($is_tahsin_dasar ? 'Tahsin Dasar' : "Al-Qur'an / Talaqqi")) : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Orang Tua — SIMS <?= e($lembaga['nama_lembaga']) ?></title>
    <link rel="icon" type="image/png" href="<?= e(logo_lembaga_url()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --rq-deep: #0f3d38;
            --rq-teal: #175750;
            --rq-teal-soft: #eaf4f2;
            --rq-gold: #c8a252;
            --rq-gold-soft: #fbf6ea;
            --rq-surface: #f4f7f6;
            --rq-card: #ffffff;
            --rq-border: #dfeae8;
            --rq-text: #102422;
            --rq-muted: #586e6b;
            --base-size: 16px;
        }
        html {
            font-size: var(--base-size);
            scroll-behavior: smooth;
        }
        html.font-besar {
            --base-size: 18.5px;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--rq-surface);
            color: var(--rq-text);
            padding-bottom: 92px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            letter-spacing: -0.015em;
        }
        @media (min-width: 768px) {
            body { padding-bottom: 48px; }
        }

        /* Top Navbar */
        .ortu-navbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--rq-border);
            position: sticky;
            top: 0;
            z-index: 1030;
            padding: 12px 0;
        }
        .brand-logo-wrap {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #fff;
            border: 1.5px solid var(--rq-border);
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(15, 61, 56, 0.06);
        }
        .brand-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .btn-font-toggle {
            background: #fff;
            border: 1px solid var(--rq-border);
            color: var(--rq-deep);
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-font-toggle:hover {
            background: var(--rq-teal-soft);
            border-color: #b7d4cf;
        }
        .btn-font-toggle.aktif {
            background: var(--rq-deep);
            color: #fff;
            border-color: var(--rq-deep);
        }
        .btn-logout-ortu {
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Main Container */
        .ortu-wrap {
            max-width: 1040px;
            margin: 0 auto;
            padding: 22px 16px 0 16px;
        }

        /* Premium Child Hero Card */
        .hero-santri-card {
            background: var(--rq-card);
            border-radius: 20px;
            border: 1px solid var(--rq-border);
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(15, 61, 56, 0.06);
            margin-bottom: 20px;
        }
        .hero-ribbon {
            background: linear-gradient(125deg, #0c332e 0%, #164f48 65%, #1d645b 100%);
            color: #fff;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 3px solid var(--rq-gold);
        }
        .hero-sapaan {
            font-size: 0.94rem;
            color: rgba(255, 255, 255, 0.92);
        }
        .hero-sapaan strong {
            color: #fde68a;
            font-weight: 700;
        }
        .hero-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #fff;
            padding: 5px 13px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #4ade80;
            box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.28);
        }
        .status-dot.non-aktif {
            background: #f87171;
            box-shadow: 0 0 0 3px rgba(248, 113, 113, 0.28);
        }
        .hero-body {
            padding: 22px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .hero-left {
            display: flex;
            align-items: center;
            gap: 18px;
            flex: 1;
            min-width: 260px;
        }
        .pas-foto-frame {
            width: 86px;
            height: 102px;
            border-radius: 14px;
            overflow: hidden;
            border: 2.5px solid #d6e6e3;
            background: var(--rq-teal-soft);
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(15, 61, 56, 0.1);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .pas-foto-frame:hover {
            transform: translateY(-2px);
            border-color: var(--rq-gold);
        }
        .pas-foto-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .hero-nis {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--rq-muted);
            margin-bottom: 3px;
        }
        .hero-name {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--rq-deep);
            margin: 0 0 12px 0;
            line-height: 1.2;
        }
        .hero-meta-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 14px 26px;
        }
        .meta-lbl {
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--rq-muted);
            font-weight: 600;
        }
        .meta-val {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--rq-text);
        }
        .btn-wa-pembimbing {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 11px 18px;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            box-shadow: 0 6px 16px rgba(22, 163, 74, 0.24);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .btn-wa-pembimbing:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(22, 163, 74, 0.32);
        }

        /* Desktop/Tablet Segmented Menu */
        .menu-ortu-bar {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            background: #fff;
            padding: 8px;
            border-radius: 16px;
            border: 1px solid var(--rq-border);
            box-shadow: 0 4px 14px rgba(15, 61, 56, 0.04);
            margin-bottom: 22px;
        }
        .menu-ortu-tab {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 12px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--rq-muted);
            font-weight: 700;
            font-size: 0.9rem;
            transition: all 0.2s ease;
            position: relative;
        }
        .menu-ortu-tab:hover {
            background: var(--rq-teal-soft);
            color: var(--rq-deep);
        }
        .menu-ortu-tab.active {
            background: var(--rq-deep);
            color: #fff;
            box-shadow: 0 6px 16px rgba(15, 61, 56, 0.2);
        }
        .menu-ortu-tab.active i {
            color: #fde68a;
        }
        .tab-count-dot {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            background: var(--rq-gold);
            color: #102422;
        }
        @media (max-width: 767.98px) {
            .menu-ortu-bar { display: none; }
            .hero-body { padding: 18px; }
            .hero-name { font-size: 1.25rem; }
        }

        /* Clean Premium Cards */
        .ortu-card {
            background: var(--rq-card);
            border: 1px solid var(--rq-border);
            border-radius: 18px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 4px 16px rgba(15, 61, 56, 0.035);
        }
        .ortu-card-title {
            font-size: 1.12rem;
            font-weight: 800;
            color: var(--rq-deep);
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .ortu-card-title i {
            color: var(--rq-teal);
        }
        .ortu-stat-box {
            background: var(--rq-card);
            border: 1px solid var(--rq-border);
            border-radius: 16px;
            padding: 20px;
            height: 100%;
            box-shadow: 0 4px 14px rgba(15, 61, 56, 0.03);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .ortu-stat-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 61, 56, 0.06);
        }
        .stat-icon-tile {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            margin-bottom: 12px;
        }
        .tile-emerald { background: #e8f5f1; color: #0f5132; }
        .tile-gold    { background: #fdf5e3; color: #9a6b12; }
        .tile-blue    { background: #e8f1fd; color: #1d4ed8; }
        .tile-teal    { background: #e7f4f4; color: #175750; }
        .ortu-stat-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--rq-muted);
            margin-bottom: 4px;
        }
        .ortu-stat-angka {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--rq-deep);
            line-height: 1.2;
        }

        /* Timeline / List Items */
        .riwayat-item {
            background: #fbfdfc;
            border: 1px solid #e6efed;
            border-radius: 14px;
            padding: 15px 16px;
            margin-bottom: 10px;
            transition: border-color 0.18s ease;
        }
        .riwayat-item:last-child {
            margin-bottom: 0;
        }
        .riwayat-item:hover {
            border-color: #bdd6d1;
        }

        /* Soft Semantic Pills */
        .pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
        }
        .pill-emerald { background: #e6f7ef; color: #0c6b43; border: 1px solid #b9e8d2; }
        .pill-teal    { background: #e6f3f2; color: #11534c; border: 1px solid #bcdad7; }
        .pill-blue    { background: #e8f1ff; color: #1d4ed8; border: 1px solid #c3d9ff; }
        .pill-amber   { background: #fef6e4; color: #9a5b08; border: 1px solid #f7dc9c; }
        .pill-rose    { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .pill-slate   { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

        /* Buttons */
        .btn-rq-primary {
            background: linear-gradient(135deg, #0f3d38 0%, #1a5e56 100%);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            box-shadow: 0 6px 16px rgba(15, 61, 56, 0.18);
        }
        .btn-rq-primary:hover {
            color: #fff;
            background: linear-gradient(135deg, #0c312d 0%, #144d46 100%);
        }
        .btn-rq-outline {
            background: #fff;
            color: var(--rq-deep);
            border: 1.5px solid #bdd4d0;
            border-radius: 12px;
            font-weight: 700;
        }
        .btn-rq-outline:hover {
            background: var(--rq-teal-soft);
            color: var(--rq-deep);
            border-color: var(--rq-teal);
        }

        /* Filter Pill Bar */
        .filter-pill-group {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 6px;
            background: #f0f5f4;
            padding: 4px;
            border-radius: 12px;
        }
        .filter-pill-link {
            padding: 6px 13px;
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--rq-muted);
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .filter-pill-link.active {
            background: var(--rq-deep);
            color: #fff;
            box-shadow: 0 2px 8px rgba(15, 61, 56, 0.16);
        }

        /* Mutaba'ah Category Block */
        .mtb-kat-head {
            background: var(--rq-teal-soft);
            color: var(--rq-deep);
            font-weight: 800;
            font-size: 0.88rem;
            padding: 8px 14px;
            border-radius: 10px;
            margin-top: 14px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .mtb-kat-head:first-child {
            margin-top: 0;
        }

        /* Rapor Executive Card */
        .rapor-item-card {
            background: #fcfefd;
            border: 1.5px solid #d4e4e1;
            border-radius: 18px;
            padding: 22px;
            margin-bottom: 18px;
        }
        .rapor-item-card:last-child {
            margin-bottom: 0;
        }
        .rapor-metric-box {
            background: #fff;
            border: 1px solid #e1ecea;
            border-radius: 14px;
            padding: 14px 12px;
            height: 100%;
        }

        /* Mobile Bottom Nav */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            border-top: 1px solid var(--rq-border);
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            padding: 8px 4px calc(8px + env(safe-area-inset-bottom));
            z-index: 1040;
            box-shadow: 0 -6px 22px rgba(15, 61, 56, 0.08);
        }
        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            text-decoration: none;
            color: var(--rq-muted);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 4px 2px;
            border-radius: 10px;
        }
        .mobile-nav-item i {
            font-size: 1.15rem;
        }
        .mobile-nav-item.active {
            color: var(--rq-deep);
            background: var(--rq-teal-soft);
        }
        @media (min-width: 768px) {
            .mobile-bottom-nav { display: none; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR ATAS -->
    <header class="ortu-navbar">
        <div class="ortu-wrap py-0 d-flex justify-content-between align-items-center gap-2">
            <a href="index.php?menu=beranda" class="d-flex align-items-center gap-3 text-decoration-none">
                <div class="brand-logo-wrap">
                    <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo <?= e($lembaga['nama_lembaga']) ?>">
                </div>
                <div class="lh-sm">
                    <div class="fw-bold" style="color:var(--rq-deep);font-size:1.05rem;"><?= e($lembaga['nama_lembaga']) ?></div>
                    <div style="color:var(--rq-muted);font-size:0.78rem;font-weight:600;">Portal Monitoring Orang Tua &bull; TA <?= e($lembaga['tahun_ajaran_aktif'] ?? '2025/2026') ?></div>
                </div>
            </a>

            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnPerbesarTeks" class="btn-font-toggle" title="Perbesar ukuran tulisan agar lebih nyaman dibaca">
                    <i class="fa-solid fa-text-height"></i>
                    <span id="lblUkuranTeks" class="d-none d-sm-inline">Perbesar Tulisan</span>
                </button>
                <a href="logout.php" class="btn btn-outline-danger btn-logout-ortu">
                    <i class="fa-solid fa-right-from-bracket me-1"></i>
                    <span class="d-none d-sm-inline">Keluar</span>
                </a>
            </div>
        </div>
    </header>

    <main class="ortu-wrap">

        <?php if (!$anak): ?>
            <div class="ortu-card text-center py-5">
                <div class="mb-3"><i class="fa-solid fa-user-clock fa-3x" style="color:var(--rq-gold);"></i></div>
                <h5 class="fw-bold mb-2">Data Putra/Putri Belum Terhubung</h5>
                <p class="text-muted mb-4">Akun Anda belum terhubung dengan data santri. Mohon hubungi Admin <?= e($lembaga['nama_lembaga']) ?> untuk menghubungkan akun ini.</p>
                <a href="<?= e($wa_link) ?>" target="_blank" class="btn-wa-pembimbing">
                    <i class="fa-brands fa-whatsapp"></i> Hubungi Admin Pesantren
                </a>
            </div>
        <?php else: ?>

            <!-- KARTU HERO IDENTITAS ANAK -->
            <section class="hero-santri-card">
                <div class="hero-ribbon">
                    <div class="hero-sapaan">
                        Assalamu'alaikum, <strong><?= e($sapaan_ortu) ?></strong>
                    </div>
                    <div class="hero-status-pill">
                        <span class="status-dot <?= $is_aktif_santri ? '' : 'non-aktif' ?>"></span>
                        <span>Santri <?= e($anak['status_santri']) ?></span>
                    </div>
                </div>

                <div class="hero-body">
                    <div class="hero-left">
                        <div class="text-center">
                            <div class="pas-foto-frame" data-bs-toggle="modal" data-bs-target="#modalLihatFotoAnak" title="Klik untuk memperbesar pas foto">
                                <img src="<?= e($foto_anak) ?>" alt="Pas Foto <?= e($anak['nama_santri']) ?>">
                            </div>
                            <div style="font-size:0.7rem;color:var(--rq-muted);margin-top:4px;font-weight:600;">Klik foto</div>
                        </div>

                        <div>
                            <div class="hero-nis">
                                NIS <?= e($nis_tampil) ?> &bull; <?= e($is_tahsin_dasar ? 'Program Tahsin Dasar' : 'Program Tahfidz / Talaqqi') ?>
                            </div>
                            <h1 class="hero-name"><?= e($anak['nama_santri']) ?></h1>
                            <div class="hero-meta-grid">
                                <div>
                                    <div class="meta-lbl">Jenjang &amp; Angkatan</div>
                                    <div class="meta-val"><?= e($anak['jenjang'] ?: '-') ?> &middot; <?= e($anak['tahun_angkatan'] ?: '-') ?></div>
                                </div>
                                <div>
                                    <div class="meta-lbl">Halaqah &amp; Level</div>
                                    <div class="meta-val"><?= e($label_kelompok) ?><?= $is_tahsin_dasar ? ' (' . e($level_tahsin) . ')' : '' ?></div>
                                </div>
                                <div>
                                    <div class="meta-lbl">Ustadz Pembimbing</div>
                                    <div class="meta-val"><?= e($anak['nama_pengajar'] ?? 'Musyrif Halaqah') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-md-end">
                        <a href="<?= e($wa_link) ?>" target="_blank" class="btn-wa-pembimbing">
                            <i class="fa-brands fa-whatsapp fs-5"></i>
                            <span>Hubungi Pembimbing</span>
                        </a>
                        <div style="font-size:0.76rem;color:var(--rq-muted);margin-top:5px;">Tanya perkembangan via WhatsApp</div>
                    </div>
                </div>
            </section>

            <!-- 5 MENU UTAMA (DESKTOP / TABLET) -->
            <nav class="menu-ortu-bar" aria-label="Menu Utama Orang Tua">
                <a href="index.php?menu=beranda" class="menu-ortu-tab <?= $menu_ortu === 'beranda' ? 'active' : '' ?>">
                    <i class="fa-solid fa-house"></i>
                    <span>Ringkasan</span>
                </a>
                <a href="index.php?menu=hafalan" class="menu-ortu-tab <?= $menu_ortu === 'hafalan' ? 'active' : '' ?>">
                    <i class="fa-solid fa-book-quran"></i>
                    <span><?= $is_tahsin_dasar ? 'Tahsin & Mengaji' : 'Hafalan & Mengaji' ?></span>
                </a>
                <a href="index.php?menu=kehadiran" class="menu-ortu-tab <?= $menu_ortu === 'kehadiran' ? 'active' : '' ?>">
                    <i class="fa-regular fa-calendar-check"></i>
                    <span>Kehadiran</span>
                </a>
                <a href="index.php?menu=ibadah" class="menu-ortu-tab <?= $menu_ortu === 'ibadah' ? 'active' : '' ?>">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Ibadah &amp; Sikap</span>
                </a>
                <a href="index.php?menu=rapor" class="menu-ortu-tab <?= $menu_ortu === 'rapor' ? 'active' : '' ?>">
                    <i class="fa-regular fa-file-lines"></i>
                    <span>Rapor</span>
                    <?php if (count($list_rapor) > 0): ?>
                        <span class="tab-count-dot"><?= count($list_rapor) ?></span>
                    <?php endif; ?>
                </a>
            </nav>

            <!-- ==============================================================
                 MENU 1: RINGKASAN PERKEMBANGAN ANAK
                 ============================================================== -->
            <?php if ($menu_ortu === 'beranda'): ?>

                <!-- Kabar Mengaji Terakhir -->
                <div class="ortu-card" style="border-left: 4.5px solid var(--rq-gold); background: linear-gradient(to right, #fffdf8 0%, #ffffff 35%);">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="fw-bold d-flex align-items-center gap-2" style="color:var(--rq-deep);font-size:0.98rem;">
                            <i class="fa-solid fa-book-open-reader" style="color:var(--rq-gold);"></i>
                            <span>Kabar Mengaji Terakhir</span>
                        </div>
                        <?php if ($setoran_terakhir): ?>
                            <span class="small fw-semibold" style="color:var(--rq-muted);"><?= e(tgl_indo_ramah($setoran_terakhir['tanggal'])) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($setoran_terakhir): ?>
                        <?php
                            $jenis_ramah = match ($setoran_terakhir['jenis_setoran']) {
                                'Ziyadah'  => 'Hafalan Baru (Ziyadah)',
                                'Murajaah' => "Mengulang Hafalan (Muraja'ah)",
                                default    => $setoran_terakhir['jenis_setoran'],
                            };
                            $pred_info  = arti_predikat($setoran_terakhir['predikat'] ?? '');
                            $materi_str = $setoran_terakhir['surah_awal'];
                            if (!empty($setoran_terakhir['ayat_awal'])) {
                                $materi_str .= ' ayat ' . $setoran_terakhir['ayat_awal'];
                                if (!empty($setoran_terakhir['ayat_akhir'])) {
                                    $materi_str .= ' - ' . $setoran_terakhir['ayat_akhir'];
                                }
                            }
                        ?>
                        <p class="mb-2 text-dark" style="font-size:1.02rem;">
                            Ananda menyetorkan <strong><?= e($jenis_ramah) ?></strong> materi <strong><?= e($materi_str) ?></strong>
                            bersama <strong><?= e($setoran_terakhir['nama_pengajar'] ?? 'Ustadz Pembimbing') ?></strong>
                            dengan hasil <span class="pill-badge <?= e($pred_info['cls']) ?>"><?= e($pred_info['label']) ?></span>.
                        </p>
                        <?php if (!empty($setoran_terakhir['catatan'])): ?>
                            <div class="p-2 px-3 rounded-3 small" style="background:#f5f8f7;color:#334e4b;">
                                <i class="fa-regular fa-comment-dots me-1" style="color:var(--rq-teal);"></i>
                                <em>"<?= e($setoran_terakhir['catatan']) ?>"</em>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mb-0 text-muted">Belum ada catatan setoran terbaru yang diinput oleh Ustadz Pembimbing.</p>
                    <?php endif; ?>
                </div>

                <!-- 4 KARTU RINGKASAN UTAMA -->
                <div class="row g-3 mb-3">
                    <!-- Kartu 1: Program Utama (Tahsin Dasar vs Tahfidz Lanjutan) -->
                    <div class="col-md-6">
                        <?php if ($is_tahsin_dasar): ?>
                            <div class="ortu-stat-box">
                                <div class="stat-icon-tile tile-emerald"><i class="fa-solid fa-spell-check"></i></div>
                                <div class="ortu-stat-label">Tingkat Bacaan Tahsin Saat Ini</div>
                                <div class="ortu-stat-angka" style="color:var(--rq-deep);"><?= e($level_tahsin) ?></div>
                                <div class="small text-muted mt-2">
                                    Halaqah: <strong><?= e($label_kelompok) ?></strong>
                                    <?php if (!empty($list_ujian_tahsin)): ?>
                                        &bull; Ujian terakhir: <strong><?= e($list_ujian_tahsin[0]['keputusan']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="ortu-stat-box">
                                <div class="stat-icon-tile tile-emerald"><i class="fa-solid fa-book-quran"></i></div>
                                <div class="ortu-stat-label">Capaian Hafalan Al-Qur'an</div>
                                <div class="ortu-stat-angka" style="color:var(--rq-deep);">
                                    <?= $hafalan_juz ?> Juz <span class="fs-6 fw-semibold text-muted">/ target <?= $target_juz ?> Juz</span>
                                </div>
                                <div class="progress my-2" style="height:10px;border-radius:999px;background:#e5efed;">
                                    <div class="progress-bar" style="width:<?= $persen_hafalan ?>%;background:linear-gradient(90deg,#0f3d38,#237a70);border-radius:999px;"></div>
                                </div>
                                <div class="small text-muted">Tercapai <strong><?= $persen_hafalan ?>%</strong> dari target program.</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Kartu 2: Mutaba'ah Ibadah Harian -->
                    <div class="col-md-6">
                        <div class="ortu-stat-box">
                            <div class="stat-icon-tile tile-gold"><i class="fa-solid fa-mosque"></i></div>
                            <div class="ortu-stat-label">Mutaba'ah Ibadah Harian (<?= e(tgl_indo_ramah($tgl_ibadah)) ?>)</div>
                            <div class="ortu-stat-angka">
                                <?= $ibadah_ya ?> <span class="fs-6 fw-semibold text-muted">/ <?= $total_amalan_aktif ?> amalan terlaksana</span>
                            </div>
                            <div class="progress my-2" style="height:10px;border-radius:999px;background:#f5efe0;">
                                <div class="progress-bar" style="width:<?= $persen_ibadah_hari ?>%;background:var(--rq-gold);border-radius:999px;"></div>
                            </div>
                            <div class="small text-muted">
                                Ketercapaian <strong><?= $persen_ibadah_hari ?>%</strong> &bull;
                                <a href="index.php?menu=ibadah" class="fw-semibold text-decoration-none" style="color:var(--rq-teal);">Lihat detail ibadah &rarr;</a>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu 3: Kehadiran Halaqah -->
                    <div class="col-md-6">
                        <div class="ortu-stat-box">
                            <div class="stat-icon-tile tile-blue"><i class="fa-regular fa-calendar-check"></i></div>
                            <div class="ortu-stat-label">Kehadiran Kegiatan Halaqah</div>
                            <div class="ortu-stat-angka"><?= $rekap_absen['persen'] ?>% <span class="fs-6 fw-semibold text-muted">Hadir</span></div>
                            <div class="small text-muted mt-2">
                                Hadir <strong><?= $rekap_absen['hadir'] ?> sesi</strong> &bull; Sakit <?= $rekap_absen['sakit'] ?> &bull; Izin <?= $rekap_absen['izin'] ?> &bull; Alpa <?= $rekap_absen['alpa'] ?>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu 4: Sikap & Kedisiplinan -->
                    <div class="col-md-6">
                        <div class="ortu-stat-box" style="background:<?= e($info_sikap['bg']) ?>;border-color:<?= e($info_sikap['border']) ?>;">
                            <div class="d-flex align-items-center gap-2 mb-2" style="color:<?= e($info_sikap['teks']) ?>;">
                                <i class="fa-solid <?= e($info_sikap['icon']) ?> fs-5"></i>
                                <span class="fw-bold small text-uppercase">Sikap &amp; Kedisiplinan</span>
                            </div>
                            <div class="fw-bold mb-1" style="font-size:1.22rem;color:<?= e($info_sikap['teks']) ?>;">
                                <?= e($info_sikap['judul']) ?>
                            </div>
                            <div class="small" style="color:<?= e($info_sikap['teks']) ?>;">
                                <?= e($info_sikap['pesan']) ?> (Total poin: <strong><?= $total_poin ?></strong>)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Aksi Cepat -->
                <div class="ortu-card py-3">
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <a href="index.php?menu=hafalan" class="btn btn-rq-outline w-100 py-2">
                                <i class="fa-solid fa-book-quran me-2"></i>Lihat Riwayat Mengaji &amp; Ujian
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="index.php?menu=rapor" class="btn btn-rq-primary w-100 py-2">
                                <i class="fa-solid fa-file-pdf me-2"></i>Lihat &amp; Unduh Rapor Semester
                            </a>
                        </div>
                    </div>
                </div>

            <!-- ==============================================================
                 MENU 2: HAFALAN, TAHSIN & UJIAN MENGAJI
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'hafalan'): ?>

                <?php if ($is_tahsin_dasar): ?>
                    <!-- PRIORITAS ATAS UNTUK SANTRI TAHSIN DASAR -->
                    <div class="ortu-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h5 class="ortu-card-title"><i class="fa-solid fa-spell-check"></i> Riwayat Setoran Tahsin / Iqra</h5>
                                <p class="text-muted small mb-0">Tingkat saat ini: <strong style="color:var(--rq-deep);"><?= e($level_tahsin) ?></strong> &bull; Halaqah <?= e($label_kelompok) ?></p>
                            </div>
                            <span class="pill-badge pill-teal"><?= count($list_tahsin) ?> Setoran</span>
                        </div>
                        <?php if (empty($list_tahsin)): ?>
                            <div class="p-4 rounded-3 bg-light text-muted text-center small">Belum ada riwayat setoran tahsin yang dicatat pembimbing.</div>
                        <?php else: ?>
                            <?php foreach ($list_tahsin as $th): ?>
                                <?php $pr = arti_predikat($th['predikat']); ?>
                                <div class="riwayat-item">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                        <div class="fw-bold text-dark">
                                            <?= e($th['metode_jilid']) ?> &mdash; Halaman <?= e($th['halaman']) ?><?= !empty($th['baris']) ? ' (' . e($th['baris']) . ')' : '' ?>
                                        </div>
                                        <span class="pill-badge <?= e($pr['cls']) ?>"><?= e($pr['label']) ?></span>
                                    </div>
                                    <div class="small text-secondary">
                                        <?= e(tgl_indo_ramah($th['tanggal'])) ?> &bull; Pembimbing: <strong><?= e($th['nama_pengajar'] ?? '-') ?></strong>
                                    </div>
                                    <?php if (!empty($th['catatan'])): ?>
                                        <div class="mt-2 p-2 px-3 rounded-3 bg-white border small text-dark">Catatan: <?= e($th['catatan']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="ortu-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h5 class="ortu-card-title"><i class="fa-solid fa-award"></i> Hasil Ujian Kenaikan Jilid / Tahsin</h5>
                                <p class="text-muted small mb-0">Penilaian resmi kenaikan jilid Iqra / Tahsin oleh Ustadz Penguji:</p>
                            </div>
                            <span class="pill-badge pill-amber"><?= count($list_ujian_tahsin) ?> Ujian</span>
                        </div>
                        <?php if (empty($list_ujian_tahsin)): ?>
                            <div class="p-4 rounded-3 bg-light text-muted text-center small">Belum ada riwayat ujian kenaikan jilid.</div>
                        <?php else: ?>
                            <?php foreach ($list_ujian_tahsin as $ut): ?>
                                <?php
                                    $lbl_k  = label_komponen_tahsin($ut['jilid_asal']);
                                    $is_lulus = stripos((string) $ut['keputusan'], 'Naik') !== false || stripos((string) $ut['keputusan'], 'Lulus') !== false;
                                ?>
                                <div class="riwayat-item">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                        <div>
                                            <div class="fw-bold text-dark">
                                                <?= e($ut['jilid_asal']) ?> &rarr; <?= e($ut['jilid_tujuan']) ?>
                                            </div>
                                            <div class="small text-secondary">
                                                <?= e(tgl_indo_ramah($ut['tanggal_ujian'])) ?> &bull; Penguji: <strong><?= e($ut['nama_pengajar'] ?? '-') ?></strong>
                                            </div>
                                        </div>
                                        <span class="pill-badge <?= $is_lulus ? 'pill-emerald' : 'pill-amber' ?>">
                                            Rata-rata <?= number_format((float) $ut['nilai_rata_rata'], 1) ?> &bull; <?= e($ut['keputusan']) ?>
                                        </span>
                                    </div>
                                    <div class="row g-2 mt-1">
                                        <div class="col-6 col-md-3">
                                            <div class="bg-white border rounded-3 p-2 text-center">
                                                <div style="font-size:0.72rem;color:var(--rq-muted);"><?= e($lbl_k[0]) ?></div>
                                                <div class="fw-bold text-dark"><?= (int) $ut['nilai_makharijul_huruf'] ?></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="bg-white border rounded-3 p-2 text-center">
                                                <div style="font-size:0.72rem;color:var(--rq-muted);"><?= e($lbl_k[1]) ?></div>
                                                <div class="fw-bold text-dark"><?= (int) $ut['nilai_shifatul_huruf'] ?></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="bg-white border rounded-3 p-2 text-center">
                                                <div style="font-size:0.72rem;color:var(--rq-muted);"><?= e($lbl_k[2]) ?></div>
                                                <div class="fw-bold text-dark"><?= (int) $ut['nilai_ahkamul_huruf'] ?></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="bg-white border rounded-3 p-2 text-center">
                                                <div style="font-size:0.72rem;color:var(--rq-muted);"><?= e($lbl_k[3]) ?></div>
                                                <div class="fw-bold text-dark"><?= (int) $ut['nilai_mad_waqaf'] ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if (!empty($ut['catatan'])): ?>
                                        <div class="mt-2 p-2 px-3 rounded-3 bg-white border small text-dark">Catatan Penguji: <?= e($ut['catatan']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- TARGET & PROGRES HAFALAN (UTAMA UNTUK TALAQQI / TAHFIDZ) -->
                <?php if (!$is_tahsin_dasar || !empty($list_ziyadah) || !empty($list_murajaah)): ?>
                    <div class="ortu-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <h5 class="ortu-card-title mb-0"><i class="fa-solid fa-bullseye"></i> Progres &amp; Target Hafalan</h5>
                            <span class="pill-badge pill-emerald"><?= $hafalan_juz ?> / <?= $target_juz ?> Juz (<?= $persen_hafalan ?>%)</span>
                        </div>
                        <div class="progress my-2" style="height:11px;border-radius:999px;background:#e5efed;">
                            <div class="progress-bar" style="width:<?= $persen_hafalan ?>%;background:linear-gradient(90deg,#0f3d38,#237a70);border-radius:999px;"></div>
                        </div>
                        <?php if ($target_aktif): ?>
                            <div class="small text-muted mt-2">
                                Target periode aktif: <strong><?= e($target_aktif['periode'] ?? 'Semester Aktif') ?></strong>
                                &bull; Tercapai <strong><?= (int) ($target_aktif['capaian_halaman'] ?? 0) ?></strong> dari <strong><?= (int) ($target_aktif['target_halaman'] ?? 0) ?> halaman</strong>
                                <?php if (!empty($target_aktif['keterangan'])): ?>
                                    &bull; <?= e($target_aktif['keterangan']) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ortu-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h5 class="ortu-card-title"><i class="fa-solid fa-star-and-crescent"></i> Hafalan Baru (Ziyadah)</h5>
                                <p class="text-muted small mb-0">Catatan setoran tambahan hafalan Al-Qur'an ananda:</p>
                            </div>
                            <span class="pill-badge pill-teal"><?= count($list_ziyadah) ?> Setoran</span>
                        </div>
                        <?php if (empty($list_ziyadah)): ?>
                            <div class="p-4 rounded-3 bg-light text-muted text-center small">Belum ada riwayat setoran hafalan baru.</div>
                        <?php else: ?>
                            <?php foreach ($list_ziyadah as $z): ?>
                                <?php $pr = arti_predikat($z['predikat']); ?>
                                <div class="riwayat-item">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                        <div class="fw-bold text-dark">
                                            Surat <?= e($z['surah_awal']) ?> (Ayat <?= (int) $z['ayat_awal'] ?> - <?= (int) $z['ayat_akhir'] ?>) &bull; Juz <?= (int) $z['juz'] ?>
                                        </div>
                                        <span class="pill-badge <?= e($pr['cls']) ?>"><?= e($pr['label']) ?></span>
                                    </div>
                                    <div class="small text-secondary">
                                        <?= e(tgl_indo_ramah($z['tanggal'])) ?>
                                        <?php if (!empty($z['jumlah_halaman'])): ?> &bull; <?= (float) $z['jumlah_halaman'] ?> halaman<?php endif; ?>
                                        &bull; Pembimbing: <strong><?= e($z['nama_pengajar'] ?? '-') ?></strong>
                                    </div>
                                    <?php if (!empty($z['catatan'])): ?>
                                        <div class="mt-2 p-2 px-3 rounded-3 bg-white border small text-dark">Catatan: <?= e($z['catatan']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="ortu-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h5 class="ortu-card-title"><i class="fa-solid fa-repeat"></i> Mengulang Hafalan (Muraja'ah)</h5>
                                <p class="text-muted small mb-0">Catatan pengulangan hafalan agar semakin kuat dan lancar:</p>
                            </div>
                            <span class="pill-badge pill-blue"><?= count($list_murajaah) ?> Setoran</span>
                        </div>
                        <?php if (empty($list_murajaah)): ?>
                            <div class="p-4 rounded-3 bg-light text-muted text-center small">Belum ada riwayat mengulang hafalan.</div>
                        <?php else: ?>
                            <?php foreach ($list_murajaah as $m): ?>
                                <?php $pr = arti_predikat($m['predikat']); ?>
                                <div class="riwayat-item">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                        <div class="fw-bold text-dark">
                                            Surat <?= e($m['surah_awal']) ?> (Ayat <?= (int) $m['ayat_awal'] ?> - <?= (int) $m['ayat_akhir'] ?>) &bull; Juz <?= (int) $m['juz'] ?>
                                        </div>
                                        <span class="pill-badge <?= e($pr['cls']) ?>"><?= e($pr['label']) ?></span>
                                    </div>
                                    <div class="small text-secondary">
                                        <?= e(tgl_indo_ramah($m['tanggal'])) ?> &bull; Pembimbing: <strong><?= e($m['nama_pengajar'] ?? '-') ?></strong>
                                    </div>
                                    <?php if (!empty($m['catatan'])): ?>
                                        <div class="mt-2 p-2 px-3 rounded-3 bg-white border small text-dark">Catatan: <?= e($m['catatan']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="ortu-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h5 class="ortu-card-title"><i class="fa-solid fa-medal"></i> Evaluasi 10 Halaman / Tasmi' &amp; Riwayat Tahsin</h5>
                                <p class="text-muted small mb-0">Hasil ujian tasmi' hafalan dan catatan tahsin pendukung:</p>
                            </div>
                        </div>
                        <?php if (empty($list_tasmi) && empty($list_tahsin) && empty($list_ujian_tahsin)): ?>
                            <div class="p-4 rounded-3 bg-light text-muted text-center small">Belum ada catatan ujian tasmi' atau tahsin.</div>
                        <?php else: ?>
                            <?php foreach ($list_tasmi as $ut): ?>
                                <div class="riwayat-item">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                        <div class="fw-bold text-dark"><?= e($ut['jenis_ujian']) ?> &mdash; <?= e($ut['juz_diujikan']) ?></div>
                                        <span class="pill-badge pill-emerald">Nilai <?= number_format((float) $ut['nilai_akhir'], 0) ?> (<?= e($ut['status_lulus']) ?>)</span>
                                    </div>
                                    <div class="small text-secondary mt-1">
                                        <?= e(tgl_indo_ramah($ut['tanggal_ujian'])) ?> &bull; Penguji: <strong><?= e($ut['nama_pengajar'] ?? '-') ?></strong>
                                    </div>
                                    <?php if (!empty($ut['catatan_penguji'])): ?>
                                        <div class="mt-2 p-2 px-3 rounded-3 bg-white border small text-dark">Catatan: <?= e($ut['catatan_penguji']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <?php if (!$is_tahsin_dasar): ?>
                                <?php foreach ($list_ujian_tahsin as $uth): ?>
                                    <div class="riwayat-item">
                                        <div class="d-flex justify-content-between flex-wrap gap-2">
                                            <div class="fw-bold text-dark">Ujian Tahsin: <?= e($uth['jilid_asal']) ?> &rarr; <?= e($uth['jilid_tujuan']) ?></div>
                                            <span class="pill-badge pill-teal">Rata-rata <?= number_format((float) $uth['nilai_rata_rata'], 1) ?> (<?= e($uth['keputusan']) ?>)</span>
                                        </div>
                                        <div class="small text-secondary mt-1">
                                            <?= e(tgl_indo_ramah($uth['tanggal_ujian'])) ?> &bull; Penguji: <strong><?= e($uth['nama_pengajar'] ?? '-') ?></strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php foreach ($list_tahsin as $th): ?>
                                    <?php $pr = arti_predikat($th['predikat']); ?>
                                    <div class="riwayat-item">
                                        <div class="d-flex justify-content-between flex-wrap gap-2">
                                            <div class="fw-bold text-dark">Tahsin <?= e($th['metode_jilid']) ?> &mdash; Halaman <?= e($th['halaman']) ?></div>
                                            <span class="pill-badge <?= e($pr['cls']) ?>"><?= e($pr['label']) ?></span>
                                        </div>
                                        <div class="small text-secondary mt-1">
                                            <?= e(tgl_indo_ramah($th['tanggal'])) ?> &bull; Pembimbing: <strong><?= e($th['nama_pengajar'] ?? '-') ?></strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <!-- ==============================================================
                 MENU 3: KEHADIRAN HARIAN (PRESENSI HALAQAH)
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'kehadiran'): ?>

                <div class="ortu-card py-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="fw-bold" style="color:var(--rq-deep);">
                            <i class="fa-solid fa-filter me-2" style="color:var(--rq-teal);"></i>Periode Kehadiran
                        </div>
                        <div class="filter-pill-group">
                            <a href="index.php?menu=kehadiran&periode_absen=semua" class="filter-pill-link <?= $periode_absen === 'semua' ? 'active' : '' ?>">Semua</a>
                            <a href="index.php?menu=kehadiran&periode_absen=7hari" class="filter-pill-link <?= $periode_absen === '7hari' ? 'active' : '' ?>">7 Hari</a>
                            <a href="index.php?menu=kehadiran&periode_absen=30hari" class="filter-pill-link <?= $periode_absen === '30hari' ? 'active' : '' ?>">30 Hari</a>
                            <a href="index.php?menu=kehadiran&periode_absen=bulan" class="filter-pill-link <?= $periode_absen === 'bulan' ? 'active' : '' ?>">Bulan Ini</a>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3 text-center">
                    <div class="col-6 col-md-3">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Hadir</div>
                            <div class="ortu-stat-angka text-success"><?= $rekap_absen['hadir'] ?></div>
                            <small class="text-muted">Sesi (<?= $rekap_absen['persen'] ?>%)</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Sakit</div>
                            <div class="ortu-stat-angka text-warning-emphasis"><?= $rekap_absen['sakit'] ?></div>
                            <small class="text-muted">Sesi</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Izin</div>
                            <div class="ortu-stat-angka text-primary"><?= $rekap_absen['izin'] ?></div>
                            <small class="text-muted">Sesi</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Tanpa Kabar</div>
                            <div class="ortu-stat-angka text-danger"><?= $rekap_absen['alpa'] ?></div>
                            <small class="text-muted">Sesi</small>
                        </div>
                    </div>
                </div>

                <div class="ortu-card">
                    <h5 class="ortu-card-title"><i class="fa-regular fa-calendar-check"></i> Riwayat Kehadiran Kegiatan Halaqah</h5>
                    <p class="text-muted small mb-3">Catatan kehadiran resmi yang diinput oleh Ustadz Pembimbing pada setiap sesi halaqah:</p>

                    <?php if (empty($list_absen)): ?>
                        <div class="p-4 rounded-3 bg-light text-muted text-center small">Belum ada catatan kehadiran pada periode yang dipilih.</div>
                    <?php else: ?>
                        <?php foreach ($list_absen as $ab): ?>
                            <?php
                                $badge_abs = match ($ab['status_kehadiran']) {
                                    'Hadir' => ['txt' => 'Hadir', 'cls' => 'pill-emerald'],
                                    'Sakit' => ['txt' => 'Sakit', 'cls' => 'pill-amber'],
                                    'Izin'  => ['txt' => 'Izin',  'cls' => 'pill-blue'],
                                    default => ['txt' => 'Tanpa Kabar (Alpa)', 'cls' => 'pill-rose'],
                                };
                            ?>
                            <div class="riwayat-item">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="fw-bold text-dark"><?= e($ab['sesi_halaqah']) ?></div>
                                        <div class="small text-muted mt-1">
                                            <i class="fa-regular fa-calendar me-1"></i><?= e(tgl_indo_ramah($ab['tanggal'])) ?>
                                            <?= !empty($ab['waktu_hadir']) ? ' &bull; Pukul ' . e(substr($ab['waktu_hadir'], 0, 5)) . ' WIB' : '' ?>
                                            <?= !empty($ab['nama_pengajar']) ? ' &bull; ' . e($ab['nama_pengajar']) : '' ?>
                                            <?= !empty($ab['keterangan']) ? ' &bull; ' . e($ab['keterangan']) : '' ?>
                                        </div>
                                    </div>
                                    <span class="pill-badge <?= e($badge_abs['cls']) ?>"><?= e($badge_abs['txt']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <!-- ==============================================================
                 MENU 4: IBADAH HARIAN (MUTABA'AH YAUMIYAH) & SIKAP
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'ibadah'): ?>

                <!-- Sikap & Kedisiplinan -->
                <div class="ortu-card" style="background:<?= e($info_sikap['bg']) ?>;border-color:<?= e($info_sikap['border']) ?>;">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-1 d-flex align-items-center gap-2" style="color:<?= e($info_sikap['teks']) ?>;font-size:1.05rem;">
                                <i class="fa-solid <?= e($info_sikap['icon']) ?>"></i>
                                <span>Sikap &amp; Kedisiplinan: <?= e($info_sikap['judul']) ?></span>
                            </h6>
                            <p class="mb-1 small" style="color:<?= e($info_sikap['teks']) ?>;"><?= e($info_sikap['pesan']) ?></p>
                        </div>
                        <span class="pill-badge bg-white" style="color:<?= e($info_sikap['teks']) ?>;border-color:<?= e($info_sikap['border']) ?>;">
                            Total Poin: <?= $total_poin ?>
                        </span>
                    </div>

                    <?php if (!empty($list_pelanggaran)): ?>
                        <hr style="border-color:<?= e($info_sikap['border']) ?>;">
                        <div class="fw-bold small mb-2" style="color:<?= e($info_sikap['teks']) ?>;">Riwayat Catatan Pembinaan (<?= count($list_pelanggaran) ?>):</div>
                        <?php foreach ($list_pelanggaran as $pl): ?>
                            <div class="bg-white rounded-3 p-3 mb-2 border">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <strong class="text-dark"><?= e($pl['nama_pelanggaran']) ?></strong>
                                        <?php if (!empty($pl['kategori'])): ?>
                                            <span class="pill-badge pill-slate ms-1"><?= e($pl['kategori']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="pill-badge pill-amber"><?= e(tgl_indo_ramah($pl['tanggal'])) ?> &bull; <?= (int) $pl['poin_saat_itu'] ?> Poin</span>
                                </div>
                                <?php if (!empty($pl['kronologi'])): ?>
                                    <div class="small text-dark mt-1"><?= e($pl['kronologi']) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted mt-1">
                                    Tindak lanjut: <strong><?= e($pl['tindakan_pembinaan'] ?: '-') ?></strong>
                                    <?php if (!empty($pl['nama_pelapor'])): ?> &bull; Pembimbing: <?= e($pl['nama_pelapor']) ?><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Mutaba'ah Yaumiyah (Harian / Mingguan / Bulanan) -->
                <div class="ortu-card">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3 pb-3 border-bottom">
                        <div>
                            <h5 class="ortu-card-title"><i class="fa-solid fa-list-check"></i> Mutaba'ah Yaumiyah (Ibadah Harian)</h5>
                            <?php if ($mode_ibadah === 'harian'): ?>
                                <div class="small text-muted">
                                    Tanggal: <strong><?= e(tgl_indo_ramah($tgl_ibadah)) ?></strong> &bull;
                                    Terlaksana: <strong style="color:var(--rq-deep);"><?= $ibadah_ya ?> dari <?= $total_amalan_aktif ?> amalan (<?= $persen_ibadah_hari ?>%)</strong>
                                </div>
                            <?php else: ?>
                                <div class="small text-muted">
                                    Periode: <strong><?= e($ibadah_periode_label) ?></strong> &bull;
                                    Tercatat <strong><?= $ibadah_periode_hari ?> hari</strong> &bull; Ketercapaian: <strong style="color:var(--rq-deep);"><?= $ibadah_periode_persen ?>%</strong>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <div class="filter-pill-group">
                                <a href="index.php?menu=ibadah&mode_ibadah=harian&tgl_ibadah=<?= urlencode($tgl_ibadah) ?>" class="filter-pill-link <?= $mode_ibadah === 'harian' ? 'active' : '' ?>">Harian</a>
                                <a href="index.php?menu=ibadah&mode_ibadah=mingguan&tgl_ibadah=<?= urlencode($tgl_ibadah) ?>" class="filter-pill-link <?= $mode_ibadah === 'mingguan' ? 'active' : '' ?>">Mingguan</a>
                                <a href="index.php?menu=ibadah&mode_ibadah=bulanan&tgl_ibadah=<?= urlencode($tgl_ibadah) ?>" class="filter-pill-link <?= $mode_ibadah === 'bulanan' ? 'active' : '' ?>">Bulanan</a>
                            </div>
                            <form method="GET" action="index.php" class="d-flex align-items-center">
                                <input type="hidden" name="menu" value="ibadah">
                                <input type="hidden" name="mode_ibadah" value="<?= e($mode_ibadah) ?>">
                                <input type="date" name="tgl_ibadah" class="form-control form-control-sm" value="<?= e($tgl_ibadah) ?>" onchange="this.form.submit()" style="border-radius:10px;">
                            </form>
                        </div>
                    </div>

                    <?php if ($mode_ibadah === 'harian'): ?>
                        <div class="row g-2 mb-3 text-center">
                            <div class="col-6 col-sm-3">
                                <div class="p-2 rounded-3" style="background:#e6f7ef;color:#0c6b43;">
                                    <div class="fw-bold fs-5"><?= $ibadah_ya ?></div>
                                    <div style="font-size:0.75rem;font-weight:600;">Terlaksana</div>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="p-2 rounded-3" style="background:#fef6e4;color:#9a5b08;">
                                    <div class="fw-bold fs-5"><?= $ibadah_uzur ?></div>
                                    <div style="font-size:0.75rem;font-weight:600;">Izin / Uzur</div>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="p-2 rounded-3" style="background:#fef2f2;color:#b91c1c;">
                                    <div class="fw-bold fs-5"><?= $ibadah_tidak ?></div>
                                    <div style="font-size:0.75rem;font-weight:600;">Belum Terlaksana</div>
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="p-2 rounded-3" style="background:#f1f5f9;color:#475569;">
                                    <div class="fw-bold fs-5"><?= $ibadah_belum ?></div>
                                    <div style="font-size:0.75rem;font-weight:600;">Belum Dicatat</div>
                                </div>
                            </div>
                        </div>

                        <?php if (empty($ibadah_per_kat)): ?>
                            <div class="p-4 rounded-3 bg-light text-muted text-center small">Data amalan mutaba'ah belum tersedia.</div>
                        <?php else: ?>
                            <?php foreach ($ibadah_per_kat as $kat_nama => $items): ?>
                                <?php
                                    $kat_ya = count(array_filter($items, fn($x) => ($x['status_pelaksanaan'] ?? '') === 'Ya'));
                                ?>
                                <div class="mtb-kat-head">
                                    <span><?= e($kat_nama) ?></span>
                                    <span style="font-size:0.78rem;"><?= $kat_ya ?> / <?= count($items) ?> terlaksana</span>
                                </div>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($items as $ib): ?>
                                        <?php
                                            $st_ib = $ib['status_pelaksanaan'] ?? '';
                                            if ($st_ib === 'Ya') {
                                                $lbl_ib = 'Terlaksana';
                                                $cls_ib = 'pill-emerald';
                                            } elseif ($st_ib === 'Uzur') {
                                                $lbl_ib = 'Izin / Uzur';
                                                $cls_ib = 'pill-amber';
                                            } elseif ($st_ib === 'Tidak') {
                                                $lbl_ib = 'Belum Terlaksana';
                                                $cls_ib = 'pill-rose';
                                            } else {
                                                $lbl_ib = 'Belum Dicatat';
                                                $cls_ib = 'pill-slate';
                                            }
                                        ?>
                                        <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2 bg-white">
                                            <div>
                                                <div class="fw-bold text-dark"><?= e($ib['nama_amalan']) ?></div>
                                                <div class="small text-muted">
                                                    Target: <?= e($ib['target_harian'] ?: '-') ?>
                                                    <?php if (!empty($ib['keterangan'])): ?>
                                                        &bull; <em><?= e($ib['keterangan']) ?></em>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <span class="pill-badge <?= e($cls_ib) ?>"><?= e($lbl_ib) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- REKAP MINGGUAN / BULANAN -->
                        <div class="progress mb-3" style="height:12px;border-radius:999px;background:#e5efed;">
                            <div class="progress-bar" style="width:<?= $ibadah_periode_persen ?>%;background:linear-gradient(90deg,#0f3d38,#c8a252);border-radius:999px;"></div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Amalan Ibadah</th>
                                        <th>Kategori</th>
                                        <th class="text-center">Terlaksana</th>
                                        <th class="text-center">Uzur</th>
                                        <th class="text-center">Belum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rekap_ibadah_periode as $rp): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= e($rp['nama_amalan']) ?></td>
                                        <td><span class="small text-muted"><?= e($rp['kategori']) ?></span></td>
                                        <td class="text-center"><span class="pill-badge pill-emerald"><?= (int) $rp['jml_ya'] ?>x</span></td>
                                        <td class="text-center"><span class="pill-badge pill-amber"><?= (int) $rp['jml_uzur'] ?>x</span></td>
                                        <td class="text-center"><span class="pill-badge pill-rose"><?= (int) $rp['jml_tidak'] ?>x</span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <!-- ==============================================================
                 MENU 5: RAPOR SEMESTER ANAK
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'rapor'): ?>

                <div class="ortu-card">
                    <h5 class="ortu-card-title"><i class="fa-solid fa-file-signature"></i> Laporan Perkembangan Santri (Rapor Semester)</h5>
                    <p class="text-muted small mb-4">Tekan tombol <strong>Buka &amp; Unduh PDF Rapor</strong> untuk membaca atau mencetak lembar rapor resmi 3 halaman A4 <?= e($lembaga['nama_lembaga']) ?>.</p>

                    <?php if (empty($list_rapor)): ?>
                        <div class="p-5 rounded-4 bg-light text-center border">
                            <div class="mb-2"><i class="fa-regular fa-file-lines fa-2x text-muted"></i></div>
                            <h6 class="fw-bold text-dark mb-1">Rapor Semester Belum Diterbitkan</h6>
                            <p class="small text-muted mb-0">Rapor periode ini sedang disusun oleh Ustadz Pembimbing. Setelah diterbitkan, rapor otomatis muncul di halaman ini.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($list_rapor as $rp): ?>
                            <?php
                                $prd_lbl  = $rp['periode_bersih'];
                                $det_ortu = rapor_parse_detail($rp, $list_pelanggaran);
                                $sum_q_o  = 0;
                                foreach ($det_ortu['quran'] as $qo) {
                                    $sum_q_o += (int) $qo['nilai'];
                                }
                                $rata_q_o = count($det_ortu['quran']) > 0 ? round($sum_q_o / count($det_ortu['quran']), 1) : 0;
                                $dsp_ok_o = 0;
                                foreach ($det_ortu['disiplin'] as $do) {
                                    if ($do['status'] === 'Tercapai') $dsp_ok_o++;
                                }
                                $saran_ortu_tampil = !empty($rp['saran_orang_tua'])
                                    ? $rp['saran_orang_tua']
                                    : 'Mohon bantuan dan doa dari orang tua/wali agar senantiasa mengingatkan serta menyemangati ananda dalam mengikuti kegiatan pesantren dan menjaga tilawah hariannya dengan baik.';
                            ?>
                            <div class="rapor-item-card">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-3 border-bottom">
                                    <div>
                                        <span class="pill-badge pill-teal mb-2">Rapor Resmi Terbit &bull; TA <?= e($rp['tahun_ajaran']) ?></span>
                                        <h5 class="fw-bold text-dark mb-1">
                                            Periode <?= e($prd_lbl) ?> (Semester <?= e($rp['semester']) ?>)
                                        </h5>
                                        <div class="small text-muted">
                                            <i class="fa-regular fa-calendar-check me-1"></i>Terbit: <?= e(tgl_indo_ramah($rp['tanggal_terbit'])) ?>
                                            &bull; Pembimbing: <strong><?= e($rp['nama_pengajar'] ?? '-') ?></strong>
                                        </div>
                                    </div>
                                    <a href="modules/rapor/cetak_rapor.php?id=<?= (int) $rp['id'] ?>" target="_blank"
                                       class="btn btn-rq-primary px-4 py-2">
                                        <i class="fa-solid fa-file-pdf me-2"></i>Buka &amp; Unduh PDF Rapor
                                    </a>
                                </div>

                                <div class="row g-3 text-center mb-3">
                                    <div class="col-6 col-md-3">
                                        <div class="rapor-metric-box">
                                            <div class="small text-muted fw-semibold">Total Hafalan</div>
                                            <div class="fs-5 fw-bold mt-1" style="color:var(--rq-deep);"><?= (float) $rp['total_hafalan_juz'] ?> Juz</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="rapor-metric-box">
                                            <div class="small text-muted fw-semibold">Pembelajaran Al-Qur'an</div>
                                            <div class="fs-5 fw-bold text-dark mt-1"><?= number_format($rata_q_o, 1) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="rapor-metric-box">
                                            <div class="small text-muted fw-semibold">Akhlak Santri</div>
                                            <div class="fs-5 fw-bold text-dark mt-1">Predikat <?= e($rp['nilai_akhlak']) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="rapor-metric-box">
                                            <div class="small text-muted fw-semibold">Kedisiplinan</div>
                                            <div class="fs-5 fw-bold text-dark mt-1"><?= $dsp_ok_o ?>/<?= count($det_ortu['disiplin']) ?> Tercapai</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-white p-3 rounded-3 border mb-2 small">
                                    <div class="fw-bold mb-1" style="color:var(--rq-deep);"><i class="fa-solid fa-pen-nib me-1"></i>Catatan Musyrif / Pembimbing:</div>
                                    <div class="text-dark"><?= e($rp['catatan_muhaffizh'] ?: '-') ?></div>
                                </div>
                                <div class="bg-white p-3 rounded-3 border mb-2 small">
                                    <div class="fw-bold mb-1" style="color:var(--rq-teal);"><i class="fa-solid fa-hands-holding-child me-1"></i>Saran untuk Orang Tua / Wali:</div>
                                    <div class="text-dark"><?= e($saran_ortu_tampil) ?></div>
                                </div>
                                <?php if (!empty($rp['catatan_mudir'])): ?>
                                <div class="p-3 rounded-3 border small" style="background:var(--rq-gold-soft);border-color:#ead9b1 !important;">
                                    <div class="fw-bold mb-1" style="color:#78530b;"><i class="fa-solid fa-award me-1"></i>Pesan Pimpinan Pesantren (<?= e($lembaga['mudir_pimpinan']) ?>):</div>
                                    <div class="text-dark"><?= e($rp['catatan_mudir']) ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <?php endif; ?>

            <!-- Modal Perbesar Pas Foto Anak -->
            <div class="modal fade" id="modalLihatFotoAnak" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
                        <div class="modal-header py-2" style="background:var(--rq-deep);color:#fff;">
                            <h6 class="modal-title fw-bold mb-0"><?= e($anak['nama_santri']) ?></h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-3 text-center">
                            <img src="<?= e($foto_anak) ?>" alt="Foto <?= e($anak['nama_santri']) ?>" class="img-fluid rounded-3" style="max-height:320px;object-fit:cover;">
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </main>

    <!-- NAVIGASI BAWAH KHUSUS HP -->
    <nav class="mobile-bottom-nav" aria-label="Menu Bawah HP">
        <a href="index.php?menu=beranda" class="mobile-nav-item <?= $menu_ortu === 'beranda' ? 'active' : '' ?>">
            <i class="fa-solid fa-house"></i>
            <span>Ringkasan</span>
        </a>
        <a href="index.php?menu=hafalan" class="mobile-nav-item <?= $menu_ortu === 'hafalan' ? 'active' : '' ?>">
            <i class="fa-solid fa-book-quran"></i>
            <span>Mengaji</span>
        </a>
        <a href="index.php?menu=kehadiran" class="mobile-nav-item <?= $menu_ortu === 'kehadiran' ? 'active' : '' ?>">
            <i class="fa-regular fa-calendar-check"></i>
            <span>Hadir</span>
        </a>
        <a href="index.php?menu=ibadah" class="mobile-nav-item <?= $menu_ortu === 'ibadah' ? 'active' : '' ?>">
            <i class="fa-solid fa-list-check"></i>
            <span>Ibadah</span>
        </a>
        <a href="index.php?menu=rapor" class="mobile-nav-item <?= $menu_ortu === 'rapor' ? 'active' : '' ?>">
            <i class="fa-regular fa-file-lines"></i>
            <span>Rapor</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const htmlEl = document.documentElement;
            const btn    = document.getElementById('btnPerbesarTeks');
            const lbl    = document.getElementById('lblUkuranTeks');
            if (!btn || !lbl) return;

            function terapkanMode(besar) {
                if (besar) {
                    htmlEl.classList.add('font-besar');
                    btn.classList.add('aktif');
                    lbl.textContent = 'Tulisan Besar: Aktif';
                } else {
                    htmlEl.classList.remove('font-besar');
                    btn.classList.remove('aktif');
                    lbl.textContent = 'Perbesar Tulisan';
                }
            }

            let isBesar = localStorage.getItem('ortu_font_besar') === '1';
            terapkanMode(isBesar);

            btn.addEventListener('click', function () {
                isBesar = !isBesar;
                localStorage.setItem('ortu_font_besar', isBesar ? '1' : '0');
                terapkanMode(isBesar);
            });
        })();
    </script>
</body>
</html>
