<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    $dbPath = __DIR__ . '/griya_maxima_pendaftaran.db';

    if (!file_exists($dbPath)) {
        error_log("Database pendaftaran tidak ditemukan: " . $dbPath);
        throw new Exception("Database pendaftaran tidak ditemukan.");
    }

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $action = $_GET['action'] ?? '';

    if ($action === 'search_warga') {
        $namaInput = $_GET['nama'] ?? '';
        if (empty($namaInput)) {
            echo json_encode(['success' => false, 'message' => 'Nama warga tidak boleh kosong.']);
            exit;
        }

        // Menggunakan LIKE untuk pencarian parsial dan case-insensitive
        // Coba cari dengan nama_lengkap
        $stmt = $pdo->prepare("SELECT * FROM pendaftaran_warga WHERE nama_lengkap LIKE ? LIMIT 1");
        $stmt->execute(['%' . $namaInput . '%']);
        $wargaData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($wargaData) {
            // Mapping data dari database ke format yang diharapkan frontend
            // Sesuaikan nama kolom di sini agar sesuai dengan database Anda
            $response = [
                'success' => true,
                'data' => [
                    'nik' => $wargaData['nik'] ?? '',
                    'nama' => $wargaData['nama_lengkap'] ?? '', // Pastikan ini nama kolom yang benar
                    'tempatLahir' => $wargaData['tempat_lahir'] ?? '',
                    'tanggalLahir' => $wargaData['tanggal_lahir'] ?? '',
                    'jenisKelamin' => $wargaData['jenis_kelamin'] ?? '',
                    'alamat' => $wargaData['alamat_lengkap'] ?? $wargaData['alamat'] ?? '', // Coba 'alamat_lengkap' atau 'alamat'
                    'blok' => $wargaData['blok'] ?? '',
                    'nomorRumah' => $wargaData['nomor_rumah'] ?? '',
                    'statusKepemilikan' => $wargaData['status_kepemilikan'] ?? '' // 'Milik' atau 'Sewa'
                ]
            ];
            echo json_encode($response);
        } else {
            error_log("Warga dengan nama '" . $namaInput . "' tidak ditemukan di database.");
            echo json_encode(['success' => false, 'message' => 'Data warga tidak ditemukan. Pastikan nama lengkap atau sebagian nama sudah benar.']);
        }

    } elseif ($action === 'save_letter') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !isset($input['nik'], $input['keperluan'], $input['statusRumah'])) {
            echo json_encode(['success' => false, 'message' => 'Data surat tidak lengkap.']);
            exit;
        }

        $nik = $input['nik'];
        $keperluan = $input['keperluan'];
        $statusRumah = $input['statusRumah'];
        $tanggalSurat = date('Y-m-d'); // Tanggal surat adalah tanggal saat ini

        $pdo->beginTransaction();
        try {
            // 1. Generate Nomor Surat
            // Format: XXX/SKW/PP-GMTB/MM/YYYY
            $year = date('Y');
            $month = date('n'); // Numeric representation of a month (1-12)
            $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            $romanMonth = $romanMonths[$month - 1];

            // Dapatkan counter terakhir untuk tahun ini
            // Pastikan SUBSTR dan INSTR berfungsi dengan baik di SQLite untuk kolom nomor_surat
            $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTR(nomor_surat, 1, INSTR(nomor_surat, '/') - 1) AS INTEGER)) AS last_counter FROM surat_keterangan WHERE SUBSTR(nomor_surat, -4) = ?");
            $stmt->execute([$year]);
            $lastCounter = $stmt->fetchColumn();
            $newCounter = ($lastCounter ? $lastCounter : 0) + 1;
            $nomorSurat = sprintf("%03d/SKW/PP-GMTB/%s/%s", $newCounter, $romanMonth, $year);

            // 2. Simpan data surat ke tabel surat_keterangan
            // Pastikan tabel surat_keterangan ada di griya_maxima_pendaftaran.db
            // Jika belum ada, Anda bisa membuatnya dengan:
            // CREATE TABLE surat_keterangan (
            //     id INTEGER PRIMARY KEY AUTOINCREMENT,
            //     nomor_surat TEXT UNIQUE,
            //     nik_warga TEXT,
            //     keperluan TEXT,
            //     status_rumah TEXT,
            //     tanggal_surat DATE,
            //     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            //     FOREIGN KEY (nik_warga) REFERENCES pendaftaran_warga(nik)
            // );
            $stmt = $pdo->prepare("INSERT INTO surat_keterangan (nomor_surat, nik_warga, keperluan, status_rumah, tanggal_surat) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nomorSurat, $nik, $keperluan, $statusRumah, $tanggalSurat]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Surat berhasil disimpan.', 'nomorSurat' => $nomorSurat]);

        } catch (Exception $e) {
            $pdo->rollback();
            error_log("Gagal menyimpan surat: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan surat: ' . $e->getMessage()]);
        }

    } else {
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
    }

} catch (Exception $e) {
    error_log("Error API: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error API: ' . $e->getMessage()]);
}
?>