<?php
// login.php
require_once 'config/db.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on user type
    switch($_SESSION['user_type']) {
        case 'donor':
            header("Location: donor/dashboard.php");
            break;
        case 'ngo':
            header("Location: ngo/dashboard.php");
            break;
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
    }
    exit();
}

$error = '';
$success = '';

// Get settings for login configuration
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default settings if not set
$max_login_attempts = $settings['max_login_attempts'] ?? 5;
$captcha_enabled = $settings['captcha_enabled'] ?? 1;

// Check if IP is blocked due to too many attempts
$ip_address = $_SERVER['REMOTE_ADDR'];
$stmt = $pdo->prepare("SELECT COUNT(*) as attempts, MAX(attempt_time) as last_attempt 
                       FROM login_attempts 
                       WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
$stmt->execute([$ip_address]);
$attempt = $stmt->fetch();

$show_captcha = false;
if ($attempt && $attempt['attempts'] >= $max_login_attempts) {
    $show_captcha = true;
    $error = "Too many failed login attempts. Please verify you are not a robot.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']) ? true : false;
    
    // Validate CAPTCHA if enabled and attempts exceeded
    if ($show_captcha && $captcha_enabled) {
        $captcha_response = $_POST['g-recaptcha-response'] ?? '';
        if (empty($captcha_response)) {
            $error = "Please complete the CAPTCHA verification.";
        } else {
            // Verify reCAPTCHA
            $secret_key = $settings['recaptcha_secret_key'] ?? 'your_secret_key';
            $verify_url = "https://www.google.com/recaptcha/api/siteverify";
            $response = file_get_contents($verify_url . "?secret=" . $secret_key . "&response=" . $captcha_response);
            $response_data = json_decode($response);
            
            if (!$response_data->success) {
                $error = "CAPTCHA verification failed. Please try again.";
            }
        }
    }
    
    if (empty($error)) {
        // Check if account is locked
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && $user['is_locked'] && $user['lock_until'] > date('Y-m-d H:i:s')) {
            $error = "Your account is temporarily locked. Please try again after " . date('H:i:s', strtotime($user['lock_until'])) . ".";
        } elseif ($user && password_verify($password, $user['password'])) {
            // Successful login
            // Reset login attempts
            $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR user_id = ?");
            $stmt->execute([$ip_address, $user['id']]);
            
            // Update last login
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW(), login_count = login_count + 1 WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['login_time'] = time();
            
            // Set remember me cookie if requested
            if ($remember_me) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 days
                
                // Store token in database
                $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, FROM_UNIXTIME(?))");
                $stmt->execute([$user['id'], $token, $expiry]);
                
                // Set cookie
                setcookie('remember_token', $token, $expiry, '/', '', false, true);
            }
            
            // Check if password needs to be changed
            $password_expiry = $settings['password_expiry'] ?? 90;
            if ($password_expiry > 0 && $user['password_changed_at']) {
                $last_change = strtotime($user['password_changed_at']);
                $days_since_change = (time() - $last_change) / (60 * 60 * 24);
                
                if ($days_since_change > $password_expiry) {
                    $_SESSION['force_password_change'] = true;
                    header("Location: change-password.php?expired=1");
                    exit();
                }
            }
            
            // Check if 2FA is enabled for user
            if ($user['two_factor_enabled']) {
                $_SESSION['2fa_user_id'] = $user['id'];
                header("Location: 2fa-verify.php");
                exit();
            }
            
            // Check if user is approved (for NGOs)
            if ($user['user_type'] == 'ngo' && !$user['is_approved']) {
                $error = "Your account is pending approval. Please wait for admin approval.";
                session_destroy();
            } else {
                // Redirect based on user type
                switch($user['user_type']) {
                    case 'donor':
                        header("Location: donor/dashboard.php");
                        break;
                    case 'ngo':
                        header("Location: ngo/dashboard.php");
                        break;
                    case 'admin':
                        header("Location: admin/dashboard.php");
                        break;
                }
                exit();
            }
        } else {
            // Failed login - record attempt
            $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, email, user_id, attempt_time) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$ip_address, $email, $user['id'] ?? null]);
            
            // Get attempt count
            $stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM login_attempts 
                                   WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stmt->execute([$ip_address]);
            $attempt_count = $stmt->fetch()['attempts'];
            
            $remaining_attempts = $max_login_attempts - $attempt_count;
            
            if ($remaining_attempts <= 0) {
                $error = "Too many failed attempts. Your IP is temporarily blocked for 15 minutes.";
                $show_captcha = true;
            } else {
                $error = "Invalid email or password. You have $remaining_attempts attempt(s) remaining.";
            }
            
            // Lock account if too many attempts for specific user
            if ($user && $attempt_count >= $max_login_attempts) {
                $lock_until = date('Y-m-d H:i:s', strtotime('+30 minutes'));
                $stmt = $pdo->prepare("UPDATE users SET is_locked = 1, lock_until = ? WHERE id = ?");
                $stmt->execute([$lock_until, $user['id']]);
                $error = "Your account has been locked for 30 minutes due to too many failed attempts.";
            }
        }
    }
}
?>

