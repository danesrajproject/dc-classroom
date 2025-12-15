<?php
// app/Controllers/AuthController.php

class AuthController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function login($username, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            session_regenerate_id(true);
            return true;
        }
        return false;
    }

    public function register($username, $password, $role = 'student') {
        // Check if user exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        if ($stmt->fetch()) {
            return "Username already exists";
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (:username, :hash, :role)");
        if ($stmt->execute(['username' => $username, 'hash' => $hash, 'role' => $role])) {
            return true;
        }
        return "Registration failed";
    }

    public function logout() {
        session_destroy();
        redirect('/login.php');
    }
}
?>
