<?php
/**
 * Gamification Helper Functions
 * XP System and Daily Streak Management
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/session.php';

/**
 * XP rewards for different activities
 */
define('XP_REWARDS', [
    'quiz_complete' => 20,
    'quiz_perfect' => 50,      // 100% score
    'quiz_excellent' => 35,    // 80-99%
    'flashcard_session' => 15,
    'reading_complete' => 25,
    'speaking_practice' => 30,
    'dictation_complete' => 25,
    'simulation_complete' => 40,
    'daily_login' => 10
]);

/**
 * Level thresholds (XP required for each level)
 */
function getXPForLevel($level)
{
    // Formula: level * 100 (exponential growth)
    return $level * 100;
}

/**
 * Calculate level from total XP
 */
function calculateLevel($totalXP)
{
    $level = 1;
    while ($totalXP >= getXPForLevel($level)) {
        $totalXP -= getXPForLevel($level);
        $level++;
    }
    return $level;
}

/**
 * Get user progress data
 */
function getUserProgress($sessionId)
{
    // Auto-create gamification tables if they don't exist
    try {
        query("CREATE TABLE IF NOT EXISTS user_progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(255) NOT NULL UNIQUE,
            total_xp INT DEFAULT 0,
            current_level INT DEFAULT 1,
            current_streak INT DEFAULT 0,
            longest_streak INT DEFAULT 0,
            last_activity_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_session (session_id)
        ) ENGINE=InnoDB");

        query("CREATE TABLE IF NOT EXISTS xp_transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(255) NOT NULL,
            activity_type ENUM('quiz', 'flashcard', 'reading', 'speaking', 'dictation', 'simulation', 'daily_login') NOT NULL,
            xp_earned INT NOT NULL,
            description VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_session (session_id)
        ) ENGINE=InnoDB");

        query("CREATE TABLE IF NOT EXISTS achievements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            icon VARCHAR(50) DEFAULT 'fas fa-trophy',
            requirement_type ENUM('xp', 'streak', 'quiz_count', 'perfect_score') NOT NULL,
            requirement_value INT NOT NULL,
            xp_reward INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        query("CREATE TABLE IF NOT EXISTS user_achievements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(255) NOT NULL,
            achievement_id INT NOT NULL,
            earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_achievement (session_id, achievement_id),
            FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
            INDEX idx_session (session_id)
        ) ENGINE=InnoDB");

        // Insert default achievements if empty
        $achCheck = fetchOne("SELECT COUNT(*) as cnt FROM achievements");
        if ($achCheck && $achCheck['cnt'] == 0) {
            query("INSERT INTO achievements (name, description, icon, requirement_type, requirement_value, xp_reward) VALUES
                ('Beginner', 'Reach Level 5', 'fas fa-seedling', 'xp', 500, 50),
                ('Intermediate', 'Reach Level 10', 'fas fa-star', 'xp', 1500, 100),
                ('Advanced', 'Reach Level 20', 'fas fa-crown', 'xp', 5000, 200),
                ('Streak Master', 'Maintain 7-day streak', 'fas fa-fire', 'streak', 7, 100),
                ('Dedicated Learner', 'Maintain 30-day streak', 'fas fa-calendar-check', 'streak', 30, 500),
                ('Quiz Champion', 'Complete 50 quizzes', 'fas fa-trophy', 'quiz_count', 50, 150),
                ('Perfect Score', 'Get 100% on a quiz', 'fas fa-medal', 'perfect_score', 1, 75)");
        }
    } catch (Exception $e) {
        // Tables might already exist
    }

    $progress = fetchOne("SELECT * FROM user_progress WHERE session_id = ?", [$sessionId]);

    if (!$progress) {
        // Create new progress record
        query("INSERT INTO user_progress (session_id, total_xp, current_level, current_streak, last_activity_date) 
               VALUES (?, 0, 1, 0, CURDATE())", [$sessionId]);
        $progress = fetchOne("SELECT * FROM user_progress WHERE session_id = ?", [$sessionId]);
    }

    return $progress;
}

/**
 * Award XP to user
 */
function awardXP($sessionId, $activityType, $xpAmount, $description = '')
{
    // Get current progress
    $progress = getUserProgress($sessionId);

    // Add XP transaction
    query("INSERT INTO xp_transactions (session_id, activity_type, xp_earned, description) 
           VALUES (?, ?, ?, ?)", [$sessionId, $activityType, $xpAmount, $description]);

    // Update total XP
    $newTotalXP = $progress['total_xp'] + $xpAmount;
    $newLevel = calculateLevel($newTotalXP);

    query("UPDATE user_progress SET total_xp = ?, current_level = ?, updated_at = NOW() 
           WHERE session_id = ?", [$newTotalXP, $newLevel, $sessionId]);

    // Check for level-up achievements
    checkAchievements($sessionId);

    return [
        'xp_earned' => $xpAmount,
        'total_xp' => $newTotalXP,
        'level' => $newLevel,
        'leveled_up' => $newLevel > $progress['current_level']
    ];
}

/**
 * Update daily streak
 */
function updateDailyStreak($sessionId)
{
    $progress = getUserProgress($sessionId);
    $today = date('Y-m-d');
    $lastActivity = $progress['last_activity_date'];

    if ($lastActivity === $today) {
        // Already logged in today
        return [
            'streak_updated' => false,
            'current_streak' => $progress['current_streak'],
            'xp_earned' => 0
        ];
    }

    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $newStreak = 1;

    if ($lastActivity === $yesterday) {
        // Consecutive day - increment streak
        $newStreak = $progress['current_streak'] + 1;
    }

    // Update longest streak if needed
    $longestStreak = max($progress['longest_streak'], $newStreak);

    // Update progress
    query("UPDATE user_progress 
           SET current_streak = ?, longest_streak = ?, last_activity_date = ? 
           WHERE session_id = ?",
        [$newStreak, $longestStreak, $today, $sessionId]
    );

    // Award daily login XP
    $xpReward = awardXP($sessionId, 'daily_login', XP_REWARDS['daily_login'], 'Daily login bonus');

    // Check streak achievements
    checkAchievements($sessionId);

    return [
        'streak_updated' => true,
        'current_streak' => $newStreak,
        'xp_earned' => $xpReward['xp_earned'],
        'is_new_record' => $newStreak > $progress['longest_streak']
    ];
}

/**
 * Award XP for quiz completion
 */
function awardQuizXP($sessionId, $score, $total, $categoryName)
{
    $percentage = ($score / $total) * 100;

    if ($percentage == 100) {
        $xp = XP_REWARDS['quiz_perfect'];
        $desc = "Perfect score on $categoryName quiz!";
    } elseif ($percentage >= 80) {
        $xp = XP_REWARDS['quiz_excellent'];
        $desc = "Excellent score on $categoryName quiz";
    } else {
        $xp = XP_REWARDS['quiz_complete'];
        $desc = "Completed $categoryName quiz";
    }

    return awardXP($sessionId, 'quiz', $xp, $desc);
}

/**
 * Check and award achievements
 */
function checkAchievements($sessionId)
{
    $progress = getUserProgress($sessionId);
    $achievements = fetchAll("SELECT * FROM achievements");
    $newAchievements = [];

    foreach ($achievements as $achievement) {
        // Check if already earned
        $earned = fetchOne("SELECT id FROM user_achievements 
                           WHERE session_id = ? AND achievement_id = ?",
            [$sessionId, $achievement['id']]
        );

        if ($earned)
            continue;

        // Check if requirement is met
        $requirementMet = false;

        switch ($achievement['requirement_type']) {
            case 'xp':
                $requirementMet = $progress['total_xp'] >= $achievement['requirement_value'];
                break;
            case 'streak':
                $requirementMet = $progress['current_streak'] >= $achievement['requirement_value'];
                break;
            case 'quiz_count':
                $quizCount = fetchOne("SELECT COUNT(*) as count FROM quiz_results WHERE session_id = ?", [$sessionId]);
                $requirementMet = $quizCount['count'] >= $achievement['requirement_value'];
                break;
            case 'perfect_score':
                $perfectCount = fetchOne("SELECT COUNT(*) as count FROM quiz_results 
                                         WHERE session_id = ? AND percentage = 100", [$sessionId]);
                $requirementMet = $perfectCount['count'] >= $achievement['requirement_value'];
                break;
        }

        if ($requirementMet) {
            // Award achievement
            query(
                "INSERT INTO user_achievements (session_id, achievement_id) VALUES (?, ?)",
                [$sessionId, $achievement['id']]
            );

            // Award bonus XP
            if ($achievement['xp_reward'] > 0) {
                awardXP(
                    $sessionId,
                    'quiz',
                    $achievement['xp_reward'],
                    "Achievement unlocked: {$achievement['name']}"
                );
            }

            $newAchievements[] = $achievement;
        }
    }

    return $newAchievements;
}

/**
 * Get XP progress to next level
 */
function getXPProgress($sessionId)
{
    $progress = getUserProgress($sessionId);
    $currentLevel = $progress['current_level'];
    $totalXP = $progress['total_xp'];

    // Calculate XP for current level
    $xpForCurrentLevel = 0;
    for ($i = 1; $i < $currentLevel; $i++) {
        $xpForCurrentLevel += getXPForLevel($i);
    }

    $xpInCurrentLevel = $totalXP - $xpForCurrentLevel;
    $xpNeededForNextLevel = getXPForLevel($currentLevel);
    $progressPercentage = ($xpInCurrentLevel / $xpNeededForNextLevel) * 100;

    return [
        'current_level' => $currentLevel,
        'total_xp' => $totalXP,
        'xp_in_level' => $xpInCurrentLevel,
        'xp_for_next_level' => $xpNeededForNextLevel,
        'progress_percentage' => min(100, $progressPercentage)
    ];
}

/**
 * Get recent XP transactions
 */
function getRecentXPTransactions($sessionId, $limit = 10)
{
    return fetchAll("SELECT * FROM xp_transactions 
                    WHERE session_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT ?", [$sessionId, $limit]);
}

/**
 * Get user achievements
 */
function getUserAchievements($sessionId)
{
    return fetchAll("SELECT a.*, ua.earned_at 
                    FROM user_achievements ua 
                    JOIN achievements a ON ua.achievement_id = a.id 
                    WHERE ua.session_id = ? 
                    ORDER BY ua.earned_at DESC", [$sessionId]);
}
