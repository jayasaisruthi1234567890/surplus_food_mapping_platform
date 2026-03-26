<?php
// api/delete-donation.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$donation_id = $_GET['id'] ?? $_POST['id'] ?? 0;

// Check if user has permission to delete
if ($_SESSION['user_type'] == 'admin') {
    $stmt = $pdo->prepare("DELETE FROM donations WHERE id = ?");
    $result = $stmt->execute([$donation_id]);
} else {
    $stmt = $pdo->prepare("DELETE FROM donations WHERE id = ? AND donor_id = ?");
    $result = $stmt->execute([$donation_id, $_SESSION['user_id']]);
}

if ($result) {
    if ($_SESSION['user_type'] == 'admin') {
        header("Location: ../admin/manage-donations.php");
    } else {
        header("Location: ../donor/my-donations.php");
    }
} else {
    echo "Failed to delete donation.";
}
?>