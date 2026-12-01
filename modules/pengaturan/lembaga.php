<?php
/**
 * FILE: modules/pengaturan/lembaga.php
 * Profil Resmi & Direktori Kelembagaan Rumah Qur'an Qurthuba (SIMS)
 * Desain Editorial Bersih, Proporsional & Fungsional
 */
require_once __DIR__ . '/../../config/koneksi.php';
cek_role(['admin']);

$page_title = 'Profil Lembaga';
$role_aktif = $_SESSION['role'] ?? 'pengajar';
$alert_msg  = '';
$alert_type = 'success';

// Proses Update Profil Lembaga (Khusus Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_lembaga') {
    if ($role_aktif !== 'admin') {
        $alert_msg  = 'Hanya Admin Lembaga yang memiliki akses mengubah profil kelembagaan.';
        $alert_type = 'danger';
    } else {
        $id                 = (int) ($_POST['id'] ?? 1);
        $nama_lembaga       = trim($_POST['nama_lembaga'] ?? "Rumah Qur'an Qurthuba");
        $nsm_npsn           = trim($_POST['nsm_npsn'] ?? '510032040092');
        $mudir_pimpinan     = trim($_POST['mudir_pimpinan'] ?? 'Ustadz Ridwan Kamal');
        $alamat             = trim($_POST['alamat'] ?? '');
        $kota               = trim($_POST['kota'] ?? 'Kab. Bandung');
        $telepon            = trim($_POST['telepon'] ?? '');
        $email              = trim($_POST['email'] ?? '');
        $website            = trim($_POST['website'] ?? '');
        $tahun_ajaran_aktif = trim($_POST['tahun_ajaran_aktif'] ?? '2025/2026');
        $semester_aktif     = in_array($_POST['semester_aktif'] ?? '', ['Ganjil', 'Genap'], true) ? $_POST['semester_aktif'] : 'Ganjil';

        if (!empty($_FILES['logo_file']['name']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $dest = __DIR__ . '/../../assets/img/logo-qurthuba.png';
                @move_uploaded_file($_FILES['logo_file']['tmp_name'], $dest);
            }
        }

        $logo_path = 'assets/img/logo-qurthuba.png';
        $stmt = mysqli_prepare($conn, "UPDATE lembaga SET nama_lembaga=?, nsm_npsn=?, mudir_pimpinan=?, alamat=?, kota=?, telepon=?, email=?, website=?, logo=?, tahun_ajaran_aktif=?, semester_aktif=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssssssssssi', $nama_lembaga, $nsm_npsn, $mudir_pimpinan, $alamat, $kota, $telepon, $email, $website, $logo_path, $tahun_ajaran_aktif, $semester_aktif, $id);
        if (mysqli_stmt_execute($stmt)) {
            $alert_msg = 'Perubahan data kelembagaan berhasil disimpan.';
        } else {
            $alert_msg  = 'Gagal memperbarui data lembaga: ' . mysqli_error($conn);
            $alert_type = 'danger';
        }
        mysqli_stmt_close($stmt);
    }
}

// Ambil Data Lembaga
$res_lembaga = mysqli_query($conn, "SELECT * FROM lembaga ORDER BY id ASC LIMIT 1");
$lembaga     = ($res_lembaga ? mysqli_fetch_assoc($res_lembaga) : null) ?: [
    'id'                 => 1,
    'nama_lembaga'       => "Rumah Qur'an Qurthuba",
    'nsm_npsn'           => '510032040092',
    'mudir_pimpinan'     => 'Ustadz Ridwan Kamal',
    'alamat'             => 'Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek, Kab. Bandung 40394',
    'kota'               => 'Kab. Bandung',
    'telepon'            => '081394352631 / +62 896-3986-8831',
    'email'              => 'info@qurthuba.sch.id',
    'website'            => 'https://qurthuba.sch.id',
    'tahun_ajaran_aktif' => '2025/2026',
    'semester_aktif'     => 'Ganjil'
];

