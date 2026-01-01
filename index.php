<?php
session_start();

// Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

require_once 'config/database.php';

// --- 1. LOGIKA DATA (PHP) ---
// Total Produk
$stmt = $conn->query("SELECT COUNT(*) FROM produk");
$total_produk = $stmt->fetchColumn();

// Stok Menipis
$stmt = $conn->query("SELECT COUNT(*) FROM produk WHERE stok <= 5");
$low_stock_count = $stmt->fetchColumn();

// Transaksi Hari Ini
$stmt = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE DATE(tanggal) = CURDATE()");
$stmt->execute();
$trx_today = $stmt->fetchColumn();

// Omset Hari Ini
$stmt = $conn->prepare("SELECT SUM(total_belanja) FROM transaksi WHERE DATE(tanggal) = CURDATE()");
$stmt->execute();
$revenue_today = $stmt->fetchColumn() ?? 0;

// Data Grafik (7 Hari Terakhir)
$chart_labels = [];
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('d/m', strtotime($date)); 
    $stmt = $conn->prepare("SELECT SUM(total_belanja) FROM transaksi WHERE DATE(tanggal) = ?");
    $stmt->execute([$date]);
    $chart_data[] = $stmt->fetchColumn() ?? 0;
}

// Data Tabel & Stok Menipis
$stmt = $conn->query("SELECT * FROM produk WHERE stok <= 5 ORDER BY stok ASC LIMIT 5");
$low_stock_items = $stmt->fetchAll();

