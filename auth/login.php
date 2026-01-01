<?php
session_start();
require_once '../config/database.php';

// Jika sudah login, lempar ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

// Logika Login
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        $query = $conn->prepare("SELECT * FROM users WHERE username = :user");
        $query->execute(['user' => $username]);
        $user = $query->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Set Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            
            header("Location: ../index.php");
            exit;
        } else {
            $error = "Username atau Password salah!";
        }
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kasir Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, sans-serif; }
        
        body {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
        }

        /* --- PRELOADER --- */
        #page-loader {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: white; z-index: 9999;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            transition: opacity 0.6s ease, visibility 0.6s;
        }
        .spinner {
            width: 40px; height: 40px;
            border: 4px solid #f3f3f3; border-top: 4px solid #28a745;
            border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 15px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* --- LOGIN CARD --- */
        .login-wrapper {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.08);
            display: flex;
            overflow: hidden;
            width: 100%; max-width: 900px;
            min-height: 550px;
            opacity: 0; transform: translateY(30px);
            animation: slideUp 0.8s forwards 0.3s; /* Delay biar loader selesai dulu */
        }
        @keyframes slideUp { to { opacity: 1; transform: translateY(0); } }

        /* VISUAL SIDE (KIRI) */
        .visual-side {
            flex: 1;
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: white;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            padding: 40px; text-align: center; position: relative;
        }
        
        /* Dekorasi Lingkaran */
        .circle { position: absolute; background: rgba(255,255,255,0.1); border-radius: 50%; }
        .c1 { width: 250px; height: 250px; top: -50px; left: -50px; }
        .c2 { width: 180px; height: 180px; bottom: 40px; right: -40px; }

        .brand-icon { font-size: 70px; margin-bottom: 25px; text-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .brand-title { font-size: 32px; font-weight: 800; margin-bottom: 10px; letter-spacing: 1px; }
        .brand-desc { font-size: 15px; opacity: 0.9; line-height: 1.6; max-width: 300px; }

        /* FORM SIDE (KANAN) */
        .form-side { flex: 1.2; padding: 50px; display: flex; flex-direction: column; justify-content: center; position: relative; }
        
        .header-text h3 { color: #333; font-size: 26px; font-weight: 800; margin-bottom: 8px; }
        .header-text p { color: #888; font-size: 14px; margin-bottom: 35px; }

        /* Alert Error */
        .alert {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            padding: 12px 15px; border-radius: 12px; font-size: 14px;
            display: flex; align-items: center; gap: 10px; margin-bottom: 25px;
            animation: shake 0.4s ease;
        }
        @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }

        /* Inputs */
        .input-group { margin-bottom: 20px; position: relative; }
        .input-label { display: block; font-size: 12px; font-weight: 700; color: #64748b; margin-bottom: 8px; text-transform: uppercase; }
        
        .form-input {
            width: 100%; padding: 14px 15px 14px 45px;
            border: 2px solid #e2e8f0; border-radius: 12px;
            font-size: 14px; transition: 0.3s; outline: none; background: #f8fafc;
        }
        .form-input:focus {
            border-color: #22c55e; background: white;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.1);
        }
        
        .input-icon { position: absolute; left: 16px; top: 42px; color: #94a3b8; font-size: 16px; transition: 0.3s; }
        .form-input:focus + .input-icon { color: #22c55e; }

        /* Button */
        .btn-login {
            background: #16a34a; color: white; border: none;
            width: 100%; padding: 15px; border-radius: 12px;
            font-size: 16px; font-weight: 700; cursor: pointer;
            transition: 0.3s; margin-top: 10px;
            box-shadow: 0 10px 20px rgba(22, 163, 74, 0.2);
        }
        .btn-login:hover { background: #15803d; transform: translateY(-2px); }

        /* Footer Arahan Akun */
        .auth-footer { margin-top: 30px; text-align: center; font-size: 14px; color: #64748b; }
        .info-link { color: #16a34a; font-weight: 700; text-decoration: none; cursor: pointer; transition: 0.2s; }
        .info-link:hover { text-decoration: underline; color: #15803d; }

        /* Responsif */
        @media (max-width: 850px) {
            .login-wrapper { flex-direction: column; max-width: 450px; min-height: auto; }
            .visual-side { padding: 30px; min-height: 200px; }
            .brand-icon { font-size: 50px; margin-bottom: 15px; }
            .brand-title { font-size: 24px; }
            .brand-desc, .circle { display: none; }
            .form-side { padding: 35px; }
        }
    </style>
</head>
<body>

    <div id="page-loader">
        <div class="spinner"></div>
        <div style="font-weight:700; color:#555; letter-spacing:1px; font-size:13px;">MEMUAT APLIKASI...</div>
    </div>

    <div class="login-wrapper">
        
        <div class="visual-side">
            <div class="circle c1"></div>
            <div class="circle c2"></div>
            
            <div class="brand-icon"><i class="fas fa-cash-register"></i></div>
            <h1 class="brand-title">Toko Global Com</h1>
            <p class="brand-desc">Sistem Kasir Pintar & Manajemen Stok Terintegrasi untuk Bisnis Anda.</p>
        </div>

        <div class="form-side">
            
            <div class="header-text">
                <h3>Selamat Datang! 👋</h3>
                <p>Silakan masuk untuk memulai transaksi.</p>
            </div>

            <?php if(isset($error)): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="input-group">
                    <label class="input-label">Username</label>
                    <input type="text" name="username" class="form-input" placeholder="Masukkan ID Kasir" required autofocus>
                    <i class="fas fa-user input-icon"></i>
                </div>

                <div class="input-group">
                    <label class="input-label">Password</label>
                    <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    <i class="fas fa-lock input-icon"></i>
                </div>

                <button type="submit" name="login" class="btn-login">
                    MASUK KASIR <i class="fas fa-arrow-right" style="margin-left:8px;"></i>
                </button>
            </form>

            <div class="auth-footer">
                Belum punya akun? <br>
                <a href="register.php" class="info-link">
                    Daftar Akun Pegawai Baru
                </a>
            </div>

            <div style="margin-top:auto; text-align:center; font-size:11px; color:#cbd5e1; padding-top:20px;">
                &copy; <?= date('Y') ?> Global Com System v2.0
            </div>
        </div>

    </div>

    <script>
        // Hapus Loader saat halaman selesai dimuat
        window.addEventListener('load', function() {
            const loader = document.getElementById('page-loader');
            loader.style.opacity = '0';
            loader.style.visibility = 'hidden';
        });
    </script>

</body>
</html>