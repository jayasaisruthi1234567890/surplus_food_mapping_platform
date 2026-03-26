<?php
// ngo/my-claims.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['ngo']);

$user_id = $_SESSION['user_id'];
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'created_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// Build query with filters
$sql = "SELECT c.*, d.food_name, d.quantity, d.expiry_date, d.pickup_address, d.pickup_city,
        d.food_category, d.packaging_type, d.image_path,
        u.full_name as donor_name, u.organization_name as donor_org, u.phone as donor_phone, u.email as donor_email
        FROM claims c 
        JOIN donations d ON c.donation_id = d.id 
        JOIN users u ON d.donor_id = u.id 
        WHERE c.ngo_id = ?";
$params = [$user_id];

if ($status_filter != 'all') {
    $sql .= " AND c.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $sql .= " AND (d.food_name LIKE ? OR u.full_name LIKE ? OR u.organization_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Add sorting
$allowed_sort = ['created_at', 'expiry_date', 'status', 'food_name'];
$sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'created_at';
$sort_order = strtoupper($sort_order) == 'ASC' ? 'ASC' : 'DESC';
$sql .= " ORDER BY c.$sort_by $sort_order";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->prepare("SELECT 
                       COUNT(*) as total,
                       SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                       SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                       SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                       SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                       FROM claims WHERE ngo_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get impact metrics
$stmt = $pdo->prepare("SELECT SUM(estimated_beneficiaries) as total_beneficiaries,
                              COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_claims
                       FROM claims WHERE ngo_id = ?");
$stmt->execute([$user_id]);
$impact = $stmt->fetch();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<style>
.claims-container {
    background: #f8f9fa;
    min-height: 100vh;
    padding: 40px 0;
}

.stats-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
    margin-bottom: 20px;
}

.stats-card:hover {
    transform: translateY(-5px);
}

.stats-card .stats-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin-bottom: 15px;
}

.stats-card .stats-number {
    font-size: 28px;
    font-weight: bold;
    margin-bottom: 5px;
}

.stats-card .stats-label {
    color: #718096;
    font-size: 14px;
}

.claim-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.claim-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.claim-card .card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px 20px;
    position: relative;
}

.claim-card .card-header h5 {
    margin: 0;
    font-size: 18px;
}

.claim-card .card-header .status-badge {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.claim-card .card-body {
    padding: 20px;
}

.claim-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-item i {
    width: 30px;
    color: #667eea;
    font-size: 16px;
}

.info-item .info-label {
    font-size: 12px;
    color: #718096;
    margin-bottom: 2px;
}

.info-item .info-value {
    font-weight: 600;
    color: #2d3748;
}

.food-image {
    width: 80px;
    height: 80px;
    border-radius: 10px;
    object-fit: cover;
    margin-right: 15px;
}

.action-buttons {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.btn-sm {
    padding: 6px 15px;
    font-size: 13px;
    border-radius: 8px;
}

.filter-bar {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.filter-group {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: center;
}

.filter-btn {
    padding: 8px 20px;
    border: 2px solid #e1e8ed;
    background: white;
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
}

.filter-btn.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-color: transparent;
}

.filter-btn:hover:not(.active) {
    border-color: #667eea;
    color: #667eea;
}

.search-box {
    flex: 1;
    min-width: 200px;
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 10px 40px 10px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 25px;
    font-size: 14px;
}

.search-box i {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #a0aec0;
}

.sort-select {
    padding: 10px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 25px;
    background: white;
    font-size: 14px;
}

.modal-content {
    border-radius: 20px;
    overflow: hidden;
}

.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
}

.modal-body {
    padding: 30px;
}

.rating-stars {
    display: flex;
    gap: 10px;
    margin: 15px 0;
}

.rating-stars i {
    font-size: 30px;
    color: #ddd;
    cursor: pointer;
    transition: color 0.2s ease;
}

.rating-stars i:hover,
.rating-stars i.active {
    color: #fbbf24;
}

@media (max-width: 768px) {
    .claims-container {
        padding: 20px 0;
    }
    
    .claim-info {
        grid-template-columns: 1fr;
    }
    
    .filter-group {
        flex-direction: column;
    }
    
    .filter-btn {
        width: 100%;
        text-align: center;
    }
    
    .search-box {
        width: 100%;
    }
    
    .sort-select {
        width: 100%;
    }
}
</style>

<div class="claims-container">
    <div class="container">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="fas fa-clipboard-list"></i> My Claims</h2>
                <p class="text-muted">Track and manage all your food donation claims</p>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background: #e3f2fd; color: #1976d2;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['total']; ?></div>
                    <div class="stats-label">Total Claims</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background: #fff3e0; color: #ed6c02;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['pending']; ?></div>
                    <div class="stats-label">Pending Claims</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background: #e8f5e9; color: #2e7d32;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['approved'] + $stats['completed']; ?></div>
                    <div class="stats-label">Active Claims</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background: #fbe9e7; color: #d32f2f;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stats-number"><?php echo number_format($impact['total_beneficiaries'] ?? 0); ?></div>
                    <div class="stats-label">Beneficiaries Served</div>
                </div>
            </div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-group">
                <div class="filter-buttons">
                    <button class="filter-btn <?php echo $status_filter == 'all' ? 'active' : ''; ?>" 
                            onclick="filterStatus('all')">All</button>
                    <button class="filter-btn <?php echo $status_filter == 'pending' ? 'active' : ''; ?>" 
                            onclick="filterStatus('pending')">
                        Pending (<?php echo $stats['pending']; ?>)
                    </button>
                    <button class="filter-btn <?php echo $status_filter == 'approved' ? 'active' : ''; ?>" 
                            onclick="filterStatus('approved')">
                        Approved (<?php echo $stats['approved']; ?>)
                    </button>
                    <button class="filter-btn <?php echo $status_filter == 'completed' ? 'active' : ''; ?>" 
                            onclick="filterStatus('completed')">
                        Completed (<?php echo $stats['completed']; ?>)
                    </button>
                    <button class="filter-btn <?php echo $status_filter == 'rejected' ? 'active' : ''; ?>" 
                            onclick="filterStatus('rejected')">
                        Rejected (<?php echo $stats['rejected']; ?>)
                    </button>
                </div>
                
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search by food or donor..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <i class="fas fa-search"></i>
                </div>
                
                <select id="sortSelect" class="sort-select">
                    <option value="created_at_desc" <?php echo $sort_by == 'created_at' && $sort_order == 'DESC' ? 'selected' : ''; ?>>Latest First</option>
                    <option value="created_at_asc" <?php echo $sort_by == 'created_at' && $sort_order == 'ASC' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="expiry_date_asc" <?php echo $sort_by == 'expiry_date' && $sort_order == 'ASC' ? 'selected' : ''; ?>>Expiry Date (Earliest)</option>
                    <option value="food_name_asc" <?php echo $sort_by == 'food_name' && $sort_order == 'ASC' ? 'selected' : ''; ?>>Food Name (A-Z)</option>
                    <option value="status_asc" <?php echo $sort_by == 'status' && $sort_order == 'ASC' ? 'selected' : ''; ?>>Status (A-Z)</option>
                </select>
            </div>
        </div>
        
        <!-- Claims List -->
        <div class="row" id="claimsList">
            <?php if (empty($claims)): ?>
                <div class="col-md-12">
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h4>No claims found</h4>
                        <p class="text-muted">You haven't claimed any food donations yet.</p>
                        <a href="available-food.php" class="btn btn-primary">Browse Available Food</a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($claims as $claim): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="claim-card">
                            <div class="card-header">
                                <h5>
                                    <i class="fas fa-utensils"></i> 
                                    <?php echo htmlspecialchars($claim['food_name']); ?>
                                </h5>
                                <span class="status-badge" style="background: <?php 
                                    echo $claim['status'] == 'pending' ? '#ff9800' : 
                                        ($claim['status'] == 'approved' ? '#2196f3' : 
                                        ($claim['status'] == 'completed' ? '#4caf50' : '#f44336')); 
                                ?>">
                                    <?php echo ucfirst($claim['status']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <?php if ($claim['image_path']): ?>
                                        <img src="../<?php echo $claim['image_path']; ?>" class="food-image" alt="<?php echo $claim['food_name']; ?>">
                                    <?php else: ?>
                                        <div class="food-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-utensils fa-2x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-grow-1">
                                        <div class="claim-info">
                                            <div class="info-item">
                                                <i class="fas fa-weight-hanging"></i>
                                                <div>
                                                    <div class="info-label">Quantity</div>
                                                    <div class="info-value"><?php echo htmlspecialchars($claim['quantity']); ?></div>
                                                </div>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-calendar-alt"></i>
                                                <div>
                                                    <div class="info-label">Expires</div>
                                                    <div class="info-value">
                                                        <?php echo date('M d, Y', strtotime($claim['expiry_date'])); ?>
                                                        <?php if (strtotime($claim['expiry_date']) < time()): ?>
                                                            <span class="badge bg-danger ms-1">Expired</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-store"></i>
                                                <div>
                                                    <div class="info-label">Donor</div>
                                                    <div class="info-value"><?php echo htmlspecialchars($claim['donor_org'] ?: $claim['donor_name']); ?></div>
                                                </div>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <div>
                                                    <div class="info-label">Location</div>
                                                    <div class="info-value"><?php echo htmlspecialchars($claim['pickup_city']); ?></div>
                                                </div>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-calendar-check"></i>
                                                <div>
                                                    <div class="info-label">Claimed On</div>
                                                    <div class="info-value"><?php echo date('M d, Y', strtotime($claim['created_at'])); ?></div>
                                                </div>
                                            </div>
                                            <?php if ($claim['pickup_date']): ?>
                                                <div class="info-item">
                                                    <i class="fas fa-truck"></i>
                                                    <div>
                                                        <div class="info-label">Pickup Date</div>
                                                        <div class="info-value"><?php echo date('M d, Y H:i', strtotime($claim['pickup_date'])); ?></div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="action-buttons">
                                    <button onclick="viewClaimDetails(<?php echo $claim['id']; ?>)" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                    
                                    <?php if ($claim['status'] == 'approved'): ?>
                                        <button onclick="markAsCompleted(<?php echo $claim['id']; ?>)" class="btn btn-sm btn-success">
                                            <i class="fas fa-check-circle"></i> Mark Completed
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($claim['status'] == 'completed' && !$claim['feedback_rating']): ?>
                                        <button onclick="addFeedback(<?php echo $claim['id']; ?>)" class="btn btn-sm btn-warning">
                                            <i class="fas fa-star"></i> Add Feedback
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($claim['status'] == 'pending'): ?>
                                        <button onclick="cancelClaim(<?php echo $claim['id']; ?>)" class="btn btn-sm btn-danger">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Claim Details Modal -->
<div class="modal fade" id="claimModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Claim Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="claimDetails">
                Loading...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Feedback</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="feedbackForm">
                    <input type="hidden" id="feedbackClaimId" name="claim_id">
                    <div class="form-group mb-3">
                        <label>Rating</label>
                        <div class="rating-stars">
                            <i class="fas fa-star" data-rating="1"></i>
                            <i class="fas fa-star" data-rating="2"></i>
                            <i class="fas fa-star" data-rating="3"></i>
                            <i class="fas fa-star" data-rating="4"></i>
                            <i class="fas fa-star" data-rating="5"></i>
                        </div>
                        <input type="hidden" id="rating" name="rating" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Comments</label>
                        <textarea class="form-control" id="feedbackComment" name="comment" rows="3" 
                                  placeholder="Share your experience with this donation..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitFeedback()">Submit Feedback</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
let currentClaimId = null;

// Filter by status
function filterStatus(status) {
    const url = new URL(window.location.href);
    url.searchParams.set('status', status);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        const url = new URL(window.location.href);
        url.searchParams.set('search', this.value);
        window.location.href = url.toString();
    }
});

// Sort functionality
document.getElementById('sortSelect').addEventListener('change', function() {
    const [sort_by, sort_order] = this.value.split('_');
    const url = new URL(window.location.href);
    url.searchParams.set('sort_by', sort_by);
    url.searchParams.set('sort_order', sort_order.toUpperCase());
    window.location.href = url.toString();
});

// View claim details
function viewClaimDetails(claimId) {
    $.ajax({
        url: '../api/get-claim-details.php',
        method: 'GET',
        data: { id: claimId },
        success: function(response) {
            if (response.success) {
                const claim = response.data;
                $('#claimDetails').html(`
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fas fa-box-open"></i> Donation Details</h6>
                            <p><strong>Food Name:</strong> ${claim.food_name}</p>
                            <p><strong>Quantity:</strong> ${claim.quantity}</p>
                            <p><strong>Expiry Date:</strong> ${new Date(claim.expiry_date).toLocaleDateString()}</p>
                            <p><strong>Category:</strong> ${claim.food_category}</p>
                            <p><strong>Packaging:</strong> ${claim.packaging_type}</p>
                            ${claim.food_description ? `<p><strong>Description:</strong> ${claim.food_description}</p>` : ''}
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-store"></i> Donor Information</h6>
                            <p><strong>Name:</strong> ${claim.donor_org || claim.donor_name}</p>
                            <p><strong>Phone:</strong> ${claim.donor_phone || 'Not provided'}</p>
                            <p><strong>Email:</strong> ${claim.donor_email}</p>
                            <p><strong>Pickup Address:</strong><br>${claim.pickup_address}<br>${claim.pickup_city}</p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6><i class="fas fa-info-circle"></i> Claim Information</h6>
                            <p><strong>Status:</strong> <span class="badge bg-${claim.status === 'pending' ? 'warning' : (claim.status === 'approved' ? 'info' : (claim.status === 'completed' ? 'success' : 'danger'))}">${claim.status}</span></p>
                            <p><strong>Claim Date:</strong> ${new Date(claim.created_at).toLocaleString()}</p>
                            ${claim.pickup_date ? `<p><strong>Preferred Pickup:</strong> ${new Date(claim.pickup_date).toLocaleString()}</p>` : ''}
                            ${claim.estimated_beneficiaries ? `<p><strong>Estimated Beneficiaries:</strong> ${claim.estimated_beneficiaries}</p>` : ''}
                            ${claim.notes ? `<p><strong>Notes:</strong> ${claim.notes}</p>` : ''}
                            ${claim.completed_date ? `<p><strong>Completed Date:</strong> ${new Date(claim.completed_date).toLocaleString()}</p>` : ''}
                            ${claim.feedback_rating ? `<p><strong>Your Rating:</strong> ${'★'.repeat(claim.feedback_rating)}${'☆'.repeat(5-claim.feedback_rating)}</p>` : ''}
                            ${claim.feedback_comment ? `<p><strong>Your Feedback:</strong> ${claim.feedback_comment}</p>` : ''}
                        </div>
                    </div>
                `);
                $('#claimModal').modal('show');
            } else {
                alert('Error loading claim details');
            }
        }
    });
}

// Mark claim as completed
function markAsCompleted(claimId) {
    if (confirm('Has the food been picked up and distributed? Mark as completed?')) {
        $.ajax({
            url: '../api/complete-claim.php',
            method: 'POST',
            data: { id: claimId },
            success: function(response) {
                if (response.success) {
                    alert('Claim marked as completed!');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}

// Add feedback
function addFeedback(claimId) {
    currentClaimId = claimId;
    $('#feedbackClaimId').val(claimId);
    $('#rating').val('');
    $('#feedbackComment').val('');
    $('.rating-stars i').removeClass('active');
    $('#feedbackModal').modal('show');
}

// Rating stars
$('.rating-stars i').on('click', function() {
    const rating = $(this).data('rating');
    $('#rating').val(rating);
    $('.rating-stars i').removeClass('active');
    $('.rating-stars i').each(function(index) {
        if ($(this).data('rating') <= rating) {
            $(this).addClass('active');
        }
    });
});

// Submit feedback
function submitFeedback() {
    const rating = $('#rating').val();
    if (!rating) {
        alert('Please select a rating');
        return;
    }
    
    $.ajax({
        url: '../api/add-feedback.php',
        method: 'POST',
        data: {
            claim_id: currentClaimId,
            rating: rating,
            comment: $('#feedbackComment').val()
        },
        success: function(response) {
            if (response.success) {
                alert('Feedback submitted successfully!');
                $('#feedbackModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        }
    });
}

// Cancel claim
function cancelClaim(claimId) {
    if (confirm('Are you sure you want to cancel this claim?')) {
        $.ajax({
            url: '../api/cancel-claim.php',
            method: 'POST',
            data: { id: claimId },
            success: function(response) {
                if (response.success) {
                    alert('Claim cancelled successfully');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>