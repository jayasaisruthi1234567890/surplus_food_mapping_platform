<?php
// register.php
require_once 'config/db.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get system settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Check if registration is allowed
if (isset($settings['allow_registration']) && $settings['allow_registration'] == 0) {
    header("Location: registration-closed.php");
    exit();
}

$error = '';
$success = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $form_data = [
        'username' => trim($_POST['username'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'user_type' => $_POST['user_type'] ?? 'donor',
        'organization_name' => trim($_POST['organization_name'] ?? ''),
        'registration_number' => trim($_POST['registration_number'] ?? ''),
        'agree_terms' => isset($_POST['agree_terms']) ? true : false
    ];
    
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate CAPTCHA if enabled
    $captcha_enabled = $settings['captcha_enabled'] ?? 1;
    if ($captcha_enabled) {
        $captcha_response = $_POST['g-recaptcha-response'] ?? '';
        if (empty($captcha_response)) {
            $error = "Please complete the CAPTCHA verification.";
        } else {
            $secret_key = $settings['recaptcha_secret_key'] ?? 'your_secret_key';
            $verify_url = "https://www.google.com/recaptcha/api/siteverify";
            $response = file_get_contents($verify_url . "?secret=" . $secret_key . "&response=" . $captcha_response);
            $response_data = json_decode($response);
            
            if (!$response_data->success) {
                $error = "CAPTCHA verification failed. Please try again.";
            }
        }
    }
    
    // Validation
    if (empty($error)) {
        if (empty($form_data['username'])) {
            $error = "Username is required";
        } elseif (strlen($form_data['username']) < 3) {
            $error = "Username must be at least 3 characters long";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $form_data['username'])) {
            $error = "Username can only contain letters, numbers, and underscores";
        } elseif (empty($form_data['email'])) {
            $error = "Email is required";
        } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format";
        } elseif (empty($form_data['full_name'])) {
            $error = "Full name is required";
        } elseif (empty($password)) {
            $error = "Password is required";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = "Password must contain at least one uppercase letter";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $error = "Password must contain at least one lowercase letter";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = "Password must contain at least one number";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } elseif (!$form_data['agree_terms']) {
            $error = "You must agree to the Terms and Conditions";
        } elseif ($form_data['user_type'] == 'ngo') {
            if (empty($form_data['organization_name'])) {
                $error = "Organization name is required for NGO registration";
            } elseif (empty($form_data['registration_number'])) {
                $error = "Registration number is required for NGO registration";
            }
        }
    }
    
    // Check if username exists
    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$form_data['username']]);
        if ($stmt->fetch()) {
            $error = "Username already exists. Please choose a different username.";
        }
    }
    
    // Check if email exists
    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$form_data['email']]);
        if ($stmt->fetch()) {
            $error = "Email already registered. Please use a different email or <a href='login.php'>login</a>.";
        }
    }
    
    // Check phone number uniqueness (if provided)
    if (empty($error) && !empty($form_data['phone'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$form_data['phone']]);
        if ($stmt->fetch()) {
            $error = "Phone number already registered. Please use a different number.";
        }
    }
    
    // Proceed with registration
    if (empty($error)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Determine if account needs approval
        $require_approval = $settings['require_approval'] ?? 1;
        $is_approved = ($form_data['user_type'] == 'donor') ? 1 : ($require_approval ? 0 : 1);
        
        // Generate verification token
        $verification_token = bin2hex(random_bytes(32));
        
        $sql = "INSERT INTO users (username, email, password, full_name, phone, address, user_type, 
                organization_name, registration_number, is_approved, verification_token, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([
            $form_data['username'],
            $form_data['email'],
            $hashed_password,
            $form_data['full_name'],
            $form_data['phone'],
            $form_data['address'],
            $form_data['user_type'],
            $form_data['organization_name'],
            $form_data['registration_number'],
            $is_approved,
            $verification_token
        ])) {
            $user_id = $pdo->lastInsertId();
            
            // Send verification email
            sendVerificationEmail($form_data['email'], $form_data['full_name'], $verification_token);
            
            // Create notification for admin if NGO needs approval
            if ($form_data['user_type'] == 'ngo' && $require_approval) {
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message) 
                                       VALUES (1, 'New NGO Registration', ?)");
                $message = "A new NGO '{$form_data['organization_name']}' has registered and needs approval.";
                $stmt->execute([$message]);
            }
            
            // Set success message based on user type
            if ($form_data['user_type'] == 'ngo' && $require_approval) {
                $success = "Registration successful! Your account is pending admin approval. You will receive an email once approved. Please check your email to verify your account.";
            } else {
                $success = "Registration successful! Please check your email to verify your account before logging in.";
            }
            
            // Clear form data
            $form_data = [];
            
            // Auto login if account is auto-approved
            if ($is_approved) {
                $_SESSION['temp_user_id'] = $user_id;
                $_SESSION['temp_email'] = $form_data['email'];
                header("refresh:3;url=verify-email.php?email=" . urlencode($form_data['email']));
            }
        } else {
            $error = "Registration failed. Please try again later.";
        }
    }
}

