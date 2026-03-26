<?php
// admin/settings.php
require_once '../config/db.php';
require_once '../includes/auth-check.php';
checkUserType(['admin']);

$message = '';
$error = '';

// Create settings table if it doesn't exist
$pdo->exec("CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_general'])) {
        $site_name = trim($_POST['site_name'] ?? 'Surplus Food Mapping Platform');
        $site_email = trim($_POST['site_email'] ?? '');
        $contact_phone = trim($_POST['contact_phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $about_text = trim($_POST['about_text'] ?? '');
        $facebook_url = trim($_POST['facebook_url'] ?? '');
        $twitter_url = trim($_POST['twitter_url'] ?? '');
        $instagram_url = trim($_POST['instagram_url'] ?? '');
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'site_name' => $site_name,
            'site_email' => $site_email,
            'contact_phone' => $contact_phone,
            'address' => $address,
            'about_text' => $about_text,
            'facebook_url' => $facebook_url,
            'twitter_url' => $twitter_url,
            'instagram_url' => $instagram_url
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "General settings updated successfully!";
        
    } elseif (isset($_POST['update_notifications'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
        $donation_reminders = isset($_POST['donation_reminders']) ? 1 : 0;
        $claim_notifications = isset($_POST['claim_notifications']) ? 1 : 0;
        $newsletter_enabled = isset($_POST['newsletter_enabled']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'email_notifications' => $email_notifications,
            'sms_notifications' => $sms_notifications,
            'donation_reminders' => $donation_reminders,
            'claim_notifications' => $claim_notifications,
            'newsletter_enabled' => $newsletter_enabled
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "Notification settings updated successfully!";
        
    } elseif (isset($_POST['update_security'])) {
        $session_timeout = (int)($_POST['session_timeout'] ?? 30);
        $max_login_attempts = (int)($_POST['max_login_attempts'] ?? 5);
        $password_expiry = (int)($_POST['password_expiry'] ?? 90);
        $two_factor_auth = isset($_POST['two_factor_auth']) ? 1 : 0;
        $captcha_enabled = isset($_POST['captcha_enabled']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'session_timeout' => $session_timeout,
            'max_login_attempts' => $max_login_attempts,
            'password_expiry' => $password_expiry,
            'two_factor_auth' => $two_factor_auth,
            'captcha_enabled' => $captcha_enabled
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "Security settings updated successfully!";
        
    } elseif (isset($_POST['update_system'])) {
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        $allow_registration = isset($_POST['allow_registration']) ? 1 : 0;
        $require_approval = isset($_POST['require_approval']) ? 1 : 0;
        $auto_delete_expired = isset($_POST['auto_delete_expired']) ? 1 : 0;
        $expiry_days = (int)($_POST['expiry_days'] ?? 7);
        $max_donations_per_day = (int)($_POST['max_donations_per_day'] ?? 10);
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'maintenance_mode' => $maintenance_mode,
            'allow_registration' => $allow_registration,
            'require_approval' => $require_approval,
            'auto_delete_expired' => $auto_delete_expired,
            'expiry_days' => $expiry_days,
            'max_donations_per_day' => $max_donations_per_day
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "System settings updated successfully!";
        
    } elseif (isset($_POST['update_email'])) {
        $smtp_host = trim($_POST['smtp_host'] ?? '');
        $smtp_port = (int)($_POST['smtp_port'] ?? 587);
        $smtp_username = trim($_POST['smtp_username'] ?? '');
        $smtp_password = trim($_POST['smtp_password'] ?? '');
        $smtp_encryption = $_POST['smtp_encryption'] ?? 'tls';
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        
        $settings = [
            'smtp_host' => $smtp_host,
            'smtp_port' => $smtp_port,
            'smtp_username' => $smtp_username,
            'smtp_password' => $smtp_password,
            'smtp_encryption' => $smtp_encryption
        ];
        
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "Email settings updated successfully!";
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
    'facebook_url' => '',
    'twitter_url' => '',
    'instagram_url' => '',
    'email_notifications' => 1,
    'sms_notifications' => 0,
    'donation_reminders' => 1,
    'claim_notifications' => 1,
    'newsletter_enabled' => 1,
    'session_timeout' => 30,
    'max_login_attempts' => 5,
    'password_expiry' => 90,
    'two_factor_auth' => 0,
    'captcha_enabled' => 1,
    'maintenance_mode' => 0,
    'allow_registration' => 1,
    'require_approval' => 1,
    'auto_delete_expired' => 1,
    'expiry_days' => 7,
    'max_donations_per_day' => 10,
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => '',
    'smtp_password' => '',
    'smtp_encryption' => 'tls'
];

foreach ($defaults as $key => $default) {
    if (!isset($settings[$key])) {
        $settings[$key] = $default;
    }
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<style>
.settings-tabs {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.settings-tabs .nav-link {
    color: #495057;
    padding: 12px 20px;
    border: none;
    transition: all 0.3s ease;
}

.settings-tabs .nav-link:hover {
    background-color: #f8f9fa;
    color: #007bff;
}

.settings-tabs .nav-link.active {
    background-color: #007bff;
    color: white;
    border-radius: 8px;
}

.settings-tabs .nav-link i {
    margin-right: 8px;
}

.setting-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    padding: 20px;
    margin-top: 20px;
}

.setting-section {
    border-bottom: 1px solid #e9ecef;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.setting-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
}

.form-text {
    font-size: 12px;
    color: #6c757d;
    margin-top: 5px;
}

.alert {
    border-radius: 8px;
    margin-bottom: 20px;
}

.btn-save {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    padding: 10px 30px;
    font-weight: 600;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}
</style>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="settings-tabs">
                <ul class="nav nav-tabs" id="settingsTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                            <i class="fas fa-globe"></i> General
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
                        <button class="nav-link" id="email-tab" data-bs-toggle="tab" data-bs-target="#email" type="button" role="tab">
                            <i class="fas fa-envelope"></i> Email
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="database-tab" data-bs-toggle="tab" data-bs-target="#database" type="button" role="tab">
                            <i class="fas fa-database"></i> Database
                        </button>
                    </li>
                </ul>
            </div>
            
            <div class="tab-content">
                <!-- General Settings -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <div class="setting-card">
                        <form method="POST" action="">
                            <div class="setting-section">
                                <h5><i class="fas fa-info-circle"></i> Basic Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="site_name">Site Name *</label>
                                            <input type="text" class="form-control" id="site_name" name="site_name" 
                                                   value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                                            <div class="form-text">The name of your website as it appears in the header and title.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="site_email">Site Email *</label>
                                            <input type="email" class="form-control" id="site_email" name="site_email" 
                                                   value="<?php echo htmlspecialchars($settings['site_email']); ?>" required>
                                            <div class="form-text">This email will be used for system notifications.</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="contact_phone">Contact Phone</label>
                                            <input type="text" class="form-control" id="contact_phone" name="contact_phone" 
                                                   value="<?php echo htmlspecialchars($settings['contact_phone']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="address">Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($settings['address']); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="about_text">About Text</label>
                                    <textarea class="form-control" id="about_text" name="about_text" rows="5"><?php echo htmlspecialchars($settings['about_text']); ?></textarea>
                                    <div class="form-text">This text will appear on the About Us page.</div>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-share-alt"></i> Social Media Links</h5>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="facebook_url"><i class="fab fa-facebook"></i> Facebook URL</label>
                                            <input type="url" class="form-control" id="facebook_url" name="facebook_url" 
                                                   value="<?php echo htmlspecialchars($settings['facebook_url']); ?>" placeholder="https://facebook.com/yourpage">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="twitter_url"><i class="fab fa-twitter"></i> Twitter URL</label>
                                            <input type="url" class="form-control" id="twitter_url" name="twitter_url" 
                                                   value="<?php echo htmlspecialchars($settings['twitter_url']); ?>" placeholder="https://twitter.com/yourhandle">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="instagram_url"><i class="fab fa-instagram"></i> Instagram URL</label>
                                            <input type="url" class="form-control" id="instagram_url" name="instagram_url" 
                                                   value="<?php echo htmlspecialchars($settings['instagram_url']); ?>" placeholder="https://instagram.com/yourprofile">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_general" class="btn btn-primary btn-save">
                                <i class="fas fa-save"></i> Save General Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Notification Settings -->
                <div class="tab-pane fade" id="notifications" role="tabpanel">
                    <div class="setting-card">
                        <form method="POST" action="">
                            <div class="setting-section">
                                <h5><i class="fas fa-envelope"></i> Email Notifications</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="email_notifications" name="email_notifications" 
                                           <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="email_notifications">Enable Email Notifications</label>
                                    <div class="form-text">Send email notifications to users for important events.</div>
                                </div>
                                
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="donation_reminders" name="donation_reminders" 
                                           <?php echo $settings['donation_reminders'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="donation_reminders">Send Donation Reminders</label>
                                    <div class="form-text">Remind donors about upcoming expiry dates.</div>
                                </div>
                                
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="claim_notifications" name="claim_notifications" 
                                           <?php echo $settings['claim_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="claim_notifications">Claim Notifications</label>
                                    <div class="form-text">Notify donors when their food is claimed.</div>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-phone"></i> SMS Notifications</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="sms_notifications" name="sms_notifications" 
                                           <?php echo $settings['sms_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_notifications">Enable SMS Notifications</label>
                                    <div class="form-text">Send SMS notifications for urgent updates.</div>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-newspaper"></i> Newsletter</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="newsletter_enabled" name="newsletter_enabled" 
                                           <?php echo $settings['newsletter_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="newsletter_enabled">Enable Newsletter</label>
                                    <div class="form-text">Allow users to subscribe to monthly newsletters.</div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_notifications" class="btn btn-primary btn-save">
                                <i class="fas fa-save"></i> Save Notification Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Security Settings -->
                <div class="tab-pane fade" id="security" role="tabpanel">
                    <div class="setting-card">
                        <form method="POST" action="">
                            <div class="setting-section">
                                <h5><i class="fas fa-clock"></i> Session Settings</h5>
                                <div class="form-group">
                                    <label for="session_timeout">Session Timeout (minutes)</label>
                                    <input type="number" class="form-control" id="session_timeout" name="session_timeout" 
                                           value="<?php echo $settings['session_timeout']; ?>" min="5" max="240" required>
                                    <div class="form-text">Time after which inactive users are automatically logged out.</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="max_login_attempts">Maximum Login Attempts</label>
                                    <input type="number" class="form-control" id="max_login_attempts" name="max_login_attempts" 
                                           value="<?php echo $settings['max_login_attempts']; ?>" min="3" max="20" required>
                                    <div class="form-text">Number of failed login attempts before account lockout.</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="password_expiry">Password Expiry (days)</label>
                                    <input type="number" class="form-control" id="password_expiry" name="password_expiry" 
                                           value="<?php echo $settings['password_expiry']; ?>" min="0" max="365" required>
                                    <div class="form-text">Days after which users must change their password. Set to 0 for no expiry.</div>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-lock"></i> Additional Security</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="two_factor_auth" name="two_factor_auth" 
                                           <?php echo $settings['two_factor_auth'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="two_factor_auth">Enable Two-Factor Authentication</label>
                                    <div class="form-text">Require users to set up 2FA for enhanced security.</div>
                                </div>
                                
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="captcha_enabled" name="captcha_enabled" 
                                           <?php echo $settings['captcha_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="captcha_enabled">Enable reCAPTCHA</label>
                                    <div class="form-text">Protect forms from spam and bots.</div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_security" class="btn btn-primary btn-save">
                                <i class="fas fa-save"></i> Save Security Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- System Settings -->
                <div class="tab-pane fade" id="system" role="tabpanel">
                    <div class="setting-card">
                        <form method="POST" action="">
                            <div class="setting-section">
                                <h5><i class="fas fa-tools"></i> System Status</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="maintenance_mode" name="maintenance_mode" 
                                           <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="maintenance_mode">Maintenance Mode</label>
                                    <div class="form-text">When enabled, only admins can access the site. Regular users will see a maintenance message.</div>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-user-plus"></i> Registration Settings</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="allow_registration" name="allow_registration" 
                                           <?php echo $settings['allow_registration'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="allow_registration">Allow New Registrations</label>
                                </div>
                                
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="require_approval" name="require_approval" 
                                           <?php echo $settings['require_approval'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="require_approval">Require Admin Approval for NGOs</label>
                                    <div class="form-text">NGO accounts will need admin approval before they can use the platform.</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="max_donations_per_day">Max Donations Per Day (Per User)</label>
                                    <input type="number" class="form-control" id="max_donations_per_day" name="max_donations_per_day" 
                                           value="<?php echo $settings['max_donations_per_day']; ?>" min="1" max="100" required>
                                    <div class="form-text">Limit the number of donations a user can post per day.</div>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-trash-alt"></i> Cleanup Settings</h5>
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="auto_delete_expired" name="auto_delete_expired" 
                                           <?php echo $settings['auto_delete_expired'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="auto_delete_expired">Auto-delete Expired Donations</label>
                                    <div class="form-text">Automatically delete donations that have expired.</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="expiry_days">Days to Keep Expired Donations</label>
                                    <input type="number" class="form-control" id="expiry_days" name="expiry_days" 
                                           value="<?php echo $settings['expiry_days']; ?>" min="1" max="30" required>
                                    <div class="form-text">Number of days to keep expired donations before deletion.</div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_system" class="btn btn-primary btn-save">
                                <i class="fas fa-save"></i> Save System Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Email Settings -->
                <div class="tab-pane fade" id="email" role="tabpanel">
                    <div class="setting-card">
                        <form method="POST" action="">
                            <div class="setting-section">
                                <h5><i class="fas fa-server"></i> SMTP Configuration</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="smtp_host">SMTP Host</label>
                                            <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                                                   value="<?php echo htmlspecialchars($settings['smtp_host']); ?>">
                                            <div class="form-text">e.g., smtp.gmail.com, smtp.mailtrap.io</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="smtp_port">SMTP Port</label>
                                            <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                                   value="<?php echo $settings['smtp_port']; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="smtp_username">SMTP Username</label>
                                            <input type="text" class="form-control" id="smtp_username" name="smtp_username" 
                                                   value="<?php echo htmlspecialchars($settings['smtp_username']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="smtp_password">SMTP Password</label>
                                            <input type="password" class="form-control" id="smtp_password" name="smtp_password" 
                                                   value="<?php echo htmlspecialchars($settings['smtp_password']); ?>">
                                            <div class="form-text">Leave blank to keep current password.</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="smtp_encryption">Encryption</label>
                                    <select class="form-control" id="smtp_encryption" name="smtp_encryption">
                                        <option value="tls" <?php echo $settings['smtp_encryption'] == 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo $settings['smtp_encryption'] == 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                        <option value="none" <?php echo $settings['smtp_encryption'] == 'none' ? 'selected' : ''; ?>>None</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="setting-section">
                                <h5><i class="fas fa-envelope"></i> Test Email</h5>
                                <div class="form-group">
                                    <label for="test_email">Send Test Email To</label>
                                    <input type="email" class="form-control" id="test_email" placeholder="Enter email address">
                                    <div class="form-text">Click the button below to test your email configuration.</div>
                                </div>
                                <button type="button" onclick="sendTestEmail()" class="btn btn-info">
                                    <i class="fas fa-paper-plane"></i> Send Test Email
                                </button>
                            </div>
                            
                            <button type="submit" name="update_email" class="btn btn-primary btn-save mt-3">
                                <i class="fas fa-save"></i> Save Email Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Database Settings -->
                <div class="tab-pane fade" id="database" role="tabpanel">
                    <div class="setting-card">
                        <div class="setting-section">
                            <h5><i class="fas fa-database"></i> Database Information</h5>
                            <?php
                            // Get database statistics
                            $db_size = 0;
                            $tables = [];
                            $stmt = $pdo->query("SHOW TABLE STATUS");
                            while ($row = $stmt->fetch()) {
                                $db_size += $row['Data_length'] + $row['Index_length'];
                                $tables[] = [
                                    'name' => $row['Name'],
                                    'rows' => $row['Rows'],
                                    'size' => $row['Data_length'] + $row['Index_length'],
                                    'created' => $row['Create_time']
                                ];
                            }
                            
                            $total_rows = array_sum(array_column($tables, 'rows'));
                            ?>
                            
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="alert alert-info text-center">
                                        <h5><?php echo count($tables); ?></h5>
                                        <small>Total Tables</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="alert alert-success text-center">
                                        <h5><?php echo number_format($total_rows); ?></h5>
                                        <small>Total Records</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="alert alert-warning text-center">
                                        <h5><?php echo round($db_size / (1024 * 1024), 2); ?> MB</h5>
                                        <small>Database Size</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>Table Name</th>
                                            <th>Rows</th>
                                            <th>Size (KB)</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tables as $table): ?>
                                        <tr>
                                            <td><?php echo $table['name']; ?></td>
                                            <td><?php echo number_format($table['rows']); ?></td>
                                            <td><?php echo round($table['size'] / 1024, 2); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($table['created'])); ?></td>
                                            <td>
                                                <button onclick="backupTable('<?php echo $table['name']; ?>')" class="btn btn-sm btn-primary" title="Backup">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <button onclick="optimizeTable('<?php echo $table['name']; ?>')" class="btn btn-sm btn-info" title="Optimize">
                                                    <i class="fas fa-hammer"></i>
                                                </button>
                                                <button onclick="viewTableData('<?php echo $table['name']; ?>')" class="btn btn-sm btn-secondary" title="View Data">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="setting-section">
                            <h5><i class="fas fa-tools"></i> Database Maintenance</h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <button onclick="fullBackup()" class="btn btn-success btn-block w-100 mb-2">
                                        <i class="fas fa-database"></i> Full Backup
                                    </button>
                                </div>
                                <div class="col-md-4">
                                    <button onclick="optimizeDatabase()" class="btn btn-info btn-block w-100 mb-2">
                                        <i class="fas fa-hammer"></i> Optimize Database
                                    </button>
                                </div>
                                <div class="col-md-4">
                                    <button onclick="clearCache()" class="btn btn-warning btn-block w-100 mb-2">
                                        <i class="fas fa-broom"></i> Clear Cache
                                    </button>
                                </div>
                            </div>
                            
                            <div class="alert alert-danger mt-3">
                                <i class="fas fa-exclamation-triangle"></i> 
                                <strong>Warning:</strong> Database operations can take time and may affect performance. 
                                Please ensure you have a backup before performing optimization operations.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function sendTestEmail() {
    const email = $('#test_email').val();
    if (!email) {
        alert('Please enter an email address');
        return;
    }
    
    $.ajax({
        url: '../api/test-email.php',
        method: 'POST',
        data: { email: email },
        success: function(response) {
            if (response.success) {
                alert('Test email sent successfully!');
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function() {
            alert('An error occurred. Please try again.');
        }
    });
}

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

function viewTableData(tableName) {
    window.open(`view-table.php?table=${tableName}`, '_blank', 'width=800,height=600');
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