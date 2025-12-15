<?php
require_once 'config/config.php';

requireLogin();

$quizId = $_GET['id'] ?? null;
if (!$quizId) {
    redirect('/dashboard.php');
}

// Fetch quiz
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = :id");
$stmt->execute(['id' => $quizId]);
$quiz = $stmt->fetch();

if (!$quiz) {
    die("Quiz not found");
}

// Fetch questions and choices
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = :id");
$stmt->execute(['id' => $quizId]);
$questions = $stmt->fetchAll();

foreach ($questions as &$question) {
    $stmt = $pdo->prepare("SELECT id, choice_text FROM choices WHERE question_id = :id ORDER BY RAND()");
    $stmt->execute(['id' => $question['id']]);
    $question['choices'] = $stmt->fetchAll();
}
unset($question);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($quiz['title']); ?> - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <style>
        .question-card {
            display: none;
        }
        .question-card.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        .choice-label {
            display: block;
            padding: 15px;
            background: white;
            color: var(--dark);
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent;
        }
        .choice-label:hover {
            transform: translateX(5px);
            background: #f0f0f0;
        }
        input[type="radio"]:checked + .choice-label {
            border-color: var(--primary);
            background: #eef;
        }
        input[type="radio"] {
            display: none;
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
    <div class="container" style="max-width: 800px;">
        <nav class="navbar">
            <a href="dashboard.php" class="logo">DC Quiz</a>
            <div class="nav-links">
                <a href="dashboard.php">Quit Quiz</a>
            </div>
        </nav>

        <div class="card">
            <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                <h2><?php echo escape($quiz['title']); ?></h2>
                <span id="progress">Question 1 of <?php echo count($questions); ?></span>
            </div>

            <form id="quizForm" action="submit_quiz.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">

                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-card <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
                        <?php if (!empty($q['image_url'])): ?>
                            <div style="text-align: center; margin-bottom: 20px;">
                                <img src="public/assets/images/<?php echo escape($q['image_url']); ?>" alt="Question Image" style="max-width: 100%; max-height: 300px; border-radius: 10px;">
                            </div>
                        <?php endif; ?>
                        <h3 style="margin-bottom: 20px;"><?php echo escape($q['question_text']); ?></h3>
                        
                        <div style="margin-bottom: 30px;">
                            <?php foreach ($q['choices'] as $choice): ?>
                                <label>
                                    <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="<?php echo $choice['id']; ?>" required>
                                    <span class="choice-label"><?php echo escape($choice['choice_text']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <?php if ($index > 0): ?>
                                <button type="button" class="btn" onclick="prevQuestion()">Previous</button>
                            <?php else: ?>
                                <div></div>
                            <?php endif; ?>

                            <?php if ($index < count($questions) - 1): ?>
                                <button type="button" class="btn btn-primary btn-pulse" onclick="nextQuestion()">Next Question</button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary btn-pulse">Submit Quiz</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </form>
        </div>
    </div>

    <script>
        let currentQuestion = 0;
        const totalQuestions = <?php echo count($questions); ?>;
        const questions = document.querySelectorAll('.question-card');
        const progress = document.getElementById('progress');

        function updateView() {
            questions.forEach((q, index) => {
                if (index === currentQuestion) {
                    q.classList.add('active');
                } else {
                    q.classList.remove('active');
                }
            });
            progress.innerText = `Question ${currentQuestion + 1} of ${totalQuestions}`;
        }

        function nextQuestion() {
            // Validate if an answer is selected
            const currentQ = questions[currentQuestion];
            const checked = currentQ.querySelector('input[type="radio"]:checked');
            if (!checked) {
                alert("Please select an answer!");
                return;
            }

            if (currentQuestion < totalQuestions - 1) {
                currentQuestion++;
                updateView();
            }
        }

        function prevQuestion() {
            if (currentQuestion > 0) {
                currentQuestion--;
                updateView();
            }
        }
    </script>
</body>
</html>
