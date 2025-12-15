<?php
require_once 'config/config.php';

requireLogin();
if (!isTeacher()) {
    redirect('/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('CSRF validation failed');
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $subject = $_POST['subject'];
    $difficulty = (int)$_POST['difficulty'];



    if (empty($error)) {
        if (empty($title)) {
            $error = "Title is required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO quizzes (title, description, subject, difficulty_level, created_by) VALUES (:title, :description, :subject, :difficulty, :created_by)");
            if ($stmt->execute([
                'title' => $title,
                'description' => $description,
                'subject' => $subject,
                'difficulty' => $difficulty,
                'created_by' => $_SESSION['user_id']
            ])) {
            $quizId = $pdo->lastInsertId();
            redirect('/add_questions.php?quiz_id=' . $quizId);
        } else {
            $error = "Failed to create quiz.";
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <link rel="stylesheet" href="public/assets/css/tour.css">
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <a href="teacher_dashboard.php" class="logo">DC Quiz</a>
            <div class="nav-links">
                <a href="teacher_dashboard.php">Back to Dashboard</a>
            </div>
        </nav>

        <div class="card animate-fade-in" style="max-width: 600px; margin: 0 auto;">
            <h2>Create New Quiz</h2>
            
            <?php if ($error): ?>
                <div class="alert"><?php echo escape($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                


                <div id="quiz-title-group" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Quiz Title</label>
                    <input type="text" name="title" required placeholder="e.g., Fun with Fractions">
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Description</label>
                    <input type="text" name="description" placeholder="Short description of the quiz">
                </div>

                <div id="quiz-subject-group" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Subject</label>
                    <select name="subject">
                        <option value="Math">Math</option>
                        <option value="Science">Science</option>
                        <option value="English">English</option>
                    </select>
                </div>

                <div id="quiz-difficulty-group" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Difficulty (1-5)</label>
                    <select name="difficulty">
                        <option value="1">1 - Very Easy</option>
                        <option value="2">2 - Easy</option>
                        <option value="3">3 - Medium</option>
                        <option value="4">4 - Hard</option>
                        <option value="5">5 - Very Hard</option>
                    </select>
                </div>

                <button id="quiz-next-btn" type="submit" style="width: 100%;">Next: Add Questions</button>
            </form>
        </div>
    </div>
    <script src="public/assets/js/tour.js"></script>
</body>
</html>
