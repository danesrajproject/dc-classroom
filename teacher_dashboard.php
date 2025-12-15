<?php
require_once 'config/config.php';
require_once 'app/Controllers/GameController.php';

requireLogin();
if (!isTeacher()) {
    redirect('/dashboard.php');
}

$game = new GameController($pdo);
$quizzes = $game->getAvailableQuizzes();

// Fetch all students for analytics preview
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY xp DESC");
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <link rel="stylesheet" href="public/assets/css/tour.css">
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <a href="teacher_dashboard.php" class="logo">DC Quiz <span style="font-size: 0.8rem; opacity: 0.7;">Teacher Edition</span></a>
            <div class="nav-links">
                <span>Hello, <?php echo escape($_SESSION['username']); ?></span>
                <a href="logout.php" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
                <form id="logout-form" action="logout.php" method="POST" style="display: none;">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                </form>
            </div>
        </nav>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Classroom Overview</h1>
            <a href="create_quiz.php" id="create-quiz-btn" class="btn btn-primary">+ Create New Quiz</a>
        </div>

        <div style="display: flex; gap: 40px; flex-wrap: wrap;">
            <div style="flex: 2;">
                <div id="manage-quizzes" class="card animate-fade-in">
                    <h3>Manage Quizzes</h3>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                        <thead>
                            <tr style="text-align: left; border-bottom: 2px solid var(--glass-border);">
                                <th style="padding: 10px;">Title</th>
                                <th style="padding: 10px;">Subject</th>
                                <th style="padding: 10px;">Difficulty</th>
                                <th style="padding: 10px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $quiz): ?>
                                <tr style="border-bottom: 1px solid var(--glass-border);">
                                    <td style="padding: 15px 10px;"><?php echo escape($quiz['title']); ?></td>
                                    <td style="padding: 15px 10px;"><?php echo escape($quiz['subject']); ?></td>
                                    <td style="padding: 15px 10px;"><?php echo $quiz['difficulty_level']; ?></td>
                                    <td style="padding: 15px 10px;">
                                        <?php if ($quiz['created_by'] == $_SESSION['user_id'] || isAdmin()): ?>
                                            <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" style="color: var(--accent); margin-right: 10px;">Edit</a>
                                            <a href="quiz_analytics.php?id=<?php echo $quiz['id']; ?>" style="color: var(--secondary); margin-right: 10px;">Analytics</a>
                                            <a href="#" onclick="if(confirm('Are you sure you want to delete this quiz?')) { document.getElementById('delete-form-<?php echo $quiz['id']; ?>').submit(); }" style="color: #ff4444;">Delete</a>
                                            <form id="delete-form-<?php echo $quiz['id']; ?>" action="delete_quiz.php" method="POST" style="display: none;">
                                                <input type="hidden" name="id" value="<?php echo $quiz['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                                            </form>
                                        <?php else: ?>
                                            <span style="opacity: 0.5;">Read Only</span>
                                            <a href="quiz_analytics.php?id=<?php echo $quiz['id']; ?>" style="color: var(--secondary); margin-left: 10px;">Analytics</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (empty($quizzes)): ?>
                        <p style="text-align: center; padding: 20px; opacity: 0.7;">No quizzes created yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div style="flex: 1; min-width: 300px;">
                <div id="student-progress" class="card animate-fade-in">
                    <h3>Student Progress</h3>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table style="width: 100%;">
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td style="padding: 10px 0; border-bottom: 1px solid var(--glass-border);">
                                        <strong><?php echo escape($student['username']); ?></strong>
                                    </td>
                                    <td style="text-align: right; padding: 10px 0; border-bottom: 1px solid var(--glass-border);">
                                        <?php echo $student['xp']; ?> XP
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                    <div style="margin-top: 20px; text-align: center;">
                        <a href="export_csv.php" class="btn" style="font-size: 0.9rem;">Export CSV</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="public/assets/js/tour.js"></script>
</body>
</html>
