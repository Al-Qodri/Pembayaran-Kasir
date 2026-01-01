<?php
session_start();

// Validasi Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

// --- LOGIKA TAMBAH DATA ---
if (isset($_POST['simpan_kas'])) {
    $jenis = $_POST['jenis']; // masuk / keluar
    // Bersihkan titik dari input nominal
    $nominal = (int)str_replace('.', '', $_POST['nominal']);
    $keterangan = $_POST['keterangan'];
    $user_id = $_SESSION['user_id'];
    $tanggal = $_POST['tanggal'] . ' ' . date('H:i:s'); // Gabung tanggal input + jam sekarang

    try {
        $stmt = $conn->prepare("INSERT INTO arus_kas (tanggal, jenis, keterangan, nominal, user_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$tanggal, $jenis, $keterangan, $nominal, $user_id]);
        header("Location: index.php"); // Refresh halaman
        exit;
    } catch (PDOException $e) {
        echo "<script>alert('Gagal: " . $e->getMessage() . "');</script>";
    }
}

// --- LOGIKA HAPUS DATA ---
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    $stmt = $conn->prepare("DELETE FROM arus_kas WHERE id = ?");
    $stmt->execute([$id_hapus]);
    header("Location: index.php");
    exit;
}

// --- FILTER TANGGAL ---
$mulai = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01'); // Default Awal Bulan
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d'); // Default Hari Ini

// Query Data Kas
$sql = "SELECT k.*, u.username FROM arus_kas k 
        LEFT JOIN users u ON k.user_id = u.id 
        WHERE DATE(k.tanggal) BETWEEN ? AND ? 
        ORDER BY k.tanggal DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([$mulai, $sampai]);
$data_kas = $stmt->fetchAll();

// --- HITUNG RINGKASAN & DATA CHART ---
$total_masuk = 0;
$total_keluar = 0;
$chart_labels = [];
$chart_in = [];
$chart_out = [];

// Siapkan array tanggal untuk chart
$period = new DatePeriod(new DateTime($mulai), new DateInterval('P1D'), (new DateTime($sampai))->modify('+1 day'));
$temp_chart = [];

foreach ($period as $dt) {
    $date_key = $dt->format("Y-m-d");
    $temp_chart[$date_key] = ['masuk' => 0, 'keluar' => 0];
    $chart_labels[] = $dt->format("d M");
}

// Loop Data
foreach ($data_kas as $row) {
    $d = date('Y-m-d', strtotime($row['tanggal']));
    
    if ($row['jenis'] == 'masuk') {
        $total_masuk += $row['nominal'];
        if(isset($temp_chart[$d])) $temp_chart[$d]['masuk'] += $row['nominal'];
    } else {
        $total_keluar += $row['nominal'];
        if(isset($temp_chart[$d])) $temp_chart[$d]['keluar'] += $row['nominal'];
    }
}
$saldo = $total_masuk - $total_keluar;

