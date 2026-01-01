<?php
session_start();

// Proteksi Halaman: Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

// --- LOGIKA BACKEND ---
// 1. Ambil Data Produk (Termasuk kolom harga_grosir dan gambar)
$query = $conn->query("SELECT * FROM produk ORDER BY id DESC");
$produk = $query->fetchAll();

// 2. Hitung Statistik Ringkas untuk Dashboard Produk
$total_produk = count($produk);
$total_aset = 0;
$stok_menipis = 0;

foreach($produk as $p) {
    // Estimasi aset berdasarkan Harga Beli x Stok
    $total_aset += ($p['harga_beli'] * $p['stok']);
    if($p['stok'] <= 5) $stok_menipis++;
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<style>
    /* UI EMERALD GREEN POS THEME */
    :root {
        --primary-green: #27ae60;
        --light-green: #2ecc71;
        --dark-green: #1e8449;
        --soft-green: #eefdf3;
        --white: #ffffff;
    }

    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .main-content-wrapper {
        animation: fadeInUp 0.6s ease-out;
        max-width: 1300px;
        margin: 0 auto;
    }

    /* HEADER GRADIENT */
    .pos-header {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        padding: 40px;
        border-radius: 30px;
        color: white;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 15px 35px rgba(46, 204, 113, 0.2);
    }

    .pos-header h1 { margin: 0; font-size: 30px; font-weight: 800; }
    .pos-header p { margin: 5px 0 0; opacity: 0.9; font-size: 15px; }

    .btn-add-modern {
        background: var(--white);
        color: var(--primary-green);
        padding: 15px 30px;
        border-radius: 18px;
        text-decoration: none;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: 0.3s;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .btn-add-modern:hover {
        transform: translateY(-3px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        color: var(--dark-green);
    }

    /* STATS CARDS */
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card-pos {
        background: var(--white);
        padding: 25px;
        border-radius: 25px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        border: 1px solid rgba(46, 204, 113, 0.1);
        transition: 0.3s;
    }

    .stat-card-pos:hover { border-color: var(--primary-green); transform: translateY(-5px); }

    .icon-circle {
        width: 65px;
        height: 65px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
    }

    /* TABLE CARD */
    .table-container-pos {
        background: var(--white);
        border-radius: 30px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.05);
        overflow: hidden;
        border: 1px solid #f0f0f0;
    }

    .table-top-bar {
        padding: 30px;
        border-bottom: 1px solid #f8f8f8;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .search-pos {
        position: relative;
        max-width: 450px;
        width: 100%;
    }

    .search-pos input {
        width: 100%;
        padding: 15px 20px 15px 55px;
        border-radius: 18px;
        border: 2px solid #f0f2f5;
        background: #fcfdfe;
        outline: none;
        transition: 0.3s;
        font-size: 15px;
    }

    .search-pos input:focus { border-color: var(--primary-green); background: white; box-shadow: 0 0 0 5px rgba(46, 204, 113, 0.08); }
    .search-pos i { position: absolute; left: 22px; top: 50%; transform: translateY(-50%); color: var(--primary-green); font-size: 18px; }

    .pos-table { width: 100%; border-collapse: collapse; }
    .pos-table th { background: #fafbfc; padding: 22px; text-align: left; font-size: 12px; color: #a0aec0; text-transform: uppercase; font-weight: 800; letter-spacing: 1px; }
    .pos-table td { padding: 22px; border-bottom: 1px solid #f7f9fc; vertical-align: middle; }
    .pos-table tr:hover { background: #fafffb; }

    /* INFO PRODUK */
    .product-box { display: flex; align-items: center; gap: 15px; }
    .product-img-pos {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        object-fit: cover;
        background: #f0f0f0;
        border: 2px solid var(--soft-green);
    }

    .price-text { font-weight: 800; font-size: 15px; }
    .price-ecer { color: var(--primary-green); }
    .price-grosir { color: #2980b9; }

    .badge-pos {
        padding: 8px 16px;
        border-radius: 14px;
        font-size: 11px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .bg-soft-green { background: var(--soft-green); color: var(--primary-green); }
    .bg-soft-red { background: #fff5f5; color: #e53e3e; }
    
    /* LABEL DISKON BARU */
    .discount-label {
        background: linear-gradient(45deg, #ff6b6b, #ee5253);
        color: white;
        padding: 4px 10px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: 800;
        margin-left: 8px;
        display: inline-block;
        box-shadow: 0 3px 10px rgba(238, 82, 83, 0.3);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }

    /* ACTION BUTTONS */
    .btn-pos-action {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: 0.3s;
        border: none;
        cursor: pointer;
    }
    .btn-pos-edit { background: var(--soft-green); color: var(--primary-green); margin-right: 8px; }
    .btn-pos-edit:hover { background: var(--primary-green); color: white; transform: rotate(15deg); }
    .btn-pos-delete { background: #fff5f5; color: #e53e3e; }
    .btn-pos-delete:hover { background: #e53e3e; color: white; transform: scale(1.1); }
</style>

<div class="main-content-wrapper">
    
    <div class="pos-header">
        <div>
            <h1>📦 Katalog Produk</h1>
            <p>Kelola data ecer, grosir, dan persediaan barang Anda secara real-time.</p>
        </div>
        <a href="tambah.php" class="btn-add-modern">
            <i class="fas fa-plus-circle"></i> TAMBAH PRODUK
        </a>
    </div>

    <div class="stats-row">
        <div class="stat-card-pos">
            <div class="icon-circle" style="background: var(--soft-green); color: var(--primary-green);">
                <i class="fas fa-boxes"></i>
            </div>
            <div>
                <small style="color: #a0aec0; font-weight: 700; text-transform: uppercase; font-size: 11px;">Total Barang</small>
                <h2 style="margin:0; font-weight: 800;"><?= number_format($total_produk) ?> <span style="font-size: 14px; color: #cbd5e0;">Unit</span></h2>
            </div>
        </div>
        <div class="stat-card-pos">
            <div class="icon-circle" style="background: #fffdf2; color: #f1c40f;">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div>
                <small style="color: #a0aec0; font-weight: 700; text-transform: uppercase; font-size: 11px;">Stok Menipis</small>
                <h2 style="margin:0; font-weight: 800; color: #f1c40f;"><?= number_format($stok_menipis) ?> <span style="font-size: 14px; color: #cbd5e0;">Item</span></h2>
            </div>
        </div>
        <div class="stat-card-pos">
            <div class="icon-circle" style="background: #f0f7ff; color: #3498db;">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div>
                <small style="color: #a0aec0; font-weight: 700; text-transform: uppercase; font-size: 11px;">Estimasi Aset</small>
                <h2 style="margin:0; font-weight: 800; color: #3498db;">Rp <?= number_format($total_aset/1000, 0) ?>k</h2>
            </div>
        </div>
    </div>

    <div class="table-container-pos">
        <div class="table-top-bar">
            <div class="search-pos">
                <i class="fas fa-search"></i>
                <input type="text" id="posSearch" placeholder="Cari nama produk atau kode..." onkeyup="filterTable()">
            </div>
            <div style="font-weight: 800; color: #cbd5e0; font-size: 13px;">
                <i class="fas fa-sort-amount-down-alt"></i> URUTKAN TERBARU
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="pos-table" id="productTable">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="35%">Informasi Produk</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual (Ecer/Grosir)</th>
                        <th>Stok</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($produk as $row): 
                        $img_path = !empty($row['gambar']) ? "../../assets/img/produk/" . $row['gambar'] : "https://ui-avatars.com/api/?name=" . urlencode($row['nama_produk']) . "&background=27ae60&color=fff";
                        
                        // LOGIKA LABEL DISKON
                        $diskon_label = "";
                        $harga_ecer = (float)$row['harga_jual'];
                        $harga_grosir = (float)$row['harga_grosir'];

                        // Jika harga grosir lebih murah minimal 5% dari ecer, tampilkan label "HEMAT X%"
                        if ($harga_grosir > 0 && $harga_grosir < $harga_ecer) {
                            $selisih = $harga_ecer - $harga_grosir;
                            $persen_hemat = ($selisih / $harga_ecer) * 100;
                            if ($persen_hemat >= 1) { // Hanya tampil jika hemat > 1%
                                $diskon_label = '<span class="discount-label"><i class="fas fa-tag"></i> HEMAT ' . round($persen_hemat) . '%</span>';
                            }
                        }
                    ?>
                    <tr>
                        <td style="color: #cbd5e0; font-weight: 800;"><?= $no++ ?></td>
                        <td>
                            <div class="product-box">
                                <img src="<?= $img_path ?>" class="product-img-pos">
                                <div>
                                    <div style="font-weight: 800; color: #2d3748; font-size: 15px;">
                                        <?= htmlspecialchars($row['nama_produk']) ?>
                                    </div>
                                    <small style="color: #a0aec0; font-family: monospace;">#SKU-<?= str_pad($row['id'], 4, '0', STR_PAD_LEFT) ?></small>
                                    
                                    <?= $diskon_label ?>
                                </div>
                            </div>
                        </td>
                        <td style="font-weight: 700; color: #718096;">Rp <?= number_format($row['harga_beli'], 0, ',', '.') ?></td>
                        <td>
                            <div class="price-text price-ecer">Ecer: Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></div>
                            <div class="price-text price-grosir" style="font-size: 12px; margin-top: 4px;">
                                Grosir: Rp <?= number_format($row['harga_grosir'] ?? 0, 0, ',', '.') ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge-pos <?= $row['stok'] <= 5 ? 'bg-soft-red' : 'bg-soft-green' ?>">
                                <i class="fas <?= $row['stok'] <= 5 ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
                                <?= $row['stok'] ?> Unit
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn-pos-action btn-pos-edit" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="hapus.php?id=<?= $row['id'] ?>" class="btn-pos-action btn-pos-delete" onclick="return confirm('Hapus produk ini secara permanen? Data tidak dapat dipulihkan.')" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (count($produk) == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 60px; color: #a0aec0;">
                            <i class="fas fa-folder-open fa-3x" style="display: block; margin-bottom: 15px; opacity: 0.3;"></i>
                            Belum ada produk yang terdaftar.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    function filterTable() {
        let input = document.getElementById("posSearch").value.toUpperCase();
        let table = document.getElementById("productTable");
        let tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let td = tr[i].getElementsByTagName("td")[1];
            if (td) {
                let textValue = td.textContent || td.innerText;
                tr[i].style.display = textValue.toUpperCase().indexOf(input) > -1 ? "" : "none";
            }
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>