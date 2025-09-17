<?php
// admin_iuran.php - Admin Panel untuk Monitoring Pembayaran Iuran (FIXED)
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database path
$dbKeuangan = __DIR__ . '/griya_maxima_keuangan.db';

// Simple authentication  
$admin_password = 'adhanchaniago15'; // GANTI PASSWORD INI!
session_start();

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Authentication check
if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_POST['password']) && $_POST['password'] === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        // Show login form
        $error_msg = '';
        if (isset($_POST['password'])) {
            $error_msg = '<div style="color:red;margin:10px 0;">Password salah!</div>';
        }
        
        echo '<!DOCTYPE html><html><head><title>Admin Login - Pembayaran Iuran</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
        body{font-family:Arial;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#f5f5f5;margin:0}
        .login-form{background:white;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);max-width:400px;width:90%}
        input{width:100%;padding:12px;margin:10px 0;border:1px solid #ddd;border-radius:5px;box-sizing:border-box}
        button{width:100%;background:#8B0000;color:white;padding:12px 20px;border:none;border-radius:5px;cursor:pointer;font-size:16px}
        button:hover{background:#DC143C}
        .title{text-align:center;color:#8B0000;margin-bottom:20px}
        </style></head><body>
        <form method="post" class="login-form">
        <h2 class="title">💰 Admin Panel<br>Sistem Keuangan RT</h2>
        ' . $error_msg . '
        <input type="password" name="password" placeholder="Masukkan Password Admin" required>
        <button type="submit">Login</button>
        </form></body></html>';
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel Keuangan - Griya Maxima Permai</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 20px; 
            background: linear-gradient(135deg, #8B0000, #DC143C, #FF6B6B);
            min-height: 100vh;
            color: #333;
        }
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .header { 
            background: linear-gradient(135deg, #8B0000, #DC143C); 
            color: white; 
            padding: 30px; 
            text-align: center;
        }
        .header h1 { 
            margin: 0 0 10px 0; 
            font-size: 2.2em;
        }
        .header p { 
            margin: 0; 
            opacity: 0.9; 
            font-size: 1.1em;
        }
        .header-actions {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .section { 
            background: white; 
            padding: 25px; 
            margin: 0;
            border-bottom: 1px solid #eee;
        }
        .section:last-child {
            border-bottom: none;
        }
        
        /* Stats Grid - Updated Style */
        .stats { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 0; 
        }
        .stat-card { 
            background: linear-gradient(135deg, #f8f9fa, #e9ecef); 
            padding: 25px; 
            border-radius: 12px; 
            text-align: center; 
            border-left: 5px solid #8B0000; 
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .stat-card.success { border-left-color: #28a745; }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.danger { border-left-color: #dc3545; }
        .stat-card.info { border-left-color: #17a2b8; }
        .stat-card.primary { border-left-color: #007bff; }
        
        .stat-number { 
            font-size: 2.5em; 
            font-weight: bold; 
            color: #8B0000; 
            margin-bottom: 5px;
        }
        .stat-card.success .stat-number { color: #28a745; }
        .stat-card.warning .stat-number { color: #ffc107; }
        .stat-card.danger .stat-number { color: #dc3545; }
        .stat-card.info .stat-number { color: #17a2b8; }
        .stat-card.primary .stat-number { color: #007bff; }
        
        .stat-label { 
            color: #666; 
            font-size: 1em;
            font-weight: 600;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 20px;
            border-bottom: 2px solid #DC143C;
        }
        .tab {
            padding: 12px 25px;
            background: #f8f9fa;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            border-radius: 8px 8px 0 0;
            transition: all 0.3s;
        }
        .tab:hover {
            background: #e9ecef;
        }
        .tab.active {
            background: linear-gradient(135deg, #8B0000, #DC143C);
            color: white;
        }
        .tab-content {
            display: none;
            animation: fadeIn 0.3s;
        }
        .tab-content.active {
            display: block;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Table */
        .table-container { 
            overflow-x: auto; 
            max-height: 700px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            font-size: 13px; 
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px 8px; 
            text-align: left; 
            vertical-align: middle;
        }
        th { 
            background: linear-gradient(135deg, #f8f9fa, #e9ecef); 
            font-weight: bold; 
            position: sticky; 
            top: 0; 
            z-index: 10;
            color: #8B0000;
        }
        tbody tr:hover {
            background: #f9f9f9;
        }
        
        /* Buttons */
        button { 
            background: #8B0000; 
            color: white; 
            padding: 12px 25px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            margin: 5px; 
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        button:hover { 
            background: #DC143C; 
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(139,0,0,0.3);
        }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-warning { background: #ffc107; color: #000; }
        .btn-warning:hover { background: #e0a800; }
        .btn-info { background: #17a2b8; }
        .btn-info:hover { background: #138496; }
        .btn-primary { background: #007bff; }
        .btn-primary:hover { background: #0056b3; }
        .btn-small { 
            padding: 6px 12px; 
            font-size: 12px; 
            margin: 2px; 
        }
        
        /* Forms */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .form-group label {
            color: #8B0000;
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 14px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #DC143C;
        }
        
        /* Search Filter */
        .search-filter {
            background: linear-gradient(135deg, #FFF5EE, #FFE4E1);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border: 2px solid #DC143C;
        }
        .search-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .search-box { 
            width: 100%; 
            padding: 10px; 
            border: 2px solid #ddd; 
            border-radius: 8px; 
            font-size: 14px;
        }
        .search-box:focus {
            border-color: #DC143C;
            outline: none;
        }
        
        /* Modal */
        .modal { 
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0; 
            top: 0; 
            width: 100%; 
            height: 100%; 
            background-color: rgba(0,0,0,0.7); 
        }
        .modal-content { 
            background-color: white; 
            margin: 2% auto; 
            padding: 0;
            border-radius: 15px; 
            width: 95%; 
            max-width: 800px; 
            max-height: 95vh; 
            overflow: hidden;
            box-shadow: 0 15px 50px rgba(0,0,0,0.3);
        }
        .modal-header {
            background: linear-gradient(135deg, #8B0000, #DC143C);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-body {
            padding: 25px;
            max-height: calc(95vh - 80px);
            overflow-y: auto;
        }
        .close { 
            color: white; 
            font-size: 32px; 
            font-weight: bold; 
            cursor: pointer; 
            line-height: 1;
        }
        .close:hover { 
            color: #FFD700; 
        }
        
        /* Status Badge */
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-active {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        .status-inactive {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }
        
        /* Report Section */
        .report-card {
            background: white;
            border: 2px solid #DC143C;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .report-header {
            text-align: center;
            border-bottom: 2px solid #DC143C;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .report-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .report-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .report-item label {
            display: block;
            color: #666;
            font-size: 12px;
            margin-bottom: 5px;
        }
        .report-item .value {
            font-size: 20px;
            font-weight: bold;
            color: #8B0000;
        }
        
        /* Print Styles */
        @media print {
            body { background: white; }
            .container { box-shadow: none; }
            .header-actions, .btn, button, .tabs { display: none !important; }
            .modal { display: none !important; }
        }
        
        @media (max-width: 768px) {
            .stats { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .form-grid { grid-template-columns: 1fr; }
            table { font-size: 11px; }
            .search-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💰 Admin Panel Sistem Keuangan RT</h1>
            <p>Monitoring & Pengelolaan Keuangan - Griya Maxima Permai</p>
            <div class="header-actions">
                <button class="btn-info" onclick="refreshData()">🔄 Refresh</button>
                <button class="btn-warning" onclick="showAddIncome()">➕ Input Pemasukan</button>
                <button class="btn-danger" onclick="showAddExpense()">➖ Input Pengeluaran</button>
                <button class="btn-primary" onclick="showReport()">📊 Laporan</button>
                <button class="btn-success" onclick="exportData('payments')">📥 Export Excel Pemasukan</button>
                <button class="btn-success" onclick="exportData('expenses')">📥 Export Excel Pengeluaran</button>
                <form method="post" style="margin: 0; display: inline;">
                    <button type="submit" name="logout" class="btn-secondary">🚪 Logout</button>
                </form>
            </div>
        </div>

        <!-- Statistics Section -->
        <div class="section">
            <div class="stats">
                <div class="stat-card success">
                    <div class="stat-number" id="totalIncome">Rp 0</div>
                    <div class="stat-label">💵 Total Pemasukan</div>
                </div>
                <div class="stat-card danger">
                    <div class="stat-number" id="totalExpenses">Rp 0</div>
                    <div class="stat-label">💸 Total Pengeluaran</div>
                </div>
                <div class="stat-card primary">
                    <div class="stat-number" id="balance">Rp 0</div>
                    <div class="stat-label">💰 Saldo Kas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="totalPayments">0</div>
                    <div class="stat-label">📋 Total Transaksi</div>
                </div>
                <div class="stat-card info">
                    <div class="stat-number" id="pendingPayments">0</div>
                    <div class="stat-label">⏳ Menunggu Verifikasi</div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-number" id="monthBalance">Rp 0</div>
                    <div class="stat-label">📅 Saldo Bulan Ini</div>
                </div>
            </div>
        </div>

        <!-- Tabs Section -->
        <div class="section">
            <div class="tabs">
                <button class="tab active" onclick="showTab('payments')">💵 Pemasukan Iuran</button>
                <button class="tab" onclick="showTab('expenses')">💸 Pengeluaran</button>
                <button class="tab" onclick="showTab('reports')">📊 Laporan Keuangan</button>
            </div>

            <!-- Payments Tab -->
            <div id="paymentsTab" class="tab-content active">
                <div class="search-filter">
                    <h4>🔍 Filter Pemasukan</h4>
                    <div class="search-row">
                        <div>
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">NIK:</label>
                            <input type="text" id="filterNIK" class="search-box" placeholder="Cari NIK...">
                        </div>
                        <div>
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Nama:</label>
                            <input type="text" id="filterNama" class="search-box" placeholder="Cari nama...">
                        </div>
                        <div>
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Status:</label>
                            <select id="filterStatus" class="search-box">
                                <option value="">Semua Status</option>
                                <option value="Terverifikasi">Terverifikasi</option>
                                <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>
                        <div style="display:flex;gap:10px;">
                            <button onclick="applyFilter()" class="btn-success" style="margin:0;">🔍 Cari</button>
                            <button onclick="resetFilter()" class="btn-secondary" style="margin:0;">✖️ Reset</button>
                        </div>
                    </div>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Invoice</th>
                                <th>NIK</th>
                                <th>Nama</th>
                                <th>Periode</th>
                                <th>Tanggal</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="paymentsTableBody">
                            <tr><td colspan="9" style="text-align:center;">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Expenses Tab -->
            <div id="expensesTab" class="tab-content">
                <div class="search-filter">
                    <h4>🔍 Filter Pengeluaran</h4>
                    <div class="search-row">
                        <div>
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Kategori:</label>
                            <select id="filterKategori" class="search-box">
                                <option value="">Semua Kategori</option>
                                <option value="Operasional">Operasional</option>
                                <option value="Pemeliharaan">Pemeliharaan</option>
                                <option value="Kegiatan">Kegiatan</option>
                                <option value="Administrasi">Administrasi</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Bulan:</label>
                            <input type="month" id="filterBulan" class="search-box">
                        </div>
                        <div style="display:flex;gap:10px;">
                            <button onclick="applyExpenseFilter()" class="btn-success" style="margin:0;">🔍 Cari</button>
                            <button onclick="resetExpenseFilter()" class="btn-secondary" style="margin:0;">✖️ Reset</button>
                        </div>
                    </div>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Deskripsi</th>
                                <th>Penerima</th>
                                <th>Jumlah</th>
                                <th>Bukti</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="expensesTableBody">
                            <tr><td colspan="9" style="text-align:center;">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Reports Tab -->
            <div id="reportsTab" class="tab-content">
                <div class="search-filter">
                    <h4>📊 Generate Laporan</h4>
                    <div class="search-row">
                        <div>
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Jenis Laporan:</label>
                            <select id="reportType" class="search-box" onchange="updateReportOptions()">
                                <option value="monthly">Bulanan</option>
                                <option value="yearly">Tahunan</option>
                            </select>
                        </div>
                        <div id="monthSelect">
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Bulan:</label>
                            <input type="month" id="reportMonth" class="search-box" value="<?php echo date('Y-m'); ?>">
                        </div>
                        <div id="yearSelect" style="display:none;">
                            <label style="display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;">Tahun:</label>
                            <input type="number" id="reportYear" class="search-box" value="<?php echo date('Y'); ?>" min="2020" max="2030">
                        </div>
                        <div style="display:flex;gap:10px;">
                            <button onclick="generateReport()" class="btn-primary" style="margin:0;">📊 Generate</button>
                            <button onclick="printReport()" class="btn-info" style="margin:0;">🖨️ Cetak</button>
                        </div>
                    </div>
                </div>
                
                <div id="reportContent">
                    <!-- Report content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add Income -->
    <div id="incomeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>➕ Input Pemasukan Iuran Manual</h2>
                <span class="close" onclick="closeModal('incomeModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>NIK *</label>
                        <input type="text" id="incomeNIK" placeholder="Masukkan NIK" onkeyup="searchWargaIncome()">
                    </div>
                    <div class="form-group">
                        <label>Nama *</label>
                        <input type="text" id="incomeNama" placeholder="Cari berdasarkan nama" onkeyup="searchWargaIncome()">
                        <div id="incomeSearchResults" style="position:absolute;background:white;border:1px solid #ddd;border-radius:5px;max-height:200px;overflow-y:auto;width:100%;z-index:1000;display:none;box-shadow:0 2px 5px rgba(0,0,0,0.2);top:70px;"></div>
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <input type="text" id="incomeAlamat" placeholder="Alamat" readonly>
                    </div>
                    <div class="form-group">
                        <label>No. HP</label>
                        <input type="text" id="incomeHP" placeholder="No. HP" readonly>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Pertemuan *</label>
                        <input type="date" id="incomeTanggal" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Periode *</label>
                        <select id="incomePeriode">
                            <?php
                            $months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                            $currentMonth = date('n') - 1;
                            $currentYear = date('Y');
                            foreach($months as $idx => $month) {
                                $selected = $idx == $currentMonth ? 'selected' : '';
                                echo "<option value='$month $currentYear' $selected>$month $currentYear</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Pertemuan *</label>
                        <select id="incomeJumlahPertemuan" onchange="calculateIncomeTotal()">
                            <option value="1">1 Pertemuan</option>
                            <option value="2">2 Pertemuan</option>
                            <option value="3">3 Pertemuan</option>
                            <option value="4">4 Pertemuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Total (Rp) *</label>
                        <input type="number" id="incomeTotal" value="5000" readonly>
                    </div>
                    <div class="form-group">
                        <label>Metode Pembayaran *</label>
                        <select id="incomeMetode">
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Catatan</label>
                        <textarea id="incomeCatatan" rows="3" placeholder="Catatan tambahan..."></textarea>
                    </div>
                </div>
                <div style="text-align:center;margin-top:20px;">
                    <button class="btn-success" onclick="saveIncome()">💾 Simpan Pemasukan</button>
                    <button class="btn-secondary" onclick="closeModal('incomeModal')">❌ Batal</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add Expense -->
    <div id="expenseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>➖ Input Pengeluaran</h2>
                <span class="close" onclick="closeModal('expenseModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tanggal *</label>
                        <input type="date" id="expenseTanggal" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Kategori *</label>
                        <select id="expenseKategori">
                            <option value="Operasional">Operasional</option>
                            <option value="Pemeliharaan">Pemeliharaan</option>
                            <option value="Kegiatan">Kegiatan Warga</option>
                            <option value="Administrasi">Administrasi</option>
                            <option value="Listrik">Listrik/Air</option>
                            <option value="Keamanan">Keamanan</option>
                            <option value="Kebersihan">Kebersihan</option>
                            <option value="Sosial">Bantuan Sosial</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Deskripsi *</label>
                        <input type="text" id="expenseDeskripsi" placeholder="Deskripsi pengeluaran...">
                    </div>
                    <div class="form-group">
                        <label>Jumlah (Rp) *</label>
                        <input type="number" id="expenseJumlah" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label>Penerima/Vendor</label>
                        <input type="text" id="expensePenerima" placeholder="Nama penerima/vendor">
                    </div>
                    <div class="form-group">
                        <label>No. Bukti/Kwitansi</label>
                        <input type="text" id="expenseBukti" placeholder="No. kwitansi/nota">
                    </div>
                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <select id="expenseMetode">
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Catatan</label>
                        <textarea id="expenseCatatan" rows="3" placeholder="Catatan tambahan..."></textarea>
                    </div>
                </div>
                <div style="text-align:center;margin-top:20px;">
                    <button class="btn-danger" onclick="saveExpense()">💾 Simpan Pengeluaran</button>
                    <button class="btn-secondary" onclick="closeModal('expenseModal')">❌ Batal</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let allPayments = [];
        let allExpenses = [];
        let filteredPayments = [];
        let filteredExpenses = [];

        // Load data on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadStatistics();
            loadPayments();
            loadExpenses();
        });

        function loadStatistics() {
            fetch('api_iuran.php?action=get_statistics')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('totalIncome').textContent = formatRupiah(data.total_income);
                        document.getElementById('totalExpenses').textContent = formatRupiah(data.total_expenses);
                        document.getElementById('balance').textContent = formatRupiah(data.balance);
                        document.getElementById('totalPayments').textContent = data.total_payments;
                        document.getElementById('pendingPayments').textContent = data.pending_payments;
                        
                        const monthBalance = data.month_income - data.month_expenses;
                        document.getElementById('monthBalance').textContent = formatRupiah(monthBalance);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function loadPayments() {
            fetch('api_iuran.php?action=get_all_payments')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        allPayments = data.data;
                        filteredPayments = allPayments;
                        renderPaymentsTable();
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function loadExpenses() {
            fetch('api_iuran.php?action=get_all_expenses')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        allExpenses = data.data;
                        filteredExpenses = allExpenses;
                        renderExpensesTable();
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function renderPaymentsTable() {
            const tbody = document.getElementById('paymentsTableBody');
            let html = '';
            
            if (filteredPayments.length === 0) {
                html = '<tr><td colspan="9" style="text-align:center;">Tidak ada data</td></tr>';
            } else {
                filteredPayments.forEach((payment, idx) => {
                    const statusClass = payment.status === 'Terverifikasi' ? 'status-active' : 
                                       payment.status === 'Ditolak' ? 'status-inactive' : 'status-pending';
                    html += `<tr>
                        <td>${idx + 1}</td>
                        <td>${payment.invoice_no}</td>
                        <td>${payment.nik}</td>
                        <td>${payment.nama}</td>
                        <td>${payment.periode}</td>
                        <td>${payment.tanggal_pertemuan}</td>
                        <td>${formatRupiah(payment.total_pembayaran)}</td>
                        <td><span class="status-badge ${statusClass}">${payment.status}</span></td>
                        <td>
                            ${payment.status === 'Menunggu Verifikasi' ? 
                                `<button class="btn-success btn-small" onclick="updateStatus(${payment.id}, 'Terverifikasi')">✓</button>
                                 <button class="btn-danger btn-small" onclick="updateStatus(${payment.id}, 'Ditolak')">✗</button>` : ''}
                            <button class="btn-danger btn-small" onclick="deletePayment(${payment.id})">🗑️</button>
                        </td>
                    </tr>`;
                });
            }
            tbody.innerHTML = html;
        }

        function renderExpensesTable() {
            const tbody = document.getElementById('expensesTableBody');
            let html = '';
            
            if (filteredExpenses.length === 0) {
                html = '<tr><td colspan="9" style="text-align:center;">Tidak ada data</td></tr>';
            } else {
                filteredExpenses.forEach((expense, idx) => {
                    html += `<tr>
                        <td>${idx + 1}</td>
                        <td>${expense.kode_pengeluaran}</td>
                        <td>${expense.tanggal}</td>
                        <td>${expense.kategori}</td>
                        <td>${expense.deskripsi}</td>
                        <td>${expense.penerima || '-'}</td>
                        <td>${formatRupiah(expense.jumlah)}</td>
                        <td>${expense.nomor_bukti || '-'}</td>
                        <td>
                            <button class="btn-danger btn-small" onclick="deleteExpense(${expense.id})">🗑️</button>
                        </td>
                    </tr>`;
                });
            }
            tbody.innerHTML = html;
        }

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + 'Tab').classList.add('active');
            event.target.classList.add('active');
        }

        function applyFilter() {
            const nik = document.getElementById('filterNIK').value.toLowerCase();
            const nama = document.getElementById('filterNama').value.toLowerCase();
            const status = document.getElementById('filterStatus').value;
            
            filteredPayments = allPayments.filter(payment => {
                let match = true;
                if (nik && !payment.nik.toLowerCase().includes(nik)) match = false;
                if (nama && !payment.nama.toLowerCase().includes(nama)) match = false;
                if (status && payment.status !== status) match = false;
                return match;
            });
            
            renderPaymentsTable();
        }

        function resetFilter() {
            document.getElementById('filterNIK').value = '';
            document.getElementById('filterNama').value = '';
            document.getElementById('filterStatus').value = '';
            filteredPayments = allPayments;
            renderPaymentsTable();
        }

        function applyExpenseFilter() {
            const kategori = document.getElementById('filterKategori').value;
            const bulan = document.getElementById('filterBulan').value;
            
            filteredExpenses = allExpenses.filter(expense => {
                let match = true;
                if (kategori && expense.kategori !== kategori) match = false;
                if (bulan && !expense.tanggal.startsWith(bulan)) match = false;
                return match;
            });
            
            renderExpensesTable();
        }

        function resetExpenseFilter() {
            document.getElementById('filterKategori').value = '';
            document.getElementById('filterBulan').value = '';
            filteredExpenses = allExpenses;
            renderExpensesTable();
        }

        function showAddIncome() {
            document.getElementById('incomeModal').style.display = 'block';
        }

        function showAddExpense() {
            document.getElementById('expenseModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            // Clear search results if closing income modal
            if (modalId === 'incomeModal') {
                document.getElementById('incomeSearchResults').style.display = 'none';
            }
        }

        // Enhanced search function for admin panel
        function searchWargaIncome() {
            const nik = document.getElementById('incomeNIK').value;
            const nama = document.getElementById('incomeNama').value;
            
            // Allow search by either NIK or Name
            if (nik.length < 3 && nama.length < 3) {
                document.getElementById('incomeSearchResults').innerHTML = '';
                document.getElementById('incomeSearchResults').style.display = 'none';
                return;
            }
            
            fetch('api_iuran.php?action=search_warga', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    nik: nik, 
                    phone: '',
                    nama: nama
                })
            })
            .then(response => response.json())
            .then(data => {
                const resultsDiv = document.getElementById('incomeSearchResults');
                
                if (data.success && data.data.length > 0) {
                    // If only one result, auto-fill
                    if (data.data.length === 1) {
                        const warga = data.data[0];
                        document.getElementById('incomeNIK').value = warga.nik || '';
                        document.getElementById('incomeNama').value = warga.nama || '';
                        document.getElementById('incomeAlamat').value = warga.alamat || '';
                        document.getElementById('incomeHP').value = warga.nomor_hp || '';
                        resultsDiv.innerHTML = '';
                        resultsDiv.style.display = 'none';
                    } else {
                        // Show dropdown with results
                        resultsDiv.innerHTML = data.data.map(warga => `
                            <div onclick="selectIncomeWarga('${warga.nik}', '${warga.nama}', '${warga.alamat}', '${warga.nomor_hp}')" 
                                 style="padding:8px;border-bottom:1px solid #eee;cursor:pointer;">
                                <strong>${warga.nik}</strong> - ${warga.nama}<br>
                                <small>${warga.alamat} | HP: ${warga.nomor_hp || 'Tidak ada'}</small>
                            </div>
                        `).join('');
                        resultsDiv.style.display = 'block';
                    }
                } else {
                    resultsDiv.innerHTML = '<div style="padding:8px;color:#999;">Data tidak ditemukan</div>';
                    resultsDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
        
        function selectIncomeWarga(nik, nama, alamat, nomor_hp) {
            document.getElementById('incomeNIK').value = nik || '';
            document.getElementById('incomeNama').value = nama || '';
            document.getElementById('incomeAlamat').value = alamat || '';
            document.getElementById('incomeHP').value = nomor_hp || '';
            document.getElementById('incomeSearchResults').innerHTML = '';
            document.getElementById('incomeSearchResults').style.display = 'none';
        }

        function calculateIncomeTotal() {
            const jumlah = document.getElementById('incomeJumlahPertemuan').value;
            document.getElementById('incomeTotal').value = jumlah * 5000;
        }

        function saveIncome() {
            const data = {
                nik: document.getElementById('incomeNIK').value,
                nama: document.getElementById('incomeNama').value,
                alamat: document.getElementById('incomeAlamat').value,
                nomor_hp: document.getElementById('incomeHP').value,
                tanggal_pertemuan: document.getElementById('incomeTanggal').value,
                periode: document.getElementById('incomePeriode').value,
                jumlah_pertemuan: document.getElementById('incomeJumlahPertemuan').value,
                total_pembayaran: document.getElementById('incomeTotal').value,
                metode_pembayaran: document.getElementById('incomeMetode').value,
                catatan: document.getElementById('incomeCatatan').value
            };
            
            fetch('api_iuran.php?action=add_manual_payment', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Pemasukan berhasil ditambahkan!');
                    closeModal('incomeModal');
                    refreshData();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }

        function saveExpense() {
            const data = {
                tanggal: document.getElementById('expenseTanggal').value,
                kategori: document.getElementById('expenseKategori').value,
                deskripsi: document.getElementById('expenseDeskripsi').value,
                jumlah: document.getElementById('expenseJumlah').value,
                penerima: document.getElementById('expensePenerima').value,
                nomor_bukti: document.getElementById('expenseBukti').value,
                metode_pembayaran: document.getElementById('expenseMetode').value,
                catatan: document.getElementById('expenseCatatan').value
            };
            
            fetch('api_iuran.php?action=add_expense', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Pengeluaran berhasil ditambahkan!');
                    closeModal('expenseModal');
                    refreshData();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }

        function updateStatus(id, status) {
            if (!confirm('Update status menjadi ' + status + '?')) return;
            
            fetch('api_iuran.php?action=update_status', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, status: status, verified_by: 'Admin'})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Refresh all data including statistics
                    loadStatistics();
                    loadPayments();
                } else {
                    alert('Error: ' + result.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        function deletePayment(id) {
            if (!confirm('Hapus pembayaran ini?')) return;
            
            fetch('api_iuran.php?action=delete_payment', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Refresh all data including statistics
                    loadStatistics();
                    loadPayments();
                } else {
                    alert('Error: ' + result.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        function deleteExpense(id) {
            if (!confirm('Hapus pengeluaran ini?')) return;
            
            fetch('api_iuran.php?action=delete_expense', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Refresh all data including statistics
                    loadStatistics();
                    loadExpenses();
                } else {
                    alert('Error: ' + result.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        function updateReportOptions() {
            const type = document.getElementById('reportType').value;
            if (type === 'monthly') {
                document.getElementById('monthSelect').style.display = 'block';
                document.getElementById('yearSelect').style.display = 'none';
            } else {
                document.getElementById('monthSelect').style.display = 'none';
                document.getElementById('yearSelect').style.display = 'block';
            }
        }

        function generateReport() {
            const type = document.getElementById('reportType').value;
            let url = 'api_iuran.php?action=get_report&type=' + type;
            
            if (type === 'monthly') {
                const month = document.getElementById('reportMonth').value;
                const [year, monthNum] = month.split('-');
                url += '&year=' + year + '&month=' + monthNum;
            } else {
                const year = document.getElementById('reportYear').value;
                url += '&year=' + year;
            }
            
            fetch(url)
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        displayReport(result.data, type);
                    }
                });
        }

        function displayReport(data, type) {
            let html = '<div class="report-card">';
            
            if (type === 'monthly') {
                html += `
                    <div class="report-header">
                        <h2>LAPORAN KEUANGAN BULANAN</h2>
                        <h3>Periode: ${data.period}</h3>
                    </div>
                    <div class="report-summary">
                        <div class="report-item">
                            <label>Total Pemasukan</label>
                            <div class="value" style="color:#28a745;">${formatRupiah(data.total_income)}</div>
                        </div>
                        <div class="report-item">
                            <label>Total Pengeluaran</label>
                            <div class="value" style="color:#dc3545;">${formatRupiah(data.total_expenses)}</div>
                        </div>
                        <div class="report-item">
                            <label>Saldo</label>
                            <div class="value">${formatRupiah(data.balance)}</div>
                        </div>
                    </div>`;
                    
                if (data.income_detail.length > 0) {
                    html += '<h3>Detail Pemasukan</h3><table style="width:100%;margin-bottom:20px;">';
                    html += '<tr><th>Tanggal</th><th>Nama</th><th>Periode</th><th>Jumlah</th></tr>';
                    data.income_detail.forEach(item => {
                        html += `<tr><td>${item.created_at}</td><td>${item.nama}</td><td>${item.periode}</td><td>${formatRupiah(item.total_pembayaran)}</td></tr>`;
                    });
                    html += '</table>';
                }
                
                if (data.expense_detail.length > 0) {
                    html += '<h3>Detail Pengeluaran</h3><table style="width:100%;">';
                    html += '<tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah</th></tr>';
                    data.expense_detail.forEach(item => {
                        html += `<tr><td>${item.tanggal}</td><td>${item.kategori}</td><td>${item.deskripsi}</td><td>${formatRupiah(item.jumlah)}</td></tr>`;
                    });
                    html += '</table>';
                }
                    
            } else {
                html += `
                    <div class="report-header">
                        <h2>LAPORAN KEUANGAN TAHUNAN</h2>
                        <h3>Tahun: ${data.year}</h3>
                    </div>
                    <div class="report-summary">
                        <div class="report-item">
                            <label>Total Pemasukan</label>
                            <div class="value" style="color:#28a745;">${formatRupiah(data.total_income)}</div>
                        </div>
                        <div class="report-item">
                            <label>Total Pengeluaran</label>
                            <div class="value" style="color:#dc3545;">${formatRupiah(data.total_expenses)}</div>
                        </div>
                        <div class="report-item">
                            <label>Saldo Akhir</label>
                            <div class="value">${formatRupiah(data.total_balance)}</div>
                        </div>
                    </div>
                    <h3>Rekap Per Bulan</h3>
                    <table style="width:100%;">
                        <tr><th>Bulan</th><th>Pemasukan</th><th>Pengeluaran</th><th>Saldo</th></tr>`;
                        
                const monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
                data.months.forEach(month => {
                    html += `<tr>
                        <td>${monthNames[month.month-1]}</td>
                        <td>${formatRupiah(month.income)}</td>
                        <td>${formatRupiah(month.expenses)}</td>
                        <td>${formatRupiah(month.balance)}</td>
                    </tr>`;
                });
                html += '</table>';
            }
            
            html += '</div>';
            document.getElementById('reportContent').innerHTML = html;
        }

        function printReport() {
            window.print();
        }

        function exportData(type) {
            window.open('api_iuran.php?action=export_excel&type=' + type, '_blank');
        }

        function refreshData() {
            loadStatistics();
            loadPayments();
            loadExpenses();
        }

        function formatRupiah(amount) {
            return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
        
        // Close search results when clicking outside
        document.addEventListener('click', function(event) {
            const incomeModal = document.getElementById('incomeModal');
            const searchResults = document.getElementById('incomeSearchResults');
            
            if (!incomeModal.contains(event.target) && searchResults) {
                searchResults.style.display = 'none';
            }
        });
    </script>
</body>
</html>