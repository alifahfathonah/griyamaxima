<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    // Database path - sesuaikan dengan lokasi database Anda
    $dbPath = __DIR__ . '/griya_maxima_pendaftaran.db';

    // Check if database file exists
    if (!file_exists($dbPath)) {
        throw new Exception("Database pendaftaran tidak ditemukan: " . $dbPath);
    }

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    if ($method === 'GET' && $action === 'search') {
        $nik = $_GET['nik'] ?? '';
        
        if (empty($nik) || strlen($nik) !== 16) {
            echo json_encode(['success' => false, 'message' => 'NIK harus 16 digit']);
            exit;
        }

        $data = null;
        // Coba cari di database pendaftaran_warga
        try {
            // Pastikan nama tabel adalah 'pendaftaran_warga' sesuai dengan database_admin.php
            $stmt = $pdo->prepare("SELECT * FROM pendaftaran_warga WHERE nik = ?");
            $stmt->execute([$nik]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Jika tabel pendaftaran_warga tidak ditemukan, ini akan tertangkap di sini
            echo json_encode(['success' => false, 'message' => 'Error saat mencari data: ' . $e->getMessage()]);
            exit;
        }

        if ($data) {
            // Format data untuk frontend, hanya menggunakan kolom dari pendaftaran_warga
            $responseData = [
                'nik' => $data['nik'] ?? null,
                'nama' => $data['nama_lengkap'] ?? null,
                'tempatLahir' => $data['tempat_lahir'] ?? null,
                'tanggalLahir' => $data['tanggal_lahir'] ?? null,
                'jenisKelamin' => $data['jenis_kelamin'] ?? null,
                'statusPerkawinan' => $data['status_perkawinan'] ?? null,
                'pekerjaan' => $data['pekerjaan'] ?? null,
                'whatsapp' => $data['no_whatsapp'] ?? null,
                'email' => $data['email'] ?? null,
                'blok' => $data['blok'] ?? null,
                'nomorRumah' => $data['nomor_rumah'] ?? null,
                'statusKepemilikan' => $data['status_kepemilikan'] ?? null,
                'jumlahKeluarga' => $data['jumlah_keluarga'] ?? null,
                'tanggalDaftar' => $data['created_at'] ?? null,
                'linkKTP' => $data['link_ktp'] ?? null,
                'linkKK' => $data['link_kk'] ?? null,
                'linkDokumen' => $data['link_kepemilikan'] ?? null,
                'linkFoto' => $data['link_foto'] ?? null
            ];
            
            echo json_encode(['success' => true, 'data' => $responseData]);
        } else {
            echo json_encode(['success' => false, 'message' => 'NIK tidak ditemukan dalam database pendaftaran.']);
        }

    } elseif ($method === 'POST' && $action === 'update') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['nik'])) {
            echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
            exit;
        }

        $nik = $input['nik'];
        $updateData = $input['data'];
        $signature = $input['signature'] ?? '';
        $alasanPerubahan = $input['alasanPerubahan'] ?? '';
        $changedFields = $input['changedFields'] ?? [];

        // Start transaction
        $pdo->beginTransaction();

        try {
            $inPendaftaran = false;

            // Check if record exists in pendaftaran_warga
            $stmt = $pdo->prepare("SELECT id FROM pendaftaran_warga WHERE nik = ?");
            $stmt->execute([$nik]);
            $inPendaftaran = $stmt->fetch();
            
            if (!$inPendaftaran) {
                throw new Exception("NIK tidak ditemukan di database pendaftaran untuk diperbarui.");
            }

            // Update pendaftaran_warga database
            $updateFields = [];
            $updateValues = [];

            // Kolom-kolom yang mungkin ada di pendaftaran_warga
            if (isset($updateData['jenisKelamin'])) { $updateFields[] = "jenis_kelamin = ?"; $updateValues[] = $updateData['jenisKelamin']; }
            if (isset($updateData['statusPerkawinan'])) { $updateFields[] = "status_perkawinan = ?"; $updateValues[] = $updateData['statusPerkawinan']; }
            if (isset($updateData['pekerjaan'])) { $updateFields[] = "pekerjaan = ?"; $updateValues[] = $updateData['pekerjaan']; }
            if (isset($updateData['whatsapp'])) { $updateFields[] = "no_whatsapp = ?"; $updateValues[] = $updateData['whatsapp']; }
            if (isset($updateData['email'])) { $updateFields[] = "email = ?"; $updateValues[] = $updateData['email']; }
            if (isset($updateData['blok'])) { $updateFields[] = "blok = ?"; $updateValues[] = $updateData['blok']; }
            if (isset($updateData['nomorRumah'])) { $updateFields[] = "nomor_rumah = ?"; $updateValues[] = $updateData['nomorRumah']; }
            if (isset($updateData['statusKepemilikan'])) { $updateFields[] = "status_kepemilikan = ?"; $updateValues[] = $updateData['statusKepemilikan']; }
            if (isset($updateData['jumlahKeluarga'])) { $updateFields[] = "jumlah_keluarga = ?"; $updateValues[] = $updateData['jumlahKeluarga']; }
            if (isset($updateData['linkKTP'])) { $updateFields[] = "link_ktp = ?"; $updateValues[] = $updateData['linkKTP']; }
            if (isset($updateData['linkKK'])) { $updateFields[] = "link_kk = ?"; $updateValues[] = $updateData['linkKK']; }
            if (isset($updateData['linkDokumen'])) { $updateFields[] = "link_kepemilikan = ?"; $updateValues[] = $updateData['linkDokumen']; }
            if (isset($updateData['linkFoto'])) { $updateFields[] = "link_foto = ?"; $updateValues[] = $updateData['linkFoto']; }

            $updateFields[] = "updated_at = ?";
            $updateValues[] = date('Y-m-d H:i:s');

            if (!empty($updateFields)) {
                $updateValues[] = $nik;
                $sql = "UPDATE pendaftaran_warga SET " . implode(", ", $updateFields) . " WHERE nik = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($updateValues);
            }

            // Log perubahan ke tabel audit (jika ada)
            // Karena hanya ada satu DB, kita bisa membuat tabel log di DB yang sama
            try {
                $logData = [
                    'nik' => $nik,
                    'changed_fields' => implode(',', $changedFields),
                    'reason' => $alasanPerubahan,
                    'signature_data' => $signature,
                    'updated_by' => 'self_service',
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                // Buat tabel update_log jika belum ada di griya_maxima_pendaftaran.db
                $pdo->exec("CREATE TABLE IF NOT EXISTS update_log (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    nik TEXT,
                    changed_fields TEXT,
                    reason TEXT,
                    signature_data TEXT,
                    updated_by TEXT,
                    updated_at DATETIME
                )");

                $stmt = $pdo->prepare("INSERT INTO update_log (nik, changed_fields, reason, signature_data, updated_by, updated_at) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$logData['nik'], $logData['changed_fields'], $logData['reason'], $logData['signature_data'], $logData['updated_by'], $logData['updated_at']]);
            } catch (Exception $e) {
                error_log("Failed to log update in griya_maxima_pendaftaran.db: " . $e->getMessage());
            }

            // Commit transaction
            $pdo->commit();

            echo json_encode([
                'success' => true, 
                'message' => 'Data berhasil diperbarui',
                'updatedFields' => count($changedFields)
            ]);

        } catch (Exception $e) {
            $pdo->rollback();
            echo json_encode(['success' => false, 'message' => 'Error saat memperbarui data: ' . $e->getMessage()]);
        }

    } else {
        echo json_encode(['success' => false, 'message' => 'Method tidak didukung']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>