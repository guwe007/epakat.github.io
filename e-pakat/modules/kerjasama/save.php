<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $extend_id = isset($_POST['extend_id']) ? (int)$_POST['extend_id'] : 0;
    $registration_number = trim($_POST['registration_number']);
    $document_number = trim($_POST['document_number']);
    $title = trim($_POST['title']);
    $type = $_POST['type'];
    $status = $_POST['status'];
    $field = trim($_POST['field']);
    $reference_id = !empty($_POST['reference_id']) ? (int)$_POST['reference_id'] : null;
    $signing_date = !empty($_POST['signing_date']) ? $_POST['signing_date'] : null;
    $signing_location = trim($_POST['signing_location'] ?? '');
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $objectives = trim($_POST['objectives'] ?? '');
    $scope = trim($_POST['scope'] ?? '');
    $strategic_value = trim($_POST['strategic_value'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $user_id = $_SESSION['user_id'];

    try {
        if ($id > 0) {
            // Check previous status for workflow history
            $stmt = $pdo->prepare("SELECT status FROM cooperations WHERE id = ?");
            $stmt->execute([$id]);
            $old_data = $stmt->fetch();
            
            // Update cooperation
            $sql = "UPDATE cooperations SET 
                        registration_number=?, document_number=?, title=?, type=?, status=?, field=?, 
                        reference_id=?, signing_date=?, signing_location=?, start_date=?, end_date=?, 
                        objectives=?, scope=?, strategic_value=?, description=? 
                    WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $registration_number, $document_number, $title, $type, $status, $field,
                $reference_id, $signing_date, $signing_location, $start_date, $end_date,
                $objectives, $scope, $strategic_value, $description, $id
            ]);
            $cooperation_id = $id;

            if ($old_data && $old_data['status'] !== $status) {
                // Insert workflow history
                $stmt = $pdo->prepare("INSERT INTO workflow_histories (cooperation_id, status, notes, created_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$cooperation_id, $status, 'Status diubah ke ' . $status, $user_id]);
            }
            
            // log
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $logStmt->execute([$user_id, 'Edit', "Mengubah data kerja sama No: $registration_number"]);

        } else {
            // Insert cooperation
            $sql = "INSERT INTO cooperations (
                        registration_number, document_number, title, type, status, field, 
                        reference_id, signing_date, signing_location, start_date, end_date, 
                        objectives, scope, strategic_value, description, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $registration_number, $document_number, $title, $type, $status, $field,
                $reference_id, $signing_date, $signing_location, $start_date, $end_date,
                $objectives, $scope, $strategic_value, $description, $user_id
            ]);
            $cooperation_id = $pdo->lastInsertId();
            
            // Insert workflow history
            $note = $extend_id > 0 ? "Perpanjangan dari data ID #$extend_id" : "Data kerja sama baru dibuat";
            $stmt = $pdo->prepare("INSERT INTO workflow_histories (cooperation_id, status, notes, created_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$cooperation_id, $status, $note, $user_id]);

            // log
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $logStmt->execute([$user_id, 'Tambah', "Menambah kerja sama baru: $registration_number ($title)"]);
        }

        // Save Party 1 (Pihak Pertama)
        $party1_name = trim($_POST['party1_instance'] ?? 'Pemerintah Daerah');
        $stmtP1 = $pdo->prepare("INSERT INTO parties (instance_name, instance_type, official_name, position, address, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmtP1->execute([
            $party1_name,
            'Pemerintah',
            trim($_POST['party1_official'] ?? ''),
            trim($_POST['party1_position'] ?? ''),
            trim($_POST['party1_address'] ?? ''),
            trim($_POST['party1_phone'] ?? ''),
            trim($_POST['party1_email'] ?? '')
        ]);
        $party1_id = $pdo->lastInsertId();

        // Save Party 2 (Pihak Kedua)
        $party2_name = trim($_POST['party2_instance'] ?? '');
        $stmtP2 = $pdo->prepare("INSERT INTO parties (instance_name, instance_type, official_name, position, address, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmtP2->execute([
            $party2_name,
            'Mitra',
            trim($_POST['party2_official'] ?? ''),
            trim($_POST['party2_position'] ?? ''),
            trim($_POST['party2_address'] ?? ''),
            trim($_POST['party2_phone'] ?? ''),
            trim($_POST['party2_email'] ?? '')
        ]);
        $party2_id = $pdo->lastInsertId();

        // Remove previous parties mapping for this cooperation if updating
        if ($id > 0) {
            $pdo->prepare("DELETE FROM cooperation_parties WHERE cooperation_id = ?")->execute([$cooperation_id]);
        }

        // Link parties
        $linkStmt = $pdo->prepare("INSERT INTO cooperation_parties (cooperation_id, party_id, party_type) VALUES (?, ?, ?)");
        $linkStmt->execute([$cooperation_id, $party1_id, 'Pihak Pertama']);
        $linkStmt->execute([$cooperation_id, $party2_id, 'Pihak Kedua']);

        // Handle File Upload
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['document_file'];
            if ($file['size'] <= 10485760) { // 10MB limit
                $upload_dir = '../../uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $doc_type = trim($_POST['document_type'] ?? 'Dokumen Pendukung');
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', $file['name']);
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $stmt = $pdo->prepare("INSERT INTO documents (cooperation_id, file_name, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$cooperation_id, $file['name'], 'uploads/' . $filename, $doc_type, $file['size'], $user_id]);
                    
                    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
                    $logStmt->execute([$user_id, 'Upload', "Upload dokumen ({$doc_type}) untuk kerja sama No: $registration_number"]);
                }
            }
        }

        header("Location: detail.php?id=" . $cooperation_id);
        exit();

    } catch (\PDOException $e) {
        die("Terjadi kesalahan pada database: " . htmlspecialchars($e->getMessage()));
    }
} else {
    header("Location: index.php");
    exit();
}
?>
