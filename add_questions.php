<?php
require_once 'config/config.php';

requireLogin();
if (!isTeacher()) {
    redirect('/dashboard.php');
}

$quizId = $_GET['quiz_id'] ?? null;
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

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('CSRF validation failed');
    }

    $questionText = trim($_POST['question_text']);
    $points = (int)$_POST['points'];
    $choices = $_POST['choices']; // Array of choices
    $correctChoiceIndex = (int)$_POST['correct_choice'];

    $imageUrl = null;
    if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'public/assets/images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileExtension = strtolower(pathinfo($_FILES['question_image']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = uniqid('q_') . '.' . $fileExtension;
            $uploadPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($_FILES['question_image']['tmp_name'], $uploadPath)) {
                $imageUrl = $newFileName;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
        }
    }

    if (empty($questionText) || count($choices) < 2) {
        $error = "Question text and at least 2 choices are required.";
    } else {
        $pdo->beginTransaction();
        try {
            // Insert Question
            $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, points, image_url) VALUES (:quiz_id, :text, :points, :image_url)");
            $stmt->execute(['quiz_id' => $quizId, 'text' => $questionText, 'points' => $points, 'image_url' => $imageUrl]);
            $questionId = $pdo->lastInsertId();

            // Insert Choices
            $stmt = $pdo->prepare("INSERT INTO choices (question_id, choice_text, is_correct) VALUES (:q_id, :text, :is_correct)");
            foreach ($choices as $index => $choiceText) {
                $isCorrect = ($index === $correctChoiceIndex) ? 1 : 0;
                $stmt->execute(['q_id' => $questionId, 'text' => $choiceText, 'is_correct' => $isCorrect]);
            }

            $pdo->commit();
            $success = "Question added successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to add question: " . $e->getMessage();
        }
    }
}