$stmt = $conn->query("SELECT t.*, u.username FROM transaksi t JOIN users u ON t.kasir_id = u.id ORDER BY t.tanggal DESC LIMIT 5");
$recent_trx = $stmt->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    /* FIX MOBILE PADDING */
    @media (max-width: 768px) {
        .main-content { padding: 15px !important; overflow-x: hidden; }
    }

    /* BANNER STYLE */
    .dashboard-banner {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white; padding: 25px; border-radius: 16px;
        margin-bottom: 25px; position: relative; overflow: hidden;
        box-shadow: 0 8px 20px rgba(56, 239, 125, 0.2);
    }
    .banner-content h1 { margin: 0; font-size: 22px; font-weight: 800; }
    .banner-content p { margin: 5px 0 0; opacity: 0.9; font-size: 13px; }
    .banner-deco { position: absolute; font-size: 100px; right: -10px; bottom: -20px; opacity: 0.15; transform: rotate(-15deg); }

    /* STATS GRID (2 Kolom di HP) */
    .stats-container {
        display: grid; 
        grid-template-columns: repeat(4, 1fr); /* Desktop: 4 kolom */
        gap: 15px; margin-bottom: 25px;
    }

    .stat-box {
        background: white; padding: 15px; border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f0f0f0;
        display: flex; flex-direction: column; justify-content: space-between;
    }
    
    .sb-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .sb-icon { width: 35px; height: 35px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
    .sb-val { font-size: 20px; font-weight: 800; color: #333; }
    .sb-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; }

    /* WARNA TEMA */
    .t-green { background: #e8f5e9; color: #28a745; }
    .t-blue { background: #e3f2fd; color: #3498db; }
    .t-orange { background: #fff3e0; color: #f39c12; }
    .t-red { background: #ffebee; color: #e74c3c; }

    /* LAYOUT UTAMA (Flexbox agar responsive) */
    .main-layout {
        display: flex; flex-direction: row; gap: 20px;
    }
    .col-left { flex: 2; min-width: 0; /* Penting agar chart bisa shrink */ }
    .col-right { flex: 1; min-width: 0; }

    /* KARTU KONTEN */
    .card-modern {
        background: white; border-radius: 16px; padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 20px;
        border: 1px solid #f0f0f0;
        width: 100%; /* Pastikan tidak melebar */
        box-sizing: border-box; /* Agar padding tidak menambah lebar */
    }
    .cm-header { 
        display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; 
        padding-bottom: 10px; border-bottom: 1px solid #f5f5f5;
    }
    .cm-title { font-weight: 700; color: #444; font-size: 15px; display: flex; align-items: center; gap: 8px; }

    /* CHART WRAPPER (KUNCI AGAR TIDAK MELEBAR) */
    .chart-wrapper {
        position: relative; 
        height: 250px; 
        width: 100%; 
        overflow: hidden; /* Potong jika berlebih */
    }

    /* TABEL SCROLL */
    .table-responsive {
        width: 100%;
        overflow-x: auto; /* Scroll horizontal aktif */
        -webkit-overflow-scrolling: touch;
    }
    .table-clean { width: 100%; border-collapse: collapse; white-space: nowrap; }
    .table-clean th { text-align: left; font-size: 12px; color: #999; padding: 10px; background: #fafafa; }
    .table-clean td { padding: 12px 10px; border-bottom: 1px solid #f5f5f5; font-size: 13px; color: #555; }
    .table-clean tr:last-child td { border-bottom: none; }

    /* QUICK ACCESS GRID */
    .qa-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .qa-btn {
        background: #f8f9fa; padding: 15px; border-radius: 12px; text-align: center;
        text-decoration: none; color: #555; transition: 0.2s; border: 1px solid #eee;
    }
    .qa-btn i { font-size: 22px; margin-bottom: 5px; display: block; }
    .qa-btn span { font-size: 12px; font-weight: 600; }
    .qa-btn:hover { background: #fff; border-color: #3498db; color: #3498db; box-shadow: 0 5px 15px rgba(52, 152, 219, 0.1); }

    /* === MOBILE QUERY === */
    @media (max-width: 900px) {
        /* Ubah Stats jadi 2 kolom */
        .stats-container { grid-template-columns: 1fr 1fr; }
        
        /* Ubah Layout Utama jadi 1 kolom ke bawah */
        .main-layout { flex-direction: column; }
        
        /* Pastikan canvas chart tidak memaksa lebar */
        .col-left, .col-right { width: 100%; }
    }
</style>

<div style="animation: fadeIn 0.5s;">

    <div class="dashboard-banner">
        <div class="banner-content">
            <h1>Halo, <?= ucfirst($_SESSION['role'] ?? 'Admin') ?>! 👋</h1>
            <p>Berikut adalah ringkasan toko hari ini.</p>
        </div>
        <i class="fas fa-chart-line banner-deco"></i>
    </div>

    <div class="stats-container">
        <div class="stat-box">
            <div class="sb-head">
                <span class="sb-label">Omset</span>
                <div class="sb-icon t-green"><i class="fas fa-wallet"></i></div>
            </div>
            <div class="sb-val">Rp <?= number_format($revenue_today/1000, 0) ?>rb</div>
        </div>
        <div class="stat-box">
            <div class="sb-head">
                <span class="sb-label">Nota</span>
                <div class="sb-icon t-blue"><i class="fas fa-receipt"></i></div>
            </div>
            <div class="sb-val"><?= $trx_today ?></div>
        </div>
        <div class="stat-box">
            <div class="sb-head">
                <span class="sb-label">Produk</span>
                <div class="sb-icon t-orange"><i class="fas fa-box"></i></div>
            </div>
            <div class="sb-val"><?= $total_produk ?></div>
        </div>
        <div class="stat-box">
            <div class="sb-head">
                <span class="sb-label">Restock</span>
                <div class="sb-icon t-red"><i class="fas fa-bell"></i></div>
            </div>
            <div class="sb-val"><?= $low_stock_count ?></div>
        </div>
    </div>

    <div class="main-layout">
        
        <div class="col-left">
            
            <div class="card-modern">
                <div class="cm-header">
                    <div class="cm-title"><i class="fas fa-chart-area" style="color: #28a745;"></i> Tren Omset 7 Hari</div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="mobileChart"></canvas>
                </div>
            </div>

            <div class="card-modern">
                <div class="cm-header">
                    <div class="cm-title"><i class="fas fa-history" style="color: #3498db;"></i> Transaksi Terakhir</div>
                    <a href="modules/transaksi/riwayat.php" style="font-size:12px; text-decoration:none; color:#3498db;">Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>ID TRX</th>
                                <th>Jam</th>
                                <th>Total</th>
                                <th>Kasir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_trx as $rt): ?>
                            <tr>
                                <td style="font-family:monospace; color:#3498db;">#<?= $rt['id'] ?></td>
                                <td><?= date('H:i', strtotime($rt['tanggal'])) ?></td>
                                <td style="font-weight:bold;">Rp <?= number_format($rt['total_belanja'], 0, ',', '.') ?></td>
                                <td><?= ucfirst($rt['username']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($recent_trx)): ?>
                                <tr><td colspan="4" style="text-align:center; color:#ccc;">Belum ada data</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="col-right">
            
            <div class="card-modern">
                <div class="cm-header">
                    <div class="cm-title">🚀 Menu Cepat</div>
                </div>
                <div class="qa-grid">
                    <a href="modules/transaksi/index.php" class="qa-btn">
                        <i class="fas fa-cash-register" style="color:#28a745;"></i> <span>Kasir</span>
                    </a>
                    <a href="modules/produk/index.php" class="qa-btn">
                        <i class="fas fa-boxes" style="color:#f39c12;"></i> <span>Produk</span>
                    </a>
                    <a href="modules/laporan/index.php" class="qa-btn">
                        <i class="fas fa-file-invoice-dollar" style="color:#3498db;"></i> <span>Laporan</span>
                    </a>
                    <a href="modules/kas/index.php" class="qa-btn">
                        <i class="fas fa-wallet" style="color:#e74c3c;"></i> <span>Kas</span>
                    </a>
                </div>
            </div>

            <div class="card-modern">
                <div class="cm-header">
                    <div class="cm-title" style="color:#e74c3c;"><i class="fas fa-exclamation-circle"></i> Stok Menipis</div>
                </div>
                <div class="table-responsive">
                    <table class="table-clean">
                        <?php foreach($low_stock_items as $ls): ?>
                        <tr>
                            <td><?= htmlspecialchars($ls['nama_produk']) ?></td>
                            <td style="text-align:right; font-weight:bold; color:#e74c3c;">Sisa: <?= $ls['stok'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <?php if(empty($low_stock_items)): ?>
                        <div style="text-align:center; padding:10px; color:#28a745; font-size:12px;">
                            <i class="fas fa-check-circle"></i> Stok Aman
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // Konfigurasi Chart.js yang Responsive
    const ctx = document.getElementById('mobileChart').getContext('2d');
    
    // Warna Gradient
    let gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(40, 167, 69, 0.2)');
    gradient.addColorStop(1, 'rgba(40, 167, 69, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Omset',
                data: <?= json_encode($chart_data) ?>,
                borderColor: '#28a745',
                backgroundColor: gradient,
                borderWidth: 2,
                pointRadius: 3,
                tension: 0.4, // Garis lengkung
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // PENTING: Agar chart mengikuti tinggi container
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: { size: 10 },
                        callback: function(val) { return val/1000 + 'k'; } // Singkat angka 1000 jadi 1k
                    },
                    grid: { borderDash: [4, 4], color: '#f0f0f0' }
                },
                x: {
                    ticks: { font: { size: 10 } },
                    grid: { display: false }
                }
            }
        }
    });
</script>

<?php include 'includes/footer.php'; ?>