$total_santri          = hitung_total($conn, "SELECT COUNT(*) FROM santri WHERE status_santri='Aktif'", 27);
$total_alumni          = hitung_total($conn, "SELECT COUNT(*) FROM santri WHERE status_santri IN ('Lulus','Alumni')", 6);
$total_alumni_pengurus = hitung_total($conn, "SELECT COUNT(*) FROM pengajar WHERE santri_id IS NOT NULL AND status='Aktif'", 4);
$total_asatidz         = hitung_total($conn, "SELECT COUNT(*) FROM pengajar WHERE status='Aktif'", 9);
$total_halaqah         = hitung_total($conn, "SELECT COUNT(*) FROM halaqah", 2);

// Ambil Daftar Kelompok Halaqah beserta Musyrif & Jumlah Santri Aktif (Real Database)
$daftar_halaqah = [];
$res_hlq = mysqli_query($conn, "
    SELECT h.id, h.nama_halaqah, h.ruangan, h.target_program, p.nama_pengajar, p.spesialisasi AS jabatan,
           (SELECT COUNT(*) FROM santri s WHERE s.halaqah_id = h.id AND s.status_santri = 'Aktif') AS jml_santri
    FROM halaqah h
    LEFT JOIN pengajar p ON h.pengajar_id = p.id
    ORDER BY h.id ASC
");
if ($res_hlq) {
    while ($rh = mysqli_fetch_assoc($res_hlq)) {
        $daftar_halaqah[] = $rh;
    }
}

// Nomor WhatsApp Bersih untuk Tombol Kontak Sekretariat
$raw_tel = preg_replace('/[^0-9]/', '', strtok((string) $lembaga['telepon'], '/') ?: '081394352631');
if (str_starts_with($raw_tel, '0')) {
    $wa_lembaga = '62' . substr($raw_tel, 1);
} else {
    $wa_lembaga = $raw_tel ?: '6281394352631';
}
$maps_query = rawurlencode($lembaga['alamat'] . ' ' . $lembaga['kota']);
$logo_src   = logo_lembaga_url() . '?v=' . (@filemtime(__DIR__ . '/../../assets/img/logo-qurthuba.png') ?: 1);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<style>
    /* Gaya Editorial Kelembagaan (Tenang, Bersih, Tanpa Warna-Warni Berlebihan) */
    .inst-shell {
        background: #ffffff;
        border: 1px solid #dde4ec;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 22px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }

    .inst-cover {
        background-color: #163c3e;
        background-image:
            linear-gradient(90deg, rgba(15, 38, 40, 0.94) 0%, rgba(35, 97, 102, 0.90) 100%),
            repeating-linear-gradient(45deg, rgba(255,255,255,0.03) 0px, rgba(255,255,255,0.03) 1px, transparent 1px, transparent 14px);
        padding: 14px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        border-bottom: 2px solid #c4ab82;
    }

    .inst-period-tag {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.22);
        color: #f8fafc;
        font-size: 0.82rem;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 6px;
        backdrop-filter: blur(4px);
    }

    .inst-period-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #4ade80;
    }

    .inst-header-body {
        padding: 22px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .inst-identity-left {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }

    .inst-logo-frame {
        width: 76px;
        height: 76px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid #d5dee8;
        padding: 8px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .inst-logo-frame img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .inst-eyebrow {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #236a6e;
        margin-bottom: 3px;
    }

    .inst-title {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 6px;
        line-height: 1.2;
    }

    .inst-meta-line {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        font-size: 0.87rem;
        color: #475569;
        font-weight: 500;
    }

    .inst-meta-line span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .inst-meta-line i {
        color: #64748b;
        font-size: 0.82rem;
    }

    /* Angka Ringkas Tipografi Murni (Tanpa Kotak Ikon Warna-Warni) */
    .inst-metrics-strip {
        display: flex;
        align-items: center;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 10px 6px;
    }

    .inst-metric-cell {
        padding: 2px 18px;
        border-right: 1px solid #e2e8f0;
        text-align: left;
    }

    .inst-metric-cell:last-child {
        border-right: none;
    }

    .inst-metric-num {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }

    .inst-metric-lbl {
        font-size: 0.76rem;
        font-weight: 600;
        color: #64748b;
    }

    /* Navigasi Tab Garis Bawah Bersih */
    .inst-tabs {
        display: flex;
        gap: 6px;
        padding: 0 28px;
        border-top: 1px solid #eef2f6;
        background: #fcfdfe;
        overflow-x: auto;
    }

    .inst-tabs .nav-link {
        border: none;
        border-bottom: 2.5px solid transparent;
        border-radius: 0;
        background: transparent;
        color: #64748b;
        font-size: 0.9rem;
        font-weight: 600;
        padding: 13px 16px;
        white-space: nowrap;
        transition: color 0.15s ease, border-color 0.15s ease;
    }

    .inst-tabs .nav-link:hover {
        color: #0f172a;
    }

    .inst-tabs .nav-link.active {
        color: #163c3e;
        font-weight: 700;
        border-bottom-color: #236a6e;
        background: transparent;
    }

    /* Panel Konten & Field Grid */
    .inst-panel {
        background: #ffffff;
        border: 1px solid #dde4ec;
        border-radius: 12px;
        padding: 24px 26px;
        height: 100%;
    }

    .inst-panel-heading {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        padding-bottom: 12px;
        margin-bottom: 18px;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .inst-field-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 24px;
    }

    @media (max-width: 767.98px) {
        .inst-field-grid {
            grid-template-columns: 1fr;
        }
        .inst-metrics-strip {
            width: 100%;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        .inst-metric-cell {
            padding: 6px 12px;
        }
    }

    .inst-field-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 3px;
    }

    .inst-field-value {
        font-size: 0.95rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.45;
    }

    /* Pratinjau Mini Kop Surat Resmi */
    .letterhead-preview {
        background: #fcfcfc;
        border: 1px solid #d5dee8;
        border-radius: 8px;
        padding: 16px 18px;
    }

    .letterhead-inner {
        display: flex;
        align-items: center;
        gap: 12px;
        border-bottom: 1.5px solid #1e293b;
        padding-bottom: 8px;
    }

    .letterhead-inner img {
        width: 46px;
        height: 46px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .letterhead-serif {
        flex-grow: 1;
        text-align: center;
        font-family: 'Times New Roman', Times, serif;
        color: #111827;
    }

    /* Tabel Minimalis Direktori & Jadwal */
    .table-clean {
        width: 100%;
        border-collapse: collapse;
    }

    .table-clean thead th {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        padding: 11px 14px;
    }

    .table-clean tbody td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.92rem;
        color: #1e293b;
        vertical-align: middle;
    }

    .table-clean tbody tr:last-child td {
        border-bottom: none;
    }

    .pill-neutral {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 6px;
    }

    .pill-teal-subtle {
        display: inline-block;
        background: #eef6f6;
        color: #184f53;
        border: 1px solid #cbe2e4;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 6px;
    }
</style>

<?php if ($alert_msg !== ''): ?>
<div class="alert alert-<?= e($alert_type) ?> alert-dismissible fade show border shadow-sm mb-3 py-2 px-3 small fw-semibold" role="alert">
    <?= e($alert_msg) ?>
    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- HEADER PROFIL KELEMBAGAAN (BERSIH & EDITORIAL) -->
<div class="inst-shell">
    <div class="inst-cover">
        <div class="inst-period-tag">
            <span class="inst-period-dot"></span>
            <span>Periode Akademik <?= e($lembaga['tahun_ajaran_aktif']) ?> &middot; Semester <?= e($lembaga['semester_aktif']) ?></span>
        </div>

        <?php if ($role_aktif === 'admin'): ?>
        <button type="button" class="btn btn-light btn-sm fw-semibold px-3 py-1" style="font-size:0.84rem;border-radius:6px;color:#0f172a;"
                data-bs-toggle="modal" data-bs-target="#modalEditLembaga">
            <i class="fa-solid fa-pen me-1" style="font-size:0.75rem;"></i> Perbarui Data Lembaga
        </button>
        <?php endif; ?>
    </div>

    <div class="inst-header-body">
        <div class="inst-identity-left">
            <div class="inst-logo-frame">
                <img src="<?= e($logo_src) ?>" alt="Logo <?= e($lembaga['nama_lembaga']) ?>">
            </div>
            <div>
                <div class="inst-eyebrow">Yayasan Islamic Qurthuba Bandung</div>
                <h1 class="inst-title"><?= e($lembaga['nama_lembaga']) ?></h1>
                <div class="inst-meta-line">
                    <span><i class="fa-regular fa-id-card"></i> NSM/NPSN <?= e($lembaga['nsm_npsn']) ?></span>
                    <span><i class="fa-regular fa-calendar"></i> Berdiri 19 November 2021</span>
                    <span><i class="fa-solid fa-location-dot"></i> <?= e($lembaga['kota']) ?></span>
                </div>
            </div>
        </div>

        <div class="inst-metrics-strip">
            <div class="inst-metric-cell">
                <div class="inst-metric-num"><?= $total_santri ?></div>
                <div class="inst-metric-lbl">Santri Aktif</div>
            </div>
            <div class="inst-metric-cell">
                <div class="inst-metric-num"><?= $total_asatidz ?></div>
                <div class="inst-metric-lbl">Pengurus &amp; Musyrif</div>
            </div>
            <div class="inst-metric-cell">
                <div class="inst-metric-num"><?= $total_halaqah ?></div>
                <div class="inst-metric-lbl">Kelompok Halaqah</div>
            </div>
            <div class="inst-metric-cell">
                <div class="inst-metric-num"><?= $total_alumni ?></div>
                <div class="inst-metric-lbl">Alumni Tuntas (<?= $total_alumni_pengurus ?> Pengurus)</div>
            </div>
        </div>
    </div>

    <!-- Navigasi 3 Tab Kelembagaan -->
    <ul class="nav inst-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabProfilUmum" type="button" role="tab">
                Identitas &amp; Sekretariat
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabStrukturHalaqah" type="button" role="tab">
                Struktur Kelompok Halaqah (<?= count($daftar_halaqah) ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabJadwalStandar" type="button" role="tab">
                Jadwal 7 Sesi &amp; Ketentuan Disiplin
            </button>
        </li>
    </ul>
</div>

<!-- ISI TAB KELEMBAGAAN -->
<div class="tab-content">

    <!-- ======================================================================
         TAB 1: IDENTITAS HUKUM, PROGRAM PENDIDIKAN, KONTAK & KOP SURAT
         ====================================================================== -->
    <div class="tab-pane fade show active" id="tabProfilUmum" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="inst-panel">
                    <div class="inst-panel-heading">
                        <span>Data Kelembagaan &amp; Kepengurusan</span>
                        <span class="pill-neutral">Asrama Wakaf Terpadu</span>
                    </div>

                    <div class="inst-field-grid mb-4 pb-4 border-bottom">
                        <div>
                            <div class="inst-field-label">Naungan Yayasan</div>
                            <div class="inst-field-value">Yayasan Islamic Qurthuba Bandung</div>
                        </div>
                        <div>
                            <div class="inst-field-label">Nama Satuan Pendidikan</div>
                            <div class="inst-field-value"><?= e($lembaga['nama_lembaga']) ?></div>
                        </div>
                        <div>
                            <div class="inst-field-label">Ketua Yayasan / Pimpinan (Mudir)</div>
                            <div class="inst-field-value"><?= e($lembaga['mudir_pimpinan']) ?></div>
                        </div>
                        <div>
                            <div class="inst-field-label">Tim Pengajar / Musyrif Inti</div>
                            <div class="inst-field-value">Ustadz Dicky Hantaturi, Ustadz Abdul Fatah, Desi Wulandari, Teh Gea</div>
                        </div>
                        <div>
                            <div class="inst-field-label">Nomor Statistik (NSM / NPSN)</div>
                            <div class="inst-field-value"><?= e($lembaga['nsm_npsn']) ?></div>
                        </div>
                        <div>
                            <div class="inst-field-label">Tanggal Pendirian Resmi</div>
                            <div class="inst-field-value">19 November 2021</div>
                        </div>
                    </div>

                    <div class="inst-panel-heading">
                        <span>Bidang Kegiatan &amp; Pengampu Halaqah</span>
                    </div>

                    <div class="inst-field-grid">
                        <div>
                            <div class="inst-field-label">Halaqah Subuh &amp; Pimpinan</div>
                            <div class="inst-field-value">Ustadz Ridwan Kamal (Fleksibel / Halaqah Subuh)</div>
                        </div>
                        <div>
                            <div class="inst-field-label">Tahsin Dasar &amp; Iqra</div>
                            <div class="inst-field-value">Ustadz Dicky Hantaturi (Iqra s.d. Pelancaran Baca Al-Qur'an)</div>
                        </div>
                        <div>
                            <div class="inst-field-label">Talaqqi Al-Qur'an &amp; Setoran</div>
                            <div class="inst-field-value">Ustadz Abdul Fatah &amp; Muhammad Ridwan</div>
                        </div>
                        <div>
                            <div class="inst-field-label">Halaqah Siang/Sore &amp; Akademik</div>
                            <div class="inst-field-value">Desi Wulandari (B. Arab), Teh Gea (MTK), Raihan (Hadis/Khat), Riski (Doa/Hadis), Sayid Abdul Aziz (Multimedia)</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="d-flex flex-column gap-4 h-100">
                    <!-- Kartu Alamat & Kontak Sekretariat -->
                    <div class="inst-panel" style="height:auto;">
                        <div class="inst-panel-heading">
                            <span>Alamat &amp; Kontak Sekretariat</span>
                        </div>

                        <div class="mb-3">
                            <div class="inst-field-label">Lokasi Asrama &amp; Sekretariat</div>
                            <div class="inst-field-value"><?= e($lembaga['alamat']) ?></div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <div class="inst-field-label">Telepon / WhatsApp</div>
                                <div class="inst-field-value"><?= e($lembaga['telepon']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="inst-field-label">Surat Elektronik</div>
                                <div class="inst-field-value"><?= e($lembaga['email'] ?: '-') ?></div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 pt-2">
                            <a href="https://wa.me/<?= e($wa_lembaga) ?>" target="_blank"
                               class="btn btn-outline-siata-teal btn-sm px-3 py-2" style="font-size:0.84rem;">
                                <i class="fa-brands fa-whatsapp me-1"></i> Hubungi Sekretariat
                            </a>
                            <a href="https://www.google.com/maps/search/?api=1&query=<?= e($maps_query) ?>" target="_blank"
                               class="btn btn-outline-secondary btn-sm px-3 py-2" style="font-size:0.84rem;">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Lihat Peta Lokasi
                            </a>
                        </div>
                    </div>

                    <!-- Pratinjau Kop Surat Dokumen Cetak -->
                    <div class="inst-panel flex-grow-1">
                        <div class="inst-panel-heading">
                            <span>Pratinjau Kop Dokumen &amp; Rapor</span>
                            <span class="pill-teal-subtle">Format A4</span>
                        </div>
                        <div class="letterhead-preview">
                            <div class="letterhead-inner">
                                <img src="<?= e($logo_src) ?>" alt="Logo Kop">
                                <div class="letterhead-serif">
                                    <div style="font-size:1.05rem;font-weight:700;line-height:1.15;">Yayasan Islamic Qurthuba Bandung</div>
                                    <div style="font-size:0.72rem;line-height:1.35;color:#334155;margin-top:2px;">
                                        <?= e($lembaga['alamat']) ?><br>
                                        Telp. <?= e($lembaga['telepon']) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="text-center text-muted mt-2" style="font-size:0.75rem;">
                                Digunakan otomatis pada lembar cetak Laporan Perkembangan Santri (Rapor PDF).
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================
         TAB 2: DIREKTORI KELOMPOK HALAQAH AKTIF (REAL DARI DATABASE)
         ====================================================================== -->
    <div class="tab-pane fade" id="tabStrukturHalaqah" role="tabpanel">
        <div class="inst-panel">
            <div class="inst-panel-heading">
                <span>Daftar Kelompok Halaqah &amp; Musyrif Pembimbing</span>
                <a href="<?= e(base_url('modules/master/pengajar.php')) ?>" class="text-decoration-none small fw-semibold" style="color:#236a6e;">
                    Kelola Data Pengajar &rarr;
                </a>
            </div>

            <div class="table-responsive">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th style="width:52px;">No</th>
                            <th>Nama Kelompok Halaqah</th>
                            <th>Musyrif / Musyrifah Pembimbing</th>
                            <th>Fokus Pembinaan</th>
                            <th>Ruang / Tempat</th>
                            <th class="text-end">Santri Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_halaqah)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada data kelompok halaqah.</td>
                        </tr>
                        <?php else: ?>
                            <?php $no_h = 1; foreach ($daftar_halaqah as $hlq): ?>
                            <tr>
                                <td class="text-muted fw-semibold"><?= $no_h++ ?></td>
                                <td class="fw-bold text-dark"><?= e($hlq['nama_halaqah']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($hlq['nama_pengajar'] ?: '-') ?></div>
                                    <div class="text-muted" style="font-size:0.8rem;"><?= e($hlq['jabatan'] ?: 'Musyrif Halaqah') ?></div>
                                </td>
                                <td><span class="pill-teal-subtle"><?= e($hlq['target_program'] ?: 'Tahfidz & Tahsin') ?></span></td>
                                <td class="text-secondary"><?= e($hlq['ruangan'] ?: 'Area Utama Asrama') ?></td>
                                <td class="text-end fw-bold text-dark"><?= (int) $hlq['jml_santri'] ?> Santri</td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ======================================================================
         TAB 3: JADWAL 7 SESI HARIAN & KETENTUAN KEDISIPLINAN ASRAMA
         ====================================================================== -->
    <div class="tab-pane fade" id="tabJadwalStandar" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="inst-panel">
                    <div class="inst-panel-heading">
                        <span>Jadwal Baku 7 Sesi Kegiatan Harian Santri</span>
                        <span class="pill-neutral">03.00 – 21.00 WIB</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th style="width:135px;">Waktu (WIB)</th>
                                    <th>Sesi &amp; Agenda Pembinaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold text-dark">03.00 – 04.30</td>
                                    <td><strong>Sesi 1 — Dini Hari:</strong> Qiyamul Lail / Tahajud, Sahur Sunnah &amp; Persiapan Subuh</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">04.30 – 06.30</td>
                                    <td><strong>Sesi 2 — Subuh (Utama):</strong> Sholat Berjamaah, Dzikir Pagi &amp; Setoran Ziyadah</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">08.00 – 11.00</td>
                                    <td><strong>Sesi 3 — Pagi / Dhuha:</strong> Sholat Dhuha, Tahsin Dasar (Iqra), Talaqqi Al-Qur'an &amp; Muraja'ah</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">13.00 – 14.30</td>
                                    <td><strong>Sesi 4 — Siang:</strong> Halaqah Siang / Kondisional Sekolah &amp; Istirahat Siang</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">16.00 – 17.30</td>
                                    <td><strong>Sesi 5 — Sore / Ashar:</strong> Halaqah Hafalan Hadis, Dzikir Petang &amp; Piket Asrama</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">18.00 – 19.30</td>
                                    <td><strong>Sesi 6 — Maghrib:</strong> Tilawah Mandiri, Talaqqi Bacaan &amp; Kajian Adab</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">19.30 – 21.00</td>
                                    <td><strong>Sesi 7 — Ba'da Isya:</strong> Evaluasi Harian &amp; Pengisian Mutaba'ah Yaumiyah</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="inst-panel">
                    <div class="inst-panel-heading">
                        <span>Ambang Poin Pembinaan Kedisiplinan</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th style="width:115px;">Akumulasi</th>
                                    <th>Tindak Lanjut Pembinaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold text-dark">0 – 14 Poin</td>
                                    <td>
                                        <div class="fw-semibold text-dark">Aman &amp; Tertib</div>
                                        <div class="text-muted" style="font-size:0.82rem;">Apresiasi keistiqamahan adab dan disiplin harian.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">15 – 29 Poin</td>
                                    <td>
                                        <div class="fw-semibold text-dark">Teguran Lisan</div>
                                        <div class="text-muted" style="font-size:0.82rem;">Nasihat langsung dan tugas perbaikan ringan oleh musyrif.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">30 – 49 Poin</td>
                                    <td>
                                        <div class="fw-semibold text-dark">Kartu Kuning (SP-1)</div>
                                        <div class="text-muted" style="font-size:0.82rem;">Pemanggilan pembinaan khusus serta pemberitahuan wali.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-dark">&ge; 50 Poin</td>
                                    <td>
                                        <div class="fw-semibold text-dark">Kartu Merah &amp; Evaluasi Beasiswa</div>
                                        <div class="text-muted" style="font-size:0.82rem;">Musyawarah pimpinan yayasan bersama orang tua/wali santri.</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- MODAL EDIT DATA KELEMBAGAAN (KHUSUS ADMIN) -->
<?php if ($role_aktif === 'admin'): ?>
<div class="modal fade" id="modalEditLembaga" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="lembaga.php" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="update_lembaga">
                <input type="hidden" name="id" value="<?= (int) $lembaga['id'] ?>">

                <div class="modal-header modal-header-siata-teal">
                    <h5 class="modal-title" style="font-size:1.1rem;">Perbarui Data Kelembagaan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-light d-flex align-items-center gap-3">
                                <img src="<?= e($logo_src) ?>" id="previewLogoUpload" alt="Logo"
                                     style="width:64px;height:64px;object-fit:contain;background:#fff;border-radius:10px;padding:6px;border:1px solid #cbd5e1;">
                                <div class="flex-grow-1">
                                    <label class="form-label fw-semibold mb-1" style="font-size:0.88rem;">Logo Lembaga (PNG / JPG)</label>
                                    <input type="file" name="logo_file" id="inpLogoFile" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Nama Lembaga</label>
                            <input type="text" name="nama_lembaga" class="form-control" value="<?= e($lembaga['nama_lembaga']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Nomor Statistik (NSM)</label>
                            <input type="text" name="nsm_npsn" class="form-control" value="<?= e($lembaga['nsm_npsn']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pimpinan / Mudir</label>
                            <input type="text" name="mudir_pimpinan" class="form-control" value="<?= e($lembaga['mudir_pimpinan']) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Alamat Sekretariat &amp; Asrama</label>
                            <textarea name="alamat" class="form-control" rows="2" required><?= e($lembaga['alamat']) ?></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Kota / Kabupaten</label>
                            <input type="text" name="kota" class="form-control" value="<?= e($lembaga['kota']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telepon / WhatsApp</label>
                            <input type="text" name="telepon" class="form-control" value="<?= e($lembaga['telepon']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email Resmi</label>
                            <input type="email" name="email" class="form-control" value="<?= e($lembaga['email']) ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Situs Web</label>
                            <input type="text" name="website" class="form-control" value="<?= e($lembaga['website']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tahun Ajaran Aktif</label>
                            <input type="text" name="tahun_ajaran_aktif" class="form-control" value="<?= e($lembaga['tahun_ajaran_aktif']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Semester Aktif</label>
                            <select name="semester_aktif" class="form-select" required>
                                <option value="Ganjil" <?= ($lembaga['semester_aktif'] === 'Ganjil') ? 'selected' : '' ?>>Ganjil (Juli – Desember)</option>
                                <option value="Genap" <?= ($lembaga['semester_aktif'] === 'Genap') ? 'selected' : '' ?>>Genap (Januari – Juni)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-siata-teal px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inpLogo = document.getElementById('inpLogoFile');
    const imgPrev = document.getElementById('previewLogoUpload');
    if (inpLogo && imgPrev) {
        inpLogo.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    imgPrev.src = e.target.result;
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