// Fetch existing questions
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = :id");
$stmt->execute(['id' => $quizId]);
$questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Questions - DC Quiz</title>
    <link rel="stylesheet" href="public/assets/css/style.css">
    <link rel="stylesheet" href="public/assets/css/tour.css">
    <style>
        /* From Uiverse.io by Yaya12085 */ 
        .upload-widget {
          height: 300px;
          width: 100%;
          max-width: 300px;
          border-radius: 10px;
          box-shadow: 4px 4px 30px rgba(0, 0, 0, .2);
          display: flex;
          flex-direction: column;
          align-items: center;
          justify-content: space-between;
          padding: 10px;
          gap: 5px;
          background-color: rgba(0, 110, 255, 0.041);
          margin: 0 auto;
        }

        .upload-header {
          flex: 1;
          width: 100%;
          border: 2px dashed royalblue;
          border-radius: 10px;
          display: flex;
          align-items: center;
          justify-content: center;
          flex-direction: column;
          cursor: pointer;
        }

        .upload-header svg {
          height: 100px;
        }

        .upload-header p {
          text-align: center;
          color: black;
        }

        .upload-footer {
          background-color: rgba(0, 110, 255, 0.075);
          width: 100%;
          height: 40px;
          padding: 8px;
          border-radius: 10px;
          cursor: pointer;
          display: flex;
          align-items: center;
          justify-content: flex-end;
          color: black;
          border: none;
        }

        .upload-footer svg {
          height: 130%;
          fill: royalblue;
          background-color: rgba(70, 66, 66, 0.103);
          border-radius: 50%;
          padding: 2px;
          cursor: pointer;
          box-shadow: 0 2px 30px rgba(0, 0, 0, 0.205);
        }

        .upload-footer p {
          flex: 1;
          text-align: center;
        }

        #file {
          display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <a href="teacher_dashboard.php" class="logo">DC Quiz</a>
            <div class="nav-links">
                <a href="teacher_dashboard.php" id="finish-quiz-btn">Done</a>
            </div>
        </nav>

        <div style="display: flex; gap: 40px; flex-wrap: wrap;">
            <div style="flex: 1;">
                <div class="card animate-fade-in">
                    <h3>Add Question to: <?php echo escape($quiz['title']); ?></h3>
                    
                    <?php if ($success): ?>
                        <div class="success"><?php echo escape($success); ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert"><?php echo escape($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                        
                        <div id="question-image-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px;">Question Image (Optional)</label>
                            <div class="upload-widget">
                              <label for="file" class="upload-header">
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M7 10V9C7 6.23858 9.23858 4 12 4C14.7614 4 17 6.23858 17 9V10C19.2091 10 21 11.7909 21 14C21 15.4806 20.1956 16.8084 19 17.5M7 10C4.79086 10 3 11.7909 3 14C3 15.4806 3.8044 16.8084 5 17.5M7 10C7.43285 10 7.84965 10.0688 8.24006 10.1959M12 12V21M12 12L15 15M12 12L9 15" stroke="#000000" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path> </g></svg>
                                <p>Browse File to upload!</p>
                              </label>
                              <label for="file" class="upload-footer">
                                <svg fill="#000000" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><path d="M15.331 6H8.502c-1.381 0-2.5 1.119-2.5 2.5v16c0 1.381 1.119 2.5 2.5 2.5h15c1.381 0 2.5-1.119 2.5-2.5V10.958a2.5 2.5 0 0 0-2.5-2.5H18.35a2.5 2.5 0 0 0-2.5 2.5v6.356a2.5 2.5 0 0 0 2.5 2.5h2.832c1.381 0 2.5-1.119 2.5-2.5V2.5a2.5 2.5 0 0 0-2.5-2.5H15.331zM18.35 17.314V10.958a.5.5 0 0 1 .5-.5h2.652a.5.5 0 0 1 .5.5v6.356a.5.5 0 0 1-.5.5H18.85a.5.5 0 0 1-.5-.5z"></path></g></svg>
                                <p id="file-name">Not selected file</p>
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M5.16565 10.1534C5.07629 8.99181 5.99473 8 7.15975 8H16.8402C18.0053 8 18.9237 8.9918 18.8344 10.1534L18.142 19.1534C18.0619 20.1954 17.193 21 16.1479 21H7.85206C6.80699 21 5.93811 20.1954 5.85795 19.1534L5.16565 10.1534Z" stroke="#000000" stroke-width="2"></path> <path d="M19.5 5H4.5" stroke="#000000" stroke-width="2" stroke-linecap="round"></path> <path d="M10 3C10 2.44772 10.4477 2 11 2H13C13.5523 2 14 2.44772 14 3V5H10V3Z" stroke="#000000" stroke-width="2"></path> </g></svg>
                              </label>
                              <input id="file" type="file" name="question_image" accept="image/*">
                            </div>
                        </div>

                        <div id="question-text-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px;">Question Text</label>
                            <textarea name="question_text" required style="width: 100%; padding: 15px; border-radius: 10px; border: 2px solid transparent;" rows="3"></textarea>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px;">Points</label>
                            <input type="number" name="points" value="10" style="width: 100px;">
                        </div>

                        <div id="question-choices-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px;">Choices (Select the correct one)</label>
                            
                            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                                <input type="radio" name="correct_choice" value="0" required>
                                <input type="text" name="choices[]" placeholder="Choice 1" required style="margin-bottom: 0;">
                            </div>
                            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                                <input type="radio" name="correct_choice" value="1">
                                <input type="text" name="choices[]" placeholder="Choice 2" required style="margin-bottom: 0;">
                            </div>
                            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                                <input type="radio" name="correct_choice" value="2">
                                <input type="text" name="choices[]" placeholder="Choice 3" style="margin-bottom: 0;">
                            </div>
                            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                                <input type="radio" name="correct_choice" value="3">
                                <input type="text" name="choices[]" placeholder="Choice 4" style="margin-bottom: 0;">
                            </div>
                        </div>

                        <button id="add-question-btn" type="submit" style="width: 100%;">Add Question</button>
                    </form>
                </div>
            </div>

            <div style="flex: 1;">
                <div class="card animate-fade-in">
                    <h3>Existing Questions (<?php echo count($questions); ?>)</h3>
                    <?php foreach ($questions as $index => $q): ?>
                        <div style="background: rgba(255,255,255,0.5); padding: 15px; border-radius: 10px; margin-bottom: 10px;">
                            <strong><?php echo $index + 1; ?>.</strong> <?php echo escape($q['question_text']); ?>
                            <?php if (!empty($q['image_url'])): ?>
                                <br><small>(Image attached)</small>
                            <?php endif; ?>
                            <span style="float: right; font-size: 0.8rem; opacity: 0.7;"><?php echo $q['points']; ?> pts</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</body>
<script src="public/assets/js/tour.js"></script>
<script>
    document.getElementById('file').addEventListener('change', function(e) {
        var fileName = e.target.files[0] ? e.target.files[0].name : "Not selected file";
        document.getElementById('file-name').textContent = fileName;
    });
</script>
</html>
