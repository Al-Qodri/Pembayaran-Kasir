<?php
session_start();

// 1. Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once '../../config/database.php';

// --- [BACKEND] API AJAX UNTUK DETAIL TRANSAKSI ---
// Fitur ini menangani permintaan data detail tanpa reload halaman
if (isset($_GET['action']) && $_GET['action'] == 'get_detail' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    try {
        $id_trx = $_GET['id'];
        
        // Ambil data transaksi utama
        $stmt1 = $conn->prepare("SELECT t.*, u.username FROM transaksi t JOIN users u ON t.kasir_id = u.id WHERE t.id = ?");
        $stmt1->execute([$id_trx]);
        $trx = $stmt1->fetch(PDO::FETCH_ASSOC);

        // UPDATE: Ambil NMBARANG dan SATUAN dari tabel produk yang baru
        $stmt2 = $conn->prepare("SELECT d.*, p.NMBARANG, p.SATUAN FROM transaksi_detail d JOIN produk p ON d.id_produk = p.id WHERE d.id_transaksi = ?");
        $stmt2->execute([$id_trx]);
        $items = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'trx' => $trx, 'items' => $items]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit; // Stop eksekusi agar HTML tidak ikut termuat
}

// --- [BACKEND] LOGIKA UTAMA ---
// Filter Tanggal (Default: Hari ini sampai Hari ini agar ringan)
$mulai = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d');

// Query Data Transaksi
$query = "SELECT t.*, u.username 
          FROM transaksi t 
          JOIN users u ON t.kasir_id = u.id 
          WHERE DATE(t.tanggal) BETWEEN ? AND ? 
          ORDER BY t.tanggal DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$mulai, $sampai]);
$transaksi = $stmt->fetchAll();

