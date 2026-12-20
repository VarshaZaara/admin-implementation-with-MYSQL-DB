<?php
// save_appointment.php
ob_start();
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Kolkata');

require 'db.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty(trim($data['patient_name'] ?? '')) || empty(trim($data['patient_phone'] ?? ''))) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required patient details']);
    exit;
}

$cleanedPhone = preg_replace('/[\s\-()]/', '', trim($data['patient_phone']));

try {
    $stmt = $pdo->prepare("
        INSERT INTO appointments 
        (source_page, patient_name, patient_phone, patient_email, treatment, specialist, preferred_date, time_slot, status, message) 
        VALUES (:source_page, :patient_name, :patient_phone, :patient_email, :treatment, :specialist, :preferred_date, :time_slot, 'Pending', :message)
    ");

    $stmt->execute([
        ':source_page'    => trim($data['source_page'] ?? 'Appointment Page'),
        ':patient_name'   => trim($data['patient_name']),
        ':patient_phone'  => $cleanedPhone,
        ':patient_email'  => !empty($data['patient_email']) ? trim($data['patient_email']) : null,
        ':treatment'      => trim($data['treatment'] ?? 'General Dentistry'),
        ':specialist'     => trim($data['specialist'] ?? 'Any Available Specialist'),
        ':preferred_date' => !empty($data['preferred_date']) ? $data['preferred_date'] : date('Y-m-d'),
        ':time_slot'      => !empty($data['time_slot']) ? trim($data['time_slot']) : null,
        ':message'        => !empty($data['message']) ? trim($data['message']) : null,
    ]);

    $insertId = $pdo->lastInsertId();
    ob_clean();
    echo json_encode([
        'status' => 'success',
        'insert_id' => $insertId
    ]);
    exit;
} catch (PDOException $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit;
}
