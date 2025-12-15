<?php
require_once 'config/config.php';
require_once 'app/Controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['csrf_token']) && verify_csrf_token($_POST['csrf_token'])) {
        $auth = new AuthController($pdo);
        $auth->logout();
    }
}

// Fallback if not POST or token invalid (though should be strict)
redirect('/login.php');
?>
