<?php
// admin/manage-users.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['admin']);

// Get all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Manage Users</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Full Name</th>
                                    <th>User Type</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $user['user_type'] == 'admin' ? 'danger' : 
                                                ($user['user_type'] == 'donor' ? 'success' : 'info'); 
                                        ?>">
                                            <?php echo strtoupper($user['user_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['user_type'] == 'ngo'): ?>
                                            <span class="badge bg-<?php echo $user['is_approved'] ? 'success' : 'warning'; ?>">
                                                <?php echo $user['is_approved'] ? 'Approved' : 'Pending'; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <button onclick="viewUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-info">View</button>
                                        <?php if ($user['user_type'] == 'ngo' && !$user['is_approved']): ?>
                                            <button onclick="approveUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-success">Approve</button>
                                        <?php endif; ?>
                                        <?php if ($user['user_type'] != 'admin'): ?>
                                            <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-danger">Delete</button>
                                        <?php endif; ?>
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

<!-- Modal for User Details -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userDetails">
                Loading...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewUser(userId) {
    $.ajax({
        url: '../api/get-user-details.php',
        method: 'GET',
        data: { id: userId },
        success: function(response) {
            if (response.success) {
                const user = response.data;
                $('#userDetails').html(`
                    <p><strong>Username:</strong> ${user.username}</p>
                    <p><strong>Email:</strong> ${user.email}</p>
                    <p><strong>Full Name:</strong> ${user.full_name}</p>
                    <p><strong>Phone:</strong> ${user.phone || 'N/A'}</p>
                    <p><strong>Address:</strong> ${user.address || 'N/A'}</p>
                    <p><strong>User Type:</strong> ${user.user_type}</p>
                    ${user.organization_name ? `<p><strong>Organization:</strong> ${user.organization_name}</p>` : ''}
                    ${user.registration_number ? `<p><strong>Registration Number:</strong> ${user.registration_number}</p>` : ''}
                    <p><strong>Created:</strong> ${new Date(user.created_at).toLocaleString()}</p>
                `);
                $('#userModal').modal('show');
            } else {
                alert('Error loading user details');
            }
        }
    });
}

function approveUser(userId) {
    if (confirm('Approve this NGO account?')) {
        $.ajax({
            url: '../api/approve-user.php',
            method: 'POST',
            data: { id: userId },
            success: function(response) {
                if (response.success) {
                    alert('User approved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}

function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        $.ajax({
            url: '../api/delete-user.php',
            method: 'POST',
            data: { id: userId },
            success: function(response) {
                if (response.success) {
                    alert('User deleted successfully!');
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