<?php
// admin/manage-donations.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['admin']);

// Get all donations
$stmt = $pdo->query("SELECT d.*, u.full_name, u.organization_name 
                     FROM donations d 
                     JOIN users u ON d.donor_id = u.id 
                     ORDER BY d.created_at DESC");
$donations = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Manage Donations</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Food Name</th>
                                    <th>Donor</th>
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
                                    <td><?php echo htmlspecialchars($donation['organization_name'] ?: $donation['full_name']); ?></td>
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
                                        <button onclick="viewDonation(<?php echo $donation['id']; ?>)" class="btn btn-sm btn-info">View</button>
                                        <button onclick="deleteDonation(<?php echo $donation['id']; ?>)" class="btn btn-sm btn-danger">Delete</button>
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

<!-- Modal for Donation Details -->
<div class="modal fade" id="donationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Donation Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="donationDetails">
                Loading...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewDonation(donationId) {
    $.ajax({
        url: '../api/get-donation-details.php',
        method: 'GET',
        data: { id: donationId },
        success: function(response) {
            if (response.success) {
                const donation = response.data;
                $('#donationDetails').html(`
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Donation Details</h6>
                            <p><strong>Food Name:</strong> ${donation.food_name}</p>
                            <p><strong>Description:</strong> ${donation.food_description || 'N/A'}</p>
                            <p><strong>Quantity:</strong> ${donation.quantity}</p>
                            <p><strong>Expiry Date:</strong> ${new Date(donation.expiry_date).toLocaleDateString()}</p>
                            <p><strong>Category:</strong> ${donation.food_category}</p>
                            <p><strong>Packaging:</strong> ${donation.packaging_type}</p>
                        </div>
                        <div class="col-md-6">
                            <h6>Donor Information</h6>
                            <p><strong>Name:</strong> ${donation.donor_name}</p>
                            <p><strong>Organization:</strong> ${donation.organization_name || 'N/A'}</p>
                            <p><strong>Email:</strong> ${donation.donor_email}</p>
                            <p><strong>Phone:</strong> ${donation.donor_phone}</p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6>Pickup Location</h6>
                            <p><strong>Address:</strong> ${donation.pickup_address}</p>
                            <p><strong>City:</strong> ${donation.pickup_city}</p>
                            <p><strong>ZIP:</strong> ${donation.pickup_zip || 'N/A'}</p>
                        </div>
                    </div>
                    ${donation.image_path ? `<div class="row mt-3"><div class="col-md-12"><h6>Image</h6><img src="../${donation.image_path}" style="max-width: 100%;"></div></div>` : ''}
                `);
                $('#donationModal').modal('show');
            } else {
                alert('Error loading donation details');
            }
        }
    });
}

function deleteDonation(donationId) {
    if (confirm('Are you sure you want to delete this donation? This action cannot be undone.')) {
        $.ajax({
            url: '../api/delete-donation.php',
            method: 'POST',
            data: { id: donationId },
            success: function(response) {
                if (response.success) {
                    alert('Donation deleted successfully!');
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