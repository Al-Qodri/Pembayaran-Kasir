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
    $nama = trim($_POST['nama_produk']);
    
    // BERSIHKAN TITIK DARI INPUTAN SEBELUM SIMPAN KE DB
    $beli = str_replace('.', '', $_POST['harga_beli']);
    $ecer = str_replace('.', '', $_POST['harga_jual']);
    $grosir = str_replace('.', '', $_POST['harga_grosir']);
    $stok = str_replace('.', '', $_POST['stok']);
    $satuan = $_POST['satuan']; // Ambil data satuan
    
    // Logika Upload Gambar
    $file_name = null;
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $file_name = time() . "_" . rand(100,999) . "." . $ext;
        $target = "../../assets/img/produk/" . $file_name;
        
        if (!is_dir('../../assets/img/produk/')) {
            mkdir('../../assets/img/produk/', 0777, true);
        }
        move_uploaded_file($_FILES['gambar']['tmp_name'], $target);
    }

    if (empty($nama) || empty($beli) || empty($ecer)) {
        $error = "Nama Produk, Harga Beli, dan Harga Ecer wajib diisi!";
    } else {
        try {
            // Query Insert mencakup kolom 'satuan'
            $sql = "INSERT INTO produk (nama_produk, harga_beli, harga_jual, harga_grosir, stok, satuan, gambar) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if ($stmt->execute([$nama, $beli, $ecer, $grosir, $stok, $satuan, $file_name])) {
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Gagal simpan: " . $e->getMessage();
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<style>
    /* UI EMERALD GREEN THEME */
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

    /* KIRI: AREA GAMBAR */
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
    .btn-upload:hover { background: var(--dark-green); transform: translateY(-2px); }

    /* KANAN: AREA FORM */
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
    
    select.modern-input {
        appearance: none;
        cursor: pointer;
        background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%2327ae60%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
        background-repeat: no-repeat;
        background-position: right 15px top 50%;
        background-size: 12px auto;
    }

    .grid-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    .btn-row { display: flex; gap: 15px; margin-top: 35px; }

    .btn-save {
        flex: 2;
        background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
        color: white; border: none; padding: 16px;
        border-radius: 15px; font-weight: 800; cursor: pointer;
        box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2);
        transition: 0.3s;
    }
    .btn-save:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(39, 174, 96, 0.3); }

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
            <div class="preview-box" id="drop-area">
                <i class="fas fa-image fa-4x" id="placeholder-icon" style="color: #bddbbd;"></i>
                <img id="img-preview" src="#">
            </div>
            <button type="button" class="btn-upload" onclick="document.getElementById('file-upload').click()">
                <i class="fas fa-camera"></i> PILIH FOTO
            </button>
            <input type="file" name="gambar" id="file-upload" accept="image/*" style="display: none;" form="form-tambah">
        </div>

        <div class="form-pane">
            <div class="form-header">
                <h2>✨ Tambah Produk</h2>
                <p>Input data ecer, grosir dan satuan barang.</p>
            </div>

            <?php if($error): ?>
                <div style="background: #fff5f5; color: #e53e3e; padding: 15px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #e53e3e; font-size: 14px;">
                    <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="form-tambah" enctype="multipart/form-data">
                <div class="input-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_produk" class="modern-input" placeholder="Contoh: Kopi Susu Mantap" required autofocus>
                </div>

                <div class="input-group">
                    <label>Harga Beli (Modal)</label>
                    <input type="text" name="harga_beli" class="modern-input" placeholder="0" required onkeyup="formatRibuan(this)">
                </div>

                <div class="grid-row">
                    <div class="input-group">
                        <label>Harga Ecer (Jual Satuan)</label>
                        <input type="text" name="harga_jual" class="modern-input" placeholder="0" required onkeyup="formatRibuan(this)">
                    </div>
                    <div class="input-group">
                        <label>Harga Grosir (Jual Partai)</label>
                        <input type="text" name="harga_grosir" class="modern-input" placeholder="0" onkeyup="formatRibuan(this)">
                    </div>
                </div>

                <div class="grid-row">
                    <div class="input-group">
                        <label>Stok Awal</label>
                        <input type="number" name="stok" class="modern-input" value="0">
                    </div>
                    <div class="input-group">
                        <label>Satuan Unit</label>
                        <select name="satuan" class="modern-input">
                            <option value="PCS">PCS</option>
                            <option value="KG">KG</option>
                            <option value="LONJOR">LONJOR</option>
                            <option value="ONS">ONS</option>
                            <option value="METER">METER</option>
                            <option value="DUS">DUS</option>
                            <option value="BOX">BOX</option>
                            <option value="ROLL">ROLL</option>
                            <option value="PACK">PACK</option>
                            <option value="SACHET">SACHET</option>
                        </select>
                    </div>
                </div>

                <div class="btn-row">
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
    // 1. Live Preview Image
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

    // 2. Format Input Ribuan (Otomatis ada titik saat ketik)
    function formatRibuan(el) {
        let val = el.value.replace(/\D/g, ''); // Hapus semua kecuali angka
        if(val !== "") {
            el.value = new Intl.NumberFormat('id-ID').format(val);
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>