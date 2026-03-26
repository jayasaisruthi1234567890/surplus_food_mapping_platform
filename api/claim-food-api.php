<?php
// api/claim-food-api.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'ngo') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $donation_id = $_POST['donation_id'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    // Check if donation is still available
    $stmt = $pdo->prepare("SELECT status FROM donations WHERE id = ?");
    $stmt->execute([$donation_id]);
    $donation = $stmt->fetch();
    
    if (!$donation || $donation['status'] != 'available') {
        echo json_encode(['success' => false, 'message' => 'This donation is no longer available']);
        exit();
    }
    
    // Create claim
    $sql = "INSERT INTO claims (donation_id, ngo_id, notes) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$donation_id, $_SESSION['user_id'], $notes])) {
        // Update donation status
        $stmt = $pdo->prepare("UPDATE donations SET status = 'claimed' WHERE id = ?");
        $stmt->execute([$donation_id]);
        
        echo json_encode(['success' => true, 'message' => 'Food claimed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to claim food']);
    }
}
?>