// Finalisasi Data Chart
foreach ($temp_chart as $val) {
    $chart_in[] = $val['masuk'];
    $chart_out[] = $val['keluar'];
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    :root {
        --primary-green: #27ae60;
        --dark-green: #1e8449;
        --soft-bg: #f8faf9;
    }

    /* ANIMASI */
    @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

    .main-wrapper {
        animation: slideUp 0.5s ease;
        max-width: 1200px;
        margin: 0 auto;
    }

    /* SUMMARY CARDS */
    .summary-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px; margin-bottom: 30px;
    }
    .sum-card {
        padding: 25px; border-radius: 20px; color: white;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1); position: relative; overflow: hidden;
        display: flex; flex-direction: column; justify-content: space-between; height: 140px;
        transition: transform 0.3s;
    }
    .sum-card:hover { transform: translateY(-5px); }

    .bg-in { background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); }
    .bg-out { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }
    .bg-bal { background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); }

    .sum-val { font-size: 28px; font-weight: 800; margin: 0; }
    .sum-label { font-size: 13px; opacity: 0.9; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
    .sum-icon { position: absolute; right: 20px; top: 20px; font-size: 50px; opacity: 0.2; transform: rotate(-15deg); }

    /* CONTENT LAYOUT */
    .content-grid {
        display: grid; grid-template-columns: 2fr 1fr; gap: 25px;
    }
    @media (max-width: 900px) { .content-grid { grid-template-columns: 1fr; } }

    .card-modern {
        background: white; border-radius: 20px; padding: 25px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.03); border: 1px solid #f0f0f0;
    }

    /* HEADER CONTROLS */
    .action-bar {
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;
    }
    .filter-form {
        display: flex; align-items: center; gap: 10px; background: #f8faf9; padding: 8px 15px; border-radius: 12px; border: 1px solid #eee;
    }
    .date-input { border: 1px solid #ddd; border-radius: 8px; padding: 8px; outline: none; color: #555; }
    
    .btn-add {
        background: var(--primary-green); color: white; border: none; padding: 12px 25px;
        border-radius: 12px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px;
        transition: 0.3s; box-shadow: 0 5px 15px rgba(39, 174, 96, 0.2);
    }
    .btn-add:hover { background: var(--dark-green); transform: translateY(-2px); }

    /* TABLE STYLES */
    .kas-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .kas-table th { text-align: left; padding: 15px; background: #f9fbfd; color: #8898aa; font-size: 11px; text-transform: uppercase; font-weight: 700; border-bottom: 1px solid #f0f0f0; }
    .kas-table td { padding: 15px; border-bottom: 1px solid #f5f5f5; font-size: 14px; color: #525f7f; }
    .kas-table tr:hover { background: #fafafa; }
    
    .badge { padding: 6px 12px; border-radius: 30px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; }
    .badge-in { background: #e8f5e9; color: #27ae60; }
    .badge-out { background: #ffebee; color: #e74c3c; }

    /* MODAL STYLE */
    .modal {
        display: none; position: fixed; z-index: 2000; left: 0; top: 0;
        width: 100%; height: 100%; background-color: rgba(0,0,0,0.6);
        align-items: center; justify-content: center; backdrop-filter: blur(4px);
    }
    .modal-content {
        background: white; padding: 35px; border-radius: 25px;
        width: 100%; max-width: 450px; position: relative;
        animation: popUp 0.3s ease; box-shadow: 0 20px 50px rgba(0,0,0,0.2);
    }
    @keyframes popUp { from { transform: scale(0.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; margin-bottom: 8px; font-size: 13px; font-weight: 700; color: #444; }
    .form-control { width: 100%; padding: 12px; border: 2px solid #edf2f0; border-radius: 12px; outline: none; font-size: 14px; transition: 0.3s; }
    .form-control:focus { border-color: var(--primary-green); background: #fcfdfc; }

    .close-btn { position: absolute; right: 25px; top: 25px; cursor: pointer; font-size: 24px; color: #aaa; transition: 0.3s; }
    .close-btn:hover { color: #333; }
</style>

<div class="main-wrapper">
    
    <div style="margin-bottom: 25px;">
        <h2 style="margin:0; color:#333;">💰 Manajemen Keuangan</h2>
        <p style="margin:5px 0 0; color:#888; font-size:14px;">Pantau arus kas masuk dan keluar dengan mudah.</p>
    </div>

    <div class="summary-grid">
        <div class="sum-card bg-in">
            <div>
                <div class="sum-label">Pemasukan</div>
                <div class="sum-val">Rp <?= number_format($total_masuk, 0, ',', '.') ?></div>
            </div>
            <i class="fas fa-arrow-down sum-icon"></i>
            <small style="opacity:0.8;">Total uang masuk periode ini</small>
        </div>
        <div class="sum-card bg-out">
            <div>
                <div class="sum-label">Pengeluaran</div>
                <div class="sum-val">Rp <?= number_format($total_keluar, 0, ',', '.') ?></div>
            </div>
            <i class="fas fa-arrow-up sum-icon"></i>
            <small style="opacity:0.8;">Biaya & operasional</small>
        </div>
        <div class="sum-card bg-bal">
            <div>
                <div class="sum-label">Sisa Saldo</div>
                <div class="sum-val">Rp <?= number_format($saldo, 0, ',', '.') ?></div>
            </div>
            <i class="fas fa-wallet sum-icon"></i>
            <small style="opacity:0.8;">Cash on hand saat ini</small>
        </div>
    </div>

    <div class="content-grid">
        
        <div class="card-modern" style="grid-column: 1 / -1;"> <div class="action-bar">
                <form method="GET" class="filter-form">
                    <i class="far fa-calendar-alt" style="color:#888;"></i>
                    <input type="date" name="mulai" class="date-input" value="<?= $mulai ?>">
                    <span style="color:#aaa;">-</span>
                    <input type="date" name="sampai" class="date-input" value="<?= $sampai ?>">
                    <button type="submit" style="background:var(--primary-green); color:white; border:none; padding:8px 12px; border-radius:8px; cursor:pointer;">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <button onclick="openModal()" class="btn-add">
                    <i class="fas fa-plus-circle"></i> CATAT KAS
                </button>
            </div>

            <div style="height: 300px; margin-bottom: 30px; border-bottom: 1px solid #f0f0f0; padding-bottom: 20px;">
                <canvas id="kasChart"></canvas>
            </div>

            <h4 style="margin:0 0 15px 0; color:#444;">Riwayat Transaksi</h4>
            <div style="overflow-x: auto;">
                <table class="kas-table">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Operator</th>
                            <th width="5%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; foreach($data_kas as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <b><?= date('d/m/Y', strtotime($row['tanggal'])) ?></b><br>
                                <span style="font-size:11px; color:#aaa;"><?= date('H:i', strtotime($row['tanggal'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars($row['keterangan']) ?></td>
                            <td>
                                <?php if($row['jenis'] == 'masuk'): ?>
                                    <span class="badge badge-in"><i class="fas fa-arrow-down"></i> Masuk</span>
                                <?php else: ?>
                                    <span class="badge badge-out"><i class="fas fa-arrow-up"></i> Keluar</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:700; color: <?= $row['jenis'] == 'masuk' ? '#27ae60' : '#e74c3c' ?>">
                                Rp <?= number_format($row['nominal'], 0, ',', '.') ?>
                            </td>
                            <td style="font-size: 12px; color: #888;"><?= ucfirst($row['username']) ?></td>
                            <td>
                                <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Yakin hapus data ini? Saldo akan berubah.')" style="color:#ff6b6b; padding:5px;">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if(count($data_kas) == 0): ?>
                            <tr><td colspan="7" style="text-align:center; padding:40px; color:#ccc;">Tidak ada data transaksi pada periode ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</div>

<div id="kasModal" class="modal">
    <div class="modal-content">
        <span onclick="closeModal()" class="close-btn">&times;</span>
        <h3 style="margin-top:0; color:var(--primary-green);">📝 Catat Kas Baru</h3>
        <p style="color:#888; font-size:13px; margin-bottom:25px;">Masukkan detail pemasukan atau pengeluaran.</p>
        
        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label class="form-label">Tanggal Transaksi</label>
                <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Jenis Transaksi</label>
                <select name="jenis" class="form-control" required style="background: white;">
                    <option value="masuk">⬇️ Pemasukan (Uang Masuk)</option>
                    <option value="keluar">⬆️ Pengeluaran (Uang Keluar)</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Nominal (Rp)</label>
                <input type="text" name="nominal" class="form-control" placeholder="0" required onkeyup="formatRibuan(this)" style="font-weight:bold; font-size:16px;">
            </div>

            <div class="form-group">
                <label class="form-label">Keterangan</label>
                <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Beli Token Listrik / Tambahan Modal" required></textarea>
            </div>

            <button type="submit" name="simpan_kas" style="width:100%; background:var(--primary-green); color:white; padding:15px; border:none; border-radius:12px; font-weight:800; cursor:pointer; font-size:15px; box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);">
                SIMPAN DATA
            </button>
        </form>
    </div>
</div>

<script>
    // --- CHART LOGIC ---
    const ctx = document.getElementById('kasChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($chart_in) ?>,
                    borderColor: '#2ecc71',
                    backgroundColor: 'rgba(46, 204, 113, 0.1)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 4
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($chart_out) ?>,
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.0)',
                    borderWidth: 2,
                    tension: 0.4,
                    borderDash: [5, 5],
                    pointRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', align: 'end' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { borderDash: [4, 4], color: '#f0f0f0' },
                    ticks: { callback: function(value) { return 'Rp ' + (value/1000) + 'k'; } }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // --- MODAL LOGIC ---
    const modal = document.getElementById("kasModal");
    function openModal() { modal.style.display = "flex"; }
    function closeModal() { modal.style.display = "none"; }
    window.onclick = function(e) { if (e.target == modal) closeModal(); }

    // --- FORMAT RIBUAN INPUT ---
    function formatRibuan(el) {
        let val = el.value.replace(/\D/g, '');
        if(val !== "") {
            el.value = new Intl.NumberFormat('id-ID').format(val);
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>