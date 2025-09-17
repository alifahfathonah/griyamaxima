<?php
// database_admin.php - Admin Panel untuk Melihat Data Pendaftaran
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database path - sesuaikan dengan lokasi database Anda
$dbPath = __DIR__ . '/griya_maxima_pendaftaran.db';

// Simple authentication (ganti password ini)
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
        
        echo '<!DOCTYPE html><html><head><title>Admin Login</title><style>
        body{font-family:Arial;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#f5f5f5;margin:0}
        .login-form{background:white;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);max-width:400px;width:90%}
        input{width:100%;padding:12px;margin:10px 0;border:1px solid #ddd;border-radius:5px;box-sizing:border-box}
        button{width:100%;background:#8B0000;color:white;padding:12px 20px;border:none;border-radius:5px;cursor:pointer;font-size:16px}
        button:hover{background:#DC143C}
        .title{text-align:center;color:#8B0000;margin-bottom:20px}
        </style></head><body>
        <form method="post" class="login-form">
        <h2 class="title">🔐 Admin Panel<br>Griya Maxima Permai</h2>
        ' . $error_msg . '
        <input type="password" name="password" placeholder="Masukkan Password Admin" required>
        <button type="submit">Login</button>
        </form></body></html>';
        exit;
    }
}

// Handle AJAX/Action requests before HTML output
if (isset($_GET['action'])) {
    handleAction($_GET['action'], $dbPath);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Admin Panel - Griya Maxima Permai</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 20px; 
            background: #f5f5f5; 
            line-height: 1.6;
        }
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
        }
        .header { 
            background: linear-gradient(135deg, #8B0000, #DC143C); 
            color: white; 
            padding: 20px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
        }
        .header h1 { margin: 0 0 10px 0; }
        .header p { margin: 0; opacity: 0.9; }
        .header-flex { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap;
        }
        .section { 
            background: white; 
            padding: 20px; 
            margin: 20px 0; 
            border-radius: 8px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
        }
        .stats { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 20px; 
        }
        .stat-card { 
            background: linear-gradient(135deg, #f8f9fa, #e9ecef); 
            padding: 20px; 
            border-radius: 8px; 
            text-align: center; 
            border-left: 5px solid #8B0000; 
        }
        .stat-number { 
            font-size: 2em; 
            font-weight: bold; 
            color: #8B0000; 
        }
        .stat-label { 
            color: #666; 
            margin-top: 5px; 
        }
        .table-container { 
            overflow-x: auto; 
            max-height: 600px;
            overflow-y: auto;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            font-size: 12px; 
            min-width: 1000px;
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
            vertical-align: top;
        }
        th { 
            background: #f2f2f2; 
            font-weight: bold; 
            position: sticky; 
            top: 0; 
            z-index: 10;
        }
        .actions { 
            margin: 20px 0; 
        }
        button { 
            background: #8B0000; 
            color: white; 
            padding: 10px 20px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            margin: 5px; 
            font-size: 14px;
        }
        button:hover { 
            background: #DC143C; 
        }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-small { 
            padding: 4px 8px; 
            font-size: 11px; 
            margin: 2px; 
        }
        .search-box { 
            width: 100%; 
            max-width: 300px; 
            padding: 8px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
            margin-bottom: 20px; 
        }
        .modal { 
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0; 
            top: 0; 
            width: 100%; 
            height: 100%; 
            background-color: rgba(0,0,0,0.5); 
        }
        .modal-content { 
            background-color: white; 
            margin: 5% auto; 
            padding: 20px; 
            border-radius: 10px; 
            width: 90%; 
            max-width: 800px; 
            max-height: 80vh; 
            overflow-y: auto; 
        }
        .close { 
            color: #aaa; 
            float: right; 
            font-size: 28px; 
            font-weight: bold; 
            cursor: pointer; 
            line-height: 1;
        }
        .close:hover { 
            color: black; 
        }
        .signature-preview { 
            max-width: 200px; 
            max-height: 100px; 
            border: 1px solid #ddd; 
            border-radius: 5px;
        }
        .export-options { 
            display: flex; 
            gap: 10px; 
            flex-wrap: wrap; 
            align-items: center;
        }
        .pagination { 
            margin-top: 20px; 
            text-align: center; 
        }
        .pagination a { 
            text-decoration: none; 
            margin: 0 2px;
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
            margin-top: 10px;
        }
        .info-table td { 
            padding: 8px; 
            border-bottom: 1px solid #eee; 
        }
        .info-table td:first-child { 
            font-weight: bold; 
            width: 200px;
        }
        @media (max-width: 768px) {
            .header-flex { flex-direction: column; }
            .stats { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .export-options { flex-direction: column; align-items: stretch; }
            table { font-size: 10px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-flex">
                <div>
                    <h1>Database Admin Panel</h1>
                    <p>Pengelolaan Data Pendaftaran Warga - Griya Maxima Permai</p>
                </div>
                <form method="post" style="margin: 0;">
                    <button type="submit" name="logout" class="btn-secondary">Logout</button>
                </form>
            </div>
        </div>

        <?php
        try {
            // Check database file exists
            if (!file_exists($dbPath)) {
                throw new Exception("Database file tidak ditemukan: $dbPath");
            }

            // Check if file is readable
            if (!is_readable($dbPath)) {
                throw new Exception("Database file tidak dapat dibaca. Periksa permission file.");
            }

            $pdo = new PDO('sqlite:' . $dbPath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Check if table exists
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='pendaftaran_warga'");
            if (!$stmt->fetch()) {
                throw new Exception("Tabel 'pendaftaran_warga' tidak ditemukan dalam database.");
            }

            displayStatistics($pdo);
            displayActions();
            displayDataTable($pdo);

        } catch (Exception $e) {
            echo "<div class='section error-box'>";
            echo "<h3>❌ Error</h3>";
            echo "<p><strong>Pesan Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>File Database:</strong> " . htmlspecialchars($dbPath) . "</p>";
            echo "<p><strong>File Exists:</strong> " . (file_exists($dbPath) ? 'Ya' : 'Tidak') . "</p>";
            if (file_exists($dbPath)) {
                echo "<p><strong>File Size:</strong> " . formatBytes(filesize($dbPath)) . "</p>";
                echo "<p><strong>File Permissions:</strong> " . substr(sprintf('%o', fileperms($dbPath)), -4) . "</p>";
            }
            echo "</div>";
        }
        ?>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="detailContent"></div>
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

        function deleteRecord(id) {
            if (confirm('Yakin ingin menghapus data ini? Aksi ini tidak dapat dibatalkan!')) {
                window.location.href = `?action=delete&id=${id}`;
            }
        }

        function exportCSV() {
            window.open('?action=export&format=csv', '_blank');
        }

        function exportExcel() {
            alert('Fitur export Excel akan segera tersedia. Gunakan CSV untuk sementara.');
        }

        function showBackup() {
            if (confirm('Download backup database? File akan diunduh ke komputer Anda.')) {
                window.open('?action=backup', '_blank');
            }
        }

        function confirmDeleteAll() {
            if (confirm('PERINGATAN: Ini akan menghapus SEMUA data pendaftaran!\n\nApakah Anda yakin? Aksi ini TIDAK DAPAT DIBATALKAN!')) {
                if (confirm('Konfirmasi sekali lagi: Hapus SEMUA data?')) {
                    window.location.href = '?action=delete_all&confirm=yes';
                }
            }
        }
    </script>
</body>
</html>

<?php
function displayStatistics($pdo) {
    echo "<div class='stats'>";
    
    try {
        // Total registrations
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM pendaftaran_warga");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        echo "<div class='stat-card'><div class='stat-number'>$total</div><div class='stat-label'>Total Pendaftar</div></div>";
        
        // Today's registrations
        $stmt = $pdo->query("SELECT COUNT(*) as today FROM pendaftaran_warga WHERE DATE(created_at) = DATE('now')");
        $today = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
        echo "<div class='stat-card'><div class='stat-number'>$today</div><div class='stat-label'>Pendaftar Hari Ini</div></div>";
        
        // This week
        $stmt = $pdo->query("SELECT COUNT(*) as week FROM pendaftaran_warga WHERE created_at >= datetime('now', '-7 days')");
        $week = $stmt->fetch(PDO::FETCH_ASSOC)['week'];
        echo "<div class='stat-card'><div class='stat-number'>$week</div><div class='stat-label'>Minggu Ini</div></div>";
        
        // Gender distribution
        $stmt = $pdo->query("SELECT jenis_kelamin, COUNT(*) as count FROM pendaftaran_warga WHERE jenis_kelamin IS NOT NULL GROUP BY jenis_kelamin");
        $gender_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $gender_text = '';
        foreach ($gender_data as $g) {
            $gender_label = $g['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan';
            $gender_text .= "$gender_label: {$g['count']}<br>";
        }
        if (empty($gender_text)) {
            $gender_text = 'Belum ada data';
        }
        echo "<div class='stat-card'><div class='stat-label'>Distribusi Gender</div><div style='margin-top:10px;font-size:14px;'>$gender_text</div></div>";
        
    } catch (Exception $e) {
        echo "<div class='stat-card'><div class='stat-label' style='color: red;'>Error loading statistics</div></div>";
    }
    
    echo "</div>";
}

function displayActions() {
    echo "<div class='section'>";
    echo "<h3>🔧 Actions</h3>";
    echo "<div class='actions'>";
    echo "<div class='export-options'>";
    echo "<button onclick='exportCSV()' class='btn-success'>📊 Export ke CSV</button>";
    echo "<button onclick='exportExcel()' class='btn-success'>📈 Export ke Excel</button>";
    echo "<button onclick='showBackup()' class='btn-secondary'>💾 Backup Database</button>";
    echo "<button onclick='location.reload()' class='btn-secondary'>🔄 Refresh Data</button>";
    echo "<button onclick='confirmDeleteAll()' class='btn-danger'>🗑️ Hapus Semua Data</button>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
}

function displayDataTable($pdo) {
    // Handle delete_all action
    if (isset($_GET['action']) && $_GET['action'] === 'delete_all' && isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
        try {
            $pdo->exec("DELETE FROM pendaftaran_warga");
            echo "<div class='section success-box'>";
            echo "<h3>✅ Success</h3>";
            echo "<p>Semua data telah berhasil dihapus!</p>";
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
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 20;
    $offset = ($page - 1) * $limit;

    echo "<div class='section'>";
    echo "<h3>👥 Data Pendaftaran Warga</h3>";
    
    // Search form
    echo "<form method='get' style='margin-bottom: 20px;'>";
    echo "<input type='text' name='search' class='search-box' placeholder='Cari nama, NIK, atau nomor WhatsApp...' value='" . htmlspecialchars($search) . "'>";
    echo "<button type='submit'>🔍 Cari</button>";
    if ($search) {
        echo " <a href='" . strtok($_SERVER['REQUEST_URI'], '?') . "'><button type='button' class='btn-secondary'>✖️ Reset</button></a>";
    }
    echo "</form>";

    try {
        // Build query with proper escaping
        $whereClause = '';
        $params = [];
        if ($search) {
            $whereClause = "WHERE nama_lengkap LIKE ? OR nik LIKE ? OR no_whatsapp LIKE ?";
            $searchParam = "%$search%";
            $params = [$searchParam, $searchParam, $searchParam];
        }

        // Get total count for pagination
        $countQuery = "SELECT COUNT(*) as total FROM pendaftaran_warga $whereClause";
        $stmt = $pdo->prepare($countQuery);
        $stmt->execute($params);
        $totalRecords = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $totalPages = ceil($totalRecords / $limit);

        // Get data with limit and offset
        $query = "SELECT * FROM pendaftaran_warga $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($records)) {
            echo "<p>Tidak ada data yang ditemukan.</p>";
        } else {
            echo "<p>Menampilkan " . count($records) . " dari $totalRecords data";
            if ($search) echo " (hasil pencarian: '" . htmlspecialchars($search) . "')";
            echo "</p>";

            // Data table
            echo "<div class='table-container'>";
            echo "<table>";
            echo "<tr>";
            echo "<th>ID</th><th>Nama Lengkap</th><th>NIK</th><th>Tempat Lahir</th><th>Tanggal Lahir</th>";
            echo "<th>Gender</th><th>Status</th><th>Pekerjaan</th><th>WhatsApp</th><th>Email</th>";
            echo "<th>Alamat</th><th>Status Rumah</th><th>Jumlah Keluarga</th><th>Tanggal Daftar</th><th>Actions</th>";
            echo "</tr>";

            foreach ($records as $record) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($record['id'] ?? '') . "</td>";
                echo "<td><strong>" . htmlspecialchars($record['nama_lengkap'] ?? '') . "</strong></td>";
                echo "<td>" . htmlspecialchars($record['nik'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($record['tempat_lahir'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($record['tanggal_lahir'] ?? '') . "</td>";
                echo "<td>" . (($record['jenis_kelamin'] ?? '') == 'L' ? 'Laki-laki' : (($record['jenis_kelamin'] ?? '') == 'P' ? 'Perempuan' : '-')) . "</td>";
                echo "<td>" . htmlspecialchars($record['status_perkawinan'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($record['pekerjaan'] ?? '') . "</td>";
                
                $whatsapp = $record['no_whatsapp'] ?? '';
                if ($whatsapp) {
                    $whatsapp_clean = preg_replace('/\D/', '', $whatsapp);
                    echo "<td><a href='https://wa.me/$whatsapp_clean' target='_blank'>" . htmlspecialchars($whatsapp) . "</a></td>";
                } else {
                    echo "<td>-</td>";
                }
                
                echo "<td>" . htmlspecialchars($record['email'] ?? '') . "</td>";
                echo "<td>Blok " . htmlspecialchars($record['blok'] ?? '') . " No " . htmlspecialchars($record['nomor_rumah'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($record['status_kepemilikan'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($record['jumlah_keluarga'] ?? '') . "</td>";
                
                $created_at = $record['created_at'] ?? '';
                echo "<td>" . ($created_at ? date('d/m/Y H:i', strtotime($created_at)) : '-') . "</td>";
                
                echo "<td>";
                echo "<button onclick='viewDetail({$record['id']})' class='btn-secondary btn-small'>👁️ Detail</button>";
                echo "<button onclick='deleteRecord({$record['id']})' class='btn-danger btn-small'>🗑️</button>";
                echo "</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "</div>";

            // Pagination
            if ($totalPages > 1) {
                echo "<div class='pagination'>";
                $searchParam = $search ? "&search=" . urlencode($search) : "";
                
                // Previous page
                if ($page > 1) {
                    echo "<a href='?page=" . ($page - 1) . $searchParam . "'><button class='btn-secondary'>‹ Prev</button></a>";
                }
                
                // Page numbers
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                
                for ($i = $start; $i <= $end; $i++) {
                    $active = $i == $page ? "style='background:#8B0000;'" : "";
                    echo "<a href='?page=$i$searchParam'><button $active>$i</button></a> ";
                }
                
                // Next page
                if ($page < $totalPages) {
                    echo "<a href='?page=" . ($page + 1) . $searchParam . "'><button class='btn-secondary'>Next ›</button></a>";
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

function handleAction($action, $dbPath) {
    try {
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        switch ($action) {
            case 'detail':
                $id = (int)($_GET['id'] ?? 0);
                if ($id <= 0) {
                    echo "<h3>Error: ID tidak valid</h3>";
                    break;
                }
                
                $stmt = $pdo->prepare("SELECT * FROM pendaftaran_warga WHERE id = ?");
                $stmt->execute([$id]);
                $record = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($record) {
                    echo "<h3>Detail Pendaftaran #" . $record['id'] . "</h3>";
                    echo "<table class='info-table'>";
                    
                    $field_labels = [
                        'id' => 'ID',
                        'nama_lengkap' => 'Nama Lengkap',
                        'nik' => 'NIK',
                        'tempat_lahir' => 'Tempat Lahir',
                        'tanggal_lahir' => 'Tanggal Lahir',
                        'jenis_kelamin' => 'Jenis Kelamin',
                        'status_perkawinan' => 'Status Perkawinan',
                        'pekerjaan' => 'Pekerjaan',
                        'no_whatsapp' => 'No WhatsApp',
                        'email' => 'Email',
                        'blok' => 'Blok',
                        'nomor_rumah' => 'Nomor Rumah',
                        'status_kepemilikan' => 'Status Kepemilikan',
                        'jumlah_keluarga' => 'Jumlah Keluarga',
                        'link_ktp' => 'Link KTP',
                        'link_kk' => 'Link KK',
                        'link_kepemilikan' => 'Link Kepemilikan',
                        'link_foto' => 'Link Foto',
                        'nama_terang' => 'Nama Terang',
                        'tanggal_ttd' => 'Tanggal TTD',
                        'pernyataan' => 'Pernyataan',
                        'ip_address' => 'IP Address',
                        'user_agent' => 'User Agent',
                        'created_at' => 'Dibuat Pada',
                        'updated_at' => 'Diperbarui Pada'
                    ];
                    
                    foreach ($record as $key => $value) {
                        $label = $field_labels[$key] ?? ucwords(str_replace('_', ' ', $key));
                        echo "<tr><td><strong>$label:</strong></td><td>";
                        
                        if ($key == 'signature_data' && !empty($value)) {
                            echo "<img src='$value' class='signature-preview' alt='Tanda Tangan'>";
                        } elseif (strpos($key, 'link_') === 0 && !empty($value)) {
                            echo "<a href='$value' target='_blank'>Lihat Dokumen</a>";
                        } elseif ($key == 'jenis_kelamin') {
                            echo ($value == 'L' ? 'Laki-laki' : ($value == 'P' ? 'Perempuan' : $value));
                        } elseif (in_array($key, ['created_at', 'updated_at', 'tanggal_ttd']) && !empty($value)) {
                            echo date('d/m/Y H:i:s', strtotime($value));
                        } else {
                            echo htmlspecialchars($value ?? '');
                        }
                        echo "</td></tr>";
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
                
                $stmt = $pdo->prepare("DELETE FROM pendaftaran_warga WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($stmt->rowCount() > 0) {
                    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?success=deleted");
                } else {
                    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . "?error=not_found");
                }
                break;
                
            case 'export':
                $format = $_GET['format'] ?? 'csv';
                if ($format == 'csv') {
                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="pendaftaran_warga_' . date('Y-m-d_H-i-s') . '.csv"');
                    
                    $stmt = $pdo->query("SELECT * FROM pendaftaran_warga ORDER BY created_at DESC");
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
                if (file_exists($dbPath)) {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="griya_maxima_backup_' . date('Y-m-d_H-i-s') . '.db"');
                    header('Content-Length: ' . filesize($dbPath));
                    readfile($dbPath);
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

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>