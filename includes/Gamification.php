<?php
/**
 * Gamification Logic
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

class Gamification
{
    public static function logActivity($type, $points)
    {
        $sessionId = getSessionId();
        $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

        try {
            // Log the activity
            query(
                "INSERT INTO user_activities (session_id, user_id, activity_type, points) VALUES (?, ?, ?, ?)",
                [$sessionId, $userId, $type, $points]
            );

            // If logged in, update user stats
            if ($userId) {
                self::updateUserStats($userId, $points);
            }

            return true;
        } catch (Exception $e) {
            error_log("Gamification error: " . $e->getMessage());
            return false;
        }
    }

    public static function addXP($type, $points)
    {
        if (self::logActivity($type, $points)) {
            return $points;
        }
        return 0;
    }

    private static function updateUserStats($userId, $points)
    {
        $user = fetchOne("SELECT total_xp, streak_count, last_activity_date FROM users WHERE id = ?", [$userId]);
        if (!$user)
            return;

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $lastDate = $user['last_activity_date'];

        $newStreak = $user['streak_count'];

        if ($lastDate === null) {
            $newStreak = 1;
        } else if ($lastDate === $yesterday) {
            $newStreak += 1;
        } else if ($lastDate !== $today) {
            // Missed a day
            $newStreak = 1;
        }
        // If it's the same day, streak remains the same

        query(
            "UPDATE users SET total_xp = total_xp + ?, streak_count = ?, last_activity_date = ? WHERE id = ?",
            [$points, $newStreak, $today, $userId]
        );
    }

    public static function getUserStats($userId = null)
    {
        if (!$userId && isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        }

        if ($userId) {
            return fetchOne("SELECT total_xp, streak_count FROM users WHERE id = ?", [$userId]);
        }

        // For guests, we could count activities from session
        $sessionId = getSessionId();
        $data = fetchOne("SELECT SUM(points) as total_xp FROM user_activities WHERE session_id = ?", [$sessionId]);
        return [
            'total_xp' => (int) ($data['total_xp'] ?? 0),
            'streak_count' => 0 // Guest streaks not implemented yet
        ];
    }

    public static function getLeaderboard($limit = 10, $period = 'all')
    {
        if ($period === 'all') {
            return fetchAll("SELECT username, total_xp, streak_count FROM users WHERE total_xp > 0 ORDER BY total_xp DESC LIMIT ?", [$limit]);
        }

        $interval = '';
        switch ($period) {
            case 'week':
                $interval = 'INTERVAL 7 DAY';
                break;
            case 'month':
                $interval = 'INTERVAL 30 DAY';
                break;
            default:
                return self::getLeaderboard($limit, 'all');
        }

        return fetchAll("SELECT u.username, SUM(ua.points) as period_xp, u.streak_count 
                        FROM users u 
                        JOIN user_activities ua ON u.id = ua.user_id 
                        WHERE ua.created_at >= DATE_SUB(NOW(), $interval)
                        GROUP BY u.id 
                        ORDER BY period_xp DESC 
                        LIMIT ?", [$limit]);
    }
    /**
     * Daily Challenges
     */
    public static function getDailyChallenges($userId = null)
    {
        if (!$userId && isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        }

        // Identify user by ID or Session
        $sessionId = getSessionId();
        $today = date('Y-m-d');

        $sql = "SELECT * FROM user_daily_challenges WHERE challenge_date = ? AND ";
        $params = [$today];

        if ($userId) {
            $sql .= "user_id = ?";
            $params[] = $userId;
        } else {
            $sql .= "session_id = ?";
            $params[] = $sessionId;
        }

        try {
            $challenges = fetchAll($sql, $params);
        } catch (PDOException $e) {
            // Table doesn't exist? Create it and try again
            if ($e->getCode() == '42S02') {
                self::initTable();
                $challenges = fetchAll($sql, $params);
            } else {
                throw $e;
            }
        }

        if (empty($challenges)) {
            return self::generateDailyChallenges($userId, $sessionId);
        }

        return $challenges;
    }

    private static function generateDailyChallenges($userId, $sessionId)
    {
        $today = date('Y-m-d');
        $challenges = [];

        // 1. Vocab Challenge
        // Pick a random category
        $category = fetchOne("SELECT id, name FROM vocab_categories ORDER BY RAND() LIMIT 1");
        $catName = $category ? $category['name'] : 'General';
        $catId = $category ? $category['id'] : null;

        $targetVocab = 5;
        $challenges[] = [
            'type' => 'vocab_review',
            'description' => "Hafalkan $targetVocab kata dari kategori '$catName'",
            'target' => $targetVocab,
            'xp' => 50,
            'meta' => json_encode(['category_id' => $catId])
        ];

        // 2. Speaking Challenge
        $targetSpeak = 5;
        $challenges[] = [
            'type' => 'speaking_practice',
            'description' => "Latih pronunciation $targetSpeak kata dengan benar",
            'target' => $targetSpeak,
            'xp' => 30,
            'meta' => null
        ];

        // 3. Reading/Quiz Challenge (Randomized)
        if (rand(0, 1) == 0) {
            $challenges[] = [
                'type' => 'reading_completion',
                'description' => "Selesaikan 1 sesi Reading Mock Test",
                'target' => 1,
                'xp' => 100,
                'meta' => null
            ];
        } else {
            $targetQuiz = 10;
            $challenges[] = [
                'type' => 'quiz_correct',
                'description' => "Jawab $targetQuiz soal quiz dengan benar",
                'target' => $targetQuiz,
                'xp' => 40,
                'meta' => null
            ];
        }

        // Insert into DB
        $pdo = getConnection();
        $stmt = $pdo->prepare("INSERT INTO user_daily_challenges 
            (user_id, session_id, challenge_type, description, target_count, reward_xp, challenge_date, meta_data) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($challenges as $c) {
            $stmt->execute([
                $userId,
                $sessionId,
                $c['type'],
                $c['description'],
                $c['target'],
                $c['xp'],
                $today,
                $c['meta']
            ]);
        }

        return self::getDailyChallenges($userId);
    }

    public static function updateChallengeProgress($type, $amount = 1, $context = [])
    {
        $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $sessionId = getSessionId();
        $today = date('Y-m-d');

        // Find relevant challenges
        $sql = "SELECT * FROM user_daily_challenges WHERE challenge_date = ? AND challenge_type = ? AND is_completed = 0 AND ";
        $params = [$today, $type];

        if ($userId) {
            $sql .= "user_id = ?";
            $params[] = $userId;
        } else {
            $sql .= "session_id = ?";
            $params[] = $sessionId;
        }

        try {
            $challenges = fetchAll($sql, $params);
        } catch (PDOException $e) {
            // Table doesn't exist? Try to init but return if it fails
            if ($e->getCode() == '42S02') {
                self::initTable();
                $challenges = []; // No challenges yet since we just created it
            } else {
                throw $e;
            }
        }

        foreach ($challenges as $c) {
            // Check metadata criteria
            $meta = json_decode($c['meta_data'], true);

            // Example: Filter by category for vocab
            if ($type === 'vocab_review' && isset($meta['category_id'])) {
                if (!isset($context['category_id']) || $context['category_id'] != $meta['category_id']) {
                    continue; // Skip if category doesn't match
                }
            }

            // Update progress
            $newCount = $c['current_count'] + $amount;
            $completed = 0;
            $rewarded = false;

            if ($newCount >= $c['target_count']) {
                $newCount = $c['target_count'];
                $completed = 1;

                // Award XP
                self::addXP('challenge_complete', $c['reward_xp']);
                $rewarded = true;
            }

            query(
                "UPDATE user_daily_challenges SET current_count = ?, is_completed = ? WHERE id = ?",
                [$newCount, $completed, $c['id']]
            );

            if ($rewarded) {
                return ['completed' => true, 'message' => "Challenge Completed: " . $c['description'], 'xp' => $c['reward_xp']];
            }
        }

        return null;
    }
    private static function initTable()
    {
        $conn = getConnection();
        $sql = "
        CREATE TABLE IF NOT EXISTS user_daily_challenges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            session_id VARCHAR(255) NULL,
            challenge_type VARCHAR(50) NOT NULL,
            description TEXT,
            target_count INT DEFAULT 1,
            current_count INT DEFAULT 0,
            is_completed TINYINT(1) DEFAULT 0,
            reward_xp INT DEFAULT 10,
            challenge_date DATE NOT NULL,
            meta_data JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_date (user_id, challenge_date),
            INDEX idx_session_date (session_id, challenge_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        $conn->exec($sql);
    }
}
