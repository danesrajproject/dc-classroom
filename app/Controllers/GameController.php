<?php
// app/Controllers/GameController.php

class GameController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getUserStats($userId) {
        $stmt = $this->pdo->prepare("SELECT xp, role, created_at FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch();
    }

    public function getLevel($xp) {
        // Simple level formula: Level = floor(sqrt(XP / 100)) + 1
        return floor(sqrt($xp / 100)) + 1;
    }

    public function getAvailableQuizzes() {
        $stmt = $this->pdo->query("SELECT * FROM quizzes ORDER BY subject, difficulty_level");
        return $stmt->fetchAll();
    }

    public function getUserBadges($userId) {
        $stmt = $this->pdo->prepare("
            SELECT b.*, ub.awarded_at 
            FROM badges b 
            JOIN user_badges ub ON b.id = ub.badge_id 
            WHERE ub.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getLeaderboard($limit = 5) {
        $stmt = $this->pdo->prepare("SELECT username, xp FROM users WHERE role = 'student' ORDER BY xp DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
