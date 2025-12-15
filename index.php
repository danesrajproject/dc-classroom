<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    if (isTeacher()) {
        redirect('/teacher_dashboard.php');
    } else {
        redirect('/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DC Quiz - Fun Learning for Kids</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <style>
        /* Floating Background Shapes */
        .shapes-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }

        .shape {
            position: absolute;
            opacity: 0.6;
            animation: float-shape 20s infinite linear;
        }

        .shape:nth-child(1) { top: 10%; left: 10%; width: 80px; height: 80px; background: #FF6584; border-radius: 50%; animation-duration: 25s; animation-delay: 0s; }
        .shape:nth-child(2) { top: 70%; left: 80%; width: 120px; height: 120px; background: #43D9AD; border-radius: 20%; animation-duration: 30s; animation-delay: -5s; }
        .shape:nth-child(3) { top: 40%; left: 40%; width: 60px; height: 60px; background: #F9F871; border-radius: 50%; animation-duration: 20s; animation-delay: -10s; }
        .shape:nth-child(4) { top: 80%; left: 20%; width: 90px; height: 90px; background: #FF9A56; border-radius: 10px; transform: rotate(45deg); animation-duration: 28s; animation-delay: -2s; }
        .shape:nth-child(5) { top: 20%; left: 90%; width: 70px; height: 70px; background: #6C63FF; border-radius: 50%; animation-duration: 22s; animation-delay: -8s; }

        @keyframes float-shape {
            0% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -50px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
            100% { transform: translate(0, 0) rotate(360deg); }
        }

        /* Bouncing Emoji */
        .rocket-bounce {
            display: inline-block;
            animation: bounce 2s infinite ease-in-out;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        /* Button Pulse */
        .btn-pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
            50% { transform: scale(1.05); box-shadow: 0 8px 25px rgba(0,0,0,0.3); }
            100% { transform: scale(1); box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        }
    </style>
</head>
<body>
    <div class="shapes-container">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="container" style="text-align: center; display: flex; flex-direction: column; justify-content: center; height: 100vh;">
        <div class="animate-fade-in">
            <h1 style="font-size: 4rem; margin-bottom: 20px;">Welcome to DC Quiz! <span class="rocket-bounce">🚀</span></h1>
            <p style="font-size: 1.5rem; margin-bottom: 40px; opacity: 0.9;">
                Learn Math, Science, and English while having fun!
                <br>Earn badges, level up, and compete with friends.
            </p>
            
            <div style="display: flex; gap: 20px; justify-content: center;">
                <a href="login.php" class="btn btn-primary btn-pulse" style="padding: 15px 40px; font-size: 1.2rem;">Login</a>
                <a href="register.php" class="btn" style="padding: 15px 40px; font-size: 1.2rem; background: white; color: var(--primary);">Sign Up</a>
            </div>
        </div>
    </div>
</body>
</html>
