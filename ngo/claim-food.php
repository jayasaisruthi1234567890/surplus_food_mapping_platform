<?php
// ngo/claim-food.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['ngo']);

$donation_id = $_GET['id'] ?? 0;

// Get donation details
$stmt = $pdo->prepare("SELECT d.*, u.full_name as donor_name, u.organization_name as donor_org, 
                       u.phone as donor_phone, u.email as donor_email, u.address as donor_address
                       FROM donations d 
                       JOIN users u ON d.donor_id = u.id 
                       WHERE d.id = ? AND d.status = 'available'");
$stmt->execute([$donation_id]);
$donation = $stmt->fetch();

if (!$donation) {
    $_SESSION['error'] = "Donation not found or already claimed.";
    header("Location: available-food.php");
    exit();
}

// Check if NGO has already claimed this donation
$stmt = $pdo->prepare("SELECT id FROM claims WHERE donation_id = ? AND ngo_id = ?");
$stmt->execute([$donation_id, $_SESSION['user_id']]);
if ($stmt->fetch()) {
    $_SESSION['error'] = "You have already claimed this donation.";
    header("Location: my-claims.php");
    exit();
}

// Check if donation is expired
if (strtotime($donation['expiry_date']) < time()) {
    $_SESSION['error'] = "This donation has expired and is no longer available.";
    header("Location: available-food.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pickup_date = $_POST['pickup_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $estimated_beneficiaries = (int)($_POST['estimated_beneficiaries'] ?? 0);
    
    // Validate pickup date
    if (!empty($pickup_date) && strtotime($pickup_date) < time()) {
        $error = "Pickup date cannot be in the past.";
    } elseif (strtotime($pickup_date) > strtotime($donation['expiry_date'])) {
        $error = "Pickup date must be before the expiry date.";
    }
    
    if (empty($error)) {
        try {
            $pdo->beginTransaction();
            
            // Create claim
            $sql = "INSERT INTO claims (donation_id, ngo_id, notes, pickup_date, estimated_beneficiaries, status) 
                    VALUES (?, ?, ?, ?, ?, 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$donation_id, $_SESSION['user_id'], $notes, $pickup_date, $estimated_beneficiaries]);
            $claim_id = $pdo->lastInsertId();
            
            // Update donation status
            $stmt = $pdo->prepare("UPDATE donations SET status = 'claimed' WHERE id = ?");
            $stmt->execute([$donation_id]);
            
            // Create notification for donor
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, related_id) 
                                   VALUES (?, ?, ?, ?, ?)");
            $title = "Food Donation Claimed";
            $message = "Your donation of '{$donation['food_name']}' has been claimed by " . 
                       $_SESSION['full_name'] . ". Please check your dashboard for details.";
            $stmt->execute([$donation['donor_id'], $title, $message, 'claim', $claim_id]);
            
            // Log the activity
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) 
                                   VALUES (?, ?, ?, ?)");
            $details = "Claimed donation #{$donation_id}: {$donation['food_name']}";
            $stmt->execute([$_SESSION['user_id'], 'claim_food', $details, $_SERVER['REMOTE_ADDR']]);
            
            $pdo->commit();
            
            $success = "Food donation claimed successfully! The donor has been notified.";
            
            // Redirect after 2 seconds
            header("refresh:2;url=my-claims.php");
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to claim food. Please try again. Error: " . $e->getMessage();
            error_log("Claim food error: " . $e->getMessage());
        }
    }
}

// Get NGO's recent claims count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM claims WHERE ngo_id = ? AND status = 'pending'");
$stmt->execute([$_SESSION['user_id']]);
$pending_claims = $stmt->fetch()['count'];

// Get available food statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM donations WHERE status = 'available'");
$stmt->execute();
$total_available = $stmt->fetch()['count'];

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<style>
.claim-container {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 40px 0;
}

.claim-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    overflow: hidden;
    animation: slideUp 0.5s ease;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.claim-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    text-align: center;
}

.claim-header h3 {
    margin: 0;
    font-weight: 600;
}

.claim-header p {
    margin: 10px 0 0;
    opacity: 0.9;
}

.claim-body {
    padding: 30px;
}

.donation-details {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 30px;
}

