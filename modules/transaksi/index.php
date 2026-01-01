<?php
session_start();

// Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php'; //

// --- BACKEND AJAX HANDLER (Cart Logic) ---
if (isset($_POST['action']) && $_POST['action'] == 'ajax_cart') {
    header('Content-Type: application/json');
    
    // Inisialisasi Mode Harga
    if (!isset($_SESSION['price_mode'])) $_SESSION['price_mode'] = 'ecer';
    if (isset($_POST['mode'])) $_SESSION['price_mode'] = $_POST['mode'];

    // 1. Tambah Item
    if ($_POST['type'] == 'add') {
        $id = $_POST['id'];
        $nama = $_POST['nama'];
        $harga = (float)$_POST['harga'];            // Harga Deal (Ecer/Grosir)
        $harga_normal = (float)$_POST['harga_normal']; // Harga Asli (Ecer)
        $stok_db = (int)$_POST['stok'];

        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

        // Cek stok di cart
        $qty_in_cart = isset($_SESSION['cart'][$id]) ? $_SESSION['cart'][$id]['qty'] : 0;

        if ($qty_in_cart + 1 <= $stok_db) {
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty']++;
                $_SESSION['cart'][$id]['harga'] = $harga; 
                $_SESSION['cart'][$id]['harga_normal'] = $harga_normal;
            } else {
                $_SESSION['cart'][$id] = [
                    'nama' => $nama,
                    'harga' => $harga,
                    'harga_normal' => $harga_normal,
                    'qty' => 1
                ];
            }
            $status = 'success';
            $msg = 'Masuk keranjang';
        } else {
            $status = 'error';
            $msg = 'Stok habis!';
        }
    }

    // 2. Hapus Item
    if ($_POST['type'] == 'delete') {
        $id = $_POST['id'];
        unset($_SESSION['cart'][$id]);
        $status = 'success';
        $msg = 'Dihapus';
    }

    // 3. Reset Cart
    if ($_POST['type'] == 'reset') {
        unset($_SESSION['cart']);
        $status = 'success';
        $msg = 'Keranjang dikosongkan';
    }

    // Render Ulang HTML Cart & Total
    $html = '';
    $total = 0;
    $total_hemat = 0;

    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $id => $item) {
            $subtotal = $item['harga'] * $item['qty'];
            $total += $subtotal;
            
            // Hitung Hemat Per Item (Visual Grosir)
            $selisih = $item['harga_normal'] - $item['harga'];
            $hemat_item = $selisih * $item['qty'];
            $total_hemat += $hemat_item;
            
            // Logic Tampilan Diskon (Coret harga)
            $display_harga = 'Rp '.number_format($item['harga'],0,',','.');
            $display_coret = '';
            $display_hemat_badge = '';

            if ($selisih > 0) {
                $display_coret = '<span style="text-decoration:line-through; color:#888; font-size:11px; margin-right:5px;">Rp '.number_format($item['harga_normal'],0,',','.').'</span>';
                $display_hemat_badge = '<div style="font-size:10px; color:#e74c3c; font-style:italic;">Hemat: Rp '.number_format($hemat_item,0,',','.').'</div>';
            }

            $html .= '
            <div class="cart-item">
                <div style="flex:1;">
                    <div style="font-size:13px; font-weight:700;">'.$item['qty'].'x '.htmlspecialchars($item['nama']).'</div>
                    <small style="color:#666;">@'.$display_coret.$display_harga.'</small>
                    '.$display_hemat_badge.'
                </div>
                <div style="text-align:right;">
                    <div style="color:var(--primary-green); font-weight:800;">Rp '.number_format($subtotal,0,',','.').'</div>
                    <button onclick="updateCart(\'delete\', '.$id.')" style="background:none; border:none; color:#ff6b6b; font-size:11px; cursor:pointer; margin-top:5px;">
                        <i class="fas fa-times"></i> Hapus
                    </button>
                </div>
            </div>';
        }
    } else {
        $html = '<div style="text-align:center; padding-top:100px; opacity:0.1;">
                    <i class="fas fa-shopping-basket fa-5x"></i>
                    <p>Keranjang Kosong</p>
                 </div>';
    }

    echo json_encode([
        'status' => $status, 
        'msg' => $msg, 
        'html' => $html, 
        'total' => $total, // Ini Subtotal Kotor (Belum potong diskon manual)
        'total_hemat' => $total_hemat,
        'formatted_total' => number_format($total, 0, ',', '.'),
        'formatted_hemat' => number_format($total_hemat, 0, ',', '.')
    ]);
    exit;
}

