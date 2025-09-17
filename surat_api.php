<?php
// surat_api.php - API endpoint untuk Surat Keterangan
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    // Database connections
    $pendaftaranDb = new PDO('sqlite:griya_maxima_pendaftaran.db');
    $suratDb = new PDO('sqlite:griya_maxima_surat.db');
    
    $pendaftaranDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $suratDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create surat table if not exists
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

    // Create counter table
    $suratDb->exec("CREATE TABLE IF NOT EXISTS surat_counter (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        year INTEGER NOT NULL,
        month INTEGER NOT NULL,
        counter INTEGER DEFAULT 1,
        UNIQUE(year, month)
    )");

    // Create log table
    $suratDb->exec("CREATE TABLE IF NOT EXISTS surat_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        surat_id INTEGER,
        action TEXT NOT NULL,
        description TEXT,
        user_ip TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (surat_id) REFERENCES surat_keterangan(id)
    )");

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    if ($method === 'GET' && $action === 'search') {
        // Search resident by name
        handleSearchResident($_GET['name'] ?? '', $pendaftaranDb);
        
    } elseif ($method === 'GET' && $action === 'generate_number') {
        // Generate letter number
        handleGenerateNumber($suratDb);
        
    } elseif ($method === 'POST' && $action === 'save') {
        // Save letter
        handleSaveLetter($suratDb);
        
    } elseif ($method === 'POST' && $action === 'update_download') {
        // Update download status
        handleUpdateStatus($suratDb, 'download');
        
    } elseif ($method === 'POST' && $action === 'update_whatsapp') {
        // Update WhatsApp status
        handleUpdateStatus($suratDb, 'whatsapp');
        
    } elseif ($method === 'GET' && $action === 'get_surat') {
        // Get letter data
        handleGetSurat($_GET['id'] ?? 0, $suratDb);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function handleSearchResident($name, $pendaftaranDb) {
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Nama harus diisi']);
        return;
    }

    try {
        $stmt = $pendaftaranDb->prepare("
            SELECT * FROM pendaftaran_warga 
            WHERE LOWER(nama_lengkap) LIKE LOWER(?)
            LIMIT 1
        ");
        $stmt->execute(['%' . $name . '%']);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            // Format alamat - Always use "Griya Maxima Permai"
            $alamat = "Griya Maxima Permai";
            
            // Format blok
            $blok_info = "";
            if (!empty($data['blok'])) {
                $blok_info = "Blok " . $data['blok'];
            }
            if (!empty($data['nomor_rumah'])) {
                $blok_info .= " No. " . $data['nomor_rumah'];
            }
            
            $response = [
                'success' => true,
                'data' => [
                    'id' => $data['id'],
                    'nama' => $data['nama_lengkap'],
                    'nik' => $data['nik'],
                    'tempat_lahir' => $data['tempat_lahir'] ?? '',
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? '',
                    'jenis_kelamin' => $data['jenis_kelamin'] ?? '',
                    'alamat' => $alamat,
                    'blok' => $blok_info,
                    'status_kepemilikan' => $data['status_kepemilikan'] ?? '',
                    'nomor_hp' => $data['no_whatsapp'] ?? '',
                    'email' => $data['email'] ?? ''
                ]
            ];
            
            echo json_encode($response);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data warga tidak ditemukan']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleGenerateNumber($suratDb) {
    try {
        $year = date('Y');
        $month = date('n');
        
        // Get or create counter
        $stmt = $suratDb->prepare("
            INSERT OR IGNORE INTO surat_counter (year, month, counter) 
            VALUES (?, ?, 1)
        ");
        $stmt->execute([$year, $month]);
        
        // Get current counter
        $stmt = $suratDb->prepare("
            SELECT counter FROM surat_counter 
            WHERE year = ? AND month = ?
        ");
        $stmt->execute([$year, $month]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $counter = $row['counter'];
        
        // Format nomor surat
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $romanMonth = $romanMonths[$month - 1];
        $nomorSurat = str_pad($counter, 3, '0', STR_PAD_LEFT) . '/SKW/PP-GMTB/' . $romanMonth . '/' . $year;
        
        echo json_encode([
            'success' => true,
            'nomor_surat' => $nomorSurat,
            'counter' => $counter
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleSaveLetter($suratDb) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Debug: Log the received input
    error_log("Received input: " . json_encode($input));
    
    if (!$input || !isset($input['data'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Data tidak valid. Input: ' . json_encode($input)
        ]);
        return;
    }

    $data = $input['data'];

    try {
        // Begin transaction
        $suratDb->beginTransaction();
        
        // Check if required fields exist
        $required_fields = ['nomor_surat', 'tanggal_surat', 'nama_warga', 'nik', 'keperluan'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                throw new Exception("Field $field is required but empty");
            }
        }
        
        // Insert surat data with proper handling of NULL values
        $stmt = $suratDb->prepare("
            INSERT INTO surat_keterangan (
                nomor_surat, tanggal_surat, nama_warga, nik, 
                tempat_lahir, tanggal_lahir, jenis_kelamin, alamat,
                status_rumah, nomor_blok, keperluan, qr_data, created_by
            ) VALUES (
                :nomor_surat, :tanggal_surat, :nama_warga, :nik,
                :tempat_lahir, :tanggal_lahir, :jenis_kelamin, :alamat,
                :status_rumah, :nomor_blok, :keperluan, :qr_data, :created_by
            )
        ");
        
        // Bind values with proper null handling
        $stmt->bindValue(':nomor_surat', $data['nomor_surat']);
        $stmt->bindValue(':tanggal_surat', $data['tanggal_surat']);
        $stmt->bindValue(':nama_warga', $data['nama_warga']);
        $stmt->bindValue(':nik', $data['nik']);
        $stmt->bindValue(':tempat_lahir', $data['tempat_lahir'] ?? '');
        $stmt->bindValue(':tanggal_lahir', $data['tanggal_lahir'] ?? '');
        $stmt->bindValue(':jenis_kelamin', $data['jenis_kelamin'] ?? '');
        $stmt->bindValue(':alamat', $data['alamat'] ?? 'Griya Maxima Permai');
        $stmt->bindValue(':status_rumah', $data['status_rumah'] ?? '');
        $stmt->bindValue(':nomor_blok', $data['nomor_blok'] ?? '');
        $stmt->bindValue(':keperluan', $data['keperluan']);
        $stmt->bindValue(':qr_data', json_encode($data['qr_data'] ?? []));
        $stmt->bindValue(':created_by', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        
        $result = $stmt->execute();
        
        if (!$result) {
            throw new Exception("Failed to execute insert statement");
        }
        
        $suratId = $suratDb->lastInsertRowID();
        
        if (!$suratId) {
            throw new Exception("Failed to get last insert ID");
        }
        
        // Update counter
        $year = date('Y', strtotime($data['tanggal_surat']));
        $month = date('n', strtotime($data['tanggal_surat']));
        
        $stmt = $suratDb->prepare("
            UPDATE surat_counter 
            SET counter = counter + 1 
            WHERE year = :year AND month = :month
        ");
        $stmt->bindValue(':year', $year, PDO::PARAM_INT);
        $stmt->bindValue(':month', $month, PDO::PARAM_INT);
        $stmt->execute();
        
        // Add log
        $stmt = $suratDb->prepare("
            INSERT INTO surat_log (surat_id, action, description, user_ip)
            VALUES (:surat_id, 'CREATE', 'Surat keterangan dibuat', :ip)
        ");
        $stmt->bindValue(':surat_id', $suratId, PDO::PARAM_INT);
        $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $stmt->execute();
        
        $suratDb->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Surat berhasil disimpan',
            'surat_id' => $suratId
        ]);
        
    } catch (Exception $e) {
        $suratDb->rollback();
        error_log("Error in handleSaveLetter: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Error: ' . $e->getMessage(),
            'debug' => [
                'error' => $e->getMessage(),
                'data_received' => $data
            ]
        ]);
    }
}

function handleUpdateStatus($suratDb, $type) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['surat_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID surat tidak valid']);
        return;
    }

    $suratId = $input['surat_id'];

    try {
        if ($type === 'download') {
            $stmt = $suratDb->prepare("
                UPDATE surat_keterangan 
                SET downloaded = 1, downloaded_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$suratId]);
            
            // Add log
            $stmt = $suratDb->prepare("
                INSERT INTO surat_log (surat_id, action, description, user_ip)
                VALUES (?, 'DOWNLOAD', 'Surat didownload', ?)
            ");
            $stmt->execute([$suratId, $_SERVER['REMOTE_ADDR']]);
            
        } elseif ($type === 'whatsapp') {
            $stmt = $suratDb->prepare("
                UPDATE surat_keterangan 
                SET whatsapp_sent = 1, whatsapp_sent_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$suratId]);
            
            // Add log
            $stmt = $suratDb->prepare("
                INSERT INTO surat_log (surat_id, action, description, user_ip)
                VALUES (?, 'WHATSAPP', 'Notifikasi WhatsApp dikirim', ?)
            ");
            $stmt->execute([$suratId, $_SERVER['REMOTE_ADDR']]);
        }
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleGetSurat($id, $suratDb) {
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
        return;
    }

    try {
        $stmt = $suratDb->prepare("SELECT * FROM surat_keterangan WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            echo json_encode([
                'success' => true,
                'data' => $data
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Surat tidak ditemukan'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}
?>