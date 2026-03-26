<!<?php
// admin/settings.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['admin']);

$message = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_general'])) {
        $site_name = $_POST['site_name'] ?? 'Surplus Food Mapping Platform';
        $site_email = $_POST['site_email'] ?? '';
        $contact_phone = $_POST['contact_phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $about_text = $_POST['about_text'] ?? '';
        
        // Save to database or config file
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'site_name' => $site_name,
            'site_email' => $site_email,
            'contact_phone' => $contact_phone,
            'address' => $address,
            'about_text' => $about_text
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "General settings updated successfully!";
        
    } elseif (isset($_POST['update_notifications'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
        $donation_reminders = isset($_POST['donation_reminders']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'email_notifications' => $email_notifications,
            'sms_notifications' => $sms_notifications,
            'donation_reminders' => $donation_reminders
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "Notification settings updated successfully!";
        
    } elseif (isset($_POST['update_security'])) {
        $session_timeout = $_POST['session_timeout'] ?? 30;
        $max_login_attempts = $_POST['max_login_attempts'] ?? 5;
        $password_expiry = $_POST['password_expiry'] ?? 90;
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'session_timeout' => $session_timeout,
            'max_login_attempts' => $max_login_attempts,
            'password_expiry' => $password_expiry
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "Security settings updated successfully!";
        
    } elseif (isset($_POST['update_system'])) {
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        $allow_registration = isset($_POST['allow_registration']) ? 1 : 0;
        $require_approval = isset($_POST['require_approval']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'maintenance_mode' => $maintenance_mode,
            'allow_registration' => $allow_registration,
            'require_approval' => $require_approval
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "System settings updated successfully!";
    }
}

// Load current settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Set default values if not set
$defaults = [
    'site_name' => 'Surplus Food Mapping Platform',
    'site_email' => 'info@surplusfood.org',
    'contact_phone' => '+1 234 567 8900',
    'address' => '123 Food Street, City, Country',
    'about_text' => 'Connecting food donors with NGOs to reduce food waste and fight hunger.',
    'email_notifications' => 1,
    'sms_notifications' => 0,
    'donation_reminders' => 1,
    'session_timeout' => 30,
    'max_login_attempts' => 5,
    'password_expiry' => 90,
    'maintenance_mode' => 0,
    'allow_registration' => 1,
    'require_approval' => 1
];

foreach ($defaults as $key => $default) {
    if (!isset($settings[$key])) {
        $settings[$key] = $default;
    }
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>System Settings</h4>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <ul class="nav nav-tabs" id="settingsTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                                <i class="fas fa-cog"></i> General
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button" role="tab">
                                <i class="fas fa-bell"></i> Notifications
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                                <i class="fas fa-shield-alt"></i> Security
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button" role="tab">
                                <i class="fas fa-server"></i> System
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="database-tab" data-bs-toggle="tab" data-bs-target="#database" type="button" role="tab">
                                <i class="fas fa-database"></i> Database
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content mt-4">
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="site_name" class="form-label">Site Name</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                           value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="site_email" class="form-label">Site Email</label>
                                    <input type="email" class="form-control" id="site_email" name="site_email" 
                                           value="<?php echo htmlspecialchars($settings['site_email']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="contact_phone" class="form-label">Contact Phone</label>
                                    <input type="text" class="form-control" id="contact_phone" name="contact_phone" 
                                           value="<?php echo htmlspecialchars($settings['contact_phone']); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($settings['address']); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="about_text" class="form-label">About Text</label>
                                    <textarea class="form-control" id="about_text" name="about_text" rows="5"><?php echo htmlspecialchars($settings['about_text']); ?></textarea>
                                </div>
                                
                                <button type="submit" name="update_general" class="btn btn-primary">Save General Settings</button>
                            </form>
                        </div>
                        
                        <!-- Notification Settings -->
                        <div class="tab-pane fade" id="notifications" role="tabpanel">
                            <form method="POST" action="">
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="email_notifications" name="email_notifications" 
                                           <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="email_notifications">Enable Email Notifications</label>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="sms_notifications" name="sms_notifications" 
                                           <?php echo $settings['sms_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_notifications">Enable SMS Notifications</label>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="donation_reminders" name="donation_reminders" 
                                           <?php echo $settings['donation_reminders'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="donation_reminders">Send Donation Reminders</label>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Notification settings apply to all users. Users can customize their own preferences in their profile.
                                </div>
                                
                                <button type="submit" name="update_notifications" class="btn btn-primary">Save Notification Settings</button>
                            </form>
                        </div>
                        
                        <!-- Security Settings -->
                        <div class="tab-pane fade" id="security" role="tabpanel">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="session_timeout" class="form-label">Session Timeout (minutes)</label>
                                    <input type="number" class="form-control" id="session_timeout" name="session_timeout" 
                                           value="<?php echo $settings['session_timeout']; ?>" min="5" max="240" required>
                                    <small class="text-muted">Time after which inactive users are automatically logged out.</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="max_login_attempts" class="form-label">Maximum Login Attempts</label>
                                    <input type="number" class="form-control" id="max_login_attempts" name="max_login_attempts" 
                                           value="<?php echo $settings['max_login_attempts']; ?>" min="3" max="20" required>
                                    <small class="text-muted">Number of failed login attempts before account lockout.</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password_expiry" class="form-label">Password Expiry (days)</label>
                                    <input type="number" class="form-control" id="password_expiry" name="password_expiry" 
                                           value="<?php echo $settings['password_expiry']; ?>" min="30" max="365" required>
                                    <small class="text-muted">Days after which users must change their password. Set to 0 for no expiry.</small>
                                </div>
                                
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i> Changing security settings may affect user experience. Please test thoroughly.
                                </div>
                                
                                <button type="submit" name="update_security" class="btn btn-primary">Save Security Settings</button>
                            </form>
                        </div>
                        
                        <!-- System Settings -->
                        <div class="tab-pane fade" id="system" role="tabpanel">
                            <form method="POST" action="">
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="maintenance_mode" name="maintenance_mode" 
                                           <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="maintenance_mode">Maintenance Mode</label>
                                    <br>
                                    <small class="text-muted">When enabled, only admins can access the site. Regular users will see a maintenance message.</small>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="allow_registration" name="allow_registration" 
                                           <?php echo $settings['allow_registration'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="allow_registration">Allow New Registrations</label>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="require_approval" name="require_approval" 
                                           <?php echo $settings['require_approval'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="require_approval">Require Admin Approval for NGOs</label>
                                    <br>
                                    <small class="text-muted">NGO accounts will need admin approval before they can use the platform.</small>
                                </div>
                                
                                <button type="submit" name="update_system" class="btn btn-primary">Save System Settings</button>
                            </form>
                        </div>
                        
                        <!-- Database Settings -->
                        <div class="tab-pane fade" id="database" role="tabpanel">
                            <div class="alert alert-info">
                                <h5><i class="fas fa-database"></i> Database Information</h5>
                                <?php
                                $tables = [];
                                $stmt = $pdo->query("SHOW TABLES");
                                while ($row = $stmt->fetch()) {
                                    $table = reset($row);
                                    $stmt2 = $pdo->query("SELECT COUNT(*) as count FROM $table");
                                    $count = $stmt2->fetch();
                                    $tables[] = ['name' => $table, 'rows' => $count['count']];
                                }
                                ?>
                                <table class="table table-sm mt-3">
                                    <thead>
                                        <tr>
                                            <th>Table Name</th>
                                            <th>Rows</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tables as $table): ?>
                                        <tr>
                                            <td><?php echo $table['name']; ?></td>
                                            <td><?php echo number_format($table['rows']); ?></td>
                                            <td>
                                                <button onclick="backupTable('<?php echo $table['name']; ?>')" class="btn btn-sm btn-primary">Backup</button>
                                                <button onclick="optimizeTable('<?php echo $table['name']; ?>')" class="btn btn-sm btn-info">Optimize</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <button onclick="fullBackup()" class="btn btn-success">Full Database Backup</button>
                                <button onclick="optimizeDatabase()" class="btn btn-info">Optimize Database</button>
                                <button onclick="clearCache()" class="btn btn-warning">Clear Cache</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function backupTable(tableName) {
    if (confirm(`Backup table "${tableName}"?`)) {
        window.location.href = `backup-table.php?table=${tableName}`;
    }
}

function optimizeTable(tableName) {
    if (confirm(`Optimize table "${tableName}"? This may improve performance.`)) {
        $.ajax({
            url: '../api/optimize-table.php',
            method: 'POST',
            data: { table: tableName },
            success: function(response) {
                if (response.success) {
                    alert('Table optimized successfully!');
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}

function fullBackup() {
    if (confirm('Create a full database backup? This may take a few moments.')) {
        window.location.href = 'backup-database.php';
    }
}

function optimizeDatabase() {
    if (confirm('Optimize all tables? This may improve performance.')) {
        $.ajax({
            url: '../api/optimize-database.php',
            method: 'POST',
            success: function(response) {
                if (response.success) {
                    alert('Database optimized successfully!');
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}

function clearCache() {
    if (confirm('Clear system cache?')) {
        $.ajax({
            url: '../api/clear-cache.php',
            method: 'POST',
            success: function(response) {
                if (response.success) {
                    alert('Cache cleared successfully!');
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>