function sendVerificationEmail($email, $name, $token) {
    $verification_link = "http://" . $_SERVER['HTTP_HOST'] . "/verify-email.php?token=" . $token;
    $subject = "Verify Your Email - Surplus Food Platform";
    
    $message = "Hello $name,\n\n";
    $message .= "Thank you for registering with Surplus Food Platform!\n\n";
    $message .= "Please click the link below to verify your email address:\n";
    $message .= $verification_link . "\n\n";
    $message .= "If you did not create an account, please ignore this email.\n\n";
    $message .= "Best regards,\nSurplus Food Platform Team";
    
    // In production, use PHPMailer or similar
    // mail($email, $subject, $message, "From: noreply@surplusfood.org");
    
    // For demo, just log
    error_log("Verification email sent to: $email with token: $token");
}
?>

<style>
.register-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 20px;
}

.register-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    max-width: 800px;
    margin: 0 auto;
    overflow: hidden;
    animation: slideUp 0.5s ease;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.register-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    text-align: center;
}

.register-header h3 {
    margin: 0;
    font-weight: 600;
}

.register-header p {
    margin: 10px 0 0;
    opacity: 0.9;
}

.register-body {
    padding: 40px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #4a5568;
}

.form-group label .required {
    color: #e53e3e;
    margin-left: 4px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group input.error,
.form-group select.error,
.form-group textarea.error {
    border-color: #e53e3e;
}

.error-message {
    color: #e53e3e;
    font-size: 12px;
    margin-top: 5px;
    display: block;
}

.password-strength {
    margin-top: 8px;
    height: 4px;
    background: #e1e8ed;
    border-radius: 2px;
    overflow: hidden;
}

.password-strength-bar {
    height: 100%;
    width: 0;
    transition: width 0.3s ease;
}

.password-strength-text {
    font-size: 12px;
    margin-top: 5px;
    display: block;
}

.user-type-buttons {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
}

.user-type-btn {
    flex: 1;
    padding: 12px;
    border: 2px solid #e1e8ed;
    border-radius: 10px;
    background: white;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
}

.user-type-btn i {
    font-size: 24px;
    display: block;
    margin-bottom: 8px;
}

.user-type-btn.active {
    border-color: #667eea;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.user-type-btn:hover:not(.active) {
    border-color: #667eea;
    transform: translateY(-2px);
}

.ngo-fields {
    display: none;
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.checkbox-group input {
    width: auto;
    margin: 0;
}

.checkbox-group label {
    margin: 0;
    font-weight: normal;
}

.btn-register {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.btn-register:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-register:active {
    transform: translateY(0);
}

.login-link {
    text-align: center;
    margin-top: 25px;
    padding-top: 25px;
    border-top: 1px solid #e1e8ed;
}

.login-link a {
    color: #667eea;
    text-decoration: none;
    font-weight: 600;
}

.login-link a:hover {
    text-decoration: underline;
}

.alert {
    padding: 12px 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-danger {
    background: #fed7d7;
    color: #c53030;
    border-left: 4px solid #c53030;
}

.alert-success {
    background: #c6f6d5;
    color: #22543d;
    border-left: 4px solid #22543d;
}

.alert i {
    font-size: 18px;
}

.g-recaptcha {
    margin-bottom: 20px;
    display: flex;
    justify-content: center;
}

.terms-link {
    color: #667eea;
    text-decoration: none;
}

.terms-link:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .register-body {
        padding: 20px;
    }
    
    .user-type-buttons {
        flex-direction: column;
    }
}
</style>

<div class="register-container">
    <div class="register-card">
        <div class="register-header">
            <h3><i class="fas fa-user-plus"></i> Create Account</h3>
            <p>Join us in reducing food waste and fighting hunger</p>
        </div>
        
        <div class="register-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
                <div class="login-link">
                    <a href="login.php">Click here to login</a>
                </div>
            <?php else: ?>
                <form method="POST" action="" id="registerForm">
                    <div class="user-type-buttons">
                        <div class="user-type-btn <?php echo ($form_data['user_type'] ?? 'donor') == 'donor' ? 'active' : ''; ?>" 
                             onclick="selectUserType('donor')">
                            <i class="fas fa-hand-holding-heart"></i>
                            <span>Food Donor</span>
                        </div>
                        <div class="user-type-btn <?php echo ($form_data['user_type'] ?? '') == 'ngo' ? 'active' : ''; ?>" 
                             onclick="selectUserType('ngo')">
                            <i class="fas fa-building"></i>
                            <span>NGO / Charity</span>
                        </div>
                    </div>
                    
                    <input type="hidden" name="user_type" id="user_type" value="<?php echo htmlspecialchars($form_data['user_type'] ?? 'donor'); ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username <span class="required">*</span></label>
                            <input type="text" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($form_data['username'] ?? ''); ?>" 
                                   required autofocus>
                            <small class="form-text">Only letters, numbers, and underscores</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" required>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="passwordStrengthBar"></div>
                            </div>
                            <span class="password-strength-text" id="passwordStrengthText"></span>
                            <small class="form-text">At least 6 characters with uppercase, lowercase, and numbers</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                            <span id="passwordMatchMsg" class="error-message"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="full_name">Full Name <span class="required">*</span></label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="2"><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div id="ngo-fields" class="ngo-fields" style="display: <?php echo ($form_data['user_type'] ?? 'donor') == 'ngo' ? 'block' : 'none'; ?>">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="organization_name">Organization Name</label>
                                <input type="text" id="organization_name" name="organization_name" 
                                       value="<?php echo htmlspecialchars($form_data['organization_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="registration_number">Registration Number</label>
                                <input type="text" id="registration_number" name="registration_number" 
                                       value="<?php echo htmlspecialchars($form_data['registration_number'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="agree_terms" name="agree_terms" <?php echo isset($form_data['agree_terms']) && $form_data['agree_terms'] ? 'checked' : ''; ?>>
                        <label for="agree_terms">
                            I agree to the <a href="terms.php" target="_blank" class="terms-link">Terms and Conditions</a> and 
                            <a href="privacy.php" target="_blank" class="terms-link">Privacy Policy</a> <span class="required">*</span>
                        </label>
                    </div>
                    
                    <?php if ($captcha_enabled): ?>
                        <div class="g-recaptcha" data-sitekey="<?php echo $settings['recaptcha_site_key'] ?? 'your_site_key'; ?>"></div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn-register">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Sign in</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script>
function selectUserType(type) {
    document.getElementById('user_type').value = type;
    const donorBtn = document.querySelector('.user-type-btn:first-child');
    const ngoBtn = document.querySelector('.user-type-btn:last-child');
    const ngoFields = document.getElementById('ngo-fields');
    
    if (type === 'donor') {
        donorBtn.classList.add('active');
        ngoBtn.classList.remove('active');
        ngoFields.style.display = 'none';
        
        // Remove required attributes from NGO fields
        document.getElementById('organization_name').removeAttribute('required');
        document.getElementById('registration_number').removeAttribute('required');
    } else {
        donorBtn.classList.remove('active');
        ngoBtn.classList.add('active');
        ngoFields.style.display = 'block';
        
        // Add required attributes to NGO fields
        document.getElementById('organization_name').setAttribute('required', 'required');
        document.getElementById('registration_number').setAttribute('required', 'required');
    }
}

// Password strength checker
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');
    
    let strength = 0;
    let message = '';
    
    if (password.length >= 6) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    switch(strength) {
        case 0:
        case 1:
            strengthBar.style.width = '20%';
            strengthBar.style.backgroundColor = '#e53e3e';
            message = 'Very Weak';
            break;
        case 2:
            strengthBar.style.width = '40%';
            strengthBar.style.backgroundColor = '#ed8936';
            message = 'Weak';
            break;
        case 3:
            strengthBar.style.width = '60%';
            strengthBar.style.backgroundColor = '#ecc94b';
            message = 'Fair';
            break;
        case 4:
            strengthBar.style.width = '80%';
            strengthBar.style.backgroundColor = '#48bb78';
            message = 'Good';
            break;
        case 5:
            strengthBar.style.width = '100%';
            strengthBar.style.backgroundColor = '#38a169';
            message = 'Strong';
            break;
    }
    
    strengthText.textContent = message;
});

// Password match checker
function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const matchMsg = document.getElementById('passwordMatchMsg');
    
    if (confirm.length > 0) {
        if (password === confirm) {
            matchMsg.textContent = '';
        } else {
            matchMsg.textContent = 'Passwords do not match';
        }
    } else {
        matchMsg.textContent = '';
    }
}

