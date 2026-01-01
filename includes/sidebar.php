<?php
// Deteksi Folder agar Link Tidak Error (Relative Path Logic)
$script_name = $_SERVER['SCRIPT_NAME'];
if (strpos($script_name, '/modules/') !== false) {
    // Jika file berada di dalam folder modules (contoh: modules/transaksi/riwayat.php)
    // Kita perlu mundur 2 langkah (../../) untuk kembali ke root
    $root = "../../"; 
} elseif (strpos($script_name, '/auth/') !== false) {
    // Jika file berada di folder auth
    $root = "../"; 
} else {
    // Jika file berada di root utama (index.php)
    $root = ""; 
}

// Fungsi Aktif Menu: Mengecek apakah URL mengandung kata kunci tertentu
function is_active($keyword) {
    $current_url = $_SERVER['REQUEST_URI'];
    // Jika keyword ditemukan di URL, kembalikan class 'active'
    if (strpos($current_url, $keyword) !== false) {
        return 'active';
    }
    return '';
}
?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3 style="margin:0; color: #28a745; letter-spacing: 1px;">Toko GLOBAL COM</h3>
        <small style="font-size: 10px; color: #6c757d;">Management System Kasir</small>
        
        <button onclick="toggleSidebar()" style="position: absolute; top: 15px; right: 15px; background:none; border:none; color:white; font-size:20px; display:none;" class="mobile-close">
            <i class="fas fa-times"></i>
        </button>
        
        <style>@media(max-width:768px){ .mobile-close { display:block!important; } }</style>
    </div>

    <div class="sidebar-menu">
        <div class="menu-label">Menu Utama</div>
        
        <a href="<?= $root ?>index.php" class="<?= is_active('index.php') ?>">
            <i class="fas fa-th-large"></i> Dashboard
        </a>
        
        <a href="<?= $root ?>modules/produk/index.php" class="<?= is_active('/modules/produk/') ?>">
            <i class="fas fa-box-open"></i> Data Produk
        </a>

        <div class="menu-label">Transaksi</div>
        
        <a href="<?= $root ?>modules/transaksi/index.php" class="<?= is_active('/modules/transaksi/index.php') ?>">
            <i class="fas fa-cash-register"></i> Transaksi Baru
        </a>
        
        <a href="<?= $root ?>modules/transaksi/riwayat.php" class="<?= is_active('riwayat.php') ?>">
            <i class="fas fa-history"></i> Riwayat Penjualan
        </a>

        <div class="menu-label">Keuangan</div>
        
        <a href="<?= $root ?>modules/kas/index.php" class="<?= is_active('/modules/kas/') ?>">
            <i class="fas fa-wallet"></i> Kas Masuk/Keluar
        </a>
        
        <a href="<?= $root ?>modules/laporan/index.php" class="<?= is_active('/modules/laporan/') ?>">
            <i class="fas fa-file-invoice-dollar"></i> Laporan
        </a>

        <div class="menu-label">Pengaturan</div>
        
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
        <a href="<?= $root ?>auth/register.php" class="<?= is_active('register.php') ?>">
            <i class="fas fa-user-plus"></i> Tambah Kasir
        </a>
        <?php endif; ?>
    </div>

    <div style="padding: 15px; background: rgba(0,0,0,0.2); border-top: 1px solid rgba(255,255,255,0.05); margin-top: auto;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <img src="https://ui-avatars.com/api/?name=<?= $_SESSION['role'] ?? 'User' ?>&background=28a745&color=fff" style="width: 35px; height: 35px; border-radius: 50%;">
            <div style="flex: 1; overflow: hidden;">
                <div style="font-size: 13px; font-weight: bold; white-space: nowrap;"><?= ucfirst($_SESSION['role'] ?? 'Kasir') ?></div>
                <div style="font-size: 10px; color: #28a745;">● Online</div>
            </div>
            <a href="<?= $root ?>auth/logout.php" title="Keluar" onclick="return confirm('Apakah Anda yakin ingin logout?')" style="color: #ff6b6b; padding: 5px;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</div>

<div class="main-content">