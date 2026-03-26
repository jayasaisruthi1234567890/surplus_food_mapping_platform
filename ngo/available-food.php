<?php
// ngo/available-food.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['ngo']);

// Get available donations
$stmt = $pdo->prepare("SELECT d.*, u.full_name, u.organization_name, u.phone as donor_phone 
                       FROM donations d 
                       JOIN users u ON d.donor_id = u.id 
                       WHERE d.status = 'available' 
                       ORDER BY d.created_at DESC");
$stmt->execute();
$donations = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Available Food Donations</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($donations as $donation): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <?php if ($donation['image_path']): ?>
                                    <img src="../<?php echo $donation['image_path']; ?>" class="card-img-top" alt="<?php echo $donation['food_name']; ?>" style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/300x200?text=Food+Image" class="card-img-top" alt="Food Image">
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($donation['food_name']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($donation['food_description'], 0, 100)); ?></p>
                                    <p><strong>Quantity:</strong> <?php echo $donation['quantity']; ?></p>
                                    <p><strong>Expires:</strong> <?php echo date('M d, Y', strtotime($donation['expiry_date'])); ?></p>
                                    <p><strong>Donor:</strong> <?php echo htmlspecialchars($donation['organization_name'] ?: $donation['full_name']); ?></p>
                                    <p><strong>Location:</strong> <?php echo htmlspecialchars($donation['pickup_city']); ?></p>
                                </div>
                                <div class="card-footer">
                                    <button onclick="claimFood(<?php echo $donation['id']; ?>)" class="btn btn-success btn-block w-100">Claim This Food</button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($donations)): ?>
                        <div class="col-md-12">
                            <div class="alert alert-info text-center">
                                No available food donations at the moment. Please check back later.
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function claimFood(donationId) {
    const notes = prompt('Any special notes for the donor? (Optional)');
    if (notes !== null) {
        $.ajax({
            url: '../api/claim-food-api.php',
            method: 'POST',
            data: { donation_id: donationId, notes: notes },
            success: function(response) {
                if (response.success) {
                    alert('Food claimed successfully! The donor will be notified.');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>