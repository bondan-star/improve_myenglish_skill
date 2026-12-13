<?php
/**
 * Spaced Repetition System (SRS) Logic - Based on SM-2 Algorithm
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

class SRS
{
    /**
     * Calculate next interval based on user rating (0-3)
     * 0: Again (Forgot)
     * 1: Hard
     * 2: Good
     * 3: Easy
     */
    public static function updateProgress($vocabId, $rating)
    {
        $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $sessionId = getSessionId();

        // Get current progress
        $progress = fetchOne(
            "SELECT * FROM vocab_progress WHERE vocab_id = ? AND (user_id = ? OR session_id = ?)",
            [$vocabId, $userId, $sessionId]
        );

        if (!$progress) {
            $progress = [
                'ease_factor' => 2.5,
                'interval_days' => 0,
                'repetitions' => 0
            ];
        }

        $ef = $progress['ease_factor'];
        $i = $progress['interval_days'];
        $n = $progress['repetitions'];

        if ($rating >= 2) { // Correct (Good/Easy)
            if ($n == 0) {
                $i = 1;
            } else if ($n == 1) {
                $i = 6;
            } else {
                $i = round($i * $ef);
            }
            $n++;

            // Adjust Ease Factor based on rating
            // Standard SM-2 uses 0-5 rating. Mapping 0-3 to 0-5 approximately:
            // 0 -> 0, 1 -> 2, 2 -> 4, 3 -> 5
            $q = ($rating == 3) ? 5 : (($rating == 2) ? 4 : (($rating == 1) ? 2 : 0));
            $ef = $ef + (0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02));
            if ($ef < 1.3)
                $ef = 1.3;
        } else if ($rating == 1) { // Hard
            $i = max(1, round($i * 0.5)); // Reduce interval
            $n = 1; // Reset to 1 repetition
        } else { // Again (Forgot)
            $i = 0; // Show again immediately or tomorrow
            $n = 0;
            // Optionally reduce EF more
            $ef = max(1.3, $ef - 0.2);
        }

        $nextDate = date('Y-m-d', strtotime("+$i days"));

        if (isset($progress['id'])) {
            query(
                "UPDATE vocab_progress SET 
                ease_factor = ?, 
                interval_days = ?, 
                repetitions = ?, 
                next_review_date = ?, 
                last_review_date = CURRENT_DATE 
                WHERE id = ?",
                [$ef, $i, $n, $nextDate, $progress['id']]
            );
        } else {
            query(
                "INSERT INTO vocab_progress (user_id, session_id, vocab_id, ease_factor, interval_days, repetitions, next_review_date, last_review_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_DATE)",
                [$userId, $sessionId, $vocabId, $ef, $i, $n, $nextDate]
            );
        }

        return [
            'next_review' => $nextDate,
            'interval' => $i
        ];
    }

    public static function getDueCards($limit = 50)
    {
        $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $sessionId = getSessionId();

        // New cards + Due today
        return fetchAll("SELECT v.*, vp.next_review_date 
                        FROM vocabularies v
                        LEFT JOIN vocab_progress vp ON v.id = vp.vocab_id AND (vp.user_id = ? OR vp.session_id = ?)
                        WHERE v.is_active = 1 
                        AND (vp.next_review_date IS NULL OR vp.next_review_date <= CURRENT_DATE)
                        ORDER BY vp.next_review_date ASC, RAND()
                        LIMIT ?", [$userId, $sessionId, (int) $limit]);
    }
}
