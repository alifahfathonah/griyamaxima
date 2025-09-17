<?php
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
    $kartuDb = new PDO('sqlite:griya_maxima_kartu_digital.db');
    
    $pendaftaranDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $kartuDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create kartu digital table if not exists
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
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (nik) REFERENCES pendaftaran_warga(nik)
    )");

    // Create sequence table for registration numbers
    $kartuDb->exec("CREATE TABLE IF NOT EXISTS kartu_sequence (
        year_month TEXT PRIMARY KEY,
        counter INTEGER DEFAULT 0
    )");

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    if ($method === 'GET' && $action === 'search') {
        // Search for resident by NIK
        handleSearchResident($_GET['nik'] ?? '', $pendaftaranDb);
        
    } elseif ($method === 'GET' && $action === 'check_existing') {
        // Check if card already exists for NIK
        handleCheckExisting($_GET['nik'] ?? '', $kartuDb);
        
    } elseif ($method === 'POST' && $action === 'generate') {
        // Generate new card
        handleGenerateCard($pendaftaranDb, $kartuDb);
        
    } elseif ($method === 'POST' && $action === 'regenerate') {
        // Regenerate existing card
        handleRegenerateCard($kartuDb);
        
    } elseif ($method === 'GET' && $action === 'get_card') {
        // Get existing card data
        handleGetCard($_GET['nik'] ?? '', $kartuDb);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function handleSearchResident($nik, $pendaftaranDb) {
    if (empty($nik) || strlen($nik) !== 16) {
        echo json_encode(['success' => false, 'message' => 'NIK harus 16 digit']);
        return;
    }

    try {
        $stmt = $pendaftaranDb->prepare("SELECT * FROM pendaftaran_warga WHERE nik = ?");
        $stmt->execute([$nik]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            // Format data for frontend
            $responseData = [
                'nik' => $data['nik'],
                'nama' => $data['nama_lengkap'],
                'blok' => $data['blok'],
                'nomorRumah' => $data['nomor_rumah'],
                'whatsapp' => $data['no_whatsapp'],
                'email' => $data['email'] ?? '',
                'tanggalDaftar' => $data['created_at']
            ];
            
            echo json_encode(['success' => true, 'data' => $responseData]);
        } else {
            echo json_encode(['success' => false, 'message' => 'NIK tidak ditemukan dalam database']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleCheckExisting($nik, $kartuDb) {
    if (empty($nik)) {
        echo json_encode(['success' => false, 'message' => 'NIK tidak boleh kosong']);
        return;
    }

    try {
        $stmt = $kartuDb->prepare("SELECT * FROM kartu_digital WHERE nik = ? AND status = 'active' ORDER BY generated_at DESC LIMIT 1");
        $stmt->execute([$nik]);
        $existingCard = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingCard) {
            echo json_encode([
                'success' => true, 
                'exists' => true,
                'data' => [
                    'nomor_registrasi' => $existingCard['nomor_registrasi'],
                    'generated_at' => $existingCard['generated_at']
                ]
            ]);
        } else {
            echo json_encode(['success' => true, 'exists' => false]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleGenerateCard($pendaftaranDb, $kartuDb) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['nik'])) {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
        return;
    }

    $nik = $input['nik'];
    $foto_base64 = $input['foto_base64'] ?? '';
    $qr_data = $input['qr_data'] ?? '';

    try {
        // Verify resident exists
        $stmt = $pendaftaranDb->prepare("SELECT * FROM pendaftaran_warga WHERE nik = ?");
        $stmt->execute([$nik]);
        $wargaData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$wargaData) {
            echo json_encode(['success' => false, 'message' => 'Data warga tidak ditemukan']);
            return;
        }

        // Generate registration number
        $regNumber = generateRegistrationNumber($kartuDb);

        // Start transaction
        $kartuDb->beginTransaction();

        try {
            // Deactivate previous cards for this NIK
            $stmt = $kartuDb->prepare("UPDATE kartu_digital SET status = 'inactive', updated_at = CURRENT_TIMESTAMP WHERE nik = ?");
            $stmt->execute([$nik]);

            // Insert new card
            $stmt = $kartuDb->prepare("INSERT INTO kartu_digital 
                (nomor_registrasi, nik, nama_lengkap, blok, nomor_rumah, no_whatsapp, foto_base64, qr_data, generated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
            
            $stmt->execute([
                $regNumber,
                $nik,
                $wargaData['nama_lengkap'],
                $wargaData['blok'],
                $wargaData['nomor_rumah'],
                $wargaData['no_whatsapp'],
                $foto_base64,
                $qr_data
            ]);

            $kartuDb->commit();

            echo json_encode([
                'success' => true, 
                'message' => 'Kartu berhasil dibuat',
                'nomor_registrasi' => $regNumber
            ]);

        } catch (Exception $e) {
            $kartuDb->rollback();
            throw $e;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleRegenerateCard($kartuDb) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['nik'])) {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
        return;
    }

    $nik = $input['nik'];
    $foto_base64 = $input['foto_base64'] ?? '';
    $qr_data = $input['qr_data'] ?? '';

    try {
        // Get existing card
        $stmt = $kartuDb->prepare("SELECT * FROM kartu_digital WHERE nik = ? AND status = 'active' ORDER BY generated_at DESC LIMIT 1");
        $stmt->execute([$nik]);
        $existingCard = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existingCard) {
            echo json_encode(['success' => false, 'message' => 'Kartu tidak ditemukan']);
            return;
        }

        // Update existing card
        $stmt = $kartuDb->prepare("UPDATE kartu_digital 
            SET foto_base64 = ?, qr_data = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ?");
        
        $stmt->execute([$foto_base64, $qr_data, $existingCard['id']]);

        echo json_encode([
            'success' => true, 
            'message' => 'Kartu berhasil di-generate ulang',
            'nomor_registrasi' => $existingCard['nomor_registrasi']
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function handleGetCard($nik, $kartuDb) {
    if (empty($nik)) {
        echo json_encode(['success' => false, 'message' => 'NIK tidak boleh kosong']);
        return;
    }

    try {
        $stmt = $kartuDb->prepare("SELECT * FROM kartu_digital WHERE nik = ? AND status = 'active' ORDER BY generated_at DESC LIMIT 1");
        $stmt->execute([$nik]);
        $cardData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cardData) {
            echo json_encode([
                'success' => true,
                'data' => $cardData
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Kartu tidak ditemukan']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function generateRegistrationNumber($kartuDb) {
    $yearMonth = date('Ym');
    
    try {
        // Get or create counter for this month
        $stmt = $kartuDb->prepare("SELECT counter FROM kartu_sequence WHERE year_month = ?");
        $stmt->execute([$yearMonth]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $counter = $result['counter'] + 1;
            $stmt = $kartuDb->prepare("UPDATE kartu_sequence SET counter = ? WHERE year_month = ?");
            $stmt->execute([$counter, $yearMonth]);
        } else {
            $counter = 1;
            $stmt = $kartuDb->prepare("INSERT INTO kartu_sequence (year_month, counter) VALUES (?, ?)");
            $stmt->execute([$yearMonth, $counter]);
        }
        
        return $yearMonth . sprintf('%03d', $counter);
        
    } catch (Exception $e) {
        // Fallback to simple timestamp-based number
        return $yearMonth . sprintf('%03d', rand(1, 999));
    }
}
?>