<style>
.login-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
}

.login-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    overflow: hidden;
    max-width: 450px;
    width: 100%;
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

.login-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    text-align: center;
}

.login-header h3 {
    margin: 0;
    font-weight: 600;
}

.login-header p {
    margin: 10px 0 0;
    opacity: 0.9;
}

.login-body {
    padding: 40px;
}

.form-group {
    margin-bottom: 25px;
    position: relative;
}

.form-group input {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s ease;
}

.form-group input:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #4a5568;
}

.form-group i {
    position: absolute;
    right: 15px;
    top: 45px;
    color: #a0aec0;
    cursor: pointer;
}

.remember-forgot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    font-size: 14px;
}

.remember-forgot label {
    margin: 0;
    font-weight: normal;
}

.remember-forgot a {
    color: #667eea;
    text-decoration: none;
}

.remember-forgot a:hover {
    text-decoration: underline;
}

.btn-login {
    width: 100%;
    padding: 12px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-login:active {
    transform: translateY(0);
}

.social-login {
    margin-top: 30px;
    text-align: center;
    border-top: 1px solid #e1e8ed;
    padding-top: 30px;
}

.social-login p {
    color: #718096;
    margin-bottom: 15px;
}

.social-buttons {
    display: flex;
    gap: 10px;
    justify-content: center;
}

.social-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    transition: transform 0.3s ease;
    text-decoration: none;
}

.social-btn:hover {
    transform: translateY(-2px);
    color: white;
}

.social-btn.facebook {
    background: #3b5998;
}

.social-btn.google {
    background: #db4437;
}

.social-btn.twitter {
    background: #1da1f2;
}

.register-link {
    text-align: center;
    margin-top: 25px;
    padding-top: 25px;
    border-top: 1px solid #e1e8ed;
}

.register-link a {
    color: #667eea;
    text-decoration: none;
    font-weight: 600;
}

.register-link a:hover {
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
</style>

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <h3><i class="fas fa-utensils"></i> Welcome Back</h3>
            <p>Sign in to your account</p>
        </div>
        
        <div class="login-body">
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
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                           required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <i class="fas fa-eye" onclick="togglePassword()"></i>
                </div>
                
                <div class="remember-forgot">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember_me"> Remember me
                    </label>
                    <a href="forgot-password.php">Forgot Password?</a>
                </div>
                
                <?php if ($show_captcha && $captcha_enabled): ?>
                    <div class="g-recaptcha" data-sitekey="<?php echo $settings['recaptcha_site_key'] ?? 'your_site_key'; ?>"></div>
                <?php endif; ?>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <div class="social-login">
                <p>Or sign in with</p>
                <div class="social-buttons">
                    <a href="#" class="social-btn facebook" onclick="socialLogin('facebook')">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-btn google" onclick="socialLogin('google')">
                        <i class="fab fa-google"></i>
                    </a>
                    <a href="#" class="social-btn twitter" onclick="socialLogin('twitter')">
                        <i class="fab fa-twitter"></i>
                    </a>
                </div>
            </div>
            
            <div class="register-link">
                Don't have an account? <a href="register.php">Sign up now</a>
            </div>
        </div>
    </div>
</div>

<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script>
function togglePassword() {
    const password = document.getElementById('password');
    const icon = document.querySelector('.form-group i');
    
    if (password.type === 'password') {
        password.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        password.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function socialLogin(provider) {
    alert('Social login feature will be available soon!');
    // Redirect to social login handler
    // window.location.href = `social-login.php?provider=${provider}`;
}

// Add loading state on form submit
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.querySelector('.btn-login');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';
    btn.disabled = true;
});
</script>

<?php require_once 'includes/footer.php'; ?>