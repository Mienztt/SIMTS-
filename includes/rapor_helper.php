<?php
/**
 * FILE: includes/rapor_helper.php
 * Definisi Standar Aspek Penilaian & Helper Laporan Perkembangan Santri
 * Yayasan Islamic Qurthuba Bandung — Rumah Qur'an Qurthuba (SIMS)
 */

function rapor_aspek_quran_list(): array
{
    return [
        'kecepatan_talaqqi'    => 'Kecepatan Talaqqi',
        'tajwid_makhraj'       => 'Tajwid dan Makharijul Huruf',
        'ketepatan_talaqqi'    => 'Ketepatan Talaqqi (Minim Kesalahan)',
        'kekuatan_hafalan'     => 'Kekuatan Hafalan (Daya Ingat)',
        'murajaah'             => "Muraja'ah (Pengulangan Hafalan)",
        'kedisiplinan_setoran' => 'Kedisiplinan dalam Setoran',
        'adab_halaqah'         => 'Adab dan Akhlak Selama Halaqah',
    ];
}

function rapor_aspek_akhlak_list(): array
{
    return [
        'adab_ortu_guru'  => 'Adab kepada Orang Tua dan Guru',
        'sikap_sesama'    => 'Sikap terhadap Sesama Santri',
        'kejujuran'       => 'Kejujuran dalam Perkataan dan Perbuatan',
        'kesopanan'       => 'Kesopanan dalam Berbicara dan Bertindak',
        'kepedulian'      => 'Kepedulian dan Kedermawanan',
        'kesabaran'       => 'Kesabaran dan Kendali Diri',
        'kebersihan_diri' => 'Kedisiplinan dalam Menjaga Kebersihan',
    ];
}

function rapor_aspek_disiplin_list(): array
{
    return [
        'sholat_jamaah'         => 'Hadir tepat waktu dalam sholat berjamaah',
        'tepat_setoran'         => 'Tepat waktu dalam setoran hafalan',
        'taat_aturan'           => 'Mentaati aturan asrama',
        'kebersihan_kamar'      => 'Menjaga kebersihan kamar dan lingkungan',
        'tanpa_barang_terlarang'=> 'Tidak membawa barang terlarang',
        'tanpa_hp_ilegal'       => 'Tidak menggunakan HP tanpa izin',
        'berpakaian_rapi'       => 'Berpakaian rapi dan sesuai aturan',
        'serius_halaqah'        => 'Mengikuti kajian dan halaqah dengan serius',
    ];
}

function rapor_default_periode(string $semester, string $tahun_ajaran): string
{
    $parts = explode('/', trim($tahun_ajaran));
    $th_awal  = isset($parts[0]) && is_numeric(trim($parts[0])) ? trim($parts[0]) : date('Y');
    $th_akhir = isset($parts[1]) && is_numeric(trim($parts[1])) ? trim($parts[1]) : (string) ((int) $th_awal + 1);

    if ($semester === 'Ganjil') {
        return 'Juli - Desember ' . $th_awal;
    }
    return 'Januari - Juni ' . $th_akhir;
}

function rapor_bersih_periode(?string $periode, string $semester, string $tahun_ajaran): string
{
    $p = trim((string) $periode);
    if ($p === '') {
        return rapor_default_periode($semester, $tahun_ajaran);
    }
    $p = str_replace(['â€“', 'â€”', '–', '—'], '-', $p);
    $p = preg_replace('/\s*-\s*/', ' - ', $p);
    return trim($p);
}

function rapor_saran_perbaikan_otomatis(string $teks_pelanggaran): string
{
    $low = strtolower($teks_pelanggaran);
    if (str_contains($low, 'izin') || str_contains($low, 'keluar') || str_contains($low, 'menghilang')) {
        return 'Harus izin kepada musyrif pendamping bila hendak keluar ke mana pun';
    }
    if (str_contains($low, 'tidur') || str_contains($low, 'ngantuk') || str_contains($low, 'nundutan')) {
        return 'Harus jelas target harian dan menjaga waktu istirahat malam agar tidak mengantuk saat halaqah';
    }
    if (str_contains($low, 'terlambat') || str_contains($low, 'alpa')) {
        return 'Hadir lebih awal minimal 10 menit sebelum sesi halaqah dimulai';
    }
    if (str_contains($low, 'piket') || str_contains($low, 'kebersihan') || str_contains($low, 'tempat tidur')) {
        return 'Melaksanakan jadwal piket dan merapikan kamar setiap selesai kegiatan pagi';
    }
    if (str_contains($low, 'hp') || str_contains($low, 'ponsel') || str_contains($low, 'handphone')) {
        return 'Menitipkan perangkat komunikasi kepada musyrif sesuai tata tertib asrama';
    }
    if (str_contains($low, 'shalat') || str_contains($low, 'sholat')) {
        return 'Bersegera menuju masjid saat adzan berkumandang untuk sholat berjamaah tepat waktu';
    }
    return 'Meningkatkan kedisiplinan diri dan menaati seluruh tata tertib pesantren';
}

