<?php
require_once 'config/config.php';
require_once 'app/Controllers/AuthController.php';

$auth = new AuthController($pdo);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('CSRF validation failed');
    }

    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'] ?? 'student'; // Default to student

    // Basic validation
    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif ($role === 'teacher') {
        $verificationCode = $_POST['verification_code'] ?? '';
        $allowedCodes = ['4479', '2724'];
        if (!in_array($verificationCode, $allowedCodes)) {
            $error = "Invalid Teacher Verification Code.";
        }
    }

    if (empty($error)) {
        $result = $auth->register($username, $password, $role);
        if ($result === true) {
            $success = "Account created successfully! You can now login.";
        } else {
            $error = $result;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
</head>
<body>
    <div class="shapes-container">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
    <div class="container" style="display: flex; justify-content: center; align-items: center; min-height: 100vh;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 450px; text-align: center;">
            <h2>Join the Fun!</h2>
            
            <?php if ($error): ?>
                <div class="alert"><?php echo escape($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?php echo escape($success); ?></div>
                <p><a href="login.php" class="btn btn-primary">Go to Login</a></p>
            <?php else: ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                
                <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">Username</div>
                <input type="text" name="username" required placeholder="Choose a username">
                
                <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">Password</div>
                <input type="password" name="password" required placeholder="Create a password">
                
                <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">Confirm Password</div>
                <input type="password" name="confirm_password" required placeholder="Confirm password">
                
                <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">I am a:</div>
                <select name="role" id="roleSelect" onchange="toggleVerification()">
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                </select>

                <div id="verificationDiv" style="display: none;">
                    <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">Teacher Verification Code</div>
                    <input type="text" name="verification_code" placeholder="Enter code provided by admin">
                </div>
                
                <button type="submit" style="width: 100%;">Sign Up</button>
            </form>
            
            <p style="margin-top: 20px; font-size: 0.9rem;">
                Already have an account? <a href="login.php" style="color: var(--accent);">Login</a>
            </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleVerification() {
            var role = document.getElementById('roleSelect').value;
            var div = document.getElementById('verificationDiv');
            if (role === 'teacher') {
                div.style.display = 'block';
            } else {
                div.style.display = 'none';
            }
        }
    </script>
</body>
</html>
