<?php
session_start();

// --- BAGIAN YANG DIHAPUS: Pengecekan Session Login ---
// Kode "if (!isset($_SESSION['user_id']))" SUDAH DIHAPUS
// Agar pegawai baru bisa akses halaman ini tanpa login dulu.

require_once '../config/database.php';

$message = "";
$msg_type = ""; // success / error

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $secret_code = $_POST['secret_code']; // Ambil input kode rahasia

    // --- 1. VALIDASI KODE RAHASIA ---
    // Pastikan kode ini sesuai dengan yang Anda inginkan (default: kasir09)
    if ($secret_code !== 'kasir09') {
        $message = "⛔ Kode Rahasia Toko SALAH! Pendaftaran ditolak.";
        $msg_type = "error";
    } 
    // --- 2. Validasi Input Kosong ---
    elseif (empty($username) || empty($password)) {
        $message = "Username dan Password wajib diisi!";
        $msg_type = "error";
    } 
    // --- 3. Validasi Password Match ---
    elseif ($password !== $confirm_password) {
        $message = "Konfirmasi password tidak cocok!";
        $msg_type = "error";
    } else {
        try {
            // --- 4. Cek Username Kembar ---
            $check = $conn->prepare("SELECT id FROM users WHERE username = :user");
            $check->execute(['user' => $username]);
            
            if ($check->rowCount() > 0) {
                $message = "Username '$username' sudah digunakan pegawai lain!";
                $msg_type = "error";
            } else {
                // --- 5. Proses Simpan ---
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $query = $conn->prepare("INSERT INTO users (username, password, role) VALUES (:user, :pass, :role)");
                $result = $query->execute([
                    'user' => $username,
                    'pass' => $hashed_password,
                    'role' => $role
                ]);

                if ($result) {
                    $message = "✅ Pegawai baru berhasil ditambahkan! Mengalihkan...";
                    $msg_type = "success";
                    // Redirect otomatis ke login setelah 2 detik
                    echo "<meta http-equiv='refresh' content='2;url=login.php'>";
                } else {
                    $message = "Gagal menyimpan ke database.";
                    $msg_type = "error";
                }
            }
        } catch (PDOException $e) {
            $message = "Error Sistem: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}

// Catatan: Header & Sidebar tidak di-include agar tampilan bersih untuk mode 'Guest'
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pegawai Baru - Kasir Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            display: flex; justify-content: center; align-items: center;
            min-height: 100vh; margin: 0; padding: 20px;
        }

        .reg-container {
            width: 100%; max-width: 900px;
            animation: slideUp 0.6s ease-out;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        .reg-card {
            background: white; border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.08);
            display: flex; overflow: hidden; min-height: 550px;
        }

        /* KIRI: VISUAL */
        .reg-visual {
            flex: 1;
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            padding: 40px; color: white;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            text-align: center; position: relative;
        }
        
        .visual-icon { font-size: 80px; margin-bottom: 20px; text-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .visual-text h2 { margin: 0; font-size: 24px; font-weight: 800; }
        .visual-text p { font-size: 14px; opacity: 0.9; margin-top: 10px; line-height: 1.6; }

        /* KANAN: FORM */
        .reg-form { flex: 1.4; padding: 50px; display: flex; flex-direction: column; justify-content: center; }

        .form-title h3 { margin: 0 0 5px; color: #333; font-size: 24px; font-weight: 800; }
        .form-title p { margin: 0 0 30px; color: #888; font-size: 14px; }

        .input-group { margin-bottom: 20px; position: relative; }
        .input-label { display: block; margin-bottom: 8px; font-weight: 700; color: #64748b; font-size: 12px; text-transform: uppercase; }
        
        .modern-input {
            width: 100%; padding: 12px 15px 12px 45px;
            border: 2px solid #e2e8f0; border-radius: 12px;
            font-size: 14px; transition: 0.3s; background: #f8fafc; outline: none; box-sizing: border-box;
        }
        .modern-input:focus { border-color: #16a34a; background: #fff; box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.1); }
        
        .field-icon { position: absolute; left: 16px; top: 38px; color: #94a3b8; font-size: 16px; }

        .btn-submit {
            background: #16a34a; color: white; border: none; padding: 15px;
            border-radius: 12px; width: 100%; font-weight: bold; cursor: pointer;
            transition: 0.3s; font-size: 15px; margin-top: 10px;
        }
        .btn-submit:hover { background: #15803d; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(22, 163, 74, 0.3); }

        .alert-box { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }

        @media (max-width: 850px) {
            .reg-card { flex-direction: column; }
            .reg-visual { padding: 30px; }
            .reg-form { padding: 30px; }
        }
    </style>
</head>
<body>

<div class="reg-container">
    <div class="reg-card">
        
        <div class="reg-visual">
            <div class="visual-icon"><i class="fas fa-user-shield"></i></div>
            <div class="visual-text">
                <h2>Registrasi Pegawai</h2>
                <p>Hanya untuk staf internal. Masukkan kode rahasia toko untuk melanjutkan pendaftaran.</p>
            </div>
        </div>

        <div class="reg-form">
            <div class="form-title">
                <h3>Buat Akun Baru</h3>
                <p>Silakan isi data diri Anda dengan lengkap.</p>
            </div>

            <?php if($message): ?>
                <div class="alert-box <?= $msg_type == 'success' ? 'alert-success' : 'alert-error' ?>">
                    <i class="fas <?= $msg_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="input-group">
                    <label class="input-label">Username</label>
                    <i class="fas fa-user field-icon"></i>
                    <input type="text" name="username" class="modern-input" placeholder="Buat username unik" required>
                </div>

                <div class="input-group">
                    <label class="input-label">Hak Akses</label>
                    <i class="fas fa-id-card-alt field-icon"></i>
                    <select name="role" class="modern-input" required>
                        <option value="kasir">Kasir (Hanya Transaksi)</option>
                        <option value="admin">Admin (Akses Penuh)</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="input-group">
                        <label class="input-label">Password</label>
                        <i class="fas fa-lock field-icon"></i>
                        <input type="password" name="password" class="modern-input" placeholder="******" required>
                    </div>
                    <div class="input-group">
                        <label class="input-label">Ulangi</label>
                        <i class="fas fa-check-double field-icon"></i>
                        <input type="password" name="confirm_password" class="modern-input" placeholder="******" required>
                    </div>
                </div>

                <div class="input-group">
                    <label class="input-label" style="color:#d97706;">🔑 Kode Rahasia Toko</label>
                    <i class="fas fa-key field-icon" style="color:#d97706;"></i>
                    <input type="password" name="secret_code" class="modern-input" placeholder="Wajib diisi..." required 
                           style="border-color:#fcd34d; background:#fffbeb;">
                </div>

                <button type="submit" name="register" class="btn-submit">DAFTAR SEKARANG</button>

                <div style="text-align: center; margin-top: 20px;">
                    <a href="login.php" style="color: #64748b; text-decoration: none; font-size: 13px;">
                        <i class="fas fa-arrow-left"></i> Kembali ke Login
                    </a>
                </div>
            </form>
        </div>

    </div>
</div>

</body>
</html>