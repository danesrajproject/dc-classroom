<?php
require_once 'config/config.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/dashboard.php');
}

if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    die('CSRF validation failed');
}

$quizId = $_POST['quiz_id'];
$answers = $_POST['answers'] ?? [];

// Fetch quiz and questions to calculate score
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = :id");
$stmt->execute(['id' => $quizId]);
$questions = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE); // Key by ID

$totalScore = 0;
$maxScore = 0;
$correctCount = 0;

foreach ($questions as $qId => $q) {
    $maxScore += $q['points'];
    
    if (isset($answers[$qId])) {
        $choiceId = $answers[$qId];
        // Check if correct
        $stmt = $pdo->prepare("SELECT is_correct FROM choices WHERE id = :id");
        $stmt->execute(['id' => $choiceId]);
        $choice = $stmt->fetch();
        
        if ($choice && $choice['is_correct']) {
            $totalScore += $q['points'];
            $correctCount++;
        }
    }
}

// Record Attempt
$stmt = $pdo->prepare("INSERT INTO attempts (user_id, quiz_id, score, completed_at) VALUES (:uid, :qid, :score, NOW())");
$stmt->execute([
    'uid' => $_SESSION['user_id'],
    'qid' => $quizId,
    'score' => $totalScore
]);

// Update User XP
$stmt = $pdo->prepare("UPDATE users SET xp = xp + :score WHERE id = :id");
$stmt->execute(['score' => $totalScore, 'id' => $_SESSION['user_id']]);

// Check for Badges (Simple example: First Quiz Badge)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attempts WHERE user_id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$attemptCount = $stmt->fetchColumn();

$newBadges = [];
if ($attemptCount == 1) {
    // Check if badge exists, if not create it (simplified logic)
    $badgeName = "First Steps";
    $stmt = $pdo->prepare("SELECT id FROM badges WHERE name = :name");
    $stmt->execute(['name' => $badgeName]);
    $badge = $stmt->fetch();
    
    if (!$badge) {
        $stmt = $pdo->prepare("INSERT INTO badges (name, description, icon_url) VALUES (:name, 'Completed your first quiz!', 'first_steps.png')");
        $stmt->execute(['name' => $badgeName]);
        $badgeId = $pdo->lastInsertId();
    } else {
        $badgeId = $badge['id'];
    }

    // Award badge
    $stmt = $pdo->prepare("INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (:uid, :bid)");
    $stmt->execute(['uid' => $_SESSION['user_id'], 'bid' => $badgeId]);
    if ($stmt->rowCount() > 0) {
        $newBadges[] = $badgeName;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <div class="shapes-container">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
    <div class="container" style="text-align: center; padding-top: 50px;">
        <div class="card animate-fade-in" style="max-width: 600px; margin: 0 auto;">
            <h1 style="color: var(--accent);">Quiz Complete!</h1>
            
            <div style="font-size: 4rem; font-weight: 800; margin: 20px 0;">
                <?php echo $totalScore; ?> <span style="font-size: 1.5rem; color: #aaa;">/ <?php echo $maxScore; ?> XP</span>
            </div>
            
            <p style="font-size: 1.2rem;">You got <strong><?php echo $correctCount; ?></strong> out of <strong><?php echo count($questions); ?></strong> questions correct.</p>

            <?php if (!empty($newBadges)): ?>
                <div style="margin-top: 30px; padding: 20px; background: rgba(255, 215, 0, 0.2); border-radius: 15px;">
                    <h3>🎉 New Badge Unlocked!</h3>
                    <?php foreach ($newBadges as $badge): ?>
                        <div style="font-size: 1.2rem; margin-top: 10px;">🏅 <?php echo escape($badge); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: 40px;">
                <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                <a href="quiz_view.php?id=<?php echo $quizId; ?>" class="btn" style="background: transparent; border: 1px solid white;">Retry Quiz</a>
            </div>
        </div>
    </div>

    <script>
        // Trigger confetti
        confetti({
            particleCount: 100,
            spread: 70,
            origin: { y: 0.6 }
        });
    </script>
</body>
</html>
