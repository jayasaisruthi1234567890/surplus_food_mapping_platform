<?php
// admin/dashboard.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['admin']);

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM donations");
$total_donations = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM claims");
$total_claims = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as pending FROM users WHERE user_type = 'ngo' AND is_approved = 0");
$pending_ngos = $stmt->fetch()['pending'];

$stmt = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM donations GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 7");
$donation_stats = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <h2>Admin Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    
    <div class="row mt-4">
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Users</h5>
                    <h2 class="display-4"><?php echo $total_users; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Total Donations</h5>
                    <h2 class="display-4"><?php echo $total_donations; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Total Claims</h5>
                    <h2 class="display-4"><?php echo $total_claims; ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Pending NGOs</h5>
                    <h2 class="display-4"><?php echo $pending_ngos; ?></h2>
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
                    <a href="manage-users.php" class="btn btn-primary">Manage Users</a>
                    <a href="manage-donations.php" class="btn btn-success">Manage Donations</a>
                    <a href="reports.php" class="btn btn-info">View Reports</a>
                    <a href="settings.php" class="btn btn-secondary">Settings</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>Recent Donations (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="donationChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('donationChart').getContext('2d');
const donationChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [<?php 
            $labels = array_reverse(array_column($donation_stats, 'date'));
            echo "'" . implode("','", $labels) . "'";
        ?>],
        datasets: [{
            label: 'Number of Donations',
            data: [<?php 
                $counts = array_reverse(array_column($donation_stats, 'count'));
                echo implode(',', $counts);
            ?>],
            borderColor: 'rgb(75, 192, 192)',
            tension: 0.1
        }]
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>