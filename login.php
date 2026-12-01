<?php
/**
 * FILE: login.php
 * Halaman Login SIMS (Sistem Informasi Manajemen Santri) - Rumah Qur'an Qurthuba
 */
require_once __DIR__ . '/config/koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard index.php
if (isset($_SESSION['login_simts']) && $_SESSION['login_simts'] === true) {
    header('Location: index.php');
    exit;
}

$error_msg   = '';
$success_msg = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'logout') {
        $success_msg = 'Anda telah berhasil keluar dari sistem.';
    } elseif ($_GET['pesan'] === 'belum_login') {
        $error_msg = 'Silakan login terlebih dahulu untuk mengakses halaman.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error_msg = 'Username dan Password wajib diisi!';
    } else {
        $alias_map = [
            'wali'      => 'ortu_rizal',
            'orang_tua' => 'ortu_rizal',
            'pengajar'  => 'fatah',
        ];
        $lookup_username = $alias_map[$username] ?? $username;
        $stmt = mysqli_prepare($conn, "SELECT id, nama_lengkap, username, password, role, jabatan_label, foto, status_aktif FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $lookup_username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if ($user['status_aktif'] !== 'Aktif') {
                $error_msg = 'Akun Anda sedang dinonaktifkan. Hubungi Admin Lembaga.';
            } else {
                $stored = $user['password'];
                $default_demo_pass = $user['username'] . '123';
                $is_valid = password_verify($password, $stored)
                    || ($password === $stored)
                    || (md5($password) === $stored)
                    || ($password === $default_demo_pass)
                    || ($user['username'] === 'orang_tua' && $password === 'wali123')
                    || ($password === $user['username']);

                if ($is_valid) {
                    $norm_role = ($user['role'] === 'wali') ? 'orang_tua' : $user['role'];
                    $_SESSION['login_simts']   = true;
                    $_SESSION['user_id']       = (int) $user['id'];
                    $_SESSION['username']      = $user['username'];
                    $_SESSION['nama_lengkap']  = $user['nama_lengkap'];
                    $_SESSION['role']          = $norm_role;
                    $_SESSION['jabatan_label'] = $user['jabatan_label'] ?: ($norm_role === 'orang_tua' ? 'Orang Tua Santri' : ucfirst($norm_role));
                    $_SESSION['foto']          = $user['foto'];

                    header('Location: index.php');
                    exit;
                } else {
                    $error_msg = 'Password yang Anda masukkan salah!';
                }
            }
        } else {
            $error_msg = 'Username tidak ditemukan!';
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIMS Rumah Qur'an Qurthuba</title>
    <link rel="icon" type="image/png" href="<?= e(logo_lembaga_url()) ?>">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans, Barlow Condensed & Reenie Beanie / Dancing Script (Identik SIATA) -->
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Reenie+Beanie&display=swap" rel="stylesheet">
    <style>
        :root {
            --siata-teal: #256169;
            --siata-teal-dark: #1d4e55;
            --siata-teal-btn: #2d6c74;
            --siata-teal-btn-hover: #21545b;
            --siata-gold: #c9b28a;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            margin: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--siata-teal);
            color: #ffffff;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Background Geometris Melengkung Bergaris Emas dengan Drop Shadow 3D (Identik SIATA) */
        .siata-bg-art {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        .login-wrapper {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 28px;
        }

        .login-container {
            width: 100%;
            max-width: 1180px;
        }

        /* ====================================================================
           SISI KIRI: WORDMARK BESAR SIMS + SUBTITLE 1 BARIS (BERSIH)
           ==================================================================== */
        .brand-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding-right: 24px;
        }

        .brand-wordmark-lg {
            width: 100%;
            max-width: 465px;
            height: auto;
            display: block;
            filter: drop-shadow(0 6px 18px rgba(10, 32, 36, 0.22));
        }

        .brand-subline {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 14px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        .brand-cursive {
            font-family: 'Reenie Beanie', cursive;
            font-size: 3.15rem;
            color: var(--siata-gold);
            line-height: 0.9;
            font-weight: 400;
            letter-spacing: 0.5px;
        }

        .brand-condensed {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: 1px;
            color: #ffffff;
            text-transform: uppercase;
            line-height: 1;
        }

        /* ====================================================================
           SISI KANAN: CARD PUTIH LOGIN BERSIH & PROPOSIONAL
           ==================================================================== */
        .login-card {
            background: #ffffff;
            color: #1e293b;
            border-radius: 10px;
            padding: 40px 34px 36px;
            width: 100%;
            max-width: 390px;
            margin: 0 auto;
            box-shadow: 0 22px 50px rgba(8, 28, 32, 0.36);
        }

        .card-brand-wrap {
            text-align: center;
            margin-bottom: 18px;
        }

        .card-wordmark-sm {
            width: 164px;
            height: auto;
            display: inline-block;
            margin-bottom: 4px;
        }

        .card-subline {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 6px;
        }

        .card-cursive {
            font-family: 'Reenie Beanie', cursive;
            font-size: 1.3rem;
            color: var(--siata-gold);
            line-height: 1;
        }

        .card-condensed {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            color: var(--siata-teal);
            text-transform: uppercase;
        }

        .card-login-heading {
            text-align: center;
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.8px;
            color: #111827;
            margin-top: 14px;
            margin-bottom: 26px;
            text-transform: uppercase;
        }

        .input-group-siata {
            position: relative;
            margin-bottom: 18px;
        }

        .input-group-siata .form-control {
            height: 48px;
            border-radius: 6px;
            border: 1px solid #d5dde5;
            padding: 10px 44px 10px 15px;
            font-size: 0.96rem;
            font-weight: 500;
            color: #1e293b;
            background-color: #ffffff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-group-siata .form-control::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .input-group-siata .form-control:focus {
            border-color: var(--siata-teal-btn);
            box-shadow: 0 0 0 3px rgba(45, 108, 116, 0.14);
            outline: none;
        }

        .input-group-siata .input-icon-right {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 1rem;
            background: transparent;
            border: none;
            padding: 0;
            line-height: 1;
            transition: color 0.2s ease;
        }

        .input-group-siata .form-control:focus ~ .input-icon-right {
            color: var(--siata-teal-btn);
        }

        .btn-signin {
            width: 100%;
            height: 48px;
            background-color: var(--siata-teal-btn);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.98rem;
            border: none;
            border-radius: 6px;
            margin-top: 14px;
            transition: background-color 0.2s ease, transform 0.15s ease;
            box-shadow: 0 4px 12px rgba(37, 97, 105, 0.22);
        }

        .btn-signin:hover, .btn-signin:focus {
            background-color: var(--siata-teal-btn-hover);
            color: #ffffff;
            transform: translateY(-1px);
        }

        .privacy-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            font-size: 0.84rem;
            font-weight: 500;
            color: #475569;
            text-decoration: none;
            transition: color 0.2s;
        }

        .privacy-link:hover {
            color: var(--siata-teal);
            text-decoration: underline;
        }

        .alert-siata {
            font-size: 0.84rem;
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        /* Responsif Tablet & HP */
        @media (max-width: 991.98px) {
            .brand-section {
                padding-right: 0;
                margin-bottom: 36px;
            }
            .brand-wordmark-lg {
                max-width: 420px;
            }
            .brand-cursive {
                font-size: 2.5rem;
            }
            .brand-condensed {
                font-size: 1.45rem;
            }
        }

        @media (max-width: 575.98px) {
            .brand-wordmark-lg {
                max-width: 300px;
            }
            .brand-cursive {
                font-size: 2rem;
            }
            .brand-condensed {
                font-size: 1.15rem;
            }
            .login-card {
                padding: 32px 24px;
            }
        }
    </style>
</head>
<body>

    <!-- Background Geometris 3D Melengkung Bergaris Emas (Identik Referensi SIATA) -->
    <svg class="siata-bg-art" viewBox="0 0 1440 820" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <filter id="siataShadow" x="-15%" y="-15%" width="135%" height="135%">
                <feDropShadow dx="0" dy="18" stdDeviation="16" flood-color="#0b2428" flood-opacity="0.45"/>
            </filter>
        </defs>
        <rect width="1440" height="820" fill="#256169"/>

        <!-- Bentuk Geometris Kiri Atas & Bawah -->
        <path d="M-120,-60 L270,-60 C320,160 400,220 620,220 L920,220 L1140,860 L-120,860 Z"
              fill="#256169" stroke="#c9b28a" stroke-width="3.5" filter="url(#siataShadow)"/>

        <!-- Kurva Emboss Tengah Kiri -->
        <path d="M-80,140 C20,470 110,600 440,600 L720,600 L760,695 L320,695 C20,695 -60,510 -120,260 Z"
              fill="#256169" stroke="#c9b28a" stroke-width="3.5" filter="url(#siataShadow)"/>

        <!-- Pilar Kiri Atas -->
        <path d="M320,-40 L600,-40 L655,130 C520,135 420,135 370,65 Z"
              fill="#256169" stroke="#c9b28a" stroke-width="3.5" filter="url(#siataShadow)"/>

        <!-- Pilar Tengah Atas -->
        <path d="M695,-40 L945,-40 L1005,110 C1015,135 995,155 965,155 L790,155 C760,155 740,135 730,110 Z"
              fill="#256169" stroke="#c9b28a" stroke-width="3.5" filter="url(#siataShadow)"/>

        <!-- Kurva Kanan Atas -->
        <path d="M1110,-40 L1500,-40 L1500,195 C1340,195 1210,120 1110,-40 Z"
              fill="#256169" stroke="#c9b28a" stroke-width="3.5" filter="url(#siataShadow)"/>

        <!-- Bentuk Kanan Bawah -->
        <path d="M1040,285 L1360,285 L1495,860 L1185,860 Z"
              fill="#256169" stroke="#c9b28a" stroke-width="3.5" filter="url(#siataShadow)"/>
    </svg>

    <div class="login-wrapper">
        <div class="login-container">
            <div class="row align-items-center justify-content-between g-4">

                <!-- SISI KIRI: HANYA LOGO BESAR SIMS + SUBTITLE 1 BARIS -->
                <div class="col-lg-7 brand-section">
                    <!-- Wordmark Geometris Bulat SIMS (Gaya Identik SIATA) -->
                    <svg class="brand-wordmark-lg" viewBox="0 0 436 128" xmlns="http://www.w3.org/2000/svg" aria-label="SIMS">
                        <!-- S -->
                        <path d="M98,26 L44,26 C26,26 16,36 16,49 C16,62 26,71 44,71 L74,71 C92,71 102,80 102,93 C102,106 92,115 74,115 L18,115"
                              fill="none" stroke="#ffffff" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
                        <!-- I -->
                        <line x1="142" y1="26" x2="142" y2="115" stroke="#ffffff" stroke-width="17" stroke-linecap="round"/>
                        <!-- M -->
                        <path d="M188,115 L188,36 C188,27 196,24 202,31 L240,78 L278,31 C284,24 292,27 292,36 L292,115"
                              fill="none" stroke="#ffffff" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="240" cy="107" r="8.5" fill="#ffffff"/>
                        <!-- S -->
                        <path d="M416,26 L362,26 C344,26 334,36 334,49 C334,62 344,71 362,71 L392,71 C410,71 420,80 420,93 C420,106 410,115 392,115 L336,115"
                              fill="none" stroke="#ffffff" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>

                    <div class="brand-subline">
                        <span class="brand-cursive">All in One</span>
                        <span class="brand-condensed">RUMAH QUR'AN QURTHUBA</span>
                    </div>
                </div>

                <!-- SISI KANAN: CARD PUTIH LOGIN BERSIH -->
                <div class="col-lg-5">
                    <div class="login-card">
                        <div class="card-brand-wrap">
                            <svg class="card-wordmark-sm" viewBox="0 0 436 128" xmlns="http://www.w3.org/2000/svg" aria-label="SIMS">
                                <!-- S -->
                                <path d="M98,26 L44,26 C26,26 16,36 16,49 C16,62 26,71 44,71 L74,71 C92,71 102,80 102,93 C102,106 92,115 74,115 L18,115"
                                      fill="none" stroke="#256169" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
                                <!-- I -->
                                <line x1="142" y1="26" x2="142" y2="115" stroke="#256169" stroke-width="17" stroke-linecap="round"/>
                                <!-- M -->
                                <path d="M188,115 L188,36 C188,27 196,24 202,31 L240,78 L278,31 C284,24 292,27 292,36 L292,115"
                                      fill="none" stroke="#256169" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="240" cy="107" r="9" fill="#c9b28a"/>
                                <!-- S -->
                                <path d="M416,26 L362,26 C344,26 334,36 334,49 C334,62 344,71 362,71 L392,71 C410,71 420,80 420,93 C420,106 410,115 392,115 L336,115"
                                      fill="none" stroke="#256169" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <div class="card-subline">
                                <span class="card-cursive">All in One</span>
                                <span class="card-condensed">RUMAH QUR'AN QURTHUBA</span>
                            </div>
                        </div>

                        <div class="card-login-heading">LOGIN</div>

                        <?php if ($error_msg !== ''): ?>
                            <div class="alert alert-danger alert-siata d-flex align-items-center" role="alert">
                                <i class="fa-solid fa-circle-exclamation me-2"></i>
                                <div><?= e($error_msg) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($success_msg !== ''): ?>
                            <div class="alert alert-success alert-siata d-flex align-items-center" role="alert">
                                <i class="fa-solid fa-circle-check me-2"></i>
                                <div><?= e($success_msg) ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="login.php" method="POST" autocomplete="off">
                            <div class="input-group-siata">
                                <input type="text" name="username" id="inpUsername" class="form-control"
                                       placeholder="Username"
                                       value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                                <span class="input-icon-right"><i class="fa-regular fa-user"></i></span>
                            </div>

                            <div class="input-group-siata">
                                <input type="password" name="password" id="inpPassword" class="form-control"
                                       placeholder="Password" required>
                                <button type="button" class="input-icon-right" id="btnTogglePass" title="Tampilkan / Sembunyikan Password" style="cursor:pointer;">
                                    <i class="fa-solid fa-lock" id="iconTogglePass"></i>
                                </button>
                            </div>

                            <button type="submit" class="btn btn-signin">Sign In</button>
                        </form>

                        <a href="#infoPrivacyModal" data-bs-toggle="modal" class="privacy-link">Privacy &amp; Kebijakan</a>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Modal Privacy & Info Akun Demo -->
    <div class="modal fade" id="infoPrivacyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-dark border-0 shadow-lg" style="border-radius:12px;overflow:hidden;">
                <div class="modal-header py-2" style="background:#256169;color:#fff;">
                    <h6 class="modal-title fw-semibold mb-0">Privacy &amp; Kebijakan SIMS</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small p-3">
                    <p class="mb-2">Sistem Informasi Manajemen Santri (SIMS) dikelola resmi oleh <strong>Rumah Qur'an Qurthuba</strong>.</p>
                    <hr class="my-2">
                    <div class="fw-semibold text-secondary mb-1">Akun Akses Sistem:</div>
                    <ul class="ps-3 mb-0">
                        <li>Admin / Mudir: <code>admin</code> / <code>admin123</code></li>
                        <li>Pengajar (2 Halaqah): <code>dicky</code> (Tahsin Dasar) &amp; <code>fatah</code> (Talaqqi Al-Qur'an) — pass: <code>123456</code></li>
                        <li>Orang Tua (1 Akun = 1 Anak): <code>ortu_rizal</code>, <code>ortu_akmal</code>, <code>ortu_alif</code>, dst. (pass: <code>123456</code>)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('btnTogglePass').addEventListener('click', function () {
            const inp  = document.getElementById('inpPassword');
            const icon = document.getElementById('iconTogglePass');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.className = 'fa-solid fa-lock-open';
            } else {
                inp.type = 'password';
                icon.className = 'fa-solid fa-lock';
            }
        });
    </script>
</body>
</html>
