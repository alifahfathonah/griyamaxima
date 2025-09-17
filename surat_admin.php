<?php
// surat_admin.php - Admin Panel untuk monitoring Surat Keterangan
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database path
$suratDbPath = __DIR__ . '/griya_maxima_surat.db';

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
        
        echo '<!DOCTYPE html><html><head><title>Admin Login - Surat Keterangan</title><style>
        body{font-family:Arial;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#f5f5f5;margin:0}
        .login-form{background:white;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);max-width:400px;width:90%}
        input{width:100%;padding:12px;margin:10px 0;border:1px solid #ddd;border-radius:5px;box-sizing:border-box}
        button{width:100%;background:#8B0000;color:white;padding:12px 20px;border:none;border-radius:5px;cursor:pointer;font-size:16px}
        button:hover{background:#DC143C}
        .title{text-align:center;color:#8B0000;margin-bottom:20px}
        </style></head><body>
        <form method="post" class="login-form">
        <h2 class="title">📄 Admin Panel<br>Surat Keterangan Warga</h2>
        ' . $error_msg . '
        <input type="password" name="password" placeholder="Masukkan Password Admin" required>
        <button type="submit">Login</button>
        </form></body></html>';
        exit;
    }
}

// Handle AJAX/Action requests before HTML output
if (isset($_GET['action'])) {
    handleAction($_GET['action'], $suratDbPath);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel Surat Keterangan - Griya Maxima Permai</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-success { 
            background: #e8f5e9; 
            color: #2E7D32; 
            border: 1px solid #4caf50;
        }
        .badge-warning { 
            background: #fff3e0; 
            color: #E65100; 
            border: 1px solid #ff9800;
        }
        .badge-info { 
            background: #bbdefb; 
            color: #0D47A1; 
            border: 1px solid #2196f3;
        }
        #letterPreview {
            background: white;
            padding: 40px;
            font-family: 'Times New Roman', serif;
            color: #000;
            max-width: 794px;
            margin: 0 auto;
        }
        .letter-header {
            text-align: center;
            margin-bottom: 20px;
        }
        .letter-institution h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .letter-institution h2 {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .letter-institution p {
            font-size: 13px;
            margin-bottom: 2px;
        }
        .letter-divider {
            border-bottom: 3px solid #000;
            margin: 10px 0 15px;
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
            <h1>📄 Admin Panel Surat Keterangan</h1>
            <p>Monitoring & Pengelolaan Surat Keterangan Warga - Griya Maxima Permai</p>
            <div class="header-actions">
                <a href="database_admin.php" style="color: white; text-decoration: none;">
                    <button class="btn-info">👥 Data Pendaftaran</button>
                </a>
                <a href="kartu_admin.php" style="color: white; text-decoration: none;">
                    <button class="btn-warning">🎴 Kartu Digital</button>
                </a>
                <form method="post" style="margin: 0; display: inline;">
                    <button type="submit" name="logout" class="btn-secondary">🚪 Logout</button>
                </form>
            </div>
        </div>

        <?php
        try {
            // Check database file exists
            if (!file_exists($suratDbPath)) {
                createSuratDatabase($suratDbPath);
            }

            $suratDb = new PDO('sqlite:' . $suratDbPath);
            $suratDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            displayStatistics($suratDb);
            displayActions();
            displaySuratTable($suratDb);

        } catch (Exception $e) {
            echo "<div class='section error-box'>";
            echo "<h3>❌ Error</h3>";
            echo "<p><strong>Pesan Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>File Database:</strong> " . htmlspecialchars($suratDbPath) . "</p>";
            echo "<p><strong>File Exists:</strong> " . (file_exists($suratDbPath) ? 'Ya' : 'Tidak') . "</p>";
            if (file_exists($suratDbPath)) {
                echo "<p><strong>File Size:</strong> " . formatBytes(filesize($suratDbPath)) . "</p>";
                echo "<p><strong>File Permissions:</strong> " . substr(sprintf('%o', fileperms($suratDbPath)), -4) . "</p>";
            }
            echo "</div>";
        }
        ?>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detail Surat Keterangan</h2>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <div id="letterPreview"></div>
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

        function viewSurat(id) {
            fetch(`surat_api.php?action=get_surat&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showPreview(data.data);
                    }
                })
                .catch(error => {
                    alert('Error loading detail: ' + error);
                });
        }

        function showPreview(data) {
            const modal = document.getElementById('detailModal');
            const preview = document.getElementById('letterPreview');
            
            // Format dates
            const tanggalLahir = new Date(data.tanggal_lahir);
            const tanggalSurat = new Date(data.tanggal_surat);
            
            const months = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            
            const ttl = `${data.tempat_lahir}, ${tanggalLahir.getDate()} ${months[tanggalLahir.getMonth()]} ${tanggalLahir.getFullYear()}`;
            const tglSurat = `Sijunjung, ${tanggalSurat.getDate()} ${months[tanggalSurat.getMonth()]} ${tanggalSurat.getFullYear()}`;
            
            preview.innerHTML = `
                <div class="letter-header">
                    <div class="letter-institution">
                        <h1>PENGURUS PERUMAHAN</h1>
                        <h2>GRIYA MAXIMA TANAH BEDANTUANG</h2>
                        <p>Jorong Ganting, Nagari Sijunjung, Kecamatan Sijunjung, Kabupaten Sijunjung</p>
                    </div>
                    <div class="letter-divider"></div>
                </div>
                
                <div style="text-align: center; margin-bottom: 30px;">
                    <h3>SURAT KETERANGAN WARGA</h3>
                    <p>Nomor: ${data.nomor_surat}</p>
                </div>
                
                <p>Yang bertanda tangan di bawah ini:</p>
                <table style="margin: 15px 0;">
                    <tr><td width="200">Nama</td><td>: <strong>RAMADHAN FITRIA, S.Pd., S.H., M.Pd., M.M</strong></td></tr>
                    <tr><td>Jabatan</td><td>: Ketua Pengurus Perumahan</td></tr>
                    <tr><td>Alamat</td><td>: Griya Maxima Permai, Blok E-9</td></tr>
                </table>
                
                <p>Dengan ini menerangkan bahwa:</p>
                <table style="margin: 15px 0;">
                    <tr><td width="200">Nama Lengkap</td><td>: ${data.nama_warga}</td></tr>
                    <tr><td>Tempat/Tanggal Lahir</td><td>: ${ttl}</td></tr>
                    <tr><td>Jenis Kelamin</td><td>: ${data.jenis_kelamin}</td></tr>
                    <tr><td>Nomor KTP/KK</td><td>: ${data.nik}</td></tr>
                    <tr><td>Alamat</td><td>: ${data.alamat}</td></tr>
                    <tr><td>Status Rumah</td><td>: ${data.status_rumah}</td></tr>
                    <tr><td>Nomor Rumah/Blok</td><td>: ${data.nomor_blok}</td></tr>
                </table>
                
                <p>Adalah benar warga resmi Perumahan Griya Maxima Permai Tanah Bedantuang. 
                Surat keterangan ini dibuat untuk keperluan:</p>
                
                <p style="margin: 20px 0; padding-bottom: 10px; border-bottom: 1px dotted #333;">
                    ${data.keperluan}
                </p>
                
                <p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
                
                <div style="text-align: center; margin-top: 50px;">
                    <p>${tglSurat}</p>
                    <p>Pengurus Perumahan</p>
                    <p>Ketua,</p>
                    <br><br><br>
                    <p><strong>RAMADHAN FITRIA, S.Pd., S.H., M.Pd., M.M.</strong></p>
                </div>
            `;
            
            modal.style.display = 'block';
        }

        function validateSurat(id) {
            if (confirm('Validasi surat ini?')) {
                window.location.href = `?action=validate&id=${id}`;
            }
        }

        function deleteSurat(id) {
            if (confirm('Yakin ingin menghapus surat ini? Aksi ini tidak dapat dibatalkan!')) {
                window.location.href = `?action=delete&id=${id}`;
            }
        }

        function downloadSurat(id) {
            viewSurat(id);
            setTimeout(() => {
                const element = document.getElementById('letterPreview');
                html2canvas(element, {
                    scale: 2,
                    useCORS: true,
                    allowTaint: true,
                    backgroundColor: '#ffffff'
                }).then(canvas => {
                    const imgData = canvas.toDataURL('image/png');
                    const { jsPDF } = window.jspdf;
                    const pdf = new jsPDF('p', 'mm', 'a4');
                    const imgWidth = 210;
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;
                    pdf.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
                    pdf.save(`Surat_Keterangan_${id}.pdf`);
                    modal.style.display = 'none';
                });
            }, 500);
        }

        function exportCSV() {
            window.open('?action=export&format=csv', '_blank');
        }

        function exportPDF() {
            alert('Fitur export PDF akan segera tersedia. Gunakan CSV untuk sementara.');
        }

        function showBackup() {
            if (confirm('Download backup database surat keterangan?')) {
                window.open('?action=backup', '_blank');
            }
        }

        function confirmDeleteAll() {
            if (confirm('PERINGATAN: Ini akan menghapus SEMUA data surat keterangan!\n\nApakah Anda yakin? Aksi ini TIDAK DAPAT DIBATALKAN!')) {
                if (confirm('Konfirmasi sekali lagi: Hapus SEMUA data surat?')) {
                    window.location.href = '?action=delete_all&confirm=yes';
                }
            }
        }

        function searchSurat() {
            const search = document.getElementById('searchInput').value;
            const month = document.getElementById('monthFilter').value;
            const year = document.getElementById('yearFilter').value;
            
            let url = window.location.pathname + '?';
            const params = [];
            
            if (search) params.push('search=' + encodeURIComponent(search));
            if (month) params.push('month=' + encodeURIComponent(month));
            if (year) params.push('year=' + encodeURIComponent(year));
            
            window.location.href = url + params.join('&');
        }

        function resetFilters() {
            window.location.href = window.location.pathname;
        }
    </script>
</body>
</html>

<?php
function displayStatistics($suratDb) {
    echo "<div class='section'>";
    echo "<div class='stats'>";
    
    try {
        // Total surat
        $stmt = $suratDb->query("SELECT COUNT(*) as total FROM surat_keterangan");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        echo "<div class='stat-card'><div class='stat-number'>$total</div><div class='stat-label'>Total Surat</div></div>";
        
        // Downloaded
        $stmt = $suratDb->query("SELECT COUNT(*) as downloaded FROM surat_keterangan WHERE downloaded = 1");
        $downloaded = $stmt->fetch(PDO::FETCH_ASSOC)['downloaded'];
        echo "<div class='stat-card'><div class='stat-number'>$downloaded</div><div class='stat-label'>Telah Didownload</div></div>";
        
        // WhatsApp sent
        $stmt = $suratDb->query("SELECT COUNT(*) as whatsapp FROM surat_keterangan WHERE whatsapp_sent = 1");
        $whatsapp = $stmt->fetch(PDO::FETCH_ASSOC)['whatsapp'];
        echo "<div class='stat-card'><div class='stat-number'>$whatsapp</div><div class='stat-label'>Lapor WhatsApp</div></div>";
        
        // Validated
        $stmt = $suratDb->query("SELECT COUNT(*) as validated FROM surat_keterangan WHERE validated = 1");
        $validated = $stmt->fetch(PDO::FETCH_ASSOC)['validated'];
        echo "<div class='stat-card'><div class='stat-number'>$validated</div><div class='stat-label'>Tervalidasi</div></div>";
        
        // This month
        $stmt = $suratDb->query("SELECT COUNT(*) as month FROM surat_keterangan WHERE strftime('%Y-%m', created_at) = strftime('%Y-%m', 'now')");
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

function displaySuratTable($suratDb) {
    // Handle delete_all action
    if (isset($_GET['action']) && $_GET['action'] === 'delete_all' && isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
        try {
            $suratDb->exec("DELETE FROM surat_keterangan");
            $suratDb->exec("DELETE FROM surat_counter");
            echo "<div class='section success-box'>";
            echo "<h3>✅ Success</h3>";
            echo "<p>Semua data surat keterangan telah berhasil dihapus!</p>";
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
    $month = isset($_GET['month']) ? $_GET['month'] : '';
    $year = isset($_GET['year']) ? $_GET['year'] : '';
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 25;
    $offset = ($page - 1) * $limit;
    
    echo "<div class='section'>";
    echo "<h3>📄 Data Surat Keterangan</h3>";
    
    // Search and filter form
    echo "<div class='search-filter'>";
    echo "<h4>🔍 Filter & Pencarian</h4>";
    echo "<div class='search-row'>";
    echo "<div>";
    echo "<label style='display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;'>Cari Nama/NIK/No.Surat:</label>";
    echo "<input type='text' id='searchInput' class='search-box' placeholder='Masukkan nama, NIK, atau nomor surat...' value='" . htmlspecialchars($search) . "'>";
    echo "</div>";
    echo "<div>";
    echo "<label style='display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;'>Bulan:</label>";
    echo "<select id='monthFilter' class='search-box'>";
    echo "<option value=''>Semua Bulan</option>";
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    for ($i = 1; $i <= 12; $i++) {
        $selected = ($i == $month) ? 'selected' : '';
        echo "<option value='$i' $selected>{$months[$i-1]}</option>";
    }
    echo "</select>";
    echo "</div>";
    echo "<div>";
    echo "<label style='display:block;margin-bottom:5px;font-weight:bold;color:#8B0000;'>Tahun:</label>";
    echo "<select id='yearFilter' class='search-box'>";
    echo "<option value=''>Semua Tahun</option>";
    $currentYear = date('Y');
    for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
        $selected = ($y == $year) ? 'selected' : '';
        echo "<option value='$y' $selected>$y</option>";
    }
    echo "</select>";
    echo "</div>";
    echo "<div style='display:flex;gap:10px;'>";
    echo "<button onclick='searchSurat()' class='btn-success' style='margin:0;'>🔍 Cari</button>";
    echo "<button onclick='resetFilters()' class='btn-secondary' style='margin:0;'>✖️ Reset</button>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    try {
        // Build query with proper escaping
        $whereClause = [];
        $params = [];
        
        if ($search) {
            $whereClause[] = "(nama_warga LIKE ? OR nik LIKE ? OR nomor_surat LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
        }
        
        if ($month && $year) {
            $whereClause[] = "strftime('%m', tanggal_surat) = ? AND strftime('%Y', tanggal_surat) = ?";
            $params[] = str_pad($month, 2, '0', STR_PAD_LEFT);
            $params[] = $year;
        }
        
        $whereSQL = empty($whereClause) ? '' : 'WHERE ' . implode(' AND ', $whereClause);
        
        // Get total count for pagination
        $countQuery = "SELECT COUNT(*) as total FROM surat_keterangan $whereSQL";
        $stmt = $suratDb->prepare($countQuery);
        $stmt->execute($params);
        $totalRecords = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $totalPages = ceil($totalRecords / $limit);
        
        // Get data with limit and offset
        $query = "SELECT * FROM surat_keterangan $whereSQL ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
        $stmt = $suratDb->prepare($query);
        $stmt->execute($params);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($records)) {
            echo "<p>Tidak ada data surat ditemukan.</p>";
        } else {
            echo "<p>Menampilkan " . count($records) . " dari $totalRecords data surat keterangan";
            if ($search || $month || $year) {
                $filters = [];
                if ($search) $filters[] = "pencarian: '$search'";
                if ($month) $filters[] = "bulan: " . $months[$month-1];
                if ($year) $filters[] = "tahun: $year";
                echo " (filter: " . implode(', ', $filters) . ")";
            }
            echo "</p>";
            
            // Data table
            echo "<div class='table-container'>";
            echo "<table>";
            echo "<tr>";
            echo "<th>ID</th><th>Nomor Surat</th><th>Tanggal</th><th>Nama Warga</th><th>NIK</th>";
            echo "<th>Keperluan</th><th>Status</th><th>Actions</th>";
            echo "</tr>";
            
            foreach ($records as $record) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($record['id'] ?? '') . "</td>";
                echo "<td><strong>" . htmlspecialchars($record['nomor_surat'] ?? '') . "</strong></td>";
                echo "<td>" . date('d/m/Y', strtotime($record['tanggal_surat'] ?? '')) . "</td>";
                echo "<td>" . htmlspecialchars($record['nama_warga'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($record['nik'] ?? '') . "</td>";
                echo "<td>" . substr(htmlspecialchars($record['keperluan'] ?? ''), 0, 50) . "...</td>";
                echo "<td>";
                if ($record['validated']) {
                    echo "<span class='status-badge badge-success'>Tervalidasi</span>";
                } else {
                    echo "<span class='status-badge badge-warning'>Menunggu</span>";
                }
                if ($record['downloaded']) {
                    echo " <span class='status-badge badge-info'>Downloaded</span>";
                }
                if ($record['whatsapp_sent']) {
                    echo " <span class='status-badge badge-success'>WA</span>";
                }
                echo "</td>";
                echo "<td>";
                echo "<button onclick='viewSurat({$record['id']})' class='btn-info btn-small'>👁️ Detail</button>";
                echo "<button onclick='downloadSurat({$record['id']})' class='btn-success btn-small'>⬇️ PDF</button>";
                if (!$record['validated']) {
                    echo "<button onclick='validateSurat({$record['id']})' class='btn-warning btn-small'>✓ Validasi</button>";
                }
                echo "<button onclick='deleteSurat({$record['id']})' class='btn-danger btn-small'>🗑️</button>";
                echo "</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "</div>";
            
            // Pagination
            if ($totalPages > 1) {
                echo "<div class='pagination'>";
                $searchParam = $search ? "&search=" . urlencode($search) : "";
                $monthParam = $month ? "&month=" . urlencode($month) : "";
                $yearParam = $year ? "&year=" . urlencode($year) : "";
                $baseUrl = "?1=1" . $searchParam . $monthParam . $yearParam;
                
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

function handleAction($action, $suratDbPath) {
    try {
        $suratDb = new PDO('sqlite:' . $suratDbPath);
        $suratDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        switch ($action) {
            case 'validate':
                $id = (int)($_GET['id'] ?? 0);
                $stmt = $suratDb->prepare("UPDATE surat_keterangan SET validated = 1, validated_by = 'Admin', validated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$id]);
                header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
                break;
                
            case 'delete':
                $id = (int)($_GET['id'] ?? 0);
                $stmt = $suratDb->prepare("DELETE FROM surat_keterangan WHERE id = ?");
                $stmt->execute([$id]);
                header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
                break;
                
            case 'export':
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="surat_keterangan_' . date('Y-m-d_H-i-s') . '.csv"');
                
                $stmt = $suratDb->query("SELECT * FROM surat_keterangan ORDER BY created_at DESC");
                $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($records)) {
                    echo "\xEF\xBB\xBF"; // BOM for UTF-8
                    
                    // Headers
                    $headers = ['ID', 'Nomor Surat', 'Tanggal', 'Nama', 'NIK', 'Keperluan', 'Status', 'Downloaded', 'WhatsApp'];
                    echo implode(',', $headers) . "\r\n";
                    
                    // Data
                    foreach ($records as $record) {
                        $status = $record['validated'] ? 'Tervalidasi' : 'Menunggu';
                        $downloaded = $record['downloaded'] ? 'Ya' : 'Tidak';
                        $whatsapp = $record['whatsapp_sent'] ? 'Ya' : 'Tidak';
                        
                        $row = [
                            $record['id'],
                            $record['nomor_surat'],
                            date('d/m/Y', strtotime($record['tanggal_surat'])),
                            $record['nama_warga'],
                            $record['nik'],
                            str_replace(',', ';', $record['keperluan']),
                            $status,
                            $downloaded,
                            $whatsapp
                        ];
                        echo '"' . implode('","', $row) . '"' . "\r\n";
                    }
                }
                break;
                
            case 'backup':
                if (file_exists($suratDbPath)) {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="surat_keterangan_backup_' . date('Y-m-d_H-i-s') . '.db"');
                    header('Content-Length: ' . filesize($suratDbPath));
                    readfile($suratDbPath);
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

function createSuratDatabase($suratDbPath) {
    $suratDb = new PDO('sqlite:' . $suratDbPath);
    $suratDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create tables
    $suratDb->exec("CREATE TABLE IF NOT EXISTS surat_keterangan (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nomor_surat TEXT UNIQUE NOT NULL,
        tanggal_surat DATE NOT NULL,
        nama_warga TEXT NOT NULL,
        nik TEXT NOT NULL,
        tempat_lahir TEXT NOT NULL,
        tanggal_lahir DATE NOT NULL,
        jenis_kelamin TEXT NOT NULL,
        alamat TEXT NOT NULL,
        status_rumah TEXT NOT NULL,
        nomor_blok TEXT NOT NULL,
        keperluan TEXT NOT NULL,
        qr_data TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        created_by TEXT,
        downloaded BOOLEAN DEFAULT 0,
        downloaded_at DATETIME,
        whatsapp_sent BOOLEAN DEFAULT 0,
        whatsapp_sent_at DATETIME,
        validated BOOLEAN DEFAULT 0,
        validated_by TEXT,
        validated_at DATETIME
    )");
    
    $suratDb->exec("CREATE TABLE IF NOT EXISTS surat_counter (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        year INTEGER NOT NULL,
        month INTEGER NOT NULL,
        counter INTEGER DEFAULT 1,
        UNIQUE(year, month)
    )");
    
    $suratDb->exec("CREATE TABLE IF NOT EXISTS surat_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        surat_id INTEGER,
        action TEXT NOT NULL,
        description TEXT,
        user_ip TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (surat_id) REFERENCES surat_keterangan(id)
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