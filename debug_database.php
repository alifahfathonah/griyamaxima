<?php
// debug_database.php - Database Debug Tool
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Debug - Griya Maxima</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; }
        .section { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { border-left: 5px solid #4CAF50; background: #f0fff0; }
        .error { border-left: 5px solid #f44336; background: #fff0f0; }
        .warning { border-left: 5px solid #ff9800; background: #fff8e1; }
        .info { border-left: 5px solid #2196F3; background: #f0f8ff; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
        .code { font-family: monospace; background: #f8f9fa; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Debug Tool - Griya Maxima Permai</h1>
        
        <?php
        // Configuration
        $dbPath = __DIR__ . '/griya_maxima.db';
        
        echo "<div class='section info'>";
        echo "<h3>📋 System Information</h3>";
        echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";
        echo "<p><strong>Database Path:</strong> " . $dbPath . "</p>";
        echo "<p><strong>Database Exists:</strong> " . (file_exists($dbPath) ? '✅ Yes' : '❌ No') . "</p>";
        echo "<p><strong>Current Directory:</strong> " . __DIR__ . "</p>";
        echo "<p><strong>Web Directory:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
        echo "</div>";
        
        try {
            // Test 1: Database Connection
            echo "<div class='section'>";
            echo "<h3>1. 🔌 Database Connection Test</h3>";
            
            if (!extension_loaded('pdo_sqlite')) {
                echo "<div class='error'>❌ SQLite PDO extension not loaded!</div>";
            } else {
                echo "<div class='success'>✅ SQLite PDO extension loaded</div>";
                
                // Create/Connect to database
                $pdo = new PDO('sqlite:' . $dbPath);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                echo "<div class='success'>✅ Database connection successful</div>";
                
                // Check database file permissions
                if (file_exists($dbPath)) {
                    $perms = substr(sprintf('%o', fileperms($dbPath)), -4);
                    echo "<p><strong>Database Permissions:</strong> " . $perms . "</p>";
                }
            }
            echo "</div>";
            
            // Test 2: Table Structure
            echo "<div class='section'>";
            echo "<h3>2. 🗂️ Table Structure Check</h3>";
            
            // Check if table exists
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='pendaftaran_warga'");
            $table = $stmt->fetch();
            
            if (!$table) {
                echo "<div class='warning'>⚠️ Table 'pendaftaran_warga' does not exist. Creating...</div>";
                
                // Create table
                $createSQL = "CREATE TABLE IF NOT EXISTS pendaftaran_warga (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    nama_lengkap TEXT,
                    nik TEXT,
                    tempat_lahir TEXT,
                    tanggal_lahir TEXT,
                    jenis_kelamin TEXT,
                    status_perkawinan TEXT,
                    pekerjaan TEXT,
                    no_whatsapp TEXT,
                    email TEXT,
                    blok TEXT,
                    nomor_rumah TEXT,
                    status_kepemilikan TEXT,
                    jumlah_keluarga INTEGER,
                    link_ktp TEXT,
                    link_kk TEXT,
                    link_kepemilikan TEXT,
                    link_foto TEXT,
                    signature_data TEXT,
                    nama_terang TEXT,
                    tanggal_ttd TEXT,
                    pernyataan TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )";
                
                $pdo->exec($createSQL);
                echo "<div class='success'>✅ Table created successfully</div>";
            } else {
                echo "<div class='success'>✅ Table 'pendaftaran_warga' exists</div>";
            }
            
            // Show table structure
            $stmt = $pdo->query("PRAGMA table_info(pendaftaran_warga)");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($columns) {
                echo "<h4>Table Structure:</h4>";
                echo "<table>";
                echo "<tr><th>Column</th><th>Type</th><th>Not Null</th><th>Default</th></tr>";
                foreach ($columns as $col) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($col['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($col['type']) . "</td>";
                    echo "<td>" . ($col['notnull'] ? 'Yes' : 'No') . "</td>";
                    echo "<td>" . htmlspecialchars($col['dflt_value'] ?? '') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
            echo "</div>";
            
            // Test 3: Data Check
            echo "<div class='section'>";
            echo "<h3>3. 📊 Current Data</h3>";
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM pendaftaran_warga");
            $count = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p><strong>Total Records:</strong> " . $count['total'] . "</p>";
            
            if ($count['total'] > 0) {
                // Show recent records
                $stmt = $pdo->query("SELECT * FROM pendaftaran_warga ORDER BY id DESC LIMIT 5");
                $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "<h4>Recent Records:</h4>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Nama</th><th>NIK</th><th>WhatsApp</th><th>Created At</th></tr>";
                foreach ($records as $record) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($record['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($record['nama_lengkap']) . "</td>";
                    echo "<td>" . htmlspecialchars($record['nik']) . "</td>";
                    echo "<td>" . htmlspecialchars($record['no_whatsapp']) . "</td>";
                    echo "<td>" . htmlspecialchars($record['created_at']) . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<div class='warning'>⚠️ No data found in database</div>";
            }
            echo "</div>";
            
            // Test 4: Test Insert
            echo "<div class='section'>";
            echo "<h3>4. ✅ Test Data Insert</h3>";
            
            if (isset($_POST['test_insert'])) {
                try {
                    $testData = [
                        'Test User ' . date('H:i:s'),
                        '1234567890123456',
                        'Test City',
                        date('Y-m-d'),
                        'L',
                        'belum',
                        'Test Job',
                        '08123456789',
                        'test@example.com',
                        'A',
                        '1',
                        'milik',
                        1,
                        'https://drive.google.com/test1',
                        'https://drive.google.com/test2',
                        'https://drive.google.com/test3',
                        'https://drive.google.com/test4',
                        'data:image/png;base64,test',
                        'Test Signature',
                        date('Y-m-d'),
                        'test,data'
                    ];
                    
                    $sql = "INSERT INTO pendaftaran_warga (
                        nama_lengkap, nik, tempat_lahir, tanggal_lahir, jenis_kelamin,
                        status_perkawinan, pekerjaan, no_whatsapp, email, blok, nomor_rumah,
                        status_kepemilikan, jumlah_keluarga, link_ktp, link_kk, link_kepemilikan,
                        link_foto, signature_data, nama_terang, tanggal_ttd, pernyataan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    
                    $stmt = $pdo->prepare($sql);
                    $result = $stmt->execute($testData);
                    
                    if ($result) {
                        $lastId = $pdo->lastInsertId();
                        echo "<div class='success'>✅ Test insert successful! New ID: " . $lastId . "</div>";
                    } else {
                        echo "<div class='error'>❌ Test insert failed</div>";
                    }
                } catch (Exception $e) {
                    echo "<div class='error'>❌ Test insert error: " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            } else {
                echo "<form method='post'>";
                echo "<button type='submit' name='test_insert'>Test Insert Data</button>";
                echo "</form>";
                echo "<p><em>Click button above to test database insert functionality</em></p>";
            }
            echo "</div>";
            
            // Test 5: submit_form.php Check
            echo "<div class='section'>";
            echo "<h3>5. 📄 Backend File Check</h3>";
            
            $submitFile = __DIR__ . '/submit_form.php';
            if (file_exists($submitFile)) {
                echo "<div class='success'>✅ submit_form.php exists</div>";
                echo "<p><strong>File Size:</strong> " . filesize($submitFile) . " bytes</p>";
                echo "<p><strong>Last Modified:</strong> " . date('Y-m-d H:i:s', filemtime($submitFile)) . "</p>";
                
                // Check if file is readable
                if (is_readable($submitFile)) {
                    echo "<div class='success'>✅ submit_form.php is readable</div>";
                } else {
                    echo "<div class='error'>❌ submit_form.php is not readable</div>";
                }
            } else {
                echo "<div class='error'>❌ submit_form.php not found</div>";
                echo "<div class='warning'>";
                echo "<h4>⚠️ Missing Backend File</h4>";
                echo "<p>The submit_form.php file is missing. This is why data is not being saved to database.</p>";
                echo "<p><strong>Solution:</strong> Create submit_form.php file with proper database code.</p>";
                echo "</div>";
            }
            echo "</div>";
            
            // Debug Log Check
            echo "<div class='section'>";
            echo "<h3>6. 📝 Debug Logs</h3>";
            
            $logFile = __DIR__ . '/debug.log';
            if (file_exists($logFile)) {
                echo "<div class='success'>✅ Debug log exists</div>";
                $logContent = file_get_contents($logFile);
                echo "<h4>Recent Log Entries:</h4>";
                echo "<pre>" . htmlspecialchars(substr($logContent, -2000)) . "</pre>";
                
                if (isset($_POST['clear_log'])) {
                    file_put_contents($logFile, '');
                    echo "<div class='success'>✅ Log cleared</div>";
                    header('Refresh: 1');
                }
                
                echo "<form method='post' style='margin-top: 10px;'>";
                echo "<button type='submit' name='clear_log'>Clear Log</button>";
                echo "</form>";
            } else {
                echo "<div class='warning'>⚠️ No debug log found</div>";
            }
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='section error'>";
            echo "<h3>❌ Critical Error</h3>";
            echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
            echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
            echo "</div>";
        }
        ?>
        
        <div class="section info">
            <h3>🛠️ Quick Fixes</h3>
            <p><strong>If data is not saving:</strong></p>
            <ol>
                <li>Make sure <span class="code">submit_form.php</span> exists and is working</li>
                <li>Check file permissions (should be 644 or 755)</li>
                <li>Verify database path is correct</li>
                <li>Test with the insert button above</li>
                <li>Check debug logs for errors</li>
            </ol>
            
            <p><strong>Common Issues:</strong></p>
            <ul>
                <li><strong>File not found:</strong> Upload submit_form.php to correct directory</li>
                <li><strong>Permission denied:</strong> Set proper file permissions</li>
                <li><strong>SQLite not enabled:</strong> Contact hosting support</li>
                <li><strong>Database locked:</strong> Check file permissions and ownership</li>
            </ul>
        </div>
        
        <div class="section warning">
            <h3>📞 Need Help?</h3>
            <p>If issues persist:</p>
            <ol>
                <li>Take screenshot of this debug page</li>
                <li>Check your website's error logs</li>
                <li>Contact your hosting provider for SQLite support</li>
                <li>Consider using alternative solutions (Google Forms, etc.)</li>
            </ol>
        </div>
    </div>
</body>
</html>