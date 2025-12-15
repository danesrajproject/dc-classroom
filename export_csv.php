<?php
require_once 'config/config.php';

requireLogin();
if (!isTeacher()) {
    redirect('/dashboard.php');
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="student_progress.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Username', 'Role', 'XP', 'Joined At']);

$stmt = $pdo->query("SELECT id, username, role, xp, created_at FROM users WHERE role = 'student'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>
