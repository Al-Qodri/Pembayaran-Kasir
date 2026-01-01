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

// 1. Ambil Data Produk Saat Ini (Update Nama Kolom)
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
    $kode   = trim($_POST['KDBARANG']);
    $nama   = trim($_POST['NMBARANG']);
    $beli   = str_replace('.', '', $_POST['HBELI']);
    $ecer   = str_replace('.', '', $_POST['HJUAL']);
    $grosir = str_replace('.', '', $_POST['HJUALG']);
    $stok   = str_replace('.', '', $_POST['STOK']);
    $satuan = $_POST['SATUAN']; 
    
    $gambar_lama = $p['GAMBAR'];
    $file_name = $gambar_lama;

    // Logika Penggantian Foto
    if (!empty($_FILES['GAMBAR']['name'])) {
        $ext = pathinfo($_FILES['GAMBAR']['name'], PATHINFO_EXTENSION);
        $file_name = time() . "_" . rand(100, 999) . "." . $ext;
        $target_dir = "../../assets/img/produk/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($_FILES['GAMBAR']['tmp_name'], $target_dir . $file_name)) {
            if ($gambar_lama && file_exists($target_dir . $gambar_lama)) {
                unlink($target_dir . $gambar_lama);
            }
        }
    }

    if (empty($kode) || empty($nama) || empty($beli) || empty($ecer)) {
        $error = "Kode, Nama, Harga Beli, dan Harga Ecer wajib diisi!";
    } else {
        try {
            // UPDATE Query menggunakan kolom baru
            $sql = "UPDATE produk SET KDBARANG=?, NMBARANG=?, HBELI=?, HJUAL=?, HJUALG=?, STOK=?, SATUAN=?, GAMBAR=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$kode, $nama, $beli, $ecer, $grosir, $stok, $satuan, $file_name, $id])) {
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
        background: white; border-radius: 30px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.08);
        display: flex; flex-wrap: wrap; overflow: hidden;
        border: 1px solid rgba(39, 174, 96, 0.1);
    }

    .photo-pane {
        flex: 1; min-width: 350px; background: var(--soft-green);
        padding: 50px; display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        border-right: 1px solid #e2f3e7;
    }

    .preview-box {
        width: 100%; max-width: 280px; aspect-ratio: 1/1;
        background: white; border-radius: 25px;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 2px solid #edf2f0; overflow: hidden;
    }

    #img-display { width: 100%; height: 100%; object-fit: cover; }

    .btn-change-photo {
        margin-top: 25px; background: var(--primary-green);
        color: white; padding: 12px 25px; border-radius: 15px;
        cursor: pointer; font-weight: 700; border: none;
    }

    .form-pane { flex: 1.5; min-width: 350px; padding: 50px; }
    .form-header h2 { color: var(--primary-green); font-size: 26px; font-weight: 800; margin: 0; }
    .form-header p { color: #888; font-size: 14px; margin: 5px 0 35px 0; }

    .input-box { margin-bottom: 20px; }
    .input-box label { display: block; font-weight: 700; color: #444; margin-bottom: 8px; font-size: 13px; text-transform: uppercase; }

    .pos-input {
        width: 100%; padding: 15px; border: 2px solid #edf2f0;
        border-radius: 15px; background: #fdfdfd; font-size: 15px; outline: none;
    }
    .pos-input:focus { border-color: var(--primary-green); background: white; }
    
    .row-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    .btn-update {
        flex: 2; background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
        color: white; border: none; padding: 18px; border-radius: 15px;
        font-weight: 800; cursor: pointer; box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2);
    }

    .btn-back {
        flex: 1; background: #f5f5f5; color: #888; text-decoration: none;
        padding: 18px; border-radius: 15px; font-weight: 700; text-align: center;
    }
</style>

<div class="edit-container">
    <div class="glass-card">
        
        <div class="photo-pane">
            <div class="preview-box">
                <?php 
                    $img_src = !empty($p['GAMBAR']) ? "../../assets/img/produk/" . $p['GAMBAR'] : "https://placehold.co/400x400?text=No+Image";
                ?>
                <img id="img-display" src="<?= $img_src ?>" alt="Produk">
            </div>
            <button type="button" class="btn-change-photo" onclick="document.getElementById('file-edit').click()">
                <i class="fas fa-sync-alt"></i> GANTI FOTO
            </button>
            <input type="file" name="GAMBAR" id="file-edit" accept="image/*" style="display: none;" form="form-edit">
        </div>

        <div class="form-pane">
            <div class="form-header">
                <h2>✏️ Edit Inventaris</h2>
                <p>Perbarui informasi produk sesuai data terbaru.</p>
            </div>

            <?php if($error): ?>
                <div style="background: #fff5f5; color: #c53030; padding: 15px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #c53030; font-size: 14px;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="form-edit" enctype="multipart/form-data">
                <div class="input-box">
                    <label>Kode Barang / Barcode</label>
                    <input type="text" name="KDBARANG" class="pos-input" value="<?= htmlspecialchars($p['KDBARANG']) ?>" required>
                </div>

                <div class="input-box">
                    <label>Nama Produk</label>
                    <input type="text" name="NMBARANG" class="pos-input" value="<?= htmlspecialchars($p['NMBARANG']) ?>" required>
                </div>

                <div class="input-box">
                    <label>Harga Beli (Modal)</label>
                    <input type="text" name="HBELI" class="pos-input" value="<?= number_format($p['HBELI'], 0, ',', '.') ?>" required onkeyup="formatRibuan(this)">
                </div>

                <div class="row-grid">
                    <div class="input-box">
                        <label>Harga Ecer (HJUAL)</label>
                        <input type="text" name="HJUAL" class="pos-input" value="<?= number_format($p['HJUAL'], 0, ',', '.') ?>" required onkeyup="formatRibuan(this)">
                    </div>
                    <div class="input-box">
                        <label>Harga Grosir (HJUALG)</label>
                        <input type="text" name="HJUALG" class="pos-input" value="<?= number_format($p['HJUALG'] ?? 0, 0, ',', '.') ?>" onkeyup="formatRibuan(this)">
                    </div>
                </div>

                <div class="row-grid">
                    <div class="input-box">
                        <label>Stok Barang</label>
                        <input type="number" name="STOK" class="pos-input" value="<?= $p['STOK'] ?>">
                    </div>
                    <div class="input-box">
                        <label>Satuan Unit</label>
                        <select name="SATUAN" class="pos-input">
                            <?php 
                            $satuan_list = ['PCS', 'KG', 'BOX', 'DUS', 'PACK', 'ROLL'];
                            foreach($satuan_list as $s): 
                                $selected = (isset($p['SATUAN']) && $p['SATUAN'] == $s) ? 'selected' : '';
                            ?>
                                <option value="<?= $s ?>" <?= $selected ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 40px;">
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

    function formatRibuan(el) {
        let val = el.value.replace(/\D/g, '');
        if(val !== "") {
            el.value = new Intl.NumberFormat('id-ID').format(val);
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>