// Hitung Statistik Ringkas
$total_transaksi = count($transaksi);
$total_uang = 0;
foreach($transaksi as $t) {
    $total_uang += $t['total_belanja'];
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* VARS & THEME */
    :root {
        --primary: #10b981;
        --primary-dark: #059669;
        --bg-light: #f1f5f9;
        --text-dark: #1e293b;
    }

    /* ANIMASI */
    @keyframes slideInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

    .main-wrapper {
        animation: slideInUp 0.5s ease-out;
        max-width: 1200px;
        margin: 0 auto;
    }

    /* SUMMARY CARDS */
    .summary-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;
        margin-bottom: 25px;
    }
    
    .card-stat {
        background: white; padding: 25px; border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 20px;
    }
    
    .icon-box {
        width: 55px; height: 55px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 24px;
    }
    .bg-green-soft { background: #d1fae5; color: #10b981; }
    .bg-blue-soft { background: #dbeafe; color: #3b82f6; }

    /* TOOLBAR AREA */
    .toolbar-card {
        background: white; border-radius: 16px; padding: 20px;
        margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 15px;
    }

    .filter-form {
        display: flex; align-items: center; gap: 10px; background: #f8fafc;
        padding: 5px 15px; border-radius: 50px; border: 1px solid #e2e8f0;
    }
    .date-input { border: none; background: transparent; font-weight: 600; color: #475569; outline: none; font-size: 13px; }
    .search-input {
        padding: 10px 20px; border-radius: 12px; border: 1px solid #e2e8f0;
        outline: none; width: 250px; transition: 0.3s;
    }
    .search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }

    /* TABEL MODERN */
    .table-container {
        background: white; border-radius: 16px; overflow: hidden;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0;
    }

    .modern-table { width: 100%; border-collapse: collapse; }
    .modern-table th {
        background: #f8fafc; text-align: left; padding: 18px 25px;
        font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 700; letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
    }
    .modern-table td { padding: 18px 25px; border-bottom: 1px solid #f1f5f9; color: #334155; font-size: 14px; }
    .modern-table tr:hover { background: #fcfcfc; }
    
    /* Action Buttons */
    .btn-icon {
        width: 36px; height: 36px; border-radius: 10px; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; transition: 0.2s; margin-right: 5px;
    }
    .btn-view { background: #eff6ff; color: #3b82f6; }
    .btn-view:hover { background: #3b82f6; color: white; transform: scale(1.05); }
    
    .btn-print { background: #f0fdf4; color: #10b981; }
    .btn-print:hover { background: #10b981; color: white; transform: scale(1.05); }
    
    .btn-del { background: #fef2f2; color: #ef4444; }
    .btn-del:hover { background: #ef4444; color: white; transform: scale(1.05); }

    /* MODAL STYLE (Glassmorphism) */
    .modal-backdrop {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);
        z-index: 9999; display: none; align-items: center; justify-content: center;
        opacity: 0; transition: opacity 0.3s ease;
    }
    .modal-active { display: flex; opacity: 1; }
    
    .modal-content {
        background: white; width: 90%; max-width: 700px;
        border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        transform: scale(0.95); transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        overflow: hidden; display: flex; flex-direction: column; max-height: 85vh;
    }
    .modal-active .modal-content { transform: scale(1); }

    .modal-header { padding: 20px 30px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fff; }
    .modal-body { padding: 30px; overflow-y: auto; flex: 1; }
    .modal-footer { padding: 20px 30px; background: #f8fafc; border-top: 1px solid #f1f5f9; text-align: right; }

    /* SKELETON LOADING ANIMATION */
    .skeleton { background: #e2e8f0; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out; }
    @keyframes pulse { 0% { opacity: 0.6; } 50% { opacity: 1; } 100% { opacity: 0.6; } }

</style>

<div class="main-wrapper">

    <div class="summary-grid">
        <div class="card-stat">
            <div class="icon-box bg-green-soft"><i class="fas fa-wallet"></i></div>
            <div>
                <div style="font-size:13px; color:#64748b; font-weight:600; text-transform:uppercase;">Total Omset</div>
                <div style="font-size:24px; font-weight:800; color:#1e293b;">Rp <?= number_format($total_uang, 0, ',', '.') ?></div>
                <small style="color:#94a3b8;">Periode terpilih</small>
            </div>
        </div>
        <div class="card-stat">
            <div class="icon-box bg-blue-soft"><i class="fas fa-receipt"></i></div>
            <div>
                <div style="font-size:13px; color:#64748b; font-weight:600; text-transform:uppercase;">Total Transaksi</div>
                <div style="font-size:24px; font-weight:800; color:#1e293b;"><?= number_format($total_transaksi) ?></div>
                <small style="color:#94a3b8;">Transaksi Berhasil</small>
            </div>
        </div>
    </div>

    <div class="toolbar-card">
        <div>
            <h3 style="margin:0; color:#1e293b; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-history" style="color:var(--primary);"></i> Riwayat Penjualan
            </h3>
        </div>

        <div style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
            <form method="GET" class="filter-form">
                <i class="far fa-calendar-alt" style="color:#94a3b8; margin-left:5px;"></i>
                <input type="date" name="mulai" class="date-input" value="<?= $mulai ?>">
                <span style="color:#cbd5e1;">-</span>
                <input type="date" name="sampai" class="date-input" value="<?= $sampai ?>">
                <button type="submit" style="background:var(--primary); color:white; border:none; padding:8px 15px; border-radius:50px; cursor:pointer; font-size:12px; font-weight:bold; margin-left:5px;">
                    <i class="fas fa-filter"></i>
                </button>
            </form>

            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute; left:15px; top:50%; transform:translateY(-50%); color:#94a3b8;"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Cari ID / Kasir..." onkeyup="filterTable()">
            </div>
        </div>
    </div>

    <div class="table-container">
        <div style="overflow-x:auto;">
            <table class="modern-table" id="dataTable">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>ID TRX</th>
                        <th>Waktu Transaksi</th>
                        <th>Kasir</th>
                        <th>Total Belanja</th>
                        <th>Bayar</th>
                        <th>Kembali</th>
                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($transaksi as $row): ?>
                    <tr>
                        <td style="font-weight:bold; color:#cbd5e1;"><?= $no++ ?></td>
                        <td>
                            <span style="font-family:monospace; background:#f1f5f9; padding:5px 10px; border-radius:8px; color:#475569; font-weight:700;">
                                #<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-weight:600;"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                            <div style="font-size:12px; color:#94a3b8;"><?= date('H:i', strtotime($row['tanggal'])) ?> WIB</div>
                        </td>
                        <td>
                            <span style="display:inline-flex; align-items:center; gap:5px; background:#eff6ff; color:#3b82f6; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:700;">
                                <i class="fas fa-user"></i> <?= ucfirst($row['username']) ?>
                            </span>
                        </td>
                        <td style="font-weight:700; font-size:15px; color:#1e293b;">
                            Rp <?= number_format($row['total_belanja'], 0, ',', '.') ?>
                        </td>
                        <td style="color:#64748b;">
                            <?= number_format($row['bayar'], 0, ',', '.') ?>
                        </td>
                        <td style="color:var(--primary); font-weight:600;">
                            <?= number_format($row['kembalian'], 0, ',', '.') ?>
                        </td>
                        <td style="text-align:center; white-space:nowrap;">
                            <button onclick="viewDetail(<?= $row['id'] ?>)" class="btn-icon btn-view" title="Lihat Detail">
                                <i class="fas fa-eye"></i>
                            </button>
                            
                            <a href="nota.php?id=<?= $row['id'] ?>" target="_blank" class="btn-icon btn-print" title="Cetak Nota">
                                <i class="fas fa-print"></i>
                            </a>

                            <button onclick="confirmDelete(<?= $row['id'] ?>)" class="btn-icon btn-del" title="Hapus Data">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if(empty($transaksi)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:50px;">
                            <div style="margin-bottom:15px; color:#cbd5e1; font-size:50px;"><i class="fas fa-inbox"></i></div>
                            <h4 style="margin:0; color:#64748b;">Belum ada data transaksi</h4>
                            <p style="color:#94a3b8; font-size:13px;">Coba ubah filter tanggal di atas.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<div id="detailModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin:0; color:#1e293b; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-shopping-bag" style="color:var(--primary);"></i> Detail Transaksi
            </h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:24px; cursor:pointer; color:#94a3b8;">&times;</button>
        </div>
        
        <div class="modal-body" id="modalBody">
            <div id="loadingState">
                <div class="skeleton" style="height:20px; width:50%; margin-bottom:20px;"></div>
                <div class="skeleton" style="height:100px; width:100%; margin-bottom:15px;"></div>
                <div class="skeleton" style="height:40px; width:100%;"></div>
            </div>
            
            <div id="contentArea" style="display:none;">
                </div>
        </div>

        <div class="modal-footer">
            <button onclick="closeModal()" style="padding:10px 25px; border-radius:10px; border:1px solid #e2e8f0; background:white; color:#64748b; cursor:pointer; font-weight:600;">Tutup</button>
            <a id="btnCetakModal" href="#" target="_blank" style="padding:10px 25px; border-radius:10px; border:none; background:var(--primary); color:white; text-decoration:none; font-weight:600; margin-left:10px;">
                <i class="fas fa-print"></i> Cetak Struk
            </a>
        </div>
    </div>
</div>

<script>
    // 1. FILTER PENCARIAN LIVE TABLE
    function filterTable() {
        let input = document.getElementById("searchInput").value.toUpperCase();
        let table = document.getElementById("dataTable");
        let tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let tdId = tr[i].getElementsByTagName("td")[1];
            let tdUser = tr[i].getElementsByTagName("td")[3];
            if (tdId || tdUser) {
                let txtId = tdId.textContent || tdId.innerText;
                let txtUser = tdUser.textContent || tdUser.innerText;
                if (txtId.toUpperCase().indexOf(input) > -1 || txtUser.toUpperCase().indexOf(input) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    }

    // 2. LOGIKA MODAL AJAX
    const modal = document.getElementById('detailModal');
    const modalBody = document.getElementById('modalBody');
    const loadingState = document.getElementById('loadingState');
    const contentArea = document.getElementById('contentArea');
    const btnCetakModal = document.getElementById('btnCetakModal');

    function viewDetail(id) {
        // Buka Modal
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('modal-active'), 10);
        
        // Reset State
        loadingState.style.display = 'block';
        contentArea.style.display = 'none';
        btnCetakModal.href = 'nota.php?id=' + id;

        // Fetch Data via AJAX
        fetch('riwayat.php?action=get_detail&id=' + id)
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    renderDetail(data.trx, data.items);
                } else {
                    alert("Gagal memuat data: " + data.message);
                    closeModal();
                }
            })
            .catch(err => {
                console.error(err);
                alert("Terjadi kesalahan jaringan.");
                closeModal();
            });
    }

    function renderDetail(trx, items) {
        let html = `
            <div style="display:flex; justify-content:space-between; margin-bottom:20px; font-size:14px; color:#64748b; border-bottom:1px solid #f1f5f9; padding-bottom:15px;">
                <div>
                    <div>No. Faktur: <b style="color:#1e293b">#${trx.id.toString().padStart(5, '0')}</b></div>
                    <div style="font-size:12px;">Kasir: ${trx.username}</div>
                </div>
                <div style="text-align:right;">
                    <div>${new Date(trx.tanggal).toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'})}</div>
                    <div style="font-size:12px;">${new Date(trx.tanggal).toLocaleTimeString('id-ID', {hour: '2-digit', minute:'2-digit'})} WIB</div>
                </div>
            </div>
            
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:#f8fafc; color:#64748b; text-align:left;">
                        <th style="padding:10px;">Produk</th>
                        <th style="padding:10px; text-align:right;">Harga</th>
                        <th style="padding:10px; text-align:center;">Qty</th>
                        <th style="padding:10px; text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
        `;

        items.forEach(item => {
            // Format Rupiah Manual JS
            let harga = new Intl.NumberFormat('id-ID').format(item.harga_satuan);
            let sub = new Intl.NumberFormat('id-ID').format(item.subtotal);
            
            // UPDATE: Menggunakan NMBARANG (sebelumnya nama_produk)
            html += `
                <tr>
                    <td style="padding:12px 10px; border-bottom:1px solid #f1f5f9;">
                        <div style="font-weight:600; color:#334155;">${item.NMBARANG}</div>
                        <small style="color:#94a3b8;">${item.SATUAN || 'PCS'}</small>
                    </td>
                    <td style="padding:12px 10px; border-bottom:1px solid #f1f5f9; text-align:right;">${harga}</td>
                    <td style="padding:12px 10px; border-bottom:1px solid #f1f5f9; text-align:center;">x${item.jumlah}</td>
                    <td style="padding:12px 10px; border-bottom:1px solid #f1f5f9; text-align:right; font-weight:bold;">${sub}</td>
                </tr>
            `;
        });

        let total = new Intl.NumberFormat('id-ID').format(trx.total_belanja);
        let bayar = new Intl.NumberFormat('id-ID').format(trx.bayar);
        let kembali = new Intl.NumberFormat('id-ID').format(trx.kembalian);

        html += `
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="padding:15px 10px; text-align:right; font-weight:bold; color:#64748b;">TOTAL TAGIHAN</td>
                        <td style="padding:15px 10px; text-align:right; font-weight:800; font-size:16px; color:var(--primary);">Rp ${total}</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding:5px 10px; text-align:right; font-size:13px; color:#94a3b8;">Bayar Tunai</td>
                        <td style="padding:5px 10px; text-align:right; font-size:13px;">Rp ${bayar}</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding:5px 10px; text-align:right; font-size:13px; color:#94a3b8;">Kembalian</td>
                        <td style="padding:5px 10px; text-align:right; font-size:13px;">Rp ${kembali}</td>
                    </tr>
                </tfoot>
            </table>
        `;

        contentArea.innerHTML = html;
        loadingState.style.display = 'none';
        contentArea.style.display = 'block';
    }

    function closeModal() {
        modal.classList.remove('modal-active');
        setTimeout(() => { modal.style.display = 'none'; }, 300);
    }

    // 3. KONFIRMASI HAPUS (SweetAlert2)
    function confirmDelete(id) {
        Swal.fire({
            title: 'Hapus Transaksi?',
            text: "Data akan dihapus permanen dan STOK barang akan dikembalikan otomatis!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#cbd5e1',
            confirmButtonText: 'Ya, Hapus & Refund Stok',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `hapus_riwayat.php?id=${id}`;
            }
        })
    }

    // Cek Parameter URL untuk notifikasi sukses hapus
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'success_delete') {
        Swal.fire({
            title: 'Berhasil!',
            text: 'Data transaksi telah dihapus.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });
        // Bersihkan URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>

<?php include '../../includes/footer.php'; ?>