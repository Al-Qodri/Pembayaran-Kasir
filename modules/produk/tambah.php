<?php
session_start();

// Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

$error = "";

// PROSES SIMPAN DATA
if (isset($_POST['simpan'])) {
    $kode   = trim($_POST['KDBARANG']);
    $nama   = trim($_POST['NMBARANG']);
    
    // BERSIHKAN TITIK DARI INPUTAN SEBELUM SIMPAN KE DB
    $beli   = str_replace('.', '', $_POST['HBELI']);
    $ecer   = str_replace('.', '', $_POST['HJUAL']);
    $grosir = str_replace('.', '', $_POST['HJUALG']);
    $stok   = str_replace('.', '', $_POST['STOK']);
    $satuan = $_POST['SATUAN']; 
    
    // Logika Upload Gambar
    $file_name = "";
    if (!empty($_FILES['GAMBAR']['name'])) {
        $ext = pathinfo($_FILES['GAMBAR']['name'], PATHINFO_EXTENSION);
        $file_name = time() . "_" . rand(100,999) . "." . $ext;
        $target = "../../assets/img/produk/" . $file_name;
        
        if (!is_dir('../../assets/img/produk/')) {
            mkdir('../../assets/img/produk/', 0777, true);
        }
        move_uploaded_file($_FILES['GAMBAR']['tmp_name'], $target);
    }

    if (empty($kode) || empty($nama) || empty($beli) || empty($ecer)) {
        $error = "Kode Barang, Nama Produk, Harga Beli, dan Harga Ecer wajib diisi!";
    } else {
        try {
            // UPDATE: Menggunakan nama kolom baru sesuai tbarang.sql
            $sql = "INSERT INTO produk (KDBARANG, NMBARANG, HBELI, HJUAL, HJUALG, STOK, SATUAN, GAMBAR) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if ($stmt->execute([$kode, $nama, $beli, $ecer, $grosir, $stok, $satuan, $file_name])) {
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Gagal! Kode Barang / Barcode '$kode' sudah ada di sistem.";
            } else {
                $error = "Gagal simpan: " . $e->getMessage();
            }
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<style>
    :root {
        --primary-green: #27ae60;
        --dark-green: #1e8449;
        --soft-green: #f0fdf4;
    }

    .main-wrapper {
        max-width: 1000px;
        margin: 0 auto;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    .glass-card {
        background: white;
        border-radius: 30px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.08);
        overflow: hidden;
        display: flex;
        flex-wrap: wrap;
        border: 1px solid rgba(39, 174, 96, 0.1);
    }

    .visual-pane {
        flex: 1;
        min-width: 350px;
        background: var(--soft-green);
        padding: 40px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border-right: 1px solid #e2f3e7;
    }

    .preview-box {
        width: 100%;
        max-width: 280px;
        aspect-ratio: 1/1;
        background: white;
        border-radius: 25px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 2px dashed #bddbbd;
        overflow: hidden;
        position: relative;
    }

    #img-preview { width: 100%; height: 100%; object-fit: cover; display: none; }

    .btn-upload {
        margin-top: 25px;
        background: var(--primary-green);
        color: white;
        padding: 12px 25px;
        border-radius: 15px;
        cursor: pointer;
        font-weight: 700;
        transition: 0.3s;
        border: none;
    }

    .form-pane {
        flex: 1.5;
        min-width: 350px;
        padding: 50px;
    }

    .form-header h2 { color: var(--primary-green); font-size: 26px; font-weight: 800; margin: 0; }
    .form-header p { color: #888; font-size: 14px; margin: 5px 0 35px 0; }

    .input-group { margin-bottom: 20px; }
    .input-group label { display: block; font-weight: 700; color: #444; margin-bottom: 8px; font-size: 14px; }

    .modern-input {
        width: 100%;
        padding: 15px;
        border: 2px solid #edf2f0;
        border-radius: 15px;
        background: #fcfdfc;
        font-size: 15px;
        transition: 0.3s;
        outline: none;
    }
    .modern-input:focus {
        border-color: var(--primary-green);
        background: white;
        box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.05);
    }
    
    .grid-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    .btn-save {
        flex: 2;
        background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
        color: white; border: none; padding: 16px;
        border-radius: 15px; font-weight: 800; cursor: pointer;
        box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2);
        transition: 0.3s;
    }

    .btn-cancel {
        flex: 1;
        background: #f5f5f5; color: #888; text-decoration: none;
        padding: 16px; border-radius: 15px; font-weight: 700;
        text-align: center; transition: 0.3s;
    }
</style>

<div class="main-wrapper">
    <div class="glass-card">
        
        <div class="visual-pane">
            <div class="preview-box">
                <i class="fas fa-image fa-4x" id="placeholder-icon" style="color: #bddbbd;"></i>
                <img id="img-preview" src="#">
            </div>
            <button type="button" class="btn-upload" onclick="document.getElementById('file-upload').click()">
                <i class="fas fa-camera"></i> PILIH FOTO
            </button>
            <input type="file" name="GAMBAR" id="file-upload" accept="image/*" style="display: none;" form="form-tambah">
        </div>

        <div class="form-pane">
            <div class="form-header">
                <h2>✨ Tambah Produk</h2>
                <p>Input data inventaris barang secara lengkap.</p>
            </div>

            <?php if($error): ?>
                <div style="background: #fff5f5; color: #e53e3e; padding: 15px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #e53e3e; font-size: 14px;">
                    <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="form-tambah" enctype="multipart/form-data">
                <div class="input-group">
                    <label>Kode Barang / Barcode</label>
                    <input type="text" name="KDBARANG" class="modern-input" placeholder="Scan Barcode atau ketik manual" required autofocus>
                </div>

                <div class="input-group">
                    <label>Nama Produk</label>
                    <input type="text" name="NMBARANG" class="modern-input" placeholder="Contoh: Kopi Susu Mantap" required>
                </div>

                <div class="input-group">
                    <label>Harga Beli (Modal)</label>
                    <input type="text" name="HBELI" class="modern-input" placeholder="0" required onkeyup="formatRibuan(this)">
                </div>

                <div class="grid-row">
                    <div class="input-group">
                        <label>Harga Ecer (HJUAL)</label>
                        <input type="text" name="HJUAL" class="modern-input" placeholder="0" required onkeyup="formatRibuan(this)">
                    </div>
                    <div class="input-group">
                        <label>Harga Grosir (HJUALG)</label>
                        <input type="text" name="HJUALG" class="modern-input" placeholder="0" onkeyup="formatRibuan(this)">
                    </div>
                </div>

                <div class="grid-row">
                    <div class="input-group">
                        <label>Stok Awal</label>
                        <input type="number" name="STOK" class="modern-input" value="0">
                    </div>
                    <div class="input-group">
                        <label>Satuan Unit</label>
                        <select name="SATUAN" class="modern-input">
                            <option value="PCS">PCS</option>
                            <option value="KG">KG</option>
                            <option value="BOX">BOX</option>
                            <option value="DUS">DUS</option>
                            <option value="PACK">PACK</option>
                            <option value="ROLL">ROLL</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 35px;">
                    <a href="index.php" class="btn-cancel">BATAL</a>
                    <button type="submit" name="simpan" class="btn-save">
                        <i class="fas fa-check-circle"></i> SIMPAN BARANG
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
    document.getElementById('file-upload').onchange = function(e) {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('img-preview').src = event.target.result;
                document.getElementById('img-preview').style.display = 'block';
                document.getElementById('placeholder-icon').style.display = 'none';
            }
            reader.readAsDataURL(file);
        }
    }

    function formatRibuan(el) {
        let val = el.value.replace(/\D/g, ''); 
        if(val !== "") {
            el.value = new Intl.NumberFormat('id-ID').format(val);
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>