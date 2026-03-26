<?php
// donor/dashboard.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['donor']);

$user_id = $_SESSION['user_id'];

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM donations WHERE donor_id = ?");
$stmt->execute([$user_id]);
$total_donations = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as claimed FROM donations WHERE donor_id = ? AND status = 'claimed'");
$stmt->execute([$user_id]);
$claimed_donations = $stmt->fetch()['claimed'];

$stmt = $pdo->prepare("SELECT COUNT(*) as completed FROM donations WHERE donor_id = ? AND status = 'completed'");
$stmt->execute([$user_id]);
$completed_donations = $stmt->fetch()['completed'];

// Get recent donations
$stmt = $pdo->prepare("SELECT * FROM donations WHERE donor_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_donations = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <h2>Donor Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    
    <div class="row mt-4">
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Donations</h5>
                    <h2 class="display-4"><?php echo $total_donations; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Claimed Donations</h5>
                    <h2 class="display-4"><?php echo $claimed_donations; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Completed Donations</h5>
                    <h2 class="display-4"><?php echo $completed_donations; ?></h2>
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
                    <a href="add-food.php" class="btn btn-success">Add New Food Donation</a>
                    <a href="my-donations.php" class="btn btn-primary">View My Donations</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>Recent Donations</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Food Name</th>
                                    <th>Quantity</th>
                                    <th>Expiry Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_donations as $donation): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($donation['food_name']); ?></td>
                                    <td><?php echo $donation['quantity']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($donation['expiry_date'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $donation['status'] == 'available' ? 'success' : 
                                                ($donation['status'] == 'claimed' ? 'warning' : 
                                                ($donation['status'] == 'completed' ? 'info' : 'secondary')); 
                                        ?>">
                                            <?php echo ucfirst($donation['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($donation['status'] == 'available'): ?>
                                            <a href="edit-donation.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                            <a href="../api/delete-donation.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                        <?php endif; ?>
                                        <a href="donation-status.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-info">View</a>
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