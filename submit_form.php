<?php
// submit_form.php - Working Database Integration
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 1 for debugging, 0 for production

// Logging function
function logMessage($message) {
    $logFile = __DIR__ . '/form_submissions.log';
    $timestamp = date('[Y-m-d H:i:s] ');
    file_put_contents($logFile, $timestamp . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}

try {
    logMessage("=== FORM SUBMISSION STARTED ===");
    logMessage("Request Method: " . $_SERVER['REQUEST_METHOD']);
    logMessage("POST Data: " . json_encode($_POST));
    
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Only POST method allowed');
    }
    
    // Check if we have data
    if (empty($_POST)) {
        throw new Exception('No POST data received');
    }
    
    // Database setup - SQLite (no configuration needed)
    $databasePath = __DIR__ . '/griya_maxima_pendaftaran.db';
    logMessage("Database path: " . $databasePath);
    
    // Create PDO connection
    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    logMessage("Database connection established");
    
    // Create table if not exists
    $createTableSQL = "CREATE TABLE IF NOT EXISTS pendaftaran_warga (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nama_lengkap TEXT NOT NULL,
        nik TEXT NOT NULL,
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
        ip_address TEXT,
        user_agent TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($createTableSQL);
    logMessage("Table verified/created successfully");
    
    // Collect and sanitize data
    $data = [
        'nama_lengkap' => trim($_POST['nama_lengkap'] ?? ''),
        'nik' => trim($_POST['nik'] ?? ''),
        'tempat_lahir' => trim($_POST['tempat_lahir'] ?? ''),
        'tanggal_lahir' => $_POST['tanggal_lahir'] ?? '',
        'jenis_kelamin' => $_POST['jenis_kelamin'] ?? '',
        'status_perkawinan' => $_POST['status_perkawinan'] ?? '',
        'pekerjaan' => trim($_POST['pekerjaan'] ?? ''),
        'no_whatsapp' => trim($_POST['no_whatsapp'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'blok' => trim($_POST['blok'] ?? ''),
        'nomor_rumah' => trim($_POST['nomor_rumah'] ?? ''),
        'status_kepemilikan' => $_POST['status_kepemilikan'] ?? '',
        'jumlah_keluarga' => (int)($_POST['jumlah_keluarga'] ?? 0),
        'link_ktp' => trim($_POST['link_ktp'] ?? ''),
        'link_kk' => trim($_POST['link_kk'] ?? ''),
        'link_kepemilikan' => trim($_POST['link_kepemilikan'] ?? ''),
        'link_foto' => trim($_POST['link_foto'] ?? ''),
        'signature_data' => $_POST['signature'] ?? '',
        'nama_terang' => trim($_POST['nama_terang'] ?? ''),
        'tanggal_ttd' => $_POST['tanggal_ttd'] ?? '',
        'pernyataan' => $_POST['pernyataan'] ?? '',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
    ];
    
    logMessage("Data collected: " . json_encode($data, JSON_UNESCAPED_UNICODE));
    
    // Basic validation
    $errors = [];
    if (empty($data['nama_lengkap'])) {
        $errors[] = 'Nama lengkap harus diisi';
    }
    if (empty($data['nik']) || !preg_match('/^\d{16}$/', $data['nik'])) {
        $errors[] = 'NIK harus 16 digit angka';
    }
    if (empty($data['no_whatsapp'])) {
        $errors[] = 'Nomor WhatsApp harus diisi';
    }
    
    if (!empty($errors)) {
        throw new Exception(implode(', ', $errors));
    }
    
    // Check for duplicate NIK
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran_warga WHERE nik = ?");
    $checkStmt->execute([$data['nik']]);
    $existingCount = $checkStmt->fetchColumn();
    
    if ($existingCount > 0) {
        logMessage("Duplicate NIK attempt: " . $data['nik']);
        throw new Exception('NIK ' . $data['nik'] . ' sudah terdaftar dalam sistem');
    }
    
    // Insert data into database
    $insertSQL = "INSERT INTO pendaftaran_warga (
        nama_lengkap, nik, tempat_lahir, tanggal_lahir, jenis_kelamin,
        status_perkawinan, pekerjaan, no_whatsapp, email, blok, nomor_rumah,
        status_kepemilikan, jumlah_keluarga, link_ktp, link_kk, link_kepemilikan,
        link_foto, signature_data, nama_terang, tanggal_ttd, pernyataan,
        ip_address, user_agent
    ) VALUES (
        :nama_lengkap, :nik, :tempat_lahir, :tanggal_lahir, :jenis_kelamin,
        :status_perkawinan, :pekerjaan, :no_whatsapp, :email, :blok, :nomor_rumah,
        :status_kepemilikan, :jumlah_keluarga, :link_ktp, :link_kk, :link_kepemilikan,
        :link_foto, :signature_data, :nama_terang, :tanggal_ttd, :pernyataan,
        :ip_address, :user_agent
    )";
    
    $stmt = $pdo->prepare($insertSQL);
    
    // Bind parameters
    foreach ($data as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    
    // Execute the insert
    $result = $stmt->execute();
    
    if ($result) {
        $insertId = $pdo->lastInsertId();
        logMessage("Data inserted successfully with ID: " . $insertId);
        
        // Verify the insert by reading the data back
        $verifyStmt = $pdo->prepare("SELECT * FROM pendaftaran_warga WHERE id = ?");
        $verifyStmt->execute([$insertId]);
        $savedData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($savedData) {
            logMessage("Data verification successful: " . json_encode($savedData, JSON_UNESCAPED_UNICODE));
            
            // Success response
            $response = [
                'success' => true,
                'message' => 'Pendaftaran berhasil disimpan ke database!',
                'id' => $insertId,
                'nama' => $data['nama_lengkap'],
                'nik' => $data['nik'],
                'timestamp' => date('Y-m-d H:i:s'),
                'database_file' => basename($databasePath)
            ];
            
            logMessage("Success response sent: " . json_encode($response));
            echo json_encode($response);
        } else {
            throw new Exception('Data tidak dapat diverifikasi setelah disimpan');
        }
        
    } else {
        throw new Exception('Gagal menyimpan data ke database');
    }
    
} catch (PDOException $e) {
    logMessage("Database error: " . $e->getMessage());
    $response = [
        'success' => false,
        'message' => 'Kesalahan database: ' . $e->getMessage(),
        'error_type' => 'database',
        'error_code' => $e->getCode()
    ];
    
    http_response_code(500);
    echo json_encode($response);
    
} catch (Exception $e) {
    logMessage("General error: " . $e->getMessage());
    $response = [
        'success' => false,
        'message' => $e->getMessage(),
        'error_type' => 'validation'
    ];
    
    http_response_code(400);
    echo json_encode($response);
    
} finally {
    logMessage("=== FORM SUBMISSION COMPLETED ===\n");
}

// Add some debug info at the end for troubleshooting
if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    echo "\n\n<!-- DEBUG INFO -->\n";
    echo "<!-- PHP Version: " . PHP_VERSION . " -->\n";
    echo "<!-- SQLite Available: " . (extension_loaded('pdo_sqlite') ? 'Yes' : 'No') . " -->\n";
    echo "<!-- Database Path: " . ($databasePath ?? 'Not set') . " -->\n";
    echo "<!-- POST Data Count: " . count($_POST) . " -->\n";
}
?>