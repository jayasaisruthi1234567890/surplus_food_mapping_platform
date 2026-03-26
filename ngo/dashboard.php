<?php
// ngo/dashboard.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['ngo']);

$user_id = $_SESSION['user_id'];

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM claims WHERE ngo_id = ?");
$stmt->execute([$user_id]);
$total_claims = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM claims WHERE ngo_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$pending_claims = $stmt->fetch()['pending'];

$stmt = $pdo->prepare("SELECT COUNT(*) as completed FROM claims WHERE ngo_id = ? AND status = 'completed'");
$stmt->execute([$user_id]);
$completed_claims = $stmt->fetch()['completed'];

// Get recent claims
$stmt = $pdo->prepare("SELECT c.*, d.food_name, d.quantity, d.pickup_address, u.full_name as donor_name 
                       FROM claims c 
                       JOIN donations d ON c.donation_id = d.id 
                       JOIN users u ON d.donor_id = u.id 
                       WHERE c.ngo_id = ? 
                       ORDER BY c.created_at DESC 
                       LIMIT 5");
$stmt->execute([$user_id]);
$recent_claims = $stmt->fetchAll();

// Get available donations
$stmt = $pdo->prepare("SELECT * FROM donations WHERE status = 'available' ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$available_donations = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <h2>NGO Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    
    <div class="row mt-4">
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Claims</h5>
                    <h2 class="display-4"><?php echo $total_claims; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Pending Claims</h5>
                    <h2 class="display-4"><?php echo $pending_claims; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Completed Claims</h5>
                    <h2 class="display-4"><?php echo $completed_claims; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <a href="available-food.php" class="btn btn-success">Browse Available Food</a>
                    <a href="my-claims.php" class="btn btn-primary">View My Claims</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5>Recent Claims</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Food Name</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_claims as $claim): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($claim['food_name']); ?></td>
                                    <td><?php echo $claim['quantity']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $claim['status'] == 'pending' ? 'warning' : 
                                                ($claim['status'] == 'approved' ? 'info' : 'success'); 
                                        ?>">
                                            <?php echo ucfirst($claim['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($claim['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5>Available Donations</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Food Name</th>
                                    <th>Quantity</th>
                                    <th>Expiry</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($available_donations as $donation): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($donation['food_name']); ?></td>
                                    <td><?php echo $donation['quantity']; ?></td>
                                    <td><?php echo date('M d', strtotime($donation['expiry_date'])); ?></td>
                                    <td>
                                        <a href="claim-food.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-success">Claim</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>