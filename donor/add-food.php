<?php
// donor/add-food.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['donor']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $food_name = $_POST['food_name'] ?? '';
    $food_description = $_POST['food_description'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $expiry_date = $_POST['expiry_date'] ?? '';
    $pickup_address = $_POST['pickup_address'] ?? '';
    $pickup_city = $_POST['pickup_city'] ?? '';
    $pickup_zip = $_POST['pickup_zip'] ?? '';
    $food_category = $_POST['food_category'] ?? 'vegetarian';
    $packaging_type = $_POST['packaging_type'] ?? 'packaged';
    
    // Handle image upload
    $image_path = '';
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
            move_uploaded_file($_FILES['food_image']['tmp_name'], '../' . $image_path);
        }
    }
    
    // Get coordinates from address (simplified - you would use a geocoding API)
    $latitude = null;
    $longitude = null;
    
    $sql = "INSERT INTO donations (donor_id, food_name, food_description, quantity, expiry_date, 
            pickup_address, pickup_city, pickup_zip, latitude, longitude, 
            food_category, packaging_type, image_path) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$_SESSION['user_id'], $food_name, $food_description, $quantity, $expiry_date,
                       $pickup_address, $pickup_city, $pickup_zip, $latitude, $longitude,
                       $food_category, $packaging_type, $image_path])) {
        $success = "Food donation added successfully!";
    } else {
        $error = "Failed to add donation. Please try again.";
    }
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4>Add New Food Donation</h4>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="food_name" class="form-label">Food Name *</label>
                            <input type="text" class="form-control" id="food_name" name="food_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="food_description" class="form-label">Description</label>
                            <textarea class="form-control" id="food_description" name="food_description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="quantity" class="form-label">Quantity *</label>
                                <input type="text" class="form-control" id="quantity" name="quantity" placeholder="e.g., 10 kg, 5 boxes" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="expiry_date" class="form-label">Expiry Date *</label>
                                <input type="date" class="form-control" id="expiry_date" name="expiry_date" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="food_category" class="form-label">Food Category</label>
                                <select class="form-control" id="food_category" name="food_category">
                                    <option value="vegetarian">Vegetarian</option>
                                    <option value="non-vegetarian">Non-Vegetarian</option>
                                    <option value="vegan">Vegan</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="packaging_type" class="form-label">Packaging Type</label>
                                <select class="form-control" id="packaging_type" name="packaging_type">
                                    <option value="packaged">Packaged</option>
                                    <option value="cooked">Cooked</option>
                                    <option value="raw">Raw</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="pickup_address" class="form-label">Pickup Address *</label>
                            <textarea class="form-control" id="pickup_address" name="pickup_address" rows="2" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="pickup_city" class="form-label">City *</label>
                                <input type="text" class="form-control" id="pickup_city" name="pickup_city" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="pickup_zip" class="form-label">ZIP Code</label>
                                <input type="text" class="form-control" id="pickup_zip" name="pickup_zip">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="food_image" class="form-label">Food Image</label>
                            <input type="file" class="form-control" id="food_image" name="food_image" accept="image/*">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Add Donation</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>