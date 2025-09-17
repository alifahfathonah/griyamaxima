<?php
// log_reader.php - Read logs and diagnose database issues
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Log Reader & Database Fix - Griya Maxima</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; }
        .section { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .error { border-left: 5px solid #f44336; background: #fff0f0; }
        .success { border-left: 5px solid #4CAF50; background: #f0fff0; }
        .warning { border-left: 5px solid #ff9800; background: #fff8e1; }
        .info { border-left: 5px solid #2196F3; background: #f0f8ff; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; max-height: 400px; overflow-y: auto; font-size: 12px; border: 1px solid #ddd; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
        .highlight { background: #ffff00; padding: 2px 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Log Reader & Database Diagnosis</h1>
        
        <?php
        // Check for log files
        $logFiles = [
            'form_submissions.log' => __DIR__ . '/form_submissions.log',
            'debug.log' => __DIR__ . '/debug.log',
            'error.log' => __DIR__ . '/error.log',
            'php_errors.log' => __DIR__ . '/php_errors.log'
        ];
        
        echo "<div class='section info'>";
        echo "<h3>📂 Available Log Files</h3>";
        foreach ($logFiles as $name => $path) {
            if (file_exists($path)) {
                $size = filesize($path);
                $modified = date('Y-m-d H:i:s', filemtime($path));
                echo "<p>✅ <strong>$name</strong> - {$size} bytes - Modified: $modified</p>";
            } else {
                echo "<p>❌ <strong>$name</strong> - Not found</p>";
            }
        }
        echo "</div>";
        
        // Read and display log contents
        foreach ($logFiles as $name => $path) {
            if (file_exists($path) && filesize($path) > 0) {
                echo "<div class='section'>";
                echo "<h3>📝 Contents of $name</h3>";
                
                $content = file_get_contents($path);
                $lines = explode("\n", $content);
                $recentLines = array_slice($lines, -50); // Last 50 lines
                
                echo "<p><strong>Total lines:</strong> " . count($lines) . " | <strong>Showing last:</strong> " . count($recentLines) . " lines</p>";
                
                // Highlight errors and important info
                $displayContent = implode("\n", $recentLines);
                $displayContent = htmlspecialchars($displayContent);
                
                // Highlight important patterns
                $patterns = [
                    '/ERROR|Error|error/' => '<span class="highlight" style="background: #ffcdd2;">$0</span>',
                    '/SUCCESS|Success|success/' => '<span class="highlight" style="background: #c8e6c9;">$0</span>',
                    '/WARNING|Warning|warning/' => '<span class="highlight" style="background: #fff3e0;">$0</span>',
                    '/Database|database|SQL|sql/' => '<span class="highlight" style="background: #e1f5fe;">$0</span>',
                    '/FORM SUBMISSION STARTED/' => '<span class="highlight" style="background: #f3e5f5;">$0</span>',
                    '/Data inserted successfully/' => '<span class="highlight" style="background: #e8f5e8;">$0</span>'
                ];
                
                foreach ($patterns as $pattern => $replacement) {
                    $displayContent = preg_replace($pattern, $replacement, $displayContent);
                }
                
                echo "<pre>$displayContent</pre>";
                echo "</div>";
            }
        }
        
        // Database diagnostics
        echo "<div class='section'>";
        echo "<h3>🔍 Database Diagnostics</h3>";
        
        try {
            // Check SQLite extension
            if (!extension_loaded('pdo_sqlite')) {
                echo "<div class='error'>❌ SQLite PDO extension NOT loaded!</div>";
            } else {
                echo "<div class='success'>✅ SQLite PDO extension loaded</div>";
            }
            
            // Check database files
            $dbFiles = [
                'griya_maxima.db',
                'griya_maxima_pendaftaran.db'
            ];
            
            foreach ($dbFiles as $dbFile) {
                $dbPath = __DIR__ . '/' . $dbFile;
                if (file_exists($dbPath)) {
                    echo "<div class='success'>✅ Database file found: $dbFile (" . filesize($dbPath) . " bytes)</div>";
                    
                    // Try to connect and check
                    try {
                        $pdo = new PDO('sqlite:' . $dbPath);
                        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                        
                        // Check tables
                        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'");
                        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        
                        if (in_array('pendaftaran_warga', $tables)) {
                            echo "<div class='success'>✅ Table 'pendaftaran_warga' exists</div>";
                            
                            // Check record count
                            $stmt = $pdo->query("SELECT COUNT(*) as total FROM pendaftaran_warga");
                            $count = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo "<p><strong>Total records:</strong> " . $count['total'] . "</p>";
                            
                            // Show recent records
                            if ($count['total'] > 0) {
                                $stmt = $pdo->query("SELECT id, nama_lengkap, nik, created_at FROM pendaftaran_warga ORDER BY id DESC LIMIT 10");
                                $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                echo "<h4>Recent Records:</h4>";
                                echo "<table>";
                                echo "<tr><th>ID</th><th>Nama</th><th>NIK</th><th>Created At</th></tr>";
                                foreach ($records as $record) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($record['id']) . "</td>";
                                    echo "<td>" . htmlspecialchars($record['nama_lengkap']) . "</td>";
                                    echo "<td>" . htmlspecialchars($record['nik']) . "</td>";
                                    echo "<td>" . htmlspecialchars($record['created_at']) . "</td>";
                                    echo "</tr>";
                                }
                                echo "</table>";
                            }
                            
                        } else {
                            echo "<div class='error'>❌ Table 'pendaftaran_warga' does NOT exist in $dbFile</div>";
                        }
                        
                    } catch (Exception $e) {
                        echo "<div class='error'>❌ Cannot connect to $dbFile: " . htmlspecialchars($e->getMessage()) . "</div>";
                    }
                    
                } else {
                    echo "<div class='warning'>⚠️ Database file NOT found: $dbFile</div>";
                }
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Database check failed: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        echo "</div>";
        
        // Test database write operation
        echo "<div class='section'>";
        echo "<h3>🧪 Test Database Write</h3>";
        
        if (isset($_POST['test_write'])) {
            try {
                $dbPath = __DIR__ . '/griya_maxima_pendaftaran.db';
                $pdo = new PDO('sqlite:' . $dbPath);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Create table
                $createSQL = "CREATE TABLE IF NOT EXISTS pendaftaran_warga (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    nama_lengkap TEXT NOT NULL,
                    nik TEXT NOT NULL,
                    tempat_lahir TEXT,
                    tanggal_lahir TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )";
                $pdo->exec($createSQL);
                
                // Insert test data
                $testName = 'Test User ' . date('H:i:s');
                $testNik = '1234567890' . substr(str_shuffle('0123456789'), 0, 6);
                
                $stmt = $pdo->prepare("INSERT INTO pendaftaran_warga (nama_lengkap, nik, tempat_lahir, tanggal_lahir) VALUES (?, ?, ?, ?)");
                $result = $stmt->execute([$testName, $testNik, 'Test City', date('Y-m-d')]);
                
                if ($result) {
                    $lastId = $pdo->lastInsertId();
                    echo "<div class='success'>✅ Test write SUCCESS! New record ID: $lastId</div>";
                    echo "<p><strong>Test data:</strong> $testName (NIK: $testNik)</p>";
                    
                    // Verify by reading it back
                    $stmt = $pdo->prepare("SELECT * FROM pendaftaran_warga WHERE id = ?");
                    $stmt->execute([$lastId]);
                    $record = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($record) {
                        echo "<div class='success'>✅ Data verification SUCCESS!</div>";
                        echo "<pre>" . htmlspecialchars(json_encode($record, JSON_PRETTY_PRINT)) . "</pre>";
                    } else {
                        echo "<div class='error'>❌ Data verification FAILED - Record not found after insert</div>";
                    }
                } else {
                    echo "<div class='error'>❌ Test write FAILED</div>";
                }
                
            } catch (Exception $e) {
                echo "<div class='error'>❌ Test write ERROR: " . htmlspecialchars($e->getMessage()) . "</div>";
                echo "<p><strong>Error details:</strong></p>";
                echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
            }
        } else {
            echo "<form method='post'>";
            echo "<button type='submit' name='test_write'>Run Database Write Test</button>";
            echo "</form>";
            echo "<p><em>This will create a test record to verify database write operations are working</em></p>";
        }
        echo "</div>";
        
        // Form data analysis from logs
        echo "<div class='section'>";
        echo "<h3>📊 Form Data Analysis</h3>";
        
        $submissionLog = __DIR__ . '/form_submissions.log';
        if (file_exists($submissionLog)) {
            $logContent = file_get_contents($submissionLog);
            
            // Count submissions
            $submissionStarts = substr_count($logContent, 'FORM SUBMISSION STARTED');
            $successfulInserts = substr_count($logContent, 'Data inserted successfully');
            $errors = substr_count($logContent, 'error');
            
            echo "<p><strong>Total submission attempts:</strong> $submissionStarts</p>";
            echo "<p><strong>Successful database inserts:</strong> $successfulInserts</p>";
            echo "<p><strong>Errors logged:</strong> $errors</p>";
            
            if ($submissionStarts > 0 && $successfulInserts === 0) {
                echo "<div class='error'>";
                echo "<h4>❌ PROBLEM IDENTIFIED</h4>";
                echo "<p>Forms are being submitted but NO data is being inserted into database.</p>";
                echo "<p>This indicates a database write permission or SQLite configuration issue.</p>";
                echo "</div>";
            }
            
        } else {
            echo "<p>No submission log found.</p>";
        }
        echo "</div>";
        
        // Quick fixes
        echo "<div class='section warning'>";
        echo "<h3>🔧 Common Fixes</h3>";
        echo "<ol>";
        echo "<li><strong>File Permissions:</strong> Ensure database directory is writable (755 or 777)</li>";
        echo "<li><strong>SQLite Extension:</strong> Contact hosting to ensure SQLite is enabled</li>";
        echo "<li><strong>Database Path:</strong> Check if database file is being created in correct location</li>";
        echo "<li><strong>PHP Errors:</strong> Enable error logging to see detailed PHP errors</li>";
        echo "<li><strong>Directory Permissions:</strong> Web server needs write access to create .db files</li>";
        echo "</ol>";
        echo "</div>";
        
        // Clear logs option
        if (!empty($_POST['clear_logs'])) {
            foreach ($logFiles as $name => $path) {
                if (file_exists($path)) {
                    file_put_contents($path, '');
                }
            }
            echo "<div class='success'>✅ All log files cleared</div>";
            echo "<script>setTimeout(() => location.reload(), 1000);</script>";
        }
        
        echo "<div class='section'>";
        echo "<h3>🧹 Maintenance</h3>";
        echo "<form method='post'>";
        echo "<button type='submit' name='clear_logs' onclick='return confirm(\"Clear all log files?\")'>Clear All Logs</button>";
        echo "</form>";
        echo "</div>";
        ?>
    </div>
</body>
</html>