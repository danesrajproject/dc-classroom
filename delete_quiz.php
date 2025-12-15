<?php
require_once 'config/config.php';

requireLogin();
if (!isTeacher()) {
    redirect('/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('CSRF validation failed');
    }

    $quizId = $_POST['id'] ?? null;

    if ($quizId) {
        // Verify ownership first
        $stmt = $pdo->prepare("SELECT created_by FROM quizzes WHERE id = :id");
        $stmt->execute(['id' => $quizId]);
        $quiz = $stmt->fetch();

        if ($quiz && ($quiz['created_by'] == $_SESSION['user_id'] || isAdmin())) {
            // Delete quiz (Cascading delete handles questions/choices/attempts if set up in DB, 
            // but let's be safe and rely on foreign keys ON DELETE CASCADE which we set up in database.sql)
            
            // Double check ownership if needed, but for now any teacher/admin can delete
            // Manually delete related records to satisfy foreign key constraints
            // 1. Delete attempts
            $stmt = $pdo->prepare("DELETE FROM attempts WHERE quiz_id = :id");
            $stmt->execute(['id' => $quizId]);
    
            // 2. Delete choices (linked to questions, which are linked to quiz)
            // We need to find questions first to delete their choices, or use a join delete if supported,
            // but let's do it safely.
            // Actually, questions usually have ON DELETE CASCADE in the schema provided earlier, 
            // but attempts didn't have it explicitly set in the error message context.
            // Let's just delete attempts first as that was the specific error.
            
            // 3. Delete the quiz (Questions should cascade if schema was set right, otherwise we delete them too)
            $stmt = $pdo->prepare("DELETE FROM questions WHERE quiz_id = :id");
            $stmt->execute(['id' => $quizId]);
    
            $stmt = $pdo->prepare("DELETE FROM quizzes WHERE id = :id");
            $stmt->execute(['id' => $quizId]);
        }
    }
}


redirect('/teacher_dashboard.php');
?>
