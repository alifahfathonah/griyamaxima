<?php
// kartu_admin.php - Admin Panel untuk Monitoring Kartu Digital
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database path
$kartuDbPath = __DIR__ . '/griya_maxima_kartu_digital.db';
$pendaftaranDbPath = __DIR__ . '/griya_maxima_pendaftaran.db';

// Simple authentication (gunakan password yang sama dengan admin utama)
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
        
        echo '<!DOCTYPE html><html><head><title>Admin Login - Kartu Digital</title><style>
        body{font-family:Arial;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#f5f5f5;margin:0}
        .login-form{background:white;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);max-width:400px;width:90%}
        input{width:100%;padding:12px;margin:10px 0;border:1px solid #ddd;border-radius:5px;box-sizing:border-box}
        button{width:100%;background:#8B0000;color:white;padding:12px 20px;border:none;border-radius:5px;cursor:pointer;font-size:16px}
        button:hover{background:#DC143C}
        .title{text-align:center;color:#8B0000;margin-bottom:20px}
        </style></head><body>
        <form method="post" class="login-form">
        <h2 class="title">🎴 Admin Panel<br>Kartu Digital Warga</h2>
        ' . $error_msg . '
        <input type="password" name="password" placeholder="Masukkan Password Admin" required>
        <button type="submit">Login</button>
        </form></body></html>';
        exit;
    }
}

// Handle AJAX/Action requests before HTML output
if (isset($_GET['action'])) {
    handleAction($_GET['action'], $kartuDbPath, $pendaftaranDbPath);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel Kartu Digital - Griya Maxima Permai</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        .stat-number { 
            font-size: 2.5em; 
            font-weight: bold; 
            color: #8B0000; 
            margin-bottom: 5px;
        }
        .stat-label { 
            color: #666; 
            font-size: 1em;
            font-weight: 600;
        }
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
            min-width: 1200px;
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
        .actions { 
            margin: 25px 0; 
        }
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
        .btn-small { 
            padding: 6px 12px; 
            font-size: 12px; 
            margin: 2px; 
        }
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
            max-width: 1000px; 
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
        .card-preview {
            max-width: 350px;
            margin: 0 auto 20px;
            border: 3px solid #DC143C;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .card-preview img {
            width: 100%;
            height: auto;
            display: block;
        }
        .photo-preview { 
            max-width: 120px; 
            max-height: 120px; 
            border: 3px solid #ddd;
            border-radius: 50%;
            object-fit: cover;
        }
        .qr-preview {
            max-width: 80px;
            max-height: 80px;
            border: 1px solid #ddd;
        }
        .export-options { 
            display: flex; 
            gap: 10px; 
            flex-wrap: wrap; 
            align-items: center;
        }
        .pagination { 
            margin-top: 25px; 
            text-align: center; 
        }
        .pagination a { 
            text-decoration: none; 
            margin: 0 3px;
        }
        .pagination button { 
            margin: 0 2px; 
        }
        .error-box { 
            border-left: 5px solid #f44336; 
            background: #fff0f0; 
            color: #d32f2f;
        }
        .success-box { 
            border-left: 5px solid #4caf50; 
            background: #f0fff0; 
            color: #2e7d32;
        }
        .info-table { 
            width: 100%; 
            margin-top: 15px;
        }
        .info-table td { 
            padding: 10px; 
            border-bottom: 1px solid #eee; 
        }
        .info-table td:first-child { 
            font-weight: bold; 
            width: 200px;
            color: #8B0000;
        }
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
        .reg-number {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #DC143C;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            .stats { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .export-options { flex-direction: column; align-items: stretch; }
            table { font-size: 11px; }
            .search-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎴 Admin Panel Kartu Digital</h1>
            <p>Monitoring & Pengelolaan Kartu Digital Warga - Griya Maxima Permai</p>
            <div class="header-actions">
                <a href="database_admin.php" style="color: white; text-decoration: none;">
                    <button class="btn-info">👥 Data Pendaftaran</button>
                </a>
                <form method="post" style="margin: 0; display: inline;">
                    <button type="submit" name="logout" class="btn-secondary">🚪 Logout</button>
                </form>
            </div>
        </div>

        <?php
        try {
            // Check database files exist
            if (!file_exists($kartuDbPath)) {
                createCardDatabase($kartuDbPath);
            }

            $kartuDb = new PDO('sqlite:' . $kartuDbPath);
            $kartuDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            displayStatistics($kartuDb);
            displayActions();
            displayCardTable($kartuDb);

        } catch (Exception $e) {
            echo "<div class='section error-box'>";
            echo "<h3>❌ Error</h3>";
            echo "<p><strong>Pesan Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>File Database:</strong> " . htmlspecialchars($kartuDbPath) . "</p>";
            echo "<p><strong>File Exists:</strong> " . (file_exists($kartuDbPath) ? 'Ya' : 'Tidak') . "</p>";
            if (file_exists($kartuDbPath)) {
                echo "<p><strong>File Size:</strong> " . formatBytes(filesize($kartuDbPath)) . "</p>";
                echo "<p><strong>File Permissions:</strong> " . substr(sprintf('%o', fileperms($kartuDbPath)), -4) . "</p>";
            }
            echo "</div>";
        }
        ?>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detail Kartu Digital</h2>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <div id="detailContent"></div>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        const modal = document.getElementById('detailModal');
        const closeModal = document.querySelector('.close');
        
        closeModal.onclick = function() {
            modal.style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        function viewDetail(id) {
            fetch(`?action=detail&id=${id}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('detailContent').innerHTML = data;
                    modal.style.display = 'block';
                })
                .catch(error => {
                    alert('Error loading detail: ' + error);
                });
        }

        function deleteCard(id) {
            if (confirm('Yakin ingin menghapus kartu digital ini? Aksi ini tidak dapat dibatalkan!')) {
                window.location.href = `?action=delete&id=${id}`;
            }
        }

        function deactivateCard(id) {
            if (confirm('Yakin ingin menonaktifkan kartu digital ini?')) {
                window.location.href = `?action=deactivate&id=${id}`;
            }
        }

        function activateCard(id) {
            if (confirm('Yakin ingin mengaktifkan kembali kartu digital ini?')) {
                window.location.href = `?action=activate&id=${id}`;
            }
        }

        function exportCSV() {
            window.open('?action=export&format=csv', '_blank');
        }

        function exportPDF() {
            alert('Fitur export PDF akan segera tersedia. Gunakan CSV untuk sementara.');
        }

        function showBackup() {
            if (confirm('Download backup database kartu digital?')) {
                window.open('?action=backup', '_blank');
            }
        }

        function confirmDeleteAll() {
            if (confirm('PERINGATAN: Ini akan menghapus SEMUA data kartu digital!\n\nApakah Anda yakin? Aksi ini TIDAK DAPAT DIBATALKAN!')) {
                if (confirm('Konfirmasi sekali lagi: Hapus SEMUA data kartu?')) {
                    window.location.href = '?action=delete_all&confirm=yes';
                }
            }
        }

        function searchCards() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            const month = document.getElementById('monthFilter').value;
            
            let url = window.location.pathname + '?';
            const params = [];
            
            if (search) params.push('search=' + encodeURIComponent(search));
            if (status) params.push('status=' + encodeURIComponent(status));
            if (month) params.push('month=' + encodeURIComponent(month));
            
            window.location.href = url + params.join('&');
        }

        function resetFilters() {
            window.location.href = window.location.pathname;
        }
    </script>
</body>
</html>

<?php
function displayStatistics($kartuDb) {
    echo "<div class='section'>";
    echo "<div class='stats'>";
    
    try {
        // Total cards
        $stmt = $kartuDb->query("SELECT COUNT(*) as total FROM kartu_digital");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        echo "<div class='stat-card'><div class='stat-number'>$total</div><div class='stat-label'>Total Kartu Digital</div></div>";
        
        // Active cards
        $stmt = $kartuDb->query("SELECT COUNT(*) as active FROM kartu_digital WHERE status = 'active'");
        $active = $stmt->fetch(PDO::FETCH_ASSOC)['active'];
        echo "<div class='stat-card'><div class='stat-number'>$active</div><div class='stat-label'>Kartu Aktif</div></div>";
        
        // Today's cards
        $stmt = $kartuDb->query("SELECT COUNT(*) as today FROM kartu_digital WHERE DATE(generated_at) = DATE('now')");
        $today = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
        echo "<div class='stat-card'><div class='stat-number'>$today</div><div class='stat-label'>Dibuat Hari Ini</div></div>";
        
        // This week
        $stmt = $kartuDb->query("SELECT COUNT(*) as week FROM kartu_digital WHERE generated_at >= datetime('now', '-7 days')");
        $week = $stmt->fetch(PDO::FETCH_ASSOC)['week'];
        echo "<div class='stat-card'><div class='stat-number'>$week</div><div class='stat-label'>Minggu Ini</div></div>";
        
        // This month
        $stmt = $kartuDb->query("SELECT COUNT(*) as month FROM kartu_digital WHERE strftime('%Y-%m', generated_at) = strftime('%Y-%m', 'now')");
        $month = $stmt->fetch(PDO::FETCH_ASSOC)['month'];
        echo "<div class='stat-card'><div class='stat-number'>$month</div><div class='stat-label'>Bulan Ini</div></div>";
        
    } catch (Exception $e) {
        echo "<div class='stat-card'><div class='stat-label' style='color: red;'>Error loading statistics</div></div>";
    }
    
    echo "</div>";
    echo "</div>";
}

function displayActions() {
    echo "<div class='section'>";
    echo "<h3>🔧 Actions</h3>";
    echo "<div class='actions'>";
    echo "<div class='export-options'>";
    echo "<button onclick='exportCSV()' class='btn-success'>📊 Export ke CSV</button>";
    echo "<button onclick='exportPDF()' class='btn-info'>📄 Export ke PDF</button>";
    echo "<button onclick='showBackup()' class='btn-secondary'>💾 Backup Database</button>";
    echo "<button onclick='location.reload()' class='btn-secondary'>🔄 Refresh Data</button>";
    echo "<button onclick='confirmDeleteAll()' class='btn-danger'>🗑️ Hapus Semua Data</button>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
}

function displayCardTable($kartuDb) {
    // Handle delete_all action
    if (isset($_GET['action']) && $_GET['action'] === 'delete_all' && isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
        try {
            $kartuDb->exec("DELETE FROM kartu_digital");
            $kartuDb->exec("DELETE FROM kartu_sequence");
            echo "<div class='section success-box'>";
            echo "<h3>✅ Success</h3>";
            echo "<p>Semua data kartu digital telah berhasil dihapus!</p>";
            echo "</div>";
            echo "<script>setTimeout(() => window.location.href='" . strtok($_SERVER['REQUEST_URI'], '?') . "', 2000);</script>";
            return;
        } catch (Exception $e) {
            echo "<div class='section error-box'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>Gagal menghapus data: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
    }

    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';
    $monthFilter = isset($_GET['month']) ? trim($_GET['month']) : '';
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 25;
    $offset = ($page - 1) * $limit;

    echo "<div class='section'>";
    echo "<h3>🎴 Data Kartu Digital Warga</h3>";
    
    // Search and filter form
    echo "<div class='search-filter'>";
    echo "<h4>🔍 Filter & Pencarian</h4>";
    echo "<div class='search-row'>";
    echo "<div>";
    echo "<label style='display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;'>Cari Nama/NIK/No.Reg:</label>";
    echo "<input type='text' id='searchInput' class='search-box' placeholder='Masukkan nama, NIK, atau nomor registrasi...' value='" . htmlspecialchars($search) . "'>";
    echo "</div>";
    echo "<div>";
    echo "<label style='display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;'>Status:</label>";
    echo "<select id='statusFilter' class='search-box'>";
    echo "<option value=''>Semua Status</option>";
    echo "<option value='active'" . ($statusFilter === 'active' ? ' selected' : '') . ">Aktif</option>";
    echo "<option value='inactive'" . ($statusFilter === 'inactive' ? ' selected' : '') . ">Tidak Aktif</option>";
    echo "</select>";
    echo "</div>";
    echo "<div>";
    echo "<label style='display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;'>Bulan:</label>";
    echo "<select id='monthFilter' class='search-box'>";
    echo "<option value=''>Semua Bulan</option>";
    for ($i = 1; $i <= 12; $i++) {
        $monthValue = date('Y') . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
        $monthName = date('F Y', mktime(0, 0, 0, $i, 1, date('Y')));
        $selected = $monthFilter === $monthValue ? ' selected' : '';
        echo "<option value='$monthValue'$selected>$monthName</option>";
    }
    echo "</select>";
    echo "</div>";
    echo "<div style='display:flex;gap:10px;'>";
    echo "<button onclick='searchCards()' class='btn-success' style='margin:0;'>🔍 Cari</button>";
    echo "<button onclick='resetFilters()' class='btn-secondary' style='margin:0;'>✖️ Reset</button>";
    echo "</div>";
    echo "</div>";
    echo "</div>";

    try {
        // Build query with proper escaping
        $whereClause = [];
        $params = [];
        
        if ($search) {
            $whereClause[] = "(nama_lengkap LIKE ? OR nik LIKE ? OR nomor_registrasi LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
        }
        
        if ($statusFilter) {
            $whereClause[] = "status = ?";
            $params[] = $statusFilter;
        }
        
        if ($monthFilter) {
            $whereClause[] = "strftime('%Y-%m', generated_at) = ?";
            $params[] = $monthFilter;
        }
        
        $whereSQL = empty($whereClause) ? '' : 'WHERE ' . implode(' AND ', $whereClause);

        // Get total count for pagination
        $countQuery = "SELECT COUNT(*) as total FROM kartu_digital $whereSQL";
        $stmt = $kartuDb->prepare($countQuery);
        $stmt->execute($params);
        $totalRecords = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $totalPages = ceil($totalRecords / $limit);

        // Get data with limit and offset
        $query = "SELECT * FROM kartu_digital $whereSQL ORDER BY generated_at DESC LIMIT $limit OFFSET $offset";
        $stmt = $kartuDb->prepare($query);
        $stmt->execute($params);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($records)) {
            echo "<p>Tidak ada data kartu digital yang ditemukan.</p>";
        } else {
            echo "<p>Menampilkan " . count($records) . " dari $totalRecords data kartu digital";
            if ($search || $statusFilter || $monthFilter) {
                $filters = [];
                if ($search) $filters[] = "pencarian: '$search'";
                if ($statusFilter) $filters[] = "status: $statusFilter";
                if ($monthFilter) $filters[] = "bulan: $monthFilter";
                echo " (filter: " . implode(', ', $filters) . ")";
            }
            echo "</p>";

            // Data table
            echo "<div class='table-container'>";
            echo "<table>";
            echo "<tr>";
            echo "<th>ID</th><th>No. Registrasi</th><th>Nama Lengkap</th><th>NIK</th><th>Alamat</th>";
            echo "<th>WhatsApp</th><th>Foto</th><th>Status</th><th>Tanggal Dibuat</th><th>Tanggal Update</th><th>Actions</th>";
            echo "</tr>";

            foreach ($records as $record) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($record['id'] ?? '') . "</td>";
                echo "<td class='reg-number'>" . htmlspecialchars($record['nomor_registrasi'] ?? '') . "</td>";
                echo "<td><strong>" . htmlspecialchars($record['nama_lengkap'] ?? '') . "</strong></td>";
                echo "<td>" . htmlspecialchars($record['nik'] ?? '') . "</td>";
                echo "<td>Blok " . htmlspecialchars($record['blok'] ?? '') . " No " . htmlspecialchars($record['nomor_rumah'] ?? '') . "</td>";
                
                $whatsapp = $record['no_whatsapp'] ?? '';
                if ($whatsapp) {
                    $whatsapp_clean = preg_replace('/\D/', '', $whatsapp);
                    echo "<td><a href='https://wa.me/$whatsapp_clean' target='_blank'>" . htmlspecialchars($whatsapp) . "</a></td>";
                } else {
                    echo "<td>-</td>";
                }
                
                // Photo preview
                echo "<td>";
                if (!empty($record['foto_base64'])) {
                    echo "<img src='" . htmlspecialchars($record['foto_base64']) . "' class='photo-preview' alt='Foto'>";
                } else {
                    echo "-";
                }
                echo "</td>";
                
                // Status badge
                $status = $record['status'] ?? 'active';
                $statusClass = $status === 'active' ? 'status-active' : 'status-inactive';
                $statusText = $status === 'active' ? 'Aktif' : 'Tidak Aktif';
                echo "<td><span class='status-badge $statusClass'>$statusText</span></td>";
                
                $generated_at = $record['generated_at'] ?? '';
                echo "<td>" . ($generated_at ? date('d/m/Y H:i', strtotime($generated_at)) : '-') . "</td>";
                
                $updated_at = $record['updated_at'] ?? '';
                echo "<td>" . ($updated_at ? date('d/m/Y H:i', strtotime($updated_at)) : '-') . "</td>";
                
                echo "<td>";
                echo "<button onclick='viewDetail({$record['id']})' class='btn-info btn-small'>👁️ Detail</button>";
                if ($status === 'active') {
                    echo "<button onclick='deactivateCard({$record['id']})' class='btn-warning btn-small'>⏸️ Non-aktif</button>";
                } else {
                    echo "<button onclick='activateCard({$record['id']})' class='btn-success btn-small'>▶️ Aktifkan</button>";
                }
                echo "<button onclick='deleteCard({$record['id']})' class='btn-danger btn-small'>🗑️</button>";
                echo "</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "</div>";

            // Pagination
            if ($totalPages > 1) {
                echo "<div class='pagination'>";
                $searchParam = $search ? "&search=" . urlencode($search) : "";
                $statusParam = $statusFilter ? "&status=" . urlencode($statusFilter) : "";
                $monthParam = $monthFilter ? "&month=" . urlencode($monthFilter) : "";
                $baseUrl = "?1=1" . $searchParam . $statusParam . $monthParam;
                
                // Previous page
                if ($page > 1) {
                    echo "<a href='" . $baseUrl . "&page=" . ($page - 1) . "'><button class='btn-secondary'>‹ Prev</button></a>";
                }
                
                // Page numbers
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                
                for ($i = $start; $i <= $end; $i++) {
                    $active = $i == $page ? "style='background:#8B0000;'" : "";
                    echo "<a href='" . $baseUrl . "&page=$i'><button $active>$i</button></a> ";
                }
                
                // Next page
                if ($page < $totalPages) {
                    echo "<a href='" . $baseUrl . "&page=" . ($page + 1) . "'><button class='btn-secondary'>Next ›</button></a>";
                }
                
                echo "</div>";
            }
        }
    } catch (Exception $e) {
        echo "<div class='error-box'>";
        echo "<h3>❌ Error Loading Data</h3>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "</div>";
    }
    
    echo "</div>";
}

function handleAction($action, $kartuDbPath, $pendaftaranDbPath) {
    try {
        $kartuDb = new PDO('sqlite:' . $kartuDbPath);
        $kartuDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        switch ($action) {
            case 'detail':
                $id = (int)($_GET['id'] ?? 0);
                if ($id <= 0) {
                    echo "<h3>Error: ID tidak valid</h3>";
                    break;
                }
                
                $stmt = $kartuDb->prepare("SELECT * FROM kartu_digital WHERE id = ?");
                $stmt->execute([$id]);
                $record = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($record) {
                    echo "<h3>Detail Kartu Digital #" . $record['id'] . "</h3>";
                    
                    // Show card preview if available
                    if (!empty($record['foto_base64'])) {
                        echo "<div class='card-preview'>";
                        echo "<div style='text-align:center;margin-bottom:15px;'>";
                        echo "<h4>Preview Kartu</h4>";
                        echo "<p>Simulasi kartu berdasarkan data tersimpan</p>";
                        echo "</div>";
                        echo generateCardPreview($record);
                        echo "</div>";
                    }
                    
                    echo "<table class='info-table'>";
                    
                    $field_labels = [
                        'id' => 'ID',
                        'nomor_registrasi' => 'Nomor Registrasi',
                        'nik' => 'NIK',
                        'nama_lengkap' => 'Nama Lengkap',
                        'blok' => 'Blok',
                        'nomor_rumah' => 'Nomor Rumah',
                        'no_whatsapp' => 'No WhatsApp',
                        'status' => 'Status',
                        'generated_by' => 'Dibuat Oleh',
                        'generated_at' => 'Tanggal Dibuat',
                        'updated_at' => 'Tanggal Update'
                    ];
                    
                    foreach ($record as $key => $value) {
                        if ($key === 'foto_base64' || $key === 'qr_data') continue;
                        
                        $label = $field_labels[$key] ?? ucwords(str_replace('_', ' ', $key));
                        echo "<tr><td><strong>$label:</strong></td><td>";
                        
                        if ($key === 'status') {
                            $statusClass = $value === 'active' ? 'status-active' : 'status-inactive';
                            $statusText = $value === 'active' ? 'Aktif' : 'Tidak Aktif';
                            echo "<span class='status-badge $statusClass'>$statusText</span>";
                        } elseif (in_array($key, ['generated_at', 'updated_at']) && !empty($value)) {
                            echo date('d/m/Y H:i:s', strtotime($value));
                        } else {
                            echo htmlspecialchars($value ?? '');
                        }
                        echo "</td></tr>";
                    }
                    
                    // Show QR data if available
                    if (!empty($record['qr_data'])) {
                        echo "<tr><td><strong>Data QR Code:</strong></td><td>";
                        echo "<pre style='background:#f5f5f5;padding:10px;border-radius:5px;font-size:12px;'>";
                        echo htmlspecialchars($record['qr_data']);
                        echo "</pre></td></tr>";
                    }
                    
                    echo "</table>";
                } else {
                    echo "<h3>Data tidak ditemukan</h3>";
                }
                break;
                
            case 'delete':
                $id = (int)($_GET['id'] ?? 0);
                if ($id <= 0) {
                    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?error=invalid_id");
                    break;
                }
                
                $stmt = $kartuDb->prepare("DELETE FROM kartu_digital WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($stmt->rowCount() > 0) {
                    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?success=deleted");
                } else {
                    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?error=not_found");
                }
                break;
                
            case 'deactivate':
                $id = (int)($_GET['id'] ?? 0);
                $stmt = $kartuDb->prepare("UPDATE kartu_digital SET status = 'inactive', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$id]);
                header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?success=deactivated");
                break;
                
            case 'activate':
                $id = (int)($_GET['id'] ?? 0);
                $stmt = $kartuDb->prepare("UPDATE kartu_digital SET status = 'active', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$id]);
                header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?success=activated");
                break;
                
            case 'export':
                $format = $_GET['format'] ?? 'csv';
                if ($format == 'csv') {
                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="kartu_digital_' . date('Y-m-d_H-i-s') . '.csv"');
                    
                    $stmt = $kartuDb->query("SELECT id, nomor_registrasi, nik, nama_lengkap, blok, nomor_rumah, no_whatsapp, status, generated_at, updated_at FROM kartu_digital ORDER BY generated_at DESC");
                    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($records)) {
                        // Output BOM for UTF-8
                        echo "\xEF\xBB\xBF";
                        
                        // Headers
                        echo implode(',', array_keys($records[0])) . "\r\n";
                        
                        // Data
                        foreach ($records as $record) {
                            $row = [];
                            foreach ($record as $value) {
                                $row[] = '"' . str_replace('"', '""', $value ?? '') . '"';
                            }
                            echo implode(',', $row) . "\r\n";
                        }
                    }
                }
                break;
                
            case 'backup':
                if (file_exists($kartuDbPath)) {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="kartu_digital_backup_' . date('Y-m-d_H-i-s') . '.db"');
                    header('Content-Length: ' . filesize($kartuDbPath));
                    readfile($kartuDbPath);
                } else {
                    echo "Database file not found.";
                }
                break;
                
            default:
                echo "Invalid action.";
                break;
        }
    } catch (Exception $e) {
        echo "<div class='error-box'><h3>Error</h3><p>" . htmlspecialchars($e->getMessage()) . "</p></div>";
    }
}

function generateCardPreview($cardData) {
    // Simple HTML representation of the card
    $html = "<div style='width:300px;height:470px;background:linear-gradient(180deg,white 0%,#f5f5f5 100%);border-radius:15px;position:relative;overflow:hidden;margin:0 auto;border:2px solid #DC143C;'>";
    
    // Header
    $html .= "<div style='position:absolute;top:0;width:100%;height:100px;background:linear-gradient(135deg,#8B0000,#DC143C,#FF6B6B);'></div>";
    
    // Title
    $html .= "<div style='position:absolute;top:20px;width:100%;text-align:center;color:white;font-size:14px;font-weight:bold;'>KARTU WARGA</div>";
    $html .= "<div style='position:absolute;top:38px;width:100%;text-align:center;color:#FFD700;font-size:11px;font-style:italic;'>Griya Maxima Permai</div>";
    
    // Photo
    if (!empty($cardData['foto_base64'])) {
        $html .= "<div style='position:absolute;top:110px;left:50%;transform:translateX(-50%);width:100px;height:100px;border-radius:50%;overflow:hidden;border:4px solid white;'>";
        $html .= "<img src='" . htmlspecialchars($cardData['foto_base64']) . "' style='width:100%;height:100%;object-fit:cover;'>";
        $html .= "</div>";
    }
    
    // Name
    $html .= "<div style='position:absolute;top:225px;width:100%;text-align:center;color:#8B0000;font-size:16px;font-weight:bold;padding:0 20px;'>" . 
             htmlspecialchars(strtoupper($cardData['nama_lengkap'])) . "</div>";
    
    // NIK
    $html .= "<div style='position:absolute;top:250px;width:100%;text-align:center;color:#666;font-size:12px;'>NIK: " . 
             htmlspecialchars($cardData['nik']) . "</div>";
    
    // Registration
    $html .= "<div style='position:absolute;top:270px;width:100%;text-align:center;color:#DC143C;font-size:12px;font-weight:bold;'>No. Reg: " . 
             htmlspecialchars($cardData['nomor_registrasi']) . "</div>";
    
    // Address
    $html .= "<div style='position:absolute;top:295px;width:100%;text-align:center;color:#666;font-size:11px;padding:0 20px;'>Blok " . 
             htmlspecialchars($cardData['blok']) . " No. " . htmlspecialchars($cardData['nomor_rumah']) . "</div>";
    
    // Footer
    $html .= "<div style='position:absolute;bottom:0;width:100%;height:60px;background:linear-gradient(135deg,#FF6B6B,#DC143C,#8B0000);'></div>";
    $html .= "<div style='position:absolute;bottom:15px;width:100%;text-align:center;color:white;font-size:10px;font-weight:bold;'>www.griyamaximatanabe.com</div>";
    
    $html .= "</div>";
    
    return $html;
}

function createCardDatabase($kartuDbPath) {
    $kartuDb = new PDO('sqlite:' . $kartuDbPath);
    $kartuDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create kartu digital table
    $kartuDb->exec("CREATE TABLE IF NOT EXISTS kartu_digital (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nomor_registrasi TEXT UNIQUE NOT NULL,
        nik TEXT NOT NULL,
        nama_lengkap TEXT NOT NULL,
        blok TEXT,
        nomor_rumah TEXT,
        no_whatsapp TEXT,
        foto_path TEXT,
        foto_base64 TEXT,
        qr_data TEXT,
        status TEXT DEFAULT 'active',
        generated_by TEXT DEFAULT 'self_service',
        generated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Create sequence table
    $kartuDb->exec("CREATE TABLE IF NOT EXISTS kartu_sequence (
        year_month TEXT PRIMARY KEY,
        counter INTEGER DEFAULT 0
    )");
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>