document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
document.getElementById('password').addEventListener('input', checkPasswordMatch);

// Username availability check
let usernameTimeout;
document.getElementById('username').addEventListener('input', function() {
    clearTimeout(usernameTimeout);
    const username = this.value;
    
    if (username.length >= 3) {
        usernameTimeout = setTimeout(function() {
            $.ajax({
                url: 'api/check-username.php',
                method: 'POST',
                data: { username: username },
                success: function(response) {
                    const usernameField = document.getElementById('username');
                    if (response.exists) {
                        usernameField.classList.add('error');
                        if (!document.getElementById('username-error')) {
                            const error = document.createElement('span');
                            error.id = 'username-error';
                            error.className = 'error-message';
                            error.textContent = 'Username already taken';
                            usernameField.parentNode.appendChild(error);
                        }
                    } else {
                        usernameField.classList.remove('error');
                        const error = document.getElementById('username-error');
                        if (error) error.remove();
                    }
                }
            });
        }, 500);
    }
});

// Email availability check
let emailTimeout;
document.getElementById('email').addEventListener('input', function() {
    clearTimeout(emailTimeout);
    const email = this.value;
    
    if (email.length > 5 && email.includes('@')) {
        emailTimeout = setTimeout(function() {
            $.ajax({
                url: 'api/check-email.php',
                method: 'POST',
                data: { email: email },
                success: function(response) {
                    const emailField = document.getElementById('email');
                    if (response.exists) {
                        emailField.classList.add('error');
                        if (!document.getElementById('email-error')) {
                            const error = document.createElement('span');
                            error.id = 'email-error';
                            error.className = 'error-message';
                            error.textContent = 'Email already registered';
                            emailField.parentNode.appendChild(error);
                        }
                    } else {
                        emailField.classList.remove('error');
                        const error = document.getElementById('email-error');
                        if (error) error.remove();
                    }
                }
            });
        }, 500);
    }
});

// Form validation on submit
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if (password !== confirm) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
    
    const usernameField = document.getElementById('username');
    if (usernameField.classList.contains('error')) {
        e.preventDefault();
        alert('Username is already taken. Please choose a different username.');
        return false;
    }
    
    const emailField = document.getElementById('email');
    if (emailField.classList.contains('error')) {
        e.preventDefault();
        alert('Email is already registered. Please use a different email or login.');
        return false;
    }
    
    const btn = document.querySelector('.btn-register');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating account...';
    btn.disabled = true;
});
</script>

<?php require_once 'includes/footer.php'; ?>