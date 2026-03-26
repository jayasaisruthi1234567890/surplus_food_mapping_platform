<?php
// index.php
require_once 'config/db.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Get recent donations
$stmt = $pdo->query("SELECT d.*, u.full_name, u.organization_name 
                     FROM donations d 
                     JOIN users u ON d.donor_id = u.id 
                     WHERE d.status = 'available' 
                     ORDER BY d.created_at DESC 
                     LIMIT 6");
$recentDonations = $stmt->fetchAll();
?>

<div class="hero-section bg-primary text-white py-5">
    <div class="container text-center">
        <h1 class="display-4">Reduce Food Waste, Fight Hunger</h1>
        <p class="lead">Connect surplus food donors with NGOs in your community</p>
        <a href="register.php" class="btn btn-light btn-lg">Get Started</a>
        <a href="how-it-works.php" class="btn btn-outline-light btn-lg">Learn More</a>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-hand-holding-heart fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">For Donors</h5>
                    <p class="card-text">Share your surplus food with those in need. List your donations easily and help reduce food waste.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-building fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">For NGOs</h5>
                    <p class="card-text">Find and claim available food donations in your area. Support your community programs.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-chart-line fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Track Impact</h5>
                    <p class="card-text">Monitor your contributions and see the positive impact you're making in your community.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    <h2 class="text-center mb-4">Recent Food Donations</h2>
    <div class="row">
        <?php foreach ($recentDonations as $donation): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <?php if ($donation['image_path']): ?>
                    <img src="<?php echo BASE_URL . $donation['image_path']; ?>" class="card-img-top" alt="<?php echo $donation['food_name']; ?>">
                <?php else: ?>
                    <img src="https://via.placeholder.com/300x200?text=Food+Image" class="card-img-top" alt="Food Image">
                <?php endif; ?>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($donation['food_name']); ?></h5>
                    <p class="card-text"><?php echo htmlspecialchars(substr($donation['food_description'], 0, 100)); ?></p>
                    <p><strong>Quantity:</strong> <?php echo $donation['quantity']; ?></p>
                    <p><strong>Expires:</strong> <?php echo date('M d, Y', strtotime($donation['expiry_date'])); ?></p>
                    <p><strong>Donor:</strong> <?php echo htmlspecialchars($donation['organization_name'] ?: $donation['full_name']); ?></p>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'ngo'): ?>
                        <a href="ngo/claim-food.php?id=<?php echo $donation['id']; ?>" class="btn btn-success">Claim Food</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>