<?php
// api/add-food-api.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'donor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $food_name = $_POST['food_name'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $expiry_date = $_POST['expiry_date'] ?? '';
    $pickup_address = $_POST['pickup_address'] ?? '';
    
    // Validation
    if (empty($food_name) || empty($quantity) || empty($expiry_date) || empty($pickup_address)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit();
    }
    
    $sql = "INSERT INTO donations (donor_id, food_name, quantity, expiry_date, pickup_address, status) 
            VALUES (?, ?, ?, ?, ?, 'available')";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$_SESSION['user_id'], $food_name, $quantity, $expiry_date, $pickup_address])) {
        echo json_encode(['success' => true, 'message' => 'Donation added successfully', 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add donation']);
    }
}
?>