<?php
// donor/donation-status.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['donor']);

$donation_id = $_GET['id'] ?? 0;

// Get donation details with claim information
$stmt = $pdo->prepare("SELECT d.*, 
                       c.id as claim_id, c.status as claim_status, c.claim_date, c.pickup_date, c.notes,
                       u.full_name as ngo_name, u.organization_name, u.email as ngo_email, u.phone as ngo_phone
                       FROM donations d 
                       LEFT JOIN claims c ON d.id = c.donation_id 
                       LEFT JOIN users u ON c.ngo_id = u.id 
                       WHERE d.id = ? AND d.donor_id = ?");
$stmt->execute([$donation_id, $_SESSION['user_id']]);
$donation = $stmt->fetch();

if (!$donation) {
    header("Location: my-donations.php");
    exit();
}

// Get rating if exists
$stmt = $pdo->prepare("SELECT * FROM ratings WHERE donation_id = ? AND donor_id = ?");
$stmt->execute([$donation_id, $_SESSION['user_id']]);
$rating = $stmt->fetch();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4>Donation Status</h4>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5>Donation Details</h5>
                            <p><strong>Food Name:</strong> <?php echo htmlspecialchars($donation['food_name']); ?></p>
                            <p><strong>Quantity:</strong> <?php echo $donation['quantity']; ?></p>
                            <p><strong>Expiry Date:</strong> <?php echo date('M d, Y', strtotime($donation['expiry_date'])); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge bg-<?php 
                                    echo $donation['status'] == 'available' ? 'success' : 
                                        ($donation['status'] == 'claimed' ? 'warning' : 
                                        ($donation['status'] == 'completed' ? 'info' : 'secondary')); 
                                ?>">
                                    <?php echo ucfirst($donation['status']); ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h5>Pickup Location</h5>
                            <p><?php echo nl2br(htmlspecialchars($donation['pickup_address'])); ?></p>
                            <p><?php echo htmlspecialchars($donation['pickup_city']); ?> <?php echo $donation['pickup_zip']; ?></p>
                        </div>
                    </div>
                    
                    <?php if ($donation['claim_id']): ?>
                    <hr>
                    <h5>Claim Information</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>NGO Name:</strong> <?php echo htmlspecialchars($donation['ngo_name'] ?: $donation['organization_name']); ?></p>
                            <p><strong>Contact Email:</strong> <?php echo $donation['ngo_email']; ?></p>
                            <p><strong>Contact Phone:</strong> <?php echo $donation['ngo_phone']; ?></p>
                            <p><strong>Claim Date:</strong> <?php echo date('M d, Y H:i', strtotime($donation['claim_date'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Pickup Date:</strong> <?php echo $donation['pickup_date'] ? date('M d, Y H:i', strtotime($donation['pickup_date'])) : 'Not scheduled'; ?></p>
                            <p><strong>Claim Status:</strong> 
                                <span class="badge bg-<?php 
                                    echo $donation['claim_status'] == 'pending' ? 'warning' : 
                                        ($donation['claim_status'] == 'approved' ? 'info' : 'success'); 
                                ?>">
                                    <?php echo ucfirst($donation['claim_status']); ?>
                                </span>
                            </p>
                            <?php if ($donation['notes']): ?>
                                <p><strong>Notes:</strong> <?php echo nl2br(htmlspecialchars($donation['notes'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($donation['status'] == 'completed' && !$rating): ?>
                    <hr>
                    <h5>Rate this Donation</h5>
                    <form method="POST" action="../api/add-rating.php">
                        <input type="hidden" name="donation_id" value="<?php echo $donation_id; ?>">
                        <div class="mb-3">
                            <label class="form-label">Rating (1-5)</label>
                            <select name="rating" class="form-control" required>
                                <option value="">Select rating</option>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Good</option>
                                <option value="3">3 - Average</option>
                                <option value="2">2 - Poor</option>
                                <option value="1">1 - Very Poor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Feedback</label>
                            <textarea name="feedback" class="form-control" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Rating</button>
                    </form>
                    <?php elseif ($rating): ?>
                    <hr>
                    <h5>Your Rating</h5>
                    <p><strong>Rating:</strong> <?php echo str_repeat('★', $rating['rating']) . str_repeat('☆', 5 - $rating['rating']); ?> (<?php echo $rating['rating']; ?>/5)</p>
                    <p><strong>Feedback:</strong> <?php echo nl2br(htmlspecialchars($rating['feedback'])); ?></p>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <a href="my-donations.php" class="btn btn-secondary">Back to My Donations</a>
                        <?php if ($donation['status'] == 'available'): ?>
                            <a href="edit-donation.php?id=<?php echo $donation_id; ?>" class="btn btn-primary">Edit Donation</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>