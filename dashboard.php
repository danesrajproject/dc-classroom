<?php
require_once 'config/config.php';
require_once 'app/Controllers/GameController.php';

requireLogin();

$game = new GameController($pdo);
$userStats = $game->getUserStats($_SESSION['user_id']);
$level = $game->getLevel($userStats['xp']);
$quizzes = $game->getAvailableQuizzes();
$badges = $game->getUserBadges($_SESSION['user_id']);
$leaderboard = $game->getLeaderboard();

// Group quizzes by subject
$subjects = [];
foreach ($quizzes as $quiz) {
    $subjects[$quiz['subject']][] = $quiz;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <link rel="stylesheet" href="public/assets/css/tour.css">
    <style>
        .stats-bar {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            flex: 1;
            background: var(--glass);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
        }
        .stat-value { font-size: 2rem; font-weight: 800; color: var(--accent); }
        .stat-label { font-size: 0.9rem; opacity: 0.8; }
        
        .subject-section { margin-bottom: 40px; }
        .quiz-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .quiz-card {
            background: white;
            color: var(--dark);
            padding: 20px;
            border-radius: 15px;
            transition: transform 0.3s;
            text-decoration: none;
            display: block;
        }
        .quiz-card:hover { transform: translateY(-5px); }
        .quiz-title { font-weight: 800; font-size: 1.2rem; margin-bottom: 5px; }
        .quiz-meta { font-size: 0.8rem; color: #666; }
        
        .badge-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .badge-item {
            background: rgba(255,255,255,0.2);
            padding: 10px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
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
    <div class="container">
        <nav class="navbar">
            <a href="dashboard.php" class="logo">DC Quiz</a>
            <div class="nav-links">
                <span>Welcome, <?php echo escape($_SESSION['username']); ?>! <span class="rocket-bounce">👋</span></span>
                <a href="app/Controllers/AuthController.php?action=logout" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
                <form id="logout-form" action="logout.php" method="POST" style="display: none;">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                </form>
            </div>
        </nav>

        <div id="stats-bar" class="stats-bar animate-fade-in">
            <div class="stat-card">
                <div class="stat-value"><?php echo $level; ?></div>
                <div class="stat-label">Level</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $userStats['xp']; ?></div>
                <div class="stat-label">XP Points</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($badges); ?></div>
                <div class="stat-label">Badges</div>
            </div>
        </div>

        <div style="display: flex; gap: 40px; flex-wrap: wrap;">
            <div id="learning-journey" style="flex: 2;">
                <h2 style="margin-bottom: 20px;">Your Learning Journey</h2>
                
                <?php if (empty($subjects)): ?>
                    <div class="card">
                        <p>No quizzes available yet. Ask your teacher to add some!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($subjects as $subject => $subjectQuizzes): ?>
                        <div class="subject-section animate-fade-in">
                            <h3><?php echo escape($subject); ?></h3>
                            <div class="quiz-grid">
                                <?php foreach ($subjectQuizzes as $quiz): ?>
                                    <a href="quiz_view.php?id=<?php echo $quiz['id']; ?>" class="quiz-card">
                                        <?php if (!empty($quiz['image_url'])): ?>
                                            <img src="public/assets/images/<?php echo escape($quiz['image_url']); ?>" alt="Quiz Image" style="width: 100%; height: 150px; object-fit: cover; border-radius: 10px; margin-bottom: 10px;">
                                        <?php endif; ?>
                                        <div class="quiz-title"><?php echo escape($quiz['title']); ?></div>
                                        <div class="quiz-meta">Difficulty: <?php echo $quiz['difficulty_level']; ?>/5</div>
                                        <div style="margin-top: 10px; font-size: 0.9rem; color: var(--primary);">Play Now &rarr;</div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="flex: 1; min-width: 300px;">
                <div id="leaderboard" class="card animate-fade-in">
                    <h3>🏆 Leaderboard</h3>
                    <table style="width: 100%; text-align: left;">
                        <?php foreach ($leaderboard as $index => $player): ?>
                            <tr>
                                <td style="padding: 10px 0; border-bottom: 1px solid var(--glass-border);">
                                    #<?php echo $index + 1; ?> 
                                    <strong><?php echo escape($player['username']); ?></strong>
                                </td>
                                <td style="text-align: right; padding: 10px 0; border-bottom: 1px solid var(--glass-border);">
                                    <?php echo $player['xp']; ?> XP
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <div id="badges" class="card animate-fade-in">
                    <h3>Your Badges</h3>
                    <div class="badge-grid">
                        <?php if (empty($badges)): ?>
                            <p style="font-size: 0.9rem; opacity: 0.7;">Play quizzes to earn badges!</p>
                        <?php else: ?>
                            <?php foreach ($badges as $badge): ?>
                                <div class="badge-item" title="<?php echo escape($badge['description']); ?>">
                                    🏅 <?php echo escape($badge['name']); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="public/assets/js/tour.js"></script>
</body>
</html>
