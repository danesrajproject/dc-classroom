<?php
require_once 'config/config.php';

requireLogin();
if (!isTeacher()) {
    redirect('/dashboard.php');
}

$quizId = $_GET['id'] ?? null;
if (!$quizId) {
    redirect('/teacher_dashboard.php');
}

// Fetch quiz details
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = :id");
$stmt->execute(['id' => $quizId]);
$quiz = $stmt->fetch();

// Fetch attempts
$stmt = $pdo->prepare("
    SELECT a.*, u.username 
    FROM attempts a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.quiz_id = :id 
    ORDER BY a.started_at DESC
");
$stmt->execute(['id' => $quizId]);
$attempts = $stmt->fetchAll();

// Calculate stats
$totalAttempts = count($attempts);
$avgScore = $totalAttempts > 0 ? array_sum(array_column($attempts, 'score')) / $totalAttempts : 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics: <?php echo escape($quiz['title']); ?> - DC Quiz</title>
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
    <div class="container">
        <nav class="navbar">
            <a href="teacher_dashboard.php" class="logo">DC Quiz</a>
            <div class="nav-links">
                <a href="teacher_dashboard.php">Back to Dashboard</a>
            </div>
        </nav>

        <div class="card animate-fade-in">
            <h2>Analytics for: <?php echo escape($quiz['title']); ?></h2>
            
            <div style="display: flex; gap: 20px; margin: 20px 0;">
                <div style="background: rgba(255,255,255,0.1); padding: 20px; border-radius: 10px; flex: 1; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?php echo $totalAttempts; ?></div>
                    <div>Total Attempts</div>
                </div>
                <div style="background: rgba(255,255,255,0.1); padding: 20px; border-radius: 10px; flex: 1; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?php echo number_format($avgScore, 1); ?></div>
                    <div>Average Score</div>
                </div>
            </div>

            <h3>Recent Attempts</h3>
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                <thead>
                    <tr style="text-align: left; border-bottom: 2px solid var(--glass-border);">
                        <th style="padding: 10px;">Student</th>
                        <th style="padding: 10px;">Score</th>
                        <th style="padding: 10px;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attempts as $attempt): ?>
                        <tr style="border-bottom: 1px solid var(--glass-border);">
                            <td style="padding: 10px;"><?php echo escape($attempt['username']); ?></td>
                            <td style="padding: 10px;"><?php echo $attempt['score']; ?></td>
                            <td style="padding: 10px;"><?php echo $attempt['started_at']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
