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

if (!$quiz) {
    die("Quiz not found");
}

// Check ownership
if ($quiz['created_by'] != $_SESSION['user_id'] && !isAdmin()) {
    die("Unauthorized access: You did not create this quiz.");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('CSRF validation failed');
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $subject = $_POST['subject'];
    $difficulty = (int)$_POST['difficulty'];

    if (empty($title)) {
        $error = "Title is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE quizzes SET title = :title, description = :description, subject = :subject, difficulty_level = :difficulty WHERE id = :id");
        if ($stmt->execute([
            'title' => $title,
            'description' => $description,
            'subject' => $subject,
            'difficulty' => $difficulty,
            'id' => $quizId
        ])) {
            $success = "Quiz updated successfully!";
            // Refresh quiz data
            $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = :id");
            $stmt->execute(['id' => $quizId]);
            $quiz = $stmt->fetch();
        } else {
            $error = "Failed to update quiz.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Quiz - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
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
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>Edit Quiz</h2>
                <a href="add_questions.php?quiz_id=<?php echo $quizId; ?>" class="btn" style="font-size: 0.9rem;">Manage Questions</a>
            </div>
            
            <?php if ($success): ?>
                <div class="success"><?php echo escape($success); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert"><?php echo escape($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Quiz Title</label>
                    <input type="text" name="title" required value="<?php echo escape($quiz['title']); ?>">
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Description</label>
                    <input type="text" name="description" value="<?php echo escape($quiz['description']); ?>">
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Subject</label>
                    <select name="subject">
                        <option value="Math" <?php echo $quiz['subject'] === 'Math' ? 'selected' : ''; ?>>Math</option>
                        <option value="Science" <?php echo $quiz['subject'] === 'Science' ? 'selected' : ''; ?>>Science</option>
                        <option value="English" <?php echo $quiz['subject'] === 'English' ? 'selected' : ''; ?>>English</option>
                    </select>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px;">Difficulty (1-5)</label>
                    <select name="difficulty">
                        <option value="1" <?php echo $quiz['difficulty_level'] == 1 ? 'selected' : ''; ?>>1 - Very Easy</option>
                        <option value="2" <?php echo $quiz['difficulty_level'] == 2 ? 'selected' : ''; ?>>2 - Easy</option>
                        <option value="3" <?php echo $quiz['difficulty_level'] == 3 ? 'selected' : ''; ?>>3 - Medium</option>
                        <option value="4" <?php echo $quiz['difficulty_level'] == 4 ? 'selected' : ''; ?>>4 - Hard</option>
                        <option value="5" <?php echo $quiz['difficulty_level'] == 5 ? 'selected' : ''; ?>>5 - Very Hard</option>
                    </select>
                </div>

                <button type="submit" style="width: 100%;">Update Quiz</button>
            </form>
        </div>
    </div>
</body>
</html>
