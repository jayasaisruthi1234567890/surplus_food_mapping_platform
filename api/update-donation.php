<?php
// api/update-donation.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $donation_id = $_POST['donation_id'] ?? 0;
    $food_name = $_POST['food_name'] ?? '';
    $food_description = $_POST['food_description'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $expiry_date = $_POST['expiry_date'] ?? '';
    $pickup_address = $_POST['pickup_address'] ?? '';
    $pickup_city = $_POST['pickup_city'] ?? '';
    $pickup_zip = $_POST['pickup_zip'] ?? '';
    $food_category = $_POST['food_category'] ?? 'vegetarian';
    $packaging_type = $_POST['packaging_type'] ?? 'packaged';
    
    // Validate required fields
    if (empty($food_name) || empty($quantity) || empty($expiry_date) || empty($pickup_address)) {
        echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
        exit();
    }
    
    // Check if donation exists and user has permission
    if ($_SESSION['user_type'] == 'admin') {
        $stmt = $pdo->prepare("SELECT id FROM donations WHERE id = ?");
        $stmt->execute([$donation_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM donations WHERE id = ? AND donor_id = ?");
        $stmt->execute([$donation_id, $_SESSION['user_id']]);
    }
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Donation not found or permission denied']);
        exit();
    }
    
    // Handle image upload
    $image_path = null;
    if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['food_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = '../uploads/food-images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $image_path = 'uploads/food-images/' . time() . '_' . basename($filename);
            if (move_uploaded_file($_FILES['food_image']['tmp_name'], '../' . $image_path)) {
                // Get old image to delete
                $stmt = $pdo->prepare("SELECT image_path FROM donations WHERE id = ?");
                $stmt->execute([$donation_id]);
                $old = $stmt->fetch();
                if ($old && $old['image_path'] && file_exists('../' . $old['image_path'])) {
                    unlink('../' . $old['image_path']);
                }
            }
        }
    }
    
    // Build update query
    if ($image_path) {
        $sql = "UPDATE donations SET food_name = ?, food_description = ?, quantity = ?, expiry_date = ?, 
                pickup_address = ?, pickup_city = ?, pickup_zip = ?, food_category = ?, 
                packaging_type = ?, image_path = ? WHERE id = ?";
        $params = [$food_name, $food_description, $quantity, $expiry_date, $pickup_address, 
                   $pickup_city, $pickup_zip, $food_category, $packaging_type, $image_path, $donation_id];
    } else {
        $sql = "UPDATE donations SET food_name = ?, food_description = ?, quantity = ?, expiry_date = ?, 
                pickup_address = ?, pickup_city = ?, pickup_zip = ?, food_category = ?, 
                packaging_type = ? WHERE id = ?";
        $params = [$food_name, $food_description, $quantity, $expiry_date, $pickup_address, 
                   $pickup_city, $pickup_zip, $food_category, $packaging_type, $donation_id];
    }
    
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($params)) {
        echo json_encode(['success' => true, 'message' => 'Donation updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update donation']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>