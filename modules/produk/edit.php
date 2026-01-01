<?php
session_start();

// Proteksi Halaman: Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

// Ambil ID Produk dari URL
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = $_GET['id'];
$error = "";

// 1. Ambil Data Produk Saat Ini
try {
    $stmt = $conn->prepare("SELECT * FROM produk WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();

    if (!$p) {
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// 2. Proses Update Data
if (isset($_POST['update'])) {
    $nama = trim($_POST['nama_produk']);
    $beli = $_POST['harga_beli'];
    $ecer = $_POST['harga_jual'];
    $grosir = $_POST['harga_grosir'];
    $stok = $_POST['stok'];
    $satuan = $_POST['satuan']; // Ambil input satuan
    $gambar_lama = $p['gambar'];
    $file_name = $gambar_lama;

    // Logika Penggantian Foto
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $file_name = time() . "_" . rand(100, 999) . "." . $ext;
        $target_dir = "../../assets/img/produk/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_dir . $file_name)) {
            // Hapus foto lama jika ada di server
            if ($gambar_lama && file_exists($target_dir . $gambar_lama)) {
                unlink($target_dir . $gambar_lama);
            }
        }
    }

    if (empty($nama) || empty($beli) || empty($ecer)) {
        $error = "Nama, Harga Beli, dan Harga Ecer wajib diisi!";
    } else {
        try {
            // Update query termasuk kolom 'satuan'
            $sql = "UPDATE produk SET nama_produk=?, harga_beli=?, harga_jual=?, harga_grosir=?, stok=?, satuan=?, gambar=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$nama, $beli, $ecer, $grosir, $stok, $satuan, $file_name, $id])) {
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Gagal update: " . $e->getMessage();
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

    @keyframes slideIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .edit-container {
        max-width: 1000px;
        margin: 0 auto;
        animation: slideIn 0.5s ease-out;
    }

    .glass-card {
        background: white;
        border-radius: 30px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.08);
        display: flex;
        flex-wrap: wrap;
        overflow: hidden;
        border: 1px solid rgba(39, 174, 96, 0.1);
    }

    /* KIRI: AREA FOTO */
    .photo-pane {
        flex: 1;
        min-width: 350px;
        background: var(--soft-green);
        padding: 50px;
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
        border: 2px solid #edf2f0;
        overflow: hidden;
        position: relative;
    }

    #img-display {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .btn-change-photo {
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
    .btn-change-photo:hover { background: var(--dark-green); transform: translateY(-2px); }

    /* KANAN: AREA FORM */
    .form-pane {
        flex: 1.5;
        min-width: 350px;
        padding: 50px;
    }

    .form-header h2 { color: var(--primary-green); font-size: 26px; font-weight: 800; margin: 0; }
    .form-header p { color: #888; font-size: 14px; margin: 5px 0 35px 0; }

    .input-box { margin-bottom: 20px; }
    .input-box label { display: block; font-weight: 700; color: #444; margin-bottom: 8px; font-size: 13px; text-transform: uppercase; }

    .pos-input {
        width: 100%;
        padding: 15px;
        border: 2px solid #edf2f0;
        border-radius: 15px;
        background: #fdfdfd;
        font-size: 15px;
        transition: 0.3s;
        outline: none;
    }
    .pos-input:focus {
        border-color: var(--primary-green);
        background: white;
        box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.05);
    }
    
    select.pos-input {
        appearance: none;
        cursor: pointer;
        background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%2327ae60%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
        background-repeat: no-repeat;
        background-position: right 15px top 50%;
        background-size: 12px auto;
    }

    .row-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    .btn-row { display: flex; gap: 15px; margin-top: 40px; }

    .btn-update {
        flex: 2;
        background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
        color: white; border: none; padding: 18px;
        border-radius: 15px; font-weight: 800; cursor: pointer;
        box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2);
        transition: 0.3s;
    }
    .btn-update:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(39, 174, 96, 0.3); }

    .btn-back {
        flex: 1;
        background: #f5f5f5; color: #888; text-decoration: none;
        padding: 18px; border-radius: 15px; font-weight: 700;
        text-align: center; transition: 0.3s;
    }

    @media (max-width: 768px) {
        .glass-card { border-radius: 0; }
        .photo-pane, .form-pane { padding: 30px; }
    }
</style>

<div class="edit-container">
    <div class="glass-card">
        
        <div class="photo-pane">
            <div class="preview-box">
                <?php 
                    $img_src = !empty($p['gambar']) ? "../../assets/img/produk/" . $p['gambar'] : "https://placehold.co/400x400?text=No+Image";
                ?>
                <img id="img-display" src="<?= $img_src ?>" alt="Produk">
            </div>
            <button type="button" class="btn-change-photo" onclick="document.getElementById('file-edit').click()">
                <i class="fas fa-sync-alt"></i> GANTI FOTO
            </button>
            <input type="file" name="gambar" id="file-edit" accept="image/*" style="display: none;" form="form-edit">
        </div>

        <div class="form-pane">
            <div class="form-header">
                <h2>✏️ Edit Inventaris</h2>
                <p>Perbarui informasi produk, harga, stok, dan satuan.</p>
            </div>

            <?php if($error): ?>
                <div style="background: #fff5f5; color: #c53030; padding: 15px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #c53030; font-size: 14px;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="form-edit" enctype="multipart/form-data">
                <div class="input-box">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_produk" class="pos-input" value="<?= htmlspecialchars($p['nama_produk']) ?>" required>
                </div>

                <div class="input-box">
                    <label>Harga Beli (Modal)</label>
                    <input type="number" name="harga_beli" class="pos-input" value="<?= $p['harga_beli'] ?>" required>
                </div>

                <div class="row-grid">
                    <div class="input-box">
                        <label>Harga Ecer (Satuan)</label>
                        <input type="number" name="harga_jual" class="pos-input" value="<?= $p['harga_jual'] ?>" required>
                    </div>
                    <div class="input-box">
                        <label>Harga Grosir (Partai)</label>
                        <input type="number" name="harga_grosir" class="pos-input" value="<?= $p['harga_grosir'] ?? 0 ?>">
                    </div>
                </div>

                <div class="row-grid">
                    <div class="input-box">
                        <label>Stok Barang</label>
                        <input type="number" name="stok" class="pos-input" value="<?= $p['stok'] ?>">
                    </div>
                    <div class="input-box">
                        <label>Satuan Unit</label>
                        <select name="satuan" class="pos-input">
                            <?php 
                            $satuan_list = ['PCS', 'KG', 'LONJOR', 'ONS', 'METER', 'DUS', 'BOX', 'ROLL', 'PACK', 'SACHET'];
                            foreach($satuan_list as $s): 
                                $selected = (isset($p['satuan']) && $p['satuan'] == $s) ? 'selected' : '';
                            ?>
                                <option value="<?= $s ?>" <?= $selected ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="btn-row">
                    <a href="index.php" class="btn-back">KEMBALI</a>
                    <button type="submit" name="update" class="btn-update">
                        <i class="fas fa-check-circle"></i> SIMPAN PERUBAHAN
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
    // Live Preview saat memilih foto baru
    document.getElementById('file-edit').onchange = function(e) {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('img-display').src = event.target.result;
            }
            reader.readAsDataURL(file);
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>