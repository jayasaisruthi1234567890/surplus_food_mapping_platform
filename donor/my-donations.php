<?php
// donor/my-donations.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['donor']);

$user_id = $_SESSION['user_id'];
$status_filter = $_GET['status'] ?? 'all';

// Build query with filter
$sql = "SELECT * FROM donations WHERE donor_id = ?";
$params = [$user_id];

if ($status_filter != 'all') {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donations = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>My Donations</h4>
                </div>
                <div class="card-body">
                    <!-- Filter Buttons -->
                    <div class="mb-3">
                        <a href="?status=all" class="btn btn-<?php echo $status_filter == 'all' ? 'primary' : 'secondary'; ?>">All</a>
                        <a href="?status=available" class="btn btn-<?php echo $status_filter == 'available' ? 'primary' : 'secondary'; ?>">Available</a>
                        <a href="?status=claimed" class="btn btn-<?php echo $status_filter == 'claimed' ? 'primary' : 'secondary'; ?>">Claimed</a>
                        <a href="?status=completed" class="btn btn-<?php echo $status_filter == 'completed' ? 'primary' : 'secondary'; ?>">Completed</a>
                        <a href="?status=expired" class="btn btn-<?php echo $status_filter == 'expired' ? 'primary' : 'secondary'; ?>">Expired</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Food Name</th>
                                    <th>Quantity</th>
                                    <th>Expiry Date</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donations as $donation): ?>
                                <tr>
                                    <td><?php echo $donation['id']; ?></td>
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
                                    <td><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                                    <td>
                                        <a href="donation-status.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-info">View</a>
                                        <?php if ($donation['status'] == 'available'): ?>
                                            <a href="edit-donation.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                            <button onclick="deleteDonation(<?php echo $donation['id']; ?>)" class="btn btn-sm btn-danger">Delete</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($donations)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No donations found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function deleteDonation(id) {
    if (confirm('Are you sure you want to delete this donation?')) {
        window.location.href = '../api/delete-donation.php?id=' + id;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>