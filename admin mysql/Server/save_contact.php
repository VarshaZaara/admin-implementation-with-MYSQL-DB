<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Kolkata');

require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$name    = trim($_POST['patientName'] ?? '');
$phone   = preg_replace('/[\s\-()]/', '', trim($_POST['patientPhone'] ?? ''));
$email   = trim($_POST['patientEmail'] ?? '');
$reason  = trim($_POST['visitReason'] ?? 'General Consultation');
$message = trim($_POST['patientMessage'] ?? '');
$today   = date('Y-m-d');

// Basic server-side check
if ($name === '' || $phone === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Name and phone are required.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO appointments 
        (source_page, patient_name, patient_phone, patient_email, treatment, specialist, preferred_date, time_slot, status, message) 
        VALUES 
        ('Contact Page', :name, :phone, :email, :treatment, 'Any Available Specialist', :pdate, '', 'Pending', :msg)
    ");

    $stmt->execute([
        ':name'      => $name,
        ':phone'     => $phone,
        ':email'     => $email,
        ':treatment' => $reason,
        ':pdate'     => $today,
        ':msg'       => $message
    ]);

    echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