.donation-details h5 {
    color: #4a5568;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e1e8ed;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.info-icon {
    width: 35px;
    height: 35px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.info-content {
    flex: 1;
}

.info-label {
    font-size: 12px;
    color: #718096;
    margin-bottom: 5px;
}

.info-value {
    font-weight: 600;
    color: #2d3748;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #4a5568;
}

.form-group label .required {
    color: #e53e3e;
    margin-left: 4px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.stats-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #f0f0f0;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 14px;
}

.alert {
    padding: 12px 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-danger {
    background: #fed7d7;
    color: #c53030;
    border-left: 4px solid #c53030;
}

.alert-success {
    background: #c6f6d5;
    color: #22543d;
    border-left: 4px solid #22543d;
}

.alert-warning {
    background: #feebc8;
    color: #c05621;
    border-left: 4px solid #c05621;
}

.alert-info {
    background: #bee3f8;
    color: #2c5282;
    border-left: 4px solid #2c5282;
}

.btn-claim {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.btn-claim:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-claim:active {
    transform: translateY(0);
}

.btn-claim:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-back {
    background: #718096;
    margin-top: 10px;
}

.btn-back:hover {
    background: #4a5568;
}

.commitment-list {
    list-style: none;
    padding: 0;
    margin: 20px 0;
}

.commitment-list li {
    padding: 10px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid #e1e8ed;
}

.commitment-list li i {
    color: #48bb78;
}

.quantity-badge {
    display: inline-block;
    padding: 4px 12px;
    background: #667eea;
    color: white;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

@media (max-width: 768px) {
    .claim-body {
        padding: 20px;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="claim-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="claim-card">
                    <div class="claim-header">
                        <h3><i class="fas fa-hand-holding-heart"></i> Claim Food Donation</h3>
                        <p>Help reduce food waste and feed those in need</p>
                    </div>
                    
                    <div class="claim-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i>
                                <?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($pending_claims > 0): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                You have <?php echo $pending_claims; ?> pending claim(s). Please follow up on them.
                            </div>
                        <?php endif; ?>
                        
                        <div class="donation-details">
                            <h5><i class="fas fa-box-open"></i> Donation Details</h5>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-utensils"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Food Name</div>
                                        <div class="info-value"><?php echo htmlspecialchars($donation['food_name']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-weight-hanging"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Quantity</div>
                                        <div class="info-value">
                                            <?php echo htmlspecialchars($donation['quantity']); ?>
                                            <span class="quantity-badge">Serves approx. <?php echo estimateServings($donation['quantity']); ?> people</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Expiry Date</div>
                                        <div class="info-value">
                                            <?php echo date('F d, Y', strtotime($donation['expiry_date'])); ?>
                                            <?php
                                            $days_left = (strtotime($donation['expiry_date']) - time()) / (60 * 60 * 24);
                                            if ($days_left <= 1) {
                                                echo '<span class="badge bg-danger ms-2">Expires soon!</span>';
                                            } elseif ($days_left <= 3) {
                                                echo '<span class="badge bg-warning ms-2">Expires in ' . ceil($days_left) . ' days</span>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-tag"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Category</div>
                                        <div class="info-value"><?php echo ucfirst($donation['food_category']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-box"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Packaging</div>
                                        <div class="info-value"><?php echo ucfirst($donation['packaging_type']); ?></div>
                                    </div>
                                </div>
                                
                                <?php if ($donation['food_description']): ?>
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-align-left"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Description</div>
                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($donation['food_description'])); ?></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="donation-details">
                            <h5><i class="fas fa-store"></i> Donor Information</h5>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Donor Name</div>
                                        <div class="info-value"><?php echo htmlspecialchars($donation['donor_org'] ?: $donation['donor_name']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-phone"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Contact Phone</div>
                                        <div class="info-value"><?php echo htmlspecialchars($donation['donor_phone'] ?: 'Not provided'); ?></div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Contact Email</div>
                                        <div class="info-value"><?php echo htmlspecialchars($donation['donor_email']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div class="info-content">
                                        <div class="info-label">Pickup Address</div>
                                        <div class="info-value">
                                            <?php echo nl2br(htmlspecialchars($donation['pickup_address'])); ?><br>
                                            <?php echo htmlspecialchars($donation['pickup_city']); ?> <?php echo $donation['pickup_zip']; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!$success): ?>
                        <form method="POST" action="" id="claimForm">
                            <div class="form-group">
                                <label for="pickup_date">Preferred Pickup Date & Time <span class="required">*</span></label>
                                <input type="datetime-local" class="form-control" id="pickup_date" name="pickup_date" 
                                       min="<?php echo date('Y-m-d\TH:i'); ?>" 
                                       max="<?php echo date('Y-m-d\TH:i', strtotime($donation['expiry_date'])); ?>"
                                       required>
                                <small class="text-muted">Choose a time that works best for pickup</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="estimated_beneficiaries">Estimated Beneficiaries</label>
                                <input type="number" class="form-control" id="estimated_beneficiaries" name="estimated_beneficiaries" 
                                       min="1" max="1000" placeholder="How many people will this food serve?">
                                <small class="text-muted">This helps track the impact of your organization</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="notes">Additional Notes for Donor</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="Any special instructions or requirements?"></textarea>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Please Note:</strong> By claiming this donation, you agree to:
                            </div>
                            
                            <ul class="commitment-list">
                                <li><i class="fas fa-check-circle"></i> Pick up the food before the expiry date</li>
                                <li><i class="fas fa-check-circle"></i> Handle the food safely and maintain hygiene standards</li>
                                <li><i class="fas fa-check-circle"></i> Distribute the food to those in need within your community</li>
                                <li><i class="fas fa-check-circle"></i> Provide feedback after the donation is completed</li>
                                <li><i class="fas fa-check-circle"></i> Maintain proper documentation for food safety compliance</li>
                            </ul>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="confirm_commitment" required>
                                    <label for="confirm_commitment">
                                        I confirm that I have read and agree to the above commitments <span class="required">*</span>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-claim" id="claimBtn">
                                <i class="fas fa-hand-holding-heart"></i> Confirm Claim
                            </button>
                            
                            <a href="available-food.php" class="btn btn-back btn-claim mt-2" style="background: #718096;">
                                <i class="fas fa-arrow-left"></i> Back to Available Food
                            </a>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Function to estimate servings based on quantity
function estimateServings(quantity) {
    // Simple estimation logic - can be enhanced
    if (quantity.includes('kg')) {
        let kg = parseInt(quantity);
        return Math.ceil(kg * 10);
    } else if (quantity.includes('lb')) {
        let lb = parseInt(quantity);
        return Math.ceil(lb * 4.5);
    } else if (quantity.includes('box') || quantity.includes('case')) {
        let boxes = parseInt(quantity);
        return boxes * 20;
    } else {
        return Math.ceil(parseInt(quantity) * 5) || 10;
    }
}

// Set minimum pickup date to tomorrow if expiry is soon
const expiryDate = new Date('<?php echo $donation['expiry_date']; ?>');
const today = new Date();
const minDate = new Date();
minDate.setDate(today.getDate() + 1);

if (expiryDate < minDate) {
    document.getElementById('pickup_date').min = today.toISOString().slice(0, 16);
}

// Form validation
document.getElementById('claimForm').addEventListener('submit', function(e) {
    const pickupDate = document.getElementById('pickup_date').value;
    const confirmCommitment = document.getElementById('confirm_commitment').checked;
    
    if (!pickupDate) {
        e.preventDefault();
        alert('Please select a preferred pickup date and time');
        return false;
    }
    
    if (!confirmCommitment) {
        e.preventDefault();
        alert('Please confirm that you agree to the commitments');
        return false;
    }
    
    // Disable button and show loading state
    const btn = document.getElementById('claimBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    btn.disabled = true;
});

// Auto-calculate estimated beneficiaries based on quantity
const quantity = '<?php echo $donation['quantity']; ?>';
const estimatedServings = estimateServings(quantity);
const beneficiariesInput = document.getElementById('estimated_beneficiaries');
if (beneficiariesInput && !beneficiariesInput.value) {
    beneficiariesInput.placeholder = `Suggested: ${estimatedServings} people`;
}

// Show warning if expiry is soon
const daysLeft = Math.ceil((expiryDate - today) / (1000 * 60 * 60 * 24));
if (daysLeft <= 2) {
    const warningDiv = document.createElement('div');
    warningDiv.className = 'alert alert-warning mt-3';
    warningDiv.innerHTML = '<i class="fas fa-clock"></i> This donation expires soon! Please arrange for quick pickup.';
    document.querySelector('.donation-details').after(warningDiv);
}
</script>

<?php
function estimateServings($quantity) {
    // Helper function to estimate servings
    if (strpos($quantity, 'kg') !== false) {
        $kg = (int) $quantity;
        return ceil($kg * 10);
    } elseif (strpos($quantity, 'lb') !== false) {
        $lb = (int) $quantity;
        return ceil($lb * 4.5);
    } elseif (strpos($quantity, 'box') !== false || strpos($quantity, 'case') !== false) {
        $boxes = (int) $quantity;
        return $boxes * 20;
    } else {
        $num = (int) $quantity;
        return $num > 0 ? ceil($num * 5) : 10;
    }
}
?>

<?php require_once '../includes/footer.php'; ?>