/**
 * Mengurai & melengkapi detail penilaian rapor (mendukung data lama maupun JSON baru)
 */
function rapor_parse_detail(array $rapor, array $pelanggaran_db = []): array
{
    $n_tf   = (int) round((float) ($rapor['nilai_tahfidz'] ?? 85));
    $n_ts   = (int) round((float) ($rapor['nilai_tahsin'] ?? 85));
    $n_mt   = (int) round((float) ($rapor['nilai_mutabaah'] ?? 85));
    $akhlak = in_array($rapor['nilai_akhlak'] ?? 'A', ['A', 'B', 'C', 'D'], true) ? $rapor['nilai_akhlak'] : 'A';
    $alpa   = (int) ($rapor['jumlah_alpa'] ?? 0);

    // Default 7 Aspek Al-Qur'an diturunkan proporsional dari Nilai Tahfidz, Tahsin & Mutaba'ah
    $default_quran = [
        'kecepatan_talaqqi'    => [
            'nilai'  => max(50, min(100, $n_tf)),
            'status' => $n_tf >= 70 ? 'Tercapai' : 'Belum',
        ],
        'tajwid_makhraj'       => [
            'nilai'  => max(50, min(100, $n_ts)),
            'status' => $n_ts >= 70 ? 'Tercapai' : 'Belum',
        ],
        'ketepatan_talaqqi'    => [
            'nilai'  => max(50, min(100, (int) round(($n_tf + $n_ts) / 2))),
            'status' => (($n_tf + $n_ts) / 2) >= 70 ? 'Tercapai' : 'Belum',
        ],
        'kekuatan_hafalan'     => [
            'nilai'  => max(50, min(100, $n_tf)),
            'status' => $n_tf >= 70 ? 'Tercapai' : 'Belum',
        ],
        'murajaah'             => [
            'nilai'  => max(50, min(100, max(70, $n_tf - 2))),
            'status' => max(70, $n_tf - 2) >= 70 ? 'Tercapai' : 'Belum',
        ],
        'kedisiplinan_setoran' => [
            'nilai'  => max(50, min(100, $alpa > 2 ? min(75, $n_mt) : $n_mt)),
            'status' => ($alpa > 2 ? min(75, $n_mt) : $n_mt) >= 70 ? 'Tercapai' : 'Belum',
        ],
        'adab_halaqah'         => [
            'nilai'  => $akhlak === 'A' ? max(85, $n_mt) : ($akhlak === 'B' ? 80 : 72),
            'status' => 'Tercapai',
        ],
    ];

    // Default 7 Aspek Akhlak Santri
    $sub_pred = ($akhlak === 'A') ? 'A' : (($akhlak === 'B') ? 'B' : 'C');
    $default_akhlak = [
        'adab_ortu_guru'  => $akhlak === 'C' ? 'B' : 'A',
        'sikap_sesama'    => $sub_pred,
        'kejujuran'       => $sub_pred,
        'kesopanan'       => $akhlak === 'C' ? 'B' : 'A',
        'kepedulian'      => $sub_pred,
        'kesabaran'       => $sub_pred,
        'kebersihan_diri' => $sub_pred,
    ];

    // Default 8 Jenis Kedisiplinan (cek otomatis jika ada riwayat pelanggaran terkait)
    $default_disiplin = [
        'sholat_jamaah'          => 'Tercapai',
        'tepat_setoran'          => $alpa > 1 ? 'Belum' : 'Tercapai',
        'taat_aturan'            => 'Tercapai',
        'kebersihan_kamar'       => 'Tercapai',
        'tanpa_barang_terlarang' => 'Tercapai',
        'tanpa_hp_ilegal'        => 'Tercapai',
        'berpakaian_rapi'        => 'Tercapai',
        'serius_halaqah'         => 'Tercapai',
    ];

    $default_pelanggaran = [];
    foreach ($pelanggaran_db as $plg) {
        $jns = trim((string) ($plg['kronologi'] ?: ($plg['nama_pelanggaran'] ?? '')));
        $tnd = trim((string) ($plg['tindakan_pembinaan'] ?: 'Teguran lisan'));
        if ($jns !== '') {
            $low = strtolower($jns . ' ' . ($plg['nama_pelanggaran'] ?? ''));
            if (str_contains($low, 'shalat') || str_contains($low, 'sholat')) $default_disiplin['sholat_jamaah'] = 'Belum';
            if (str_contains($low, 'terlambat') || str_contains($low, 'alpa')) $default_disiplin['tepat_setoran'] = 'Belum';
            if (str_contains($low, 'keluar') || str_contains($low, 'izin'))    $default_disiplin['taat_aturan'] = 'Belum';
            if (str_contains($low, 'piket') || str_contains($low, 'kebersihan') || str_contains($low, 'tempat tidur')) $default_disiplin['kebersihan_kamar'] = 'Belum';
            if (str_contains($low, 'hp') || str_contains($low, 'ponsel'))      $default_disiplin['tanpa_hp_ilegal'] = 'Belum';
            if (str_contains($low, 'tidur'))                                   $default_disiplin['serius_halaqah'] = 'Belum';

            $default_pelanggaran[] = [
                'jenis'     => $jns,
                'tindakan'  => $tnd,
                'perbaikan' => rapor_saran_perbaikan_otomatis($jns),
            ];
        }
    }

    $saved = [];
    if (!empty($rapor['detail_penilaian_json'])) {
        $decoded = json_decode((string) $rapor['detail_penilaian_json'], true);
        if (is_array($decoded)) {
            $saved = $decoded;
        }
    }

    $out_quran = [];
    foreach (rapor_aspek_quran_list() as $k => $lbl) {
        $val = isset($saved['quran'][$k]['nilai']) ? (int) $saved['quran'][$k]['nilai'] : $default_quran[$k]['nilai'];
        $sts = isset($saved['quran'][$k]['status']) && in_array($saved['quran'][$k]['status'], ['Tercapai', 'Belum'], true)
            ? $saved['quran'][$k]['status']
            : ($val >= 70 ? 'Tercapai' : 'Belum');
        $out_quran[$k] = ['label' => $lbl, 'nilai' => $val, 'status' => $sts];
    }

    $out_akhlak = [];
    foreach (rapor_aspek_akhlak_list() as $k => $lbl) {
        $prd = isset($saved['akhlak'][$k]) && in_array($saved['akhlak'][$k], ['A', 'B', 'C', 'D'], true)
            ? $saved['akhlak'][$k]
            : $default_akhlak[$k];
        $out_akhlak[$k] = ['label' => $lbl, 'predikat' => $prd];
    }

    $out_disiplin = [];
    foreach (rapor_aspek_disiplin_list() as $k => $lbl) {
        $sts = isset($saved['disiplin'][$k]) && in_array($saved['disiplin'][$k], ['Tercapai', 'Belum'], true)
            ? $saved['disiplin'][$k]
            : $default_disiplin[$k];
        $out_disiplin[$k] = ['label' => $lbl, 'status' => $sts];
    }

    $out_pelanggaran = [];
    if (array_key_exists('pelanggaran', $saved) && is_array($saved['pelanggaran'])) {
        foreach ($saved['pelanggaran'] as $item) {
            $j = trim((string) ($item['jenis'] ?? ''));
            $t = trim((string) ($item['tindakan'] ?? ''));
            $p = trim((string) ($item['perbaikan'] ?? ''));
            if ($j !== '') {
                $out_pelanggaran[] = [
                    'jenis'     => $j,
                    'tindakan'  => $t !== '' ? $t : 'Teguran lisan',
                    'perbaikan' => $p !== '' ? $p : '-',
                ];
            }
        }
    } else {
        $out_pelanggaran = $default_pelanggaran;
    }

    return [
        'quran'       => $out_quran,
        'akhlak'      => $out_akhlak,
        'disiplin'    => $out_disiplin,
        'pelanggaran' => $out_pelanggaran,
    ];
}