// --- LOGIKA PEMBAYARAN FINAL ---
$success_msg = "";
$trx_id_print = "";

if (isset($_POST['bayar'])) {
    $total_kotor = (float)$_POST['subtotal_hidden'];
    
    // Ambil Diskon Manual (Hanya jika diisi dan mode ECER)
    $diskon = 0;
    if (!empty($_POST['diskon_input'])) {
        $diskon = (float)str_replace('.', '', $_POST['diskon_input']);
    }

    // Ambil Uang Bayar
    $uang_bayar = (float)str_replace('.', '', $_POST['uang_bayar']);
    
    // Hitung Total Bersih (Total Asli - Diskon Manual)
    $total_belanja_final = $total_kotor - $diskon;
    if ($total_belanja_final < 0) $total_belanja_final = 0; // Cegah minus

    // Validasi Pembayaran
    if ($uang_bayar < $total_belanja_final) {
        echo "<script>alert('Uang pembayaran kurang! Total Akhir: Rp " . number_format($total_belanja_final,0,',','.') . "');</script>";
    } else {
        $kembalian = $uang_bayar - $total_belanja_final;
        $kasir_id = $_SESSION['user_id'];
        
        try {
            $conn->beginTransaction();
            
            // Simpan Transaksi (Simpan juga nilai diskon ke kolom 'diskon')
            $stmt = $conn->prepare("INSERT INTO transaksi (total_belanja, diskon, bayar, kembalian, kasir_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$total_belanja_final, $diskon, $uang_bayar, $kembalian, $kasir_id]);
            
            $id_transaksi = $conn->lastInsertId();
            $trx_id_print = $id_transaksi;

            if(isset($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $id_prod => $item) {
                    $h_satuan = (float)$item['harga'];
                    $qty_item = (int)$item['qty'];
                    $subtotal = $h_satuan * $qty_item;
                    
                    // Simpan Detail
                    $stmt_detail = $conn->prepare("INSERT INTO transaksi_detail (id_transaksi, id_produk, harga_satuan, jumlah, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmt_detail->execute([$id_transaksi, $id_prod, $h_satuan, $qty_item, $subtotal]);
                    
                    // Kurangi Stok
                    $stmt_stok = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
                    $stmt_stok->execute([$qty_item, $id_prod]);
                }
            }
            $conn->commit();
            unset($_SESSION['cart']);
            $success_msg = "Kembalian: Rp " . number_format($kembalian, 0, ',', '.');
        } catch (Exception $e) {
            $conn->rollBack();
            echo "<script>alert('Gagal: " . $e->getMessage() . "');</script>";
        }
    }
}

// Default Mode
if (!isset($_SESSION['price_mode'])) $_SESSION['price_mode'] = 'ecer';

// Ambil Produk
$query = $conn->query("SELECT * FROM produk WHERE stok > 0 ORDER BY nama_produk ASC");
$produk = $query->fetchAll();

include '../../includes/header.php'; //
include '../../includes/sidebar.php'; //
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
    :root {
        --primary-green: #27ae60;
        --dark-green: #1e8449;
    }

    .pos-layout { display: flex; gap: 25px; height: calc(100vh - 130px); animation: fadeIn 0.4s ease; }
    .catalog-area { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
    .cart-area { width: 420px; background: #1a1a1a; border-radius: 30px; display: flex; flex-direction: column; color: white; box-shadow: 0 15px 40px rgba(0,0,0,0.2); transition: 0.3s; }

    /* CATALOG */
    .top-control { background: white; padding: 20px; border-radius: 20px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; box-shadow: 0 5px 15px rgba(0,0,0,0.02); }
    .search-input { flex: 1; padding: 12px 20px; border-radius: 15px; border: 1px solid #eee; background: #fdfdfd; outline: none; transition: 0.3s; font-size: 15px; }
    .search-input:focus { border-color: var(--primary-green); box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.05); }

    .mode-toggle { display: flex; background: #eee; padding: 5px; border-radius: 12px; }
    .mode-btn { padding: 8px 15px; border-radius: 10px; cursor: pointer; font-size: 12px; font-weight: 800; color: #888; transition: 0.3s; border: none; background: none; }
    .mode-btn.active { background: var(--primary-green); color: white; }

    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 15px; padding-bottom: 20px; }
    
    /* ITEM CARD */
    .item-card { 
        background: white; border-radius: 20px; padding: 12px; text-align: center; 
        border: 1px solid #f0f0f0; cursor: pointer; transition: 0.2s; position: relative; overflow: hidden;
    }
    .item-card:hover { transform: translateY(-5px); border-color: var(--primary-green); box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
    .item-card:active { transform: scale(0.95); }
    
    .item-img { width: 100%; aspect-ratio: 1/1; object-fit: cover; border-radius: 15px; margin-bottom: 10px; background: #f9f9f9; }
    
    .discount-badge {
        position: absolute; top: 10px; right: 10px;
        background: #ff6b6b; color: white;
        font-size: 9px; font-weight: 800;
        padding: 4px 8px; border-radius: 8px;
        box-shadow: 0 2px 8px rgba(255,107,107,0.4);
        z-index: 2;
    }

    /* CART UI */
    .cart-header { padding: 25px; border-bottom: 1px solid rgba(255,255,255,0.05); font-weight: 800; display: flex; justify-content: space-between; align-items: center; }
    .cart-items { flex: 1; overflow-y: auto; padding: 20px; }
    .cart-item { background: rgba(255,255,255,0.03); padding: 15px; border-radius: 18px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; animation: slideIn 0.3s ease; }
    
    @keyframes slideIn { from { opacity:0; transform:translateX(20px); } to { opacity:1; transform:translateX(0); } }

    .cart-checkout { background: #111; padding: 25px; border-radius: 0 0 30px 30px; }

    /* INPUT DUIT & DISKON */
    .input-group-dark { margin-bottom: 15px; transition: all 0.3s ease; }
    .input-label { display: block; font-size: 11px; color: #888; margin-bottom: 5px; text-transform: uppercase; font-weight: 700; }
    
    .input-money {
        width: 100%; text-align: right; font-weight: 800; font-size: 18px; 
        background: white; color: #333; 
        border: 2px solid transparent; padding: 12px; border-radius: 12px;
        outline: none; transition: 0.3s;
    }
    .input-money:focus { border-color: var(--primary-green); box-shadow: 0 0 0 5px rgba(39, 174, 96, 0.2); }
    
    /* INPUT DISKON KHUSUS (Warna Merah) */
    .input-money.discount { color: #e74c3c; background: #fff5f5; border-color: #ffebee; }
    .input-money.discount:focus { border-color: #e74c3c; }

    .btn-pay { width: 100%; padding: 15px; border-radius: 15px; border: none; font-weight: 800; cursor: pointer; transition: 0.3s; }
    .btn-green { background: var(--primary-green); color: white; box-shadow: 0 8px 20px rgba(39, 174, 96, 0.3); }
    .btn-green:hover { background: #218838; transform: translateY(-2px); }
    
    .btn-blue { background: #3498db; color: white; flex: 1; }
    .btn-blue:hover { background: #2980b9; transform: translateY(-2px); }

    /* MODAL */
    .modal-overlay { position: fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:3000; display:none; justify-content:center; align-items:center; backdrop-filter:blur(5px); }
    .modal-box { background:white; padding:35px; border-radius:25px; text-align:center; max-width:400px; width:90%; animation: popUp 0.3s ease; color: #333; }
</style>

<?php if($success_msg): ?>
<div class="modal-overlay" style="display:flex;">
    <div class="modal-box">
        <div style="width:70px; height:70px; background:#e8f5e9; color:var(--primary-green); border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:30px; margin-bottom:20px;">
            <i class="fas fa-check"></i>
        </div>
        <h2 style="margin:0;">Pembayaran Berhasil</h2>
        <p style="color:#666; margin-top:10px; font-size:18px; font-weight:bold;"><?= $success_msg ?></p>
        <div style="display:flex; gap:10px; margin-top:30px;">
            <a href="nota.php?id=<?= $trx_id_print ?>" target="_blank" class="btn-pay" style="background:#333; color:white; text-decoration:none; display:flex; align-items:center; justify-content:center; flex:1;">CETAK NOTA</a>
            <button onclick="window.location='index.php'" class="btn-pay btn-green" style="flex:1;">OK</button>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="qrisOverlay" class="modal-overlay">
    <div class="modal-box">
        <h3 style="margin:0;">QRIS Payment</h3>
        <p style="color:#888; font-size:13px; margin-bottom:15px;">Scan kode untuk bayar otomatis</p>
        <div id="displayTotalQris" style="font-size:26px; font-weight:800; color:var(--primary-green); margin-bottom:15px;">Rp 0</div>
        <div id="qrcode-container" style="background:white; padding:15px; border-radius:15px; display:inline-block; border:1px solid #eee;"></div>
        <div style="display:flex; gap:10px; margin-top:25px;">
            <button onclick="closeQris()" class="btn-pay" style="background:#f5f5f5; color:#666; flex:1;">BATAL</button>
            <button onclick="prosesLunasQris()" class="btn-pay btn-green" style="flex:2;">KONFIRMASI LUNAS</button>
        </div>
    </div>
</div>

<div class="pos-layout">
    <div class="catalog-area">
        <div class="top-control">
            <div class="mode-toggle">
                <button type="button" onclick="changeMode('ecer')" id="btn-ecer" class="mode-btn <?= $_SESSION['price_mode'] == 'ecer' ? 'active' : '' ?>">ECER</button>
                <button type="button" onclick="changeMode('grosir')" id="btn-grosir" class="mode-btn <?= $_SESSION['price_mode'] == 'grosir' ? 'active' : '' ?>">GROSIR</button>
            </div>
            <input type="text" id="searchInput" class="search-input" placeholder="Cari nama produk (Ketik nama/kode)...">
            <div style="font-weight:700; color:#888; font-size:12px;">MODE: <span id="mode-text" style="color:var(--primary-green)"><?= strtoupper($_SESSION['price_mode']) ?></span></div>
        </div>

        <div style="flex:1; overflow-y:auto; padding-right:5px;">
            <div class="product-grid" id="productGrid">
                <?php foreach($produk as $p): 
                    $foto = !empty($p['gambar']) ? '../../assets/img/produk/'.$p['gambar'] : 'https://placehold.co/200x200?text=Produk';
                    
                    $h_ecer = (float)$p['harga_jual'];
                    $h_grosir = (float)$p['harga_grosir'];
                    
                    $show_hemat = false;
                    $persen_hemat = 0;
                    if($h_grosir > 0 && $h_grosir < $h_ecer) {
                        $selisih = $h_ecer - $h_grosir;
                        $persen_hemat = round(($selisih / $h_ecer) * 100);
                        $show_hemat = true;
                    }
                ?>
                <div class="item-card" 
                     data-name="<?= strtolower($p['nama_produk']) ?>"
                     onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes($p['nama_produk']) ?>', <?= $p['harga_jual'] ?>, <?= $p['harga_grosir'] ?>, <?= $p['stok'] ?>)">
                    
                    <?php if($show_hemat): ?>
                    <div class="discount-badge hemat-badge" style="display: <?= $_SESSION['price_mode'] == 'grosir' ? 'block' : 'none' ?>;">
                        HEMAT <?= $persen_hemat ?>%
                    </div>
                    <?php endif; ?>

                    <img src="<?= $foto ?>" class="item-img">
                    <div style="font-weight:800; font-size:13px; color:#333; min-height:36px; line-height:1.4;">
                        <?= htmlspecialchars($p['nama_produk']) ?>
                    </div>
                    
                    <div style="margin-top:8px;">
                        <span class="price-strike strike-display" 
                              style="text-decoration:line-through; color:#aaa; font-size:11px; margin-right:5px; display: <?= $_SESSION['price_mode'] == 'grosir' && $show_hemat ? 'inline' : 'none' ?>;">
                            Rp <?= number_format($h_ecer, 0, ',', '.') ?>
                        </span>

                        <span class="price-display" 
                             style="color:var(--primary-green); font-weight:800; font-size:14px;"
                             data-ecer="<?= $p['harga_jual'] ?>"
                             data-grosir="<?= $p['harga_grosir'] ?>">
                            Rp <?= number_format(($_SESSION['price_mode'] == 'grosir' ? $h_grosir : $h_ecer), 0, ',', '.') ?>
                        </span>
                    </div>
                    
                    <div style="font-size:10px; color:#bbb; margin-top:5px;">STOK: <?= $p['stok'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="cart-area">
        <div class="cart-header">
            <span>KERANJANG</span>
            <i class="fas fa-shopping-bag"></i>
        </div>

        <div class="cart-items" id="cart-body">
            <?php 
            $init_total = 0;
            $init_total_hemat = 0;
            if(!empty($_SESSION['cart'])): 
                foreach($_SESSION['cart'] as $id => $item): 
                    $sub = $item['harga'] * $item['qty']; 
                    $init_total += $sub; 
                    
                    // Hitung Hemat (Hanya visual untuk Grosir)
                    $norm = $item['harga_normal'];
                    $selisih = $norm - $item['harga'];
                    if($selisih > 0) $init_total_hemat += ($selisih * $item['qty']);
            ?>
            <div class="cart-item">
                <div style="flex:1;">
                    <div style="font-size:13px; font-weight:700;"><?= $item['qty'] ?>x <?= htmlspecialchars($item['nama']) ?></div>
                    <small style="color:#666;">@<?= number_format($item['harga'], 0, ',', '.') ?></small>
                </div>
                <div style="text-align:right;">
                    <div style="color:var(--primary-green); font-weight:800;">Rp <?= number_format($sub, 0, ',', '.') ?></div>
                    <button onclick="updateCart('delete', <?= $id ?>)" style="background:none; border:none; color:#ff6b6b; font-size:11px; cursor:pointer; margin-top:5px;">
                        <i class="fas fa-times"></i> Hapus
                    </button>
                </div>
            </div>
            <?php endforeach; else: ?>
            <div style="text-align:center; padding-top:100px; opacity:0.1;">
                <i class="fas fa-shopping-basket fa-5x"></i>
                <p>Keranjang Kosong</p>
            </div>
            <?php endif; ?>
        </div>

        <div class="cart-checkout">
            <form method="POST" id="form-bayar" autocomplete="off">
                <input type="hidden" id="subtotal_hidden" name="subtotal_hidden" value="<?= $init_total ?>">
                <input type="hidden" id="grand_total_hidden" value="<?= $init_total ?>">

                <div id="row-diskon" class="input-group-dark" style="display: <?= $_SESSION['price_mode'] == 'ecer' ? 'block' : 'none' ?>;">
                    <label class="input-label"><i class="fas fa-tag"></i> Potongan Harga Custom (Rp)</label>
                    <input type="text" name="diskon_input" id="diskon_input" class="input-money discount" 
                           placeholder="0" onkeyup="hitungTotal()">
                </div>
                
                <div style="display:flex; justify-content:space-between; margin-bottom:15px; border-bottom:1px solid #333; padding-bottom:15px;">
                    <span style="color:#aaa;">Total Tagihan</span>
                    <span id="display-total" style="font-size:24px; font-weight:800; color:var(--primary-green);">
                        Rp <?= number_format($init_total, 0, ',', '.') ?>
                    </span>
                </div>

                <div class="input-group-dark">
                    <label class="input-label"><i class="fas fa-wallet"></i> Uang Tunai Diterima</label>
                    <input type="text" name="uang_bayar" id="uang_bayar" class="input-money" 
                           placeholder="Masukkan Nominal" required onkeyup="hitungTotal()">
                </div>
                
                <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:12px; color:#aaa;">
                    <span>Kembalian:</span>
                    <span id="display-kembalian" style="font-weight:bold; color:white;">Rp 0</span>
                </div>

                <div style="display:flex; gap:10px;">
                    <button type="button" onclick="openQris()" class="btn-pay btn-blue" id="btn-qris">
                        <i class="fas fa-qrcode"></i> QRIS
                    </button>
                    <button type="submit" name="bayar" class="btn-pay btn-green" id="btn-tunai" style="flex:1;">
                        BAYAR SEKARANG
                    </button>
                </div>
                <button type="button" onclick="updateCart('reset', 0)" style="width:100%; background:none; border:none; color:#555; font-size:11px; margin-top:15px; cursor:pointer;">Reset Keranjang</button>
            </form>
        </div>
    </div>
</div>

<script>
    // --- 1. SEARCH LIVE ---
    document.getElementById('searchInput').addEventListener('input', function() {
        let filter = this.value.toLowerCase();
        let cards = document.querySelectorAll('.item-card');
        cards.forEach(card => {
            let name = card.getAttribute('data-name');
            card.style.display = name.includes(filter) ? "" : "none";
        });
    });

    // --- 2. FORMAT RUPIAH ---
    function formatRupiahString(angka) {
        return new Intl.NumberFormat('id-ID').format(angka);
    }

    // --- 3. HITUNG TOTAL & KEMBALIAN (REALTIME) ---
    function hitungTotal() {
        let subtotalEl = document.getElementById('subtotal_hidden');
        let diskonEl = document.getElementById('diskon_input');
        let bayarEl = document.getElementById('uang_bayar');
        let displayTotalEl = document.getElementById('display-total');
        let displayKembaliEl = document.getElementById('display-kembalian');
        let grandTotalHidden = document.getElementById('grand_total_hidden');

        // Bersihkan Input dari titik (Rp format)
        let subtotal = parseInt(subtotalEl.value) || 0;
        let diskon = parseInt(diskonEl.value.replace(/\D/g, '')) || 0;
        let bayar = parseInt(bayarEl.value.replace(/\D/g, '')) || 0;

        // Auto Format Input saat ngetik
        if(diskonEl.value !== "") diskonEl.value = formatRupiahString(diskon);
        if(bayarEl.value !== "") bayarEl.value = formatRupiahString(bayar);

        // Hitung Grand Total (Subtotal - Diskon Manual)
        let grandTotal = subtotal - diskon;
        if(grandTotal < 0) grandTotal = 0;
        
        // Update Tampilan Total
        displayTotalEl.innerText = "Rp " + formatRupiahString(grandTotal);
        grandTotalHidden.value = grandTotal; 

        // Hitung Kembalian
        if(bayarEl.value !== "") {
            let kembalian = bayar - grandTotal;
            let prefix = kembalian >= 0 ? "Rp " : "- Rp ";
            let color = kembalian >= 0 ? "#27ae60" : "#ff6b6b"; 
            displayKembaliEl.innerText = prefix + formatRupiahString(Math.abs(kembalian));
            displayKembaliEl.style.color = color;
        } else {
            displayKembaliEl.innerText = "Rp 0";
            displayKembaliEl.style.color = "white";
        }
    }

    // --- 4. MODE HARGA (ECER/GROSIR) ---
    let currentMode = '<?= $_SESSION['price_mode'] ?>';

    function changeMode(mode) {
        currentMode = mode;
        document.getElementById('btn-ecer').classList.toggle('active', mode === 'ecer');
        document.getElementById('btn-grosir').classList.toggle('active', mode === 'grosir');
        document.getElementById('mode-text').innerText = mode.toUpperCase();

        // [LOGIKA BARU] Toggle Form Diskon
        let diskonRow = document.getElementById('row-diskon');
        let diskonInput = document.getElementById('diskon_input');
        
        if (mode === 'ecer') {
            diskonRow.style.display = 'block'; // Tampilkan form diskon di ECER
        } else {
            diskonRow.style.display = 'none';  // Sembunyikan di GROSIR
            diskonInput.value = '';            // Reset nilai diskon jadi 0
            hitungTotal();                     // Hitung ulang total tanpa diskon
        }

        // Update Harga di Katalog
        document.querySelectorAll('.price-display').forEach(el => {
            let price = (mode === 'grosir') ? el.getAttribute('data-grosir') : el.getAttribute('data-ecer');
            el.innerText = "Rp " + formatRupiahString(price);
        });

        // Toggle Badge Hemat & Coret Harga
        document.querySelectorAll('.hemat-badge').forEach(el => {
            el.style.display = (mode === 'grosir') ? 'block' : 'none';
        });
        document.querySelectorAll('.strike-display').forEach(el => {
            el.style.display = (mode === 'grosir') ? 'inline' : 'none';
        });
    }

    // --- 5. AJAX CART ---
    function addToCart(id, name, p_ecer, p_grosir, stok) {
        let price = (currentMode === 'grosir') ? p_grosir : p_ecer;
        // Harga normal selalu pakai ECER untuk referensi hemat
        let normal = p_ecer; 

        event.currentTarget.style.transform = "scale(0.95)";
        setTimeout(() => event.currentTarget.style.transform = "scale(1)", 100);

        let formData = new FormData();
        formData.append('action', 'ajax_cart');
        formData.append('type', 'add');
        formData.append('id', id);
        formData.append('nama', name);
        formData.append('harga', price);
        formData.append('harga_normal', normal);
        formData.append('stok', stok);
        formData.append('mode', currentMode);

        fetch('index.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                updateCartUI(data);
            } else {
                alert(data.msg);
            }
        });
    }

    function updateCart(type, id) {
        let formData = new FormData();
        formData.append('action', 'ajax_cart');
        formData.append('type', type);
        formData.append('id', id);

        fetch('index.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => updateCartUI(data));
    }

    function updateCartUI(data) {
        document.getElementById('cart-body').innerHTML = data.html;
        document.getElementById('subtotal_hidden').value = data.total;
        
        // Panggil hitungTotal agar diskon & kembalian ter-update
        hitungTotal(); 

        let isEmpty = (data.total == 0);
        document.getElementById('btn-qris').disabled = isEmpty;
        document.getElementById('btn-tunai').disabled = isEmpty;
    }

    // --- 6. QRIS LOGIC ---
    const staticQRIS = "#";

    function openQris() {
        let total = document.getElementById('grand_total_hidden').value; // Total yg harus dibayar
        
        if(total == 0 || total == '') {
            alert("Keranjang masih kosong!");
            return;
        }
        
        document.getElementById("qrcode-container").innerHTML = "";
        new QRCode(document.getElementById("qrcode-container"), {
            text: staticQRIS,
            width: 180, height: 180
        });
        
        document.getElementById('displayTotalQris').innerText = "Rp " + formatRupiahString(total);
        document.getElementById('qrisOverlay').style.display = "flex";
    }

    function closeQris() { document.getElementById('qrisOverlay').style.display = "none"; }
    
    function prosesLunasQris() {
        if(confirm("Konfirmasi pembayaran lunas via QRIS?")) {
            let total = document.getElementById('grand_total_hidden').value;
            document.getElementById('uang_bayar').value = formatRupiahString(total);
            document.getElementById('btn-tunai').click();
        }
    }
</script>

<?php include '../../includes/footer.php'; ?> //