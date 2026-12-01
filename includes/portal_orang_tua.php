<?php
/**
 * FILE: includes/portal_orang_tua.php
 * Portal Khusus Orang Tua Santri (1 Akun = 1 Anak)
 * Desain Bersih, Natural & Selaras SIATA (#256169) — Mudah Dipahami Orang Tua Awam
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

// Ambil Data Lembaga
$res_lbg = mysqli_query($conn, "SELECT * FROM lembaga ORDER BY id ASC LIMIT 1");
$lembaga = ($res_lbg && ($rl = mysqli_fetch_assoc($res_lbg))) ? $rl : [
    'nama_lembaga'   => "Rumah Qur'an Qurthuba",
    'mudir_pimpinan' => 'Ust. Ridwan Kamal',
    'telepon'        => '+62 896-3986-8831',
    'kota'           => 'Kab. Bandung',
];

// Kebijakan 1 Akun = 1 Anak: Ambil langsung data terbaru santri dari tabel santri (termasuk foto terbaru)
$sql_anak = "SELECT s.*, h.nama_halaqah, h.ruangan, p.nama_pengajar, p.no_hp AS hp_pengajar
             FROM santri s
             LEFT JOIN halaqah h ON s.halaqah_id = h.id
             LEFT JOIN pengajar p ON s.pengajar_id = p.id
             WHERE s.id_user_orang_tua = $user_id
             ORDER BY (s.status_santri = 'Aktif') DESC, s.id ASC
             LIMIT 1";
$res_anak = mysqli_query($conn, $sql_anak);
$anak     = $res_anak ? mysqli_fetch_assoc($res_anak) : null;

// Nama sapaan orang tua tanpa duplikasi "Bapak/Ibu Bpk."
$nama_ortu_raw = ($anak && !empty($anak['nama_orang_tua']) && $anak['nama_orang_tua'] !== '-')
    ? trim($anak['nama_orang_tua'])
    : $nama_session;

if (preg_match('/^(bpk\.?|bapak|ibu|ust\.?|ustadz|ustadzah|h\.|hj\.)/i', $nama_ortu_raw)) {
    $sapaan_ortu = $nama_ortu_raw;
} else {
    $sapaan_ortu = 'Bapak/Ibu ' . $nama_ortu_raw;
}

// Helper Format Tanggal Bahasa Indonesia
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

// Helper Terjemahan Predikat ke Bahasa Sehari-hari
function arti_predikat(?string $pred): array
{
    $p = trim((string) $pred);
    return match ($p) {
        'Mumtaz'        => ['label' => 'Istimewa (Mumtaz)', 'cls' => 'badge-soft-emerald'],
        'Jayyid Jiddan' => ['label' => 'Sangat Baik (Jayyid Jiddan)', 'cls' => 'badge-soft-teal'],
        'Jayyid'        => ['label' => 'Baik (Jayyid)', 'cls' => 'badge-soft-blue'],
        'Lancar'        => ['label' => 'Lancar & Baik', 'cls' => 'badge-soft-emerald'],
        'Maqbul', 'Kurang Lancar' => ['label' => 'Cukup Baik', 'cls' => 'badge-soft-amber'],
        'Mengulang', 'Rosib', 'Belum Naik / Mengulang' => ['label' => 'Diulang Agar Lebih Lancar', 'cls' => 'badge-soft-slate'],
        default         => ['label' => ($p ?: 'Baik'), 'cls' => 'badge-soft-emerald'],
    };
}

// Data foto & progres anak (otomatis berubah bila diganti Admin / Pengajar)
$sid            = $anak ? (int) $anak['id'] : 0;
$foto_anak      = $anak ? foto_santri_url($anak['foto'] ?? null, $anak['jenis_kelamin'] ?? 'L') : logo_lembaga_url();
$hafalan_juz    = $anak ? (float) $anak['total_hafalan_juz'] : 0.0;
$target_juz     = $anak ? max(1, (int) $anak['target_juz']) : 5;
$persen_hafalan = min(100, (int) round(($hafalan_juz / $target_juz) * 100));

// Link WhatsApp Pembimbing
$raw_wa = ($anak && !empty($anak['hp_pengajar'])) ? $anak['hp_pengajar'] : ($lembaga['telepon'] ?? '6289639868831');
$wa_num = preg_replace('/[^0-9]/', '', $raw_wa);
if (str_starts_with($wa_num, '0')) {
    $wa_num = '62' . substr($wa_num, 1);
}
$wa_pesan = $anak
    ? rawurlencode("Assalamu'alaikum Ustadz/Pengurus Rumah Qur'an Qurthuba, saya orang tua dari ananda " . $anak['nama_santri'] . " ingin menanyakan perkembangan ananda.")
    : '';
$wa_link = "https://wa.me/{$wa_num}?text={$wa_pesan}";

// Query Ringkasan & Riwayat Anak
$setoran_terakhir = null;
$list_ziyadah     = [];
$list_murajaah    = [];
$list_tasmi       = [];
$list_tahsin      = [];
$rekap_absen      = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'total' => 0, 'persen' => 100];
$list_absen       = [];
$tgl_ibadah       = $_GET['tgl_ibadah'] ?? date('Y-m-d');
$list_ibadah      = [];
$ibadah_ya        = 0;
$total_poin       = 0;
$list_pelanggaran = [];
$list_rapor       = [];
$target_aktif     = null;

if ($sid > 0) {
    $res_tgt = mysqli_query($conn, "SELECT * FROM target_tahfidz WHERE santri_id = $sid ORDER BY id DESC LIMIT 1");
    if ($res_tgt) {
        $target_aktif = mysqli_fetch_assoc($res_tgt);
    }

    $res_st = mysqli_query($conn, "SELECT st.*, p.nama_pengajar FROM setoran_tahfidz st LEFT JOIN pengajar p ON st.pengajar_id = p.id WHERE st.santri_id = $sid ORDER BY st.tanggal DESC, st.id DESC LIMIT 20");
    if ($res_st) {
        while ($r = mysqli_fetch_assoc($res_st)) {
            if ($setoran_terakhir === null) {
                $setoran_terakhir = $r;
            }
            if ($r['jenis_setoran'] === 'Murajaah') {
                $list_murajaah[] = $r;
            } else {
                $list_ziyadah[] = $r;
            }
        }
    }

    $res_ut = mysqli_query($conn, "SELECT ut.*, p.nama_pengajar FROM ujian_tasmi ut LEFT JOIN pengajar p ON ut.penguji_id = p.id WHERE ut.santri_id = $sid ORDER BY ut.tanggal_ujian DESC, ut.id DESC LIMIT 10");
    if ($res_ut) {
        while ($r = mysqli_fetch_assoc($res_ut)) {
            $list_tasmi[] = $r;
        }
    }

    $res_ths = mysqli_query($conn, "SELECT th.*, p.nama_pengajar FROM setoran_tahsin th LEFT JOIN pengajar p ON th.pengajar_id = p.id WHERE th.santri_id = $sid ORDER BY th.tanggal DESC, th.id DESC LIMIT 10");
    if ($res_ths) {
        while ($r = mysqli_fetch_assoc($res_ths)) {
            $list_tahsin[] = $r;
            if ($setoran_terakhir === null) {
                $setoran_terakhir = [
                    'tanggal'       => $r['tanggal'],
                    'jenis_setoran' => 'Bacaan ' . $r['metode_jilid'],
                    'surah_awal'    => $r['metode_jilid'] . ' Hal. ' . $r['halaman'],
                    'ayat_awal'     => '',
                    'ayat_akhir'    => '',
                    'predikat'      => $r['predikat'],
                    'nama_pengajar' => $r['nama_pengajar'],
                    'catatan'       => $r['catatan'],
                ];
            }
        }
    }

    $res_rk_abs = mysqli_query($conn, "
        SELECT
            SUM(CASE WHEN status_kehadiran='Hadir' THEN 1 ELSE 0 END) AS hadir,
            SUM(CASE WHEN status_kehadiran='Sakit' THEN 1 ELSE 0 END) AS sakit,
            SUM(CASE WHEN status_kehadiran='Izin'  THEN 1 ELSE 0 END) AS izin,
            SUM(CASE WHEN status_kehadiran='Alpa'  THEN 1 ELSE 0 END) AS alpa,
            COUNT(*) AS total
        FROM presensi_halaqah WHERE santri_id = $sid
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

    $res_la = mysqli_query($conn, "SELECT * FROM presensi_halaqah WHERE santri_id = $sid ORDER BY tanggal DESC, id DESC LIMIT 21");
    if ($res_la) {
        while ($r = mysqli_fetch_assoc($res_la)) {
            $list_absen[] = $r;
        }
    }

    if (!isset($_GET['tgl_ibadah'])) {
        $res_last_mtb = mysqli_query($conn, "SELECT MAX(tanggal) AS tgl_akhir FROM mutabaah_santri WHERE santri_id = $sid");
        if ($res_last_mtb && ($rlm = mysqli_fetch_assoc($res_last_mtb)) && !empty($rlm['tgl_akhir'])) {
            $tgl_ibadah = $rlm['tgl_akhir'];
        }
    }
    $esc_tgl_ibd = mysqli_real_escape_string($conn, $tgl_ibadah);
    $res_mtb = mysqli_query($conn, "
        SELECT mm.nama_amalan, mm.kategori, mm.target_harian, ms.status_pelaksanaan, ms.catatan
        FROM master_mutabaah mm
        LEFT JOIN mutabaah_santri ms ON (ms.mutabaah_id = mm.id AND ms.santri_id = $sid AND ms.tanggal = '$esc_tgl_ibd')
        WHERE mm.status_aktif = 'Aktif'
        ORDER BY mm.id ASC
    ");
    if ($res_mtb) {
        while ($r = mysqli_fetch_assoc($res_mtb)) {
            if (($r['status_pelaksanaan'] ?? '') === 'Ya') {
                $ibadah_ya++;
            }
            $list_ibadah[] = $r;
        }
    }

    $res_plg = mysqli_query($conn, "
        SELECT ps.*, jp.nama_pelanggaran, jp.kategori, p.nama_pengajar
        FROM pelanggaran_santri ps
        LEFT JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
        LEFT JOIN pengajar p ON ps.pengajar_id = p.id
        WHERE ps.santri_id = $sid
        ORDER BY ps.tanggal DESC, ps.id DESC
    ");
    if ($res_plg) {
        while ($r = mysqli_fetch_assoc($res_plg)) {
            $total_poin += (int) $r['poin_saat_itu'];
            $list_pelanggaran[] = $r;
        }
    }

    $res_rpr = mysqli_query($conn, "
        SELECT r.*, p.nama_pengajar
        FROM rapor_semester r
        LEFT JOIN pengajar p ON r.pengajar_id = p.id
        WHERE r.santri_id = $sid AND r.status_publikasi = 'Terbit'
        ORDER BY r.id DESC
    ");
    if ($res_rpr) {
        while ($r = mysqli_fetch_assoc($res_rpr)) {
            $list_rapor[] = $r;
        }
    }
}

// Status Sikap & Kedisiplinan
if ($total_poin >= 50) {
    $info_sikap = [
        'judul' => 'Perlu Perhatian Khusus (Kartu Merah)',
        'pesan' => 'Mohon Bapak/Ibu berkenan berkomunikasi dengan pembimbing terkait evaluasi pembinaan ananda.',
        'bg'    => '#fef2f2', 'border' => '#fecaca', 'teks' => '#991b1b'
    ];
} elseif ($total_poin >= 30) {
    $info_sikap = [
        'judul' => 'Dalam Pembinaan Disiplin (Kartu Kuning)',
        'pesan' => 'Ananda sedang dalam pendampingan agar lebih tertib mengikuti aturan asrama.',
        'bg'    => '#fffbeb', 'border' => '#fde68a', 'teks' => '#92400e'
    ];
} elseif ($total_poin >= 15) {
    $info_sikap = [
        'judul' => 'Cukup Baik (Ada Nasihat Lisan)',
        'pesan' => 'Secara umum baik, terdapat pengingat ringan ketertiban harian.',
        'bg'    => '#f0f9ff', 'border' => '#bae6fd', 'teks' => '#075985'
    ];
} else {
    $info_sikap = [
        'judul' => 'Baik & Tertib',
        'pesan' => 'Alhamdulillah, ananda mengikuti kegiatan dan aturan asrama dengan baik.',
        'bg'    => '#f0fdf4', 'border' => '#bbf7d0', 'teks' => '#166534'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Orang Tua — SIMS Rumah Qur'an Qurthuba</title>
    <link rel="icon" type="image/png" href="<?= e(logo_lembaga_url()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --siata-teal: #256169;
            --siata-teal-dark: #1b4b52;
            --siata-teal-soft: #eef5f6;
            --siata-sand: #c9b28a;
            --surface-bg: #f4f6f8;
            --card-border: #dde4e8;
            --text-main: #0f172a;
            --text-sub: #475569;
            --base-size: 16px;
        }
        html {
            font-size: var(--base-size);
        }
        html.font-besar {
            --base-size: 18.5px;
        }
        body {
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--surface-bg);
            color: var(--text-main);
            padding-bottom: 88px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            letter-spacing: -0.015em;
        }
        @media (min-width: 768px) {
            body { padding-bottom: 44px; }
        }

        /* Navbar Atas Bersih */
        .ortu-navbar {
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .ortu-container {
            max-width: 980px;
            margin: 0 auto;
            padding: 0 16px;
        }

        /* ====================================================================
           KOTAK PROFIL SANTRI (DESAIN BERSIH, NATURAL & IDENTIK GAYA SIATA)
           ==================================================================== */
        .profil-santri-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 6px 16px rgba(15, 23, 42, 0.03);
            margin-top: 20px;
            margin-bottom: 20px;
        }
        .profil-santri-topbar {
            background-color: var(--siata-teal);
            border-bottom: 3px solid var(--siata-sand);
            color: #ffffff;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .sapaan-teks {
            font-size: 0.93rem;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.9);
            letter-spacing: 0.005em;
        }
        .sapaan-teks strong {
            color: #ffffff;
            font-weight: 600;
        }
        .status-santri-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(15, 23, 42, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 6px;
            letter-spacing: 0.01em;
        }
        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background-color: #4ade80;
            display: inline-block;
        }
        .status-dot.non-aktif {
            background-color: #fbbf24;
        }
        .profil-santri-body {
            padding: 22px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 22px;
            flex-wrap: wrap;
        }
        .profil-kiri {
            display: flex;
            align-items: center;
            gap: 20px;
            flex: 1 1 500px;
        }
        .pas-foto-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex-shrink: 0;
        }
        .pas-foto-frame {
            width: 88px;
            height: 114px;
            border-radius: 8px;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 3px;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .pas-foto-frame:hover {
            border-color: var(--siata-teal);
            box-shadow: 0 4px 12px rgba(37, 97, 105, 0.15);
        }
        .pas-foto-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 5px;
            display: block;
        }
        .pas-foto-hint {
            font-size: 0.68rem;
            color: #64748b;
            margin-top: 5px;
            font-weight: 500;
        }
        .profil-detail-utama {
            flex: 1;
            min-width: 0;
        }
        .profil-sub-identitas {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.79rem;
            font-weight: 600;
            color: var(--siata-teal);
            margin-bottom: 3px;
        }
        .nama-santri-utama {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 1.44rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 12px 0;
            line-height: 1.22;
            letter-spacing: -0.02em;
        }
        .meta-santri-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(120px, auto));
            gap: 10px 22px;
            padding-top: 11px;
            border-top: 1px solid #edf2f7;
        }
        .meta-kolom-label {
            font-size: 0.74rem;
            font-weight: 500;
            color: #64748b;
            margin-bottom: 1px;
        }
        .meta-kolom-nilai {
            font-size: 0.89rem;
            font-weight: 600;
            color: #1e293b;
            line-height: 1.35;
        }
        .profil-aksi-kanan {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
        }
        .btn-kontak-pembimbing {
            background-color: var(--siata-teal);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--siata-teal);
            transition: background-color 0.18s ease;
            white-space: nowrap;
        }
        .btn-kontak-pembimbing:hover {
            background-color: var(--siata-teal-dark);
            border-color: var(--siata-teal-dark);
            color: #ffffff;
        }
        .kontak-sub-hint {
            font-size: 0.73rem;
            color: #64748b;
        }
        @media (max-width: 767.98px) {
            .meta-santri-strip {
                grid-template-columns: 1fr 1fr;
            }
            .profil-aksi-kanan {
                width: 100%;
                align-items: stretch;
            }
            .btn-kontak-pembimbing {
                width: 100%;
                justify-content: center;
            }
            .kontak-sub-hint {
                text-align: center;
            }
        }
        @media (max-width: 575.98px) {
            .profil-santri-topbar {
                padding: 11px 16px;
            }
            .profil-santri-body {
                padding: 18px 16px;
            }
            .profil-kiri {
                align-items: flex-start;
                gap: 14px;
            }
            .pas-foto-frame {
                width: 76px;
                height: 98px;
            }
            .nama-santri-utama {
                font-size: 1.22rem;
            }
            .meta-santri-strip {
                grid-template-columns: 1fr;
                gap: 8px;
            }
        }

        /* ====================================================================
           NAVIGASI 5 MENU SEDERHANA (LAYAR TABLET / LAPTOP)
           ==================================================================== */
        .menu-ortu-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .menu-ortu-btn {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 11px;
            padding: 13px 10px;
            text-align: center;
            text-decoration: none;
            color: var(--text-sub);
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.18s ease;
        }
        .menu-ortu-btn i {
            font-size: 1.25rem;
            color: var(--siata-teal);
        }
        .menu-ortu-btn:hover {
            border-color: var(--siata-teal);
            background: var(--siata-teal-soft);
            color: var(--text-main);
        }
        .menu-ortu-btn.active {
            background: var(--siata-teal);
            border-color: var(--siata-teal);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 97, 105, 0.2);
        }
        .menu-ortu-btn.active i {
            color: #ffffff;
        }
        @media (max-width: 767.98px) {
            .menu-ortu-grid { display: none; }
        }

        /* Navigasi Bawah Layar HP */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #ffffff;
            border-top: 1px solid var(--card-border);
            display: flex;
            justify-content: space-around;
            padding: 7px 4px 9px;
            z-index: 1030;
            box-shadow: 0 -2px 12px rgba(15, 23, 42, 0.06);
        }
        .mobile-nav-item {
            text-decoration: none;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 4px 10px;
            border-radius: 8px;
        }
        .mobile-nav-item i {
            font-size: 1.18rem;
        }
        .mobile-nav-item.active {
            color: var(--siata-teal);
            background: var(--siata-teal-soft);
            font-weight: 700;
        }
        @media (min-width: 768px) {
            .mobile-bottom-nav { display: none; }
        }

        /* Kartu Konten & Statistik */
        .ortu-card {
            background: #ffffff;
            border-radius: 13px;
            border: 1px solid var(--card-border);
            padding: 22px 24px;
            margin-bottom: 18px;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.025);
        }
        .ortu-stat-box {
            border-radius: 12px;
            padding: 18px 20px;
            height: 100%;
            border: 1px solid var(--card-border);
            background: #ffffff;
        }
        .ortu-stat-label {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--text-sub);
        }
        .ortu-stat-angka {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.65rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.2;
            margin: 6px 0 4px;
        }
        .riwayat-item {
            border: 1px solid #e2e8f0;
            border-radius: 11px;
            padding: 16px 18px;
            margin-bottom: 12px;
            background: #ffffff;
        }

        /* Lencana Halus (Tidak Mencolok) */
        .badge-soft-emerald { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-weight: 600; }
        .badge-soft-teal    { background: #eef5f6; color: #1b4b52; border: 1px solid #b8d4d8; font-weight: 600; }
        .badge-soft-blue    { background: #f0f9ff; color: #075985; border: 1px solid #bae6fd; font-weight: 600; }
        .badge-soft-amber   { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; font-weight: 600; }
        .badge-soft-slate   { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; }

        .btn-ukuran-teks {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: var(--text-main);
            font-weight: 600;
            font-size: 0.84rem;
            border-radius: 8px;
            padding: 6px 12px;
        }
        .btn-ukuran-teks.aktif {
            background: var(--siata-teal);
            color: #ffffff;
            border-color: var(--siata-teal);
        }
        .btn-siata-solid {
            background: var(--siata-teal);
            color: #ffffff;
            border: 1px solid var(--siata-teal);
            font-weight: 600;
            border-radius: 9px;
        }
        .btn-siata-solid:hover {
            background: var(--siata-teal-dark);
            color: #ffffff;
        }
        .btn-siata-outline {
            background: #ffffff;
            color: var(--siata-teal);
            border: 1px solid var(--siata-teal);
            font-weight: 600;
            border-radius: 9px;
        }
        .btn-siata-outline:hover {
            background: var(--siata-teal-soft);
            color: var(--siata-teal-dark);
        }
    </style>
</head>
<body>

    <!-- HEADER ATAS -->
    <header class="ortu-navbar">
        <div class="ortu-container d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="<?= e(logo_lembaga_url()) ?>" alt="Logo"
                     style="width:40px;height:40px;object-fit:contain;border-radius:8px;border:1px solid #e2e8f0;padding:2px;background:#fff;">
                <div>
                    <div class="fw-bold text-dark" style="font-size:0.98rem;line-height:1.15;">Rumah Qur'an Qurthuba</div>
                    <div style="font-size:0.78rem;color:var(--siata-teal);font-weight:600;">Portal Orang Tua Santri</div>
                </div>
            </a>

            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnPerbesarTeks" class="btn-ukuran-teks" title="Perbesar ukuran tulisan">
                    <i class="fa-solid fa-text-height me-1"></i> <span id="lblUkuranTeks">Perbesar Tulisan</span>
                </button>
                <a href="logout.php" class="btn btn-outline-danger btn-sm fw-semibold px-3 py-1" style="border-radius:8px;font-size:0.84rem;">
                    <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Keluar
                </a>
            </div>
        </div>
    </header>

    <main class="ortu-container">

        <?php if (!$anak): ?>
            <div class="ortu-card text-center mt-4 py-5">
                <h5 class="fw-bold mb-2">Data Santri Belum Terhubung</h5>
                <p class="text-muted mb-3">Akun ini belum dihubungkan ke data santri. Silakan hubungi pengurus Rumah Qur'an Qurthuba.</p>
                <a href="<?= e($wa_link) ?>" target="_blank" class="btn-kontak-pembimbing">
                    <i class="fa-brands fa-whatsapp"></i> Hubungi Pengurus Pesantren
                </a>
            </div>
        <?php else: ?>

            <!-- KOTAK PROFIL ANAK (DESAIN KARTU IDENTITAS SANTRI BERSIH & NATURAL) -->
            <?php
                $is_aktif_santri = (($anak['status_santri'] ?? 'Aktif') === 'Aktif');
                $nis_tampil      = !empty($anak['nis']) ? str_pad((string) $anak['nis'], 4, '0', STR_PAD_LEFT) : str_pad((string) $anak['id'], 4, '0', STR_PAD_LEFT);
                // Ambil nama kelas/kelompok singkat dalam kurung bila ada (mis: "Tahsin Dasar A"), agar tidak duplikat nama ustadz
                $raw_hlq = trim((string) ($anak['nama_halaqah'] ?? $anak['kelompok_musyrif'] ?? ''));
                if (preg_match('/\(([^)]+)\)/', $raw_hlq, $m_hlq)) {
                    $label_kelompok = trim($m_hlq[1]);
                } elseif ($raw_hlq !== '') {
                    $label_kelompok = $raw_hlq;
                } else {
                    $label_kelompok = $anak['kategori_halaqah'] ?? 'Reguler';
                }
            ?>
            <section class="profil-santri-card">
                <div class="profil-santri-topbar">
                    <div class="sapaan-teks">
                        Assalamu'alaikum, <strong><?= e($sapaan_ortu) ?></strong>
                    </div>
                    <div class="status-santri-pill">
                        <span class="status-dot <?= $is_aktif_santri ? '' : 'non-aktif' ?>"></span>
                        <span>Santri <?= e($anak['status_santri']) ?></span>
                    </div>
                </div>

                <div class="profil-santri-body">
                    <div class="profil-kiri">
                        <div class="pas-foto-wrap">
                            <div class="pas-foto-frame" data-bs-toggle="modal" data-bs-target="#modalLihatFotoAnak" title="Klik untuk memperbesar pas foto">
                                <img src="<?= e($foto_anak) ?>" alt="Pas Foto <?= e($anak['nama_santri']) ?>">
                            </div>
                            <span class="pas-foto-hint">Klik perbesar</span>
                        </div>

                        <div class="profil-detail-utama">
                            <div class="profil-sub-identitas">
                                <span>No. Induk <?= e($nis_tampil) ?></span>
                                <span style="color:#cbd5e1;">&bull;</span>
                                <span>Data Putra / Putri</span>
                            </div>
                            <h2 class="nama-santri-utama"><?= e($anak['nama_santri']) ?></h2>

                            <div class="meta-santri-strip">
                                <div>
                                    <div class="meta-kolom-label">Jenjang &amp; Angkatan</div>
                                    <div class="meta-kolom-nilai"><?= e($anak['jenjang']) ?> &middot; <?= e($anak['tahun_angkatan']) ?></div>
                                </div>
                                <div>
                                    <div class="meta-kolom-label">Program &amp; Kelompok</div>
                                    <div class="meta-kolom-nilai"><?= e($label_kelompok) ?></div>
                                </div>
                                <div>
                                    <div class="meta-kolom-label">Ustadz Pembimbing</div>
                                    <div class="meta-kolom-nilai"><?= e($anak['nama_pengajar'] ?? 'Musyrif Halaqah') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="profil-aksi-kanan">
                        <a href="<?= e($wa_link) ?>" target="_blank" class="btn-kontak-pembimbing">
                            <i class="fa-brands fa-whatsapp fs-6"></i>
                            <span>Hubungi Pembimbing</span>
                        </a>
                        <span class="kontak-sub-hint">Chat langsung via WhatsApp</span>
                    </div>
                </div>
            </section>

            <!-- 5 MENU UTAMA (TABLET / LAPTOP) -->
            <nav class="menu-ortu-grid" aria-label="Menu Utama Orang Tua">
                <a href="index.php?menu=beranda" class="menu-ortu-btn <?= $menu_ortu === 'beranda' ? 'active' : '' ?>">
                    <i class="fa-solid fa-grip"></i>
                    <span>Ringkasan</span>
                </a>
                <a href="index.php?menu=hafalan" class="menu-ortu-btn <?= $menu_ortu === 'hafalan' ? 'active' : '' ?>">
                    <i class="fa-solid fa-book-quran"></i>
                    <span>Hafalan &amp; Mengaji</span>
                </a>
                <a href="index.php?menu=kehadiran" class="menu-ortu-btn <?= $menu_ortu === 'kehadiran' ? 'active' : '' ?>">
                    <i class="fa-regular fa-calendar-check"></i>
                    <span>Kehadiran</span>
                </a>
                <a href="index.php?menu=ibadah" class="menu-ortu-btn <?= $menu_ortu === 'ibadah' ? 'active' : '' ?>">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Ibadah &amp; Sikap</span>
                </a>
                <a href="index.php?menu=rapor" class="menu-ortu-btn <?= $menu_ortu === 'rapor' ? 'active' : '' ?>">
                    <i class="fa-regular fa-file-lines"></i>
                    <span>Rapor Semester</span>
                </a>
            </nav>

            <!-- ==============================================================
                 MENU 1: RINGKASAN PERKEMBANGAN ANAK
                 ============================================================== -->
            <?php if ($menu_ortu === 'beranda'): ?>

                <!-- Kabar Mengaji Terakhir -->
                <div class="ortu-card" style="border-left: 4px solid var(--siata-teal);">
                    <div class="fw-bold mb-1" style="color:var(--siata-teal);font-size:0.95rem;">
                        Catatan Mengaji Terakhir
                    </div>
                    <?php if ($setoran_terakhir): ?>
                        <?php
                            $jenis_ramah = match ($setoran_terakhir['jenis_setoran']) {
                                'Ziyadah'  => 'Hafalan Baru (Ziyadah)',
                                'Murajaah' => 'Mengulang Hafalan (Muraja\'ah)',
                                default    => $setoran_terakhir['jenis_setoran'],
                            };
                            $pred_info = arti_predikat($setoran_terakhir['predikat'] ?? '');
                            $materi_str = $setoran_terakhir['surah_awal'];
                            if (!empty($setoran_terakhir['ayat_awal'])) {
                                $materi_str .= ' ayat ' . $setoran_terakhir['ayat_awal'];
                                if (!empty($setoran_terakhir['ayat_akhir'])) {
                                    $materi_str .= '–' . $setoran_terakhir['ayat_akhir'];
                                }
                            }
                        ?>
                        <p class="mb-2 text-dark" style="font-size:1rem;">
                            Pada <strong><?= e(tgl_indo_ramah($setoran_terakhir['tanggal'])) ?></strong>, ananda menyetorkan
                            <strong><?= e($jenis_ramah) ?></strong> materi <strong><?= e($materi_str) ?></strong>
                            bersama <strong><?= e($setoran_terakhir['nama_pengajar'] ?? 'Ustadz Pembimbing') ?></strong>
                            dengan hasil <span class="badge <?= e($pred_info['cls']) ?> px-2 py-1 rounded"><?= e($pred_info['label']) ?></span>.
                        </p>
                        <?php if (!empty($setoran_terakhir['catatan'])): ?>
                            <div class="small text-secondary">
                                Catatan Pembimbing: <em>"<?= e($setoran_terakhir['catatan']) ?>"</em>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mb-0 text-muted">Belum ada catatan setoran terbaru yang dicatat oleh pembimbing.</p>
                    <?php endif; ?>
                </div>

                <!-- 4 Kotak Informasi Utama -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Capaian Hafalan Al-Qur'an</div>
                            <div class="ortu-stat-angka" style="color:var(--siata-teal);">
                                <?= $hafalan_juz ?> Juz <span class="fs-6 fw-normal text-muted">/ target <?= $target_juz ?> Juz</span>
                            </div>
                            <div class="progress my-2" style="height:10px;border-radius:6px;background:#e2e8f0;">
                                <div class="progress-bar" role="progressbar" style="width:<?= $persen_hafalan ?>%;background:var(--siata-teal);"></div>
                            </div>
                            <div class="small text-muted">Tercapai <strong><?= $persen_hafalan ?>%</strong> dari target program.</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Tingkat Bacaan Saat Ini</div>
                            <div class="ortu-stat-angka" style="font-size:1.35rem;">
                                <?= e($anak['jilid_tahsin'] ?: "Al-Qur'an / Tajwid") ?>
                            </div>
                            <div class="small text-muted mt-2">
                                Kelompok: <?= e($anak['nama_halaqah'] ?? $anak['kelompok_musyrif']) ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Kehadiran Mengikuti Kegiatan</div>
                            <div class="ortu-stat-angka">
                                <?= $rekap_absen['persen'] ?>% Hadir
                            </div>
                            <div class="small text-muted">
                                Hadir <strong><?= $rekap_absen['hadir'] ?> sesi</strong> &bull; Sakit <?= $rekap_absen['sakit'] ?> &bull; Izin <?= $rekap_absen['izin'] ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ortu-stat-box" style="background:<?= e($info_sikap['bg']) ?>;border-color:<?= e($info_sikap['border']) ?>;">
                            <div class="ortu-stat-label" style="color:<?= e($info_sikap['teks']) ?>;">Sikap &amp; Ketertiban Asrama</div>
                            <div class="fw-bold my-1" style="font-size:1.2rem;color:<?= e($info_sikap['teks']) ?>;">
                                <?= e($info_sikap['judul']) ?>
                            </div>
                            <div class="small" style="color:<?= e($info_sikap['teks']) ?>;">
                                <?= e($info_sikap['pesan']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tombol Akses Cepat -->
                <div class="ortu-card">
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <a href="index.php?menu=hafalan" class="btn btn-siata-outline w-100 py-2 px-3 text-center">
                                Lihat Riwayat Hafalan &amp; Mengaji
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="index.php?menu=rapor" class="btn btn-siata-solid w-100 py-2 px-3 text-center">
                                Lihat &amp; Cetak Rapor Semester
                            </a>
                        </div>
                    </div>
                </div>

            <!-- ==============================================================
                 MENU 2: HAFALAN & MENGAJI
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'hafalan'): ?>

                <?php if ($target_aktif): ?>
                <div class="ortu-card" style="background:var(--siata-teal-soft);border-color:#b8d4d8;">
                    <h6 class="fw-bold mb-1" style="color:var(--siata-teal-dark);">Target Hafalan Semester Ini</h6>
                    <p class="mb-2 text-dark small">
                        Target: <strong><?= e($target_aktif['juz_target']) ?></strong> —
                        Tercapai <strong><?= (int) $target_aktif['tercapai_halaman'] ?> halaman</strong> dari <?= (int) $target_aktif['target_halaman'] ?> halaman (<strong><?= (float) $target_aktif['persentase_capaian'] ?>%</strong>)
                    </p>
                    <div class="progress" style="height:10px;border-radius:6px;background:#ffffff;">
                        <div class="progress-bar" style="width:<?= min(100, (float) $target_aktif['persentase_capaian']) ?>%;background:var(--siata-teal);"></div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="ortu-card">
                    <h5 class="fw-bold mb-1" style="font-size:1.1rem;">Setoran Hafalan Baru (Ziyadah)</h5>
                    <p class="text-muted small mb-3">Daftar ayat-ayat baru yang telah disetorkan ananda:</p>

                    <?php if (empty($list_ziyadah)): ?>
                        <div class="p-3 rounded bg-light text-muted text-center small">Belum ada riwayat setoran hafalan baru.</div>
                    <?php else: ?>
                        <?php foreach ($list_ziyadah as $z): ?>
                            <?php $pr = arti_predikat($z['predikat']); ?>
                            <div class="riwayat-item">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                    <div class="fw-bold text-dark">
                                        Surat <?= e($z['surah_awal']) ?> (Ayat <?= (int) $z['ayat_awal'] ?>–<?= (int) $z['ayat_akhir'] ?>) &bull; Juz <?= (int) $z['juz'] ?>
                                    </div>
                                    <span class="badge <?= e($pr['cls']) ?> px-2 py-1 rounded"><?= e($pr['label']) ?></span>
                                </div>
                                <div class="small text-secondary">
                                    <?= e(tgl_indo_ramah($z['tanggal'])) ?> &bull; Pembimbing: <strong><?= e($z['nama_pengajar'] ?? '-') ?></strong>
                                </div>
                                <?php if (!empty($z['catatan'])): ?>
                                    <div class="mt-2 p-2 rounded bg-light small text-dark">
                                        Catatan: <?= e($z['catatan']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="ortu-card">
                    <h5 class="fw-bold mb-1" style="font-size:1.1rem;">Mengulang Hafalan Lama (Muraja'ah)</h5>
                    <p class="text-muted small mb-3">Catatan pengulangan hafalan agar tetap lancar:</p>

                    <?php if (empty($list_murajaah)): ?>
                        <div class="p-3 rounded bg-light text-muted text-center small">Belum ada riwayat mengulang hafalan.</div>
                    <?php else: ?>
                        <?php foreach ($list_murajaah as $m): ?>
                            <?php $pr = arti_predikat($m['predikat']); ?>
                            <div class="riwayat-item">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                    <div class="fw-bold text-dark">
                                        Surat <?= e($m['surah_awal']) ?> (Ayat <?= (int) $m['ayat_awal'] ?>–<?= (int) $m['ayat_akhir'] ?>) &bull; Juz <?= (int) $m['juz'] ?>
                                    </div>
                                    <span class="badge <?= e($pr['cls']) ?> px-2 py-1 rounded"><?= e($pr['label']) ?></span>
                                </div>
                                <div class="small text-secondary">
                                    <?= e(tgl_indo_ramah($m['tanggal'])) ?> &bull; Pembimbing: <strong><?= e($m['nama_pengajar'] ?? '-') ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="ortu-card">
                    <h5 class="fw-bold mb-1" style="font-size:1.1rem;">Ujian Hafalan &amp; Belajar Baca Al-Qur'an (Tahsin)</h5>
                    <p class="text-muted small mb-3">Riwayat ujian evaluasi 10 halaman / juz dan bacaan jilid:</p>

                    <?php if (empty($list_tasmi) && empty($list_tahsin)): ?>
                        <div class="p-3 rounded bg-light text-muted text-center small">Belum ada catatan ujian atau setoran jilid.</div>
                    <?php else: ?>
                        <?php foreach ($list_tasmi as $ut): ?>
                            <div class="riwayat-item">
                                <div class="d-flex justify-content-between flex-wrap gap-2">
                                    <div class="fw-bold text-dark"><?= e($ut['jenis_ujian']) ?> — <?= e($ut['juz_diujikan']) ?></div>
                                    <span class="badge badge-soft-emerald px-2 py-1 rounded">Nilai <?= number_format((float) $ut['nilai_akhir'], 0) ?> (<?= e($ut['status_lulus']) ?>)</span>
                                </div>
                                <div class="small text-secondary mt-1">
                                    <?= e(tgl_indo_ramah($ut['tanggal_ujian'])) ?> &bull; Penguji: <?= e($ut['nama_pengajar'] ?? '-') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php foreach ($list_tahsin as $th): ?>
                            <?php $pr = arti_predikat($th['predikat']); ?>
                            <div class="riwayat-item">
                                <div class="d-flex justify-content-between flex-wrap gap-2">
                                    <div class="fw-bold text-dark">Bacaan <?= e($th['metode_jilid']) ?> — Halaman <?= e($th['halaman']) ?></div>
                                    <span class="badge <?= e($pr['cls']) ?> px-2 py-1 rounded"><?= e($pr['label']) ?></span>
                                </div>
                                <div class="small text-secondary mt-1">
                                    <?= e(tgl_indo_ramah($th['tanggal'])) ?> &bull; Pembimbing: <?= e($th['nama_pengajar'] ?? '-') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <!-- ==============================================================
                 MENU 3: KEHADIRAN HARIAN
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'kehadiran'): ?>

                <div class="row g-3 mb-3 text-center">
                    <div class="col-6 col-md-3">
                        <div class="ortu-stat-box">
                            <div class="ortu-stat-label">Hadir</div>
                            <div class="ortu-stat-angka text-success"><?= $rekap_absen['hadir'] ?></div>
                            <small class="text-muted">Sesi</small>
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
                    <h5 class="fw-bold mb-1" style="font-size:1.1rem;">Riwayat Kehadiran Kegiatan Harian</h5>
                    <p class="text-muted small mb-3">Catatan kehadiran pada 7 sesi kegiatan harian di asrama dan halaqah:</p>

                    <?php if (empty($list_absen)): ?>
                        <div class="p-3 rounded bg-light text-muted text-center small">Belum ada catatan kehadiran.</div>
                    <?php else: ?>
                        <?php foreach ($list_absen as $ab): ?>
                            <?php
                                $badge_abs = match ($ab['status_kehadiran']) {
                                    'Hadir' => ['txt' => 'Hadir', 'cls' => 'badge-soft-emerald'],
                                    'Sakit' => ['txt' => 'Sakit', 'cls' => 'badge-soft-amber'],
                                    'Izin'  => ['txt' => 'Izin',  'cls' => 'badge-soft-blue'],
                                    default => ['txt' => 'Belum Hadir', 'cls' => 'bg-danger-subtle text-danger border border-danger-subtle'],
                                };
                            ?>
                            <div class="riwayat-item py-3">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="fw-semibold text-dark"><?= e($ab['sesi_halaqah']) ?></div>
                                        <div class="small text-muted">
                                            <?= e(tgl_indo_ramah($ab['tanggal'])) ?>
                                            <?= !empty($ab['waktu_hadir']) ? ' &bull; Pukul ' . e(substr($ab['waktu_hadir'], 0, 5)) . ' WIB' : '' ?>
                                            <?= !empty($ab['keterangan']) ? ' &bull; ' . e($ab['keterangan']) : '' ?>
                                        </div>
                                    </div>
                                    <span class="badge <?= e($badge_abs['cls']) ?> px-3 py-1 rounded"><?= e($badge_abs['txt']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <!-- ==============================================================
                 MENU 4: IBADAH HARIAN & SIKAP
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'ibadah'): ?>

                <div class="ortu-card" style="background:<?= e($info_sikap['bg']) ?>;border-color:<?= e($info_sikap['border']) ?>;">
                    <h6 class="fw-bold mb-1" style="color:<?= e($info_sikap['teks']) ?>;">
                        Catatan Sikap &amp; Kedisiplinan: <?= e($info_sikap['judul']) ?>
                    </h6>
                    <p class="mb-1 small" style="color:<?= e($info_sikap['teks']) ?>;"><?= e($info_sikap['pesan']) ?></p>
                    <div class="small fw-semibold" style="color:<?= e($info_sikap['teks']) ?>;">
                        Akumulasi Poin: <?= $total_poin ?> Poin <em>(0–14 poin = Aman &amp; Tertib)</em>
                    </div>

                    <?php if (!empty($list_pelanggaran)): ?>
                        <hr>
                        <div class="fw-bold small mb-2" style="color:<?= e($info_sikap['teks']) ?>;">Riwayat Catatan Pembinaan:</div>
                        <?php foreach ($list_pelanggaran as $pl): ?>
                            <div class="bg-white rounded p-3 mb-2 border">
                                <div class="d-flex justify-content-between flex-wrap gap-1">
                                    <strong class="text-dark small"><?= e($pl['nama_pelanggaran']) ?></strong>
                                    <span class="badge badge-soft-slate"><?= e(tgl_indo_ramah($pl['tanggal'])) ?> (<?= (int) $pl['poin_saat_itu'] ?> Poin)</span>
                                </div>
                                <div class="small text-muted mt-1">Tindak lanjut: <?= e($pl['tindakan_sanksi'] ?: '-') ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="ortu-card">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1" style="font-size:1.1rem;">Pelaksanaan Ibadah Harian Anak</h5>
                            <div class="small text-muted">
                                Tanggal: <strong><?= e(tgl_indo_ramah($tgl_ibadah)) ?></strong> &bull;
                                Terlaksana: <strong style="color:var(--siata-teal);"><?= $ibadah_ya ?> dari <?= count($list_ibadah) ?> kegiatan</strong>
                            </div>
                        </div>
                        <form method="GET" action="index.php" class="d-flex align-items-center gap-2">
                            <input type="hidden" name="menu" value="ibadah">
                            <input type="date" name="tgl_ibadah" class="form-control form-control-sm" value="<?= e($tgl_ibadah) ?>" onchange="this.form.submit()">
                        </form>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($list_ibadah as $no_ib => $ib): ?>
                            <?php
                                $st_ib = $ib['status_pelaksanaan'] ?? '';
                                if ($st_ib === 'Ya') {
                                    $lbl_ib = 'Terlaksana';
                                    $cls_ib = 'badge-soft-emerald';
                                } elseif ($st_ib === 'Uzur') {
                                    $lbl_ib = 'Izin / Uzur';
                                    $cls_ib = 'badge-soft-amber';
                                } elseif ($st_ib === 'Tidak') {
                                    $lbl_ib = 'Belum Terlaksana';
                                    $cls_ib = 'bg-danger-subtle text-danger border border-danger-subtle';
                                } else {
                                    $lbl_ib = 'Belum Dicatat';
                                    $cls_ib = 'badge-soft-slate';
                                }
                            ?>
                            <div class="p-3 rounded border d-flex justify-content-between align-items-center flex-wrap gap-2 bg-white">
                                <div>
                                    <div class="fw-semibold text-dark"><?= ($no_ib + 1) ?>. <?= e($ib['nama_amalan']) ?></div>
                                    <div class="small text-muted"><?= e($ib['kategori']) ?> &bull; <?= e($ib['target_harian']) ?></div>
                                </div>
                                <span class="badge <?= e($cls_ib) ?> px-3 py-1 rounded"><?= e($lbl_ib) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <!-- ==============================================================
                 MENU 5: RAPOR SEMESTER ANAK
                 ============================================================== -->
            <?php elseif ($menu_ortu === 'rapor'): ?>

                <div class="ortu-card">
                    <h5 class="fw-bold mb-1" style="font-size:1.1rem;">Laporan Perkembangan Santri (Rapor Semester)</h5>
                    <p class="text-muted small mb-4">Silakan tekan tombol <strong>Buka &amp; Unduh PDF Rapor</strong> untuk melihat atau menyimpan lembar rapor resmi 3 halaman A4.</p>

                    <?php if (empty($list_rapor)): ?>
                        <div class="p-4 rounded bg-light text-center border">
                            <h6 class="fw-bold text-dark mb-1">Laporan Perkembangan Santri Belum Tersedia</h6>
                            <p class="small text-muted mb-0">Rapor periode ini sedang dalam tahap penyusunan oleh Musyrif/Musyrifah pembimbing.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($list_rapor as $rp): ?>
                            <?php
                                $prd_lbl = !empty($rp['periode_laporan'])
                                    ? $rp['periode_laporan']
                                    : rapor_default_periode($rp['semester'], $rp['tahun_ajaran']);
                                $det_ortu = rapor_parse_detail($rp, $list_pelanggaran);
                                $sum_q_o  = 0;
                                foreach ($det_ortu['quran'] as $qo) {
                                    $sum_q_o += (int) $qo['nilai'];
                                }
                                $rata_q_o = round($sum_q_o / count($det_ortu['quran']), 1);
                                $dsp_ok_o = 0;
                                foreach ($det_ortu['disiplin'] as $do) {
                                    if ($do['status'] === 'Tercapai') $dsp_ok_o++;
                                }
                                $saran_ortu_tampil = !empty($rp['saran_orang_tua'])
                                    ? $rp['saran_orang_tua']
                                    : 'Mohon bantuan dan doa dari orang tua/wali agar selalu mengingatkan serta menyemangati ananda dalam mengikuti kegiatan pesantren dan mencapai target hariannya dengan baik.';
                            ?>
                            <div class="p-4 rounded border mb-3" style="background:#fcfdfd;">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-3 border-bottom">
                                    <div>
                                        <span class="badge badge-soft-teal px-2 py-1 rounded mb-1">Laporan Perkembangan Santri</span>
                                        <h5 class="fw-bold text-dark mb-0">
                                            Periode <?= e($prd_lbl) ?> (Semester <?= e($rp['semester']) ?>)
                                        </h5>
                                        <small class="text-muted">Terbit: <?= e(tgl_indo_ramah($rp['tanggal_terbit'])) ?> &bull; Musyrif/Musyrifah: <?= e($rp['nama_pengajar'] ?? '-') ?></small>
                                    </div>
                                    <a href="modules/rapor/cetak_rapor.php?id=<?= (int) $rp['id'] ?>" target="_blank"
                                       class="btn btn-siata-solid px-4 py-2">
                                        <i class="fa-solid fa-file-pdf me-2"></i> Buka &amp; Unduh PDF Rapor
                                    </a>
                                </div>

                                <div class="row g-3 text-center mb-3">
                                    <div class="col-6 col-md-3">
                                        <div class="bg-white p-3 rounded border">
                                            <div class="small text-muted">Total Hafalan</div>
                                            <div class="fs-5 fw-bold" style="color:var(--siata-teal);"><?= (float) $rp['total_hafalan_juz'] ?> Juz</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="bg-white p-3 rounded border">
                                            <div class="small text-muted">Pembelajaran Al-Qur'an</div>
                                            <div class="fs-5 fw-bold text-dark"><?= number_format($rata_q_o, 1) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="bg-white p-3 rounded border">
                                            <div class="small text-muted">Akhlak Santri</div>
                                            <div class="fs-5 fw-bold text-dark">Predikat <?= e($rp['nilai_akhlak']) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="bg-white p-3 rounded border">
                                            <div class="small text-muted">Kedisiplinan</div>
                                            <div class="fs-5 fw-bold text-dark"><?= $dsp_ok_o ?>/8 Tercapai</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-white p-3 rounded border mb-2 small">
                                    <div class="fw-bold text-secondary mb-1">Catatan Musyrif/Musyrifah:</div>
                                    <div class="text-dark"><?= e($rp['catatan_muhaffizh'] ?: '-') ?></div>
                                </div>
                                <div class="bg-white p-3 rounded border mb-2 small">
                                    <div class="fw-bold text-secondary mb-1">Saran untuk Orang Tua/Wali:</div>
                                    <div class="text-dark"><?= e($saran_ortu_tampil) ?></div>
                                </div>
                                <?php if (!empty($rp['catatan_mudir'])): ?>
                                <div class="bg-white p-3 rounded border small">
                                    <div class="fw-bold text-secondary mb-1">Pesan Pimpinan Pesantren (<?= e($lembaga['mudir_pimpinan']) ?>):</div>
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
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header py-2" style="background:var(--siata-teal);color:#fff;">
                            <h6 class="modal-title fw-semibold mb-0"><?= e($anak['nama_santri']) ?></h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-3 text-center">
                            <img src="<?= e($foto_anak) ?>" alt="Foto <?= e($anak['nama_santri']) ?>" class="img-fluid rounded" style="max-height:320px;object-fit:cover;">
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </main>

    <!-- NAVIGASI BAWAH KHUSUS HP -->
    <nav class="mobile-bottom-nav" aria-label="Menu Bawah HP">
        <a href="index.php?menu=beranda" class="mobile-nav-item <?= $menu_ortu === 'beranda' ? 'active' : '' ?>">
            <i class="fa-solid fa-grip"></i>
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
