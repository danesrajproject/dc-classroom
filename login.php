<?php
require_once 'config/config.php';
require_once 'app/Controllers/AuthController.php';

$auth = new AuthController($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('CSRF validation failed');
    }
    
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($auth->login($username, $password)) {
        if (isAdmin()) {
            redirect('/admin_dashboard.php');
        } elseif (isTeacher()) {
            redirect('/teacher_dashboard.php');
        } else {
            redirect('/dashboard.php');
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DC Quiz</title>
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
    <div class="container" style="display: flex; justify-content: center; align-items: center; height: 100vh;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 400px; text-align: center;">
            <h1>DC Quiz</h1>
            <p style="margin-bottom: 30px; opacity: 0.8;">Gamified Learning for Kids</p>
            
            <?php if ($error): ?>
                <div class="alert"><?php echo escape($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                
                <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">Username</div>
                <input type="text" name="username" required placeholder="Enter your username">
                
                <div style="text-align: left; margin-bottom: 5px; margin-left: 5px;">Password</div>
                <input type="password" name="password" required placeholder="Enter your password">
                
                <button type="submit" style="width: 100%;">Let's Play!</button>
            </form>
            
            <p style="margin-top: 20px; font-size: 0.9rem;">
                Don't have an account? <a href="register.php" style="color: var(--accent);">Sign up</a>
            </p>
        </div>
    </div>
</body>
</html>
