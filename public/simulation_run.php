<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$simId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$conn = getConnection();

// --- HANDLE SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam'])) {
    $answers = $_POST['ans'] ?? []; // format: [question_id => answer_value]
    $timeSpent = (int) ($_POST['time_spent'] ?? 0);

    // Calculate Score
    $score = 0;
    $maxScore = 0;
    $detailAnswers = [];

    // Fetch correct answers
    $qStmt = $conn->prepare("
        SELECT q.id, q.correct_answer, q.points 
        FROM simulation_questions q 
        JOIN simulation_sections s ON q.section_id = s.id 
        WHERE s.simulation_id = ?
    ");
    $qStmt->execute([$simId]);
    $questions = $qStmt->fetchAll();

    foreach ($questions as $q) {
        $maxScore += $q['points'];
        $userAns = isset($answers[$q['id']]) ? trim($answers[$q['id']]) : null;

        $isCorrect = false;
        if ($userAns && strtolower($userAns) === strtolower($q['correct_answer'])) {
            $score += $q['points'];
            $isCorrect = true;
        }

        $detailAnswers[$q['id']] = [
            'user' => $userAns,
            'correct' => $q['correct_answer'],
            'is_correct' => $isCorrect
        ];
    }

    $percentage = $maxScore > 0 ? ($score / $maxScore) * 100 : 0;

    // Save Result
    $saveStmt = $conn->prepare("INSERT INTO simulation_results (user_session_id, simulation_id, score_obtained, max_score, percentage, time_spent_seconds, answers_json) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $saveStmt->execute([session_id(), $simId, $score, $maxScore, $percentage, $timeSpent, json_encode($detailAnswers)]);

    // Gamification & Challenges
    require_once __DIR__ . '/../includes/Gamification.php';

    // Add XP based on performance
    $xpGained = (int) ($score * 10); // 10 XP per correct answer
    if ($percentage >= 90)
        $xpGained += 50; // Bonus for high score

    Gamification::addXP('simulation_completion', $xpGained);
    Gamification::updateChallengeProgress('reading_completion', 1);

    // Redirect to Result View (Self)
    $resultId = $conn->lastInsertId();
    header("Location: simulation_run.php?result_id=$resultId");
    exit;
}

// --- VIEW RESULT MODE ---
if (isset($_GET['result_id'])) {
    $resId = (int) $_GET['result_id'];
    $res = fetchOne("SELECT * FROM simulation_results WHERE id = ? AND user_session_id = ?", [$resId, session_id()]);

    if (!$res) {
        require_once __DIR__ . '/../includes/header.php';
        echo '<div class="container" style="margin-top: 100px; text-align: center;">';
        echo '<h2>Result not found or access denied.</h2>';
        echo '<a href="simulation.php" class="btn btn-primary" style="margin-top: 20px;">Return to Simulation Center</a>';
        echo '</div>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }

    require_once __DIR__ . '/../includes/header.php';

    // Calculate performance metrics
    $totalQuestions = count(json_decode($res['answers_json'], true));
    $correctAnswers = 0;
    $wrongAnswers = 0;
    foreach (json_decode($res['answers_json'], true) as $ans) {
        if ($ans['is_correct'])
            $correctAnswers++;
        else
            $wrongAnswers++;
    }

    $performanceLevel = $res['percentage'] >= 90 ? 'Excellent' :
        ($res['percentage'] >= 70 ? 'Good' :
            ($res['percentage'] >= 50 ? 'Fair' : 'Needs Improvement'));
    $performanceColor = $res['percentage'] >= 90 ? '#10b981' :
        ($res['percentage'] >= 70 ? '#3b82f6' :
            ($res['percentage'] >= 50 ? '#f59e0b' : '#ef4444'));
    ?>

    <style>
        .result-container {
            min-height: 100vh;
            padding: 2rem 1rem;
            background: linear-gradient(135deg,
                    rgba(99, 102, 241, 0.05) 0%,
                    rgba(168, 85, 247, 0.05) 100%);
        }

        .result-card {
            max-width: 900px;
            margin: 0 auto;
            background: var(--bg-primary);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-light);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .result-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .result-icon {
            font-size: 6rem;
            margin-bottom: 1rem;
            animation: bounce 1s ease-in-out;
        }

        @keyframes bounce {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        .result-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .result-subtitle {
            font-size: 1.1rem;
            color: var(--text-secondary);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: linear-gradient(135deg,
                    rgba(99, 102, 241, 0.1),
                    rgba(168, 85, 247, 0.1));
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            border: 1px solid var(--border-light);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: fadeIn 0.6s ease-out backwards;
        }

        .stat-card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .stat-card:nth-child(2) {
            animation-delay: 0.2s;
        }

        .stat-card:nth-child(3) {
            animation-delay: 0.3s;
        }

        .stat-card:nth-child(4) {
            animation-delay: 0.4s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.2);
        }

        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-tertiary);
        }

        .performance-badge {
            display: inline-block;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            margin: 2rem 0;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(168, 85, 247, 0.2));
            border: 2px solid;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        .review-section {
            margin-top: 3rem;
        }

        .review-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 2rem;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .answer-card {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            border-left: 4px solid;
            transition: transform 0.2s ease;
        }

        .answer-card:hover {
            transform: translateX(5px);
        }

        .answer-card.correct {
            border-left-color: #10b981;
            background: linear-gradient(90deg, rgba(16, 185, 129, 0.05), transparent);
        }

        .answer-card.wrong {
            border-left-color: #ef4444;
            background: linear-gradient(90deg, rgba(239, 68, 68, 0.05), transparent);
        }

        .question-text {
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-primary);
            font-size: 1.05rem;
        }

        .answer-row {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            font-size: 0.95rem;
        }

        .answer-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .answer-label {
            color: var(--text-tertiary);
            font-weight: 500;
        }

        .answer-value {
            font-weight: 700;
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
        }

        .answer-value.correct {
            color: #10b981;
            background: rgba(16, 185, 129, 0.1);
        }

        .answer-value.wrong {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 3rem;
            flex-wrap: wrap;
        }

        .btn-result {
            padding: 1rem 2.5rem;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.05rem;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-result-primary {
            background: linear-gradient(135deg, #6366f1, #a855f7);
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
        }

        .btn-result-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.5);
        }

        .btn-result-secondary {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 2px solid var(--border-light);
        }

        .btn-result-secondary:hover {
            background: var(--bg-secondary);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .result-card {
                padding: 2rem 1.5rem;
            }

            .result-title {
                font-size: 2rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-value {
                font-size: 2.5rem;
            }
        }
    </style>

    <div class="result-container">
        <div class="result-card">
            <div class="result-header">
                <div class="result-icon">
                    <?php echo $res['percentage'] >= 70 ? '🎉' : '📚'; ?>
                </div>
                <h1 class="result-title">Test Completed!</h1>
                <p class="result-subtitle">Here's your performance summary</p>
                <div class="performance-badge"
                    style="border-color: <?php echo $performanceColor; ?>; color: <?php echo $performanceColor; ?>;">
                    <?php echo $performanceLevel; ?> Performance
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo round($res['percentage']); ?>%</div>
                    <div class="stat-label">Accuracy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">
                        <?php echo (int) $res['score_obtained']; ?>
                        <span style="font-size: 1.5rem; opacity: 0.5;">/<?php echo $res['max_score']; ?></span>
                    </div>
                    <div class="stat-label">Total Score</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"
                        style="background: linear-gradient(135deg, #10b981, #059669); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo $correctAnswers; ?>
                    </div>
                    <div class="stat-label">Correct</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"
                        style="background: linear-gradient(135deg, #ef4444, #dc2626); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo $wrongAnswers; ?>
                    </div>
                    <div class="stat-label">Wrong</div>
                </div>
            </div>

            <div class="review-section">
                <div class="review-header">
                    <i class="fas fa-clipboard-check" style="color: #6366f1;"></i>
                    Answer Review
                </div>

                <?php
                $details = json_decode($res['answers_json'], true);
                $qIds = array_keys($details);
                if (!empty($qIds)):
                    $qData = fetchAll("SELECT id, question_text FROM simulation_questions WHERE id IN (" . implode(',', $qIds) . ")");
                    $qMap = [];
                    foreach ($qData as $qd)
                        $qMap[$qd['id']] = $qd['question_text'];

                    $qNum = 1;
                    foreach ($details as $qid => $ans):
                        ?>
                        <div class="answer-card <?php echo $ans['is_correct'] ? 'correct' : 'wrong'; ?>">
                            <div class="question-text">
                                <span style="color: var(--text-tertiary); margin-right: 0.5rem;">Q<?php echo $qNum++; ?>.</span>
                                <?php echo htmlspecialchars($qMap[$qid] ?? 'Question removed'); ?>
                            </div>
                            <div class="answer-row">
                                <div class="answer-item">
                                    <span class="answer-label">Your answer:</span>
                                    <span class="answer-value <?php echo $ans['is_correct'] ? 'correct' : 'wrong'; ?>">
                                        <?php echo htmlspecialchars($ans['user'] ?: 'No answer'); ?>
                                    </span>
                                </div>
                                <?php if (!$ans['is_correct']): ?>
                                    <div class="answer-item">
                                        <span class="answer-label">Correct answer:</span>
                                        <span class="answer-value correct">
                                            <?php echo htmlspecialchars($ans['correct']); ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <div class="answer-item">
                                        <i class="fas fa-check-circle" style="color: #10b981;"></i>
                                        <span style="color: #10b981; font-weight: 600;">Correct!</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach;
                endif; ?>
            </div>

            <div class="action-buttons">
                <a href="simulation.php" class="btn-result btn-result-primary">
                    <i class="fas fa-redo"></i>
                    Try Another Test
                </a>
                <a href="index.php" class="btn-result btn-result-secondary">
                    <i class="fas fa-home"></i>
                    Back to Home
                </a>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// --- EXAM MODE ---
// Fetch Simulation Data
$sim = fetchOne("SELECT * FROM simulations WHERE id = ?", [$simId]);
if (!$sim)
    die("Simulation not found.");

// Fetch Sections & Questions
$sections = fetchAll("SELECT * FROM simulation_sections WHERE simulation_id = ? ORDER BY display_order ASC", [$simId]);
foreach ($sections as &$sec) {
    $sec['questions'] = fetchAll("SELECT * FROM simulation_questions WHERE section_id = ? ORDER BY display_order ASC, id ASC", [$sec['id']]);
}
unset($sec);

?>
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo htmlspecialchars($sim['title']); ?> - Exam Runner
    </title>

    <!-- Theme Selection -->
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/simulation_runner.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <form id="examForm" method="POST" style="height: 100%; display: flex; flex-direction: column;">
        <input type="hidden" name="submit_exam" value="1">
        <input type="hidden" name="time_spent" id="timeSpentInput" value="0">

        <!-- Header -->
        <header class="runner-header">
            <div style="font-weight: 600; font-size: 1.1rem; display: flex; align-items: center; gap: 10px;">
                <a href="simulation.php"
                    style="text-decoration: none; color: var(--runner-text); opacity: 0.6; font-size: 0.9rem;">
                    <i class="fas fa-times"></i> Exit
                </a>
                <span style="opacity: 0.3;">|</span>
                <?php echo htmlspecialchars($sim['title']); ?>
            </div>

            <div style="display: flex; align-items: center; gap: 15px;">
                <button type="button" id="runnerThemeToggle" class="btn-theme-toggle"
                    style="background: var(--bg-tertiary); border: 1px solid var(--border-light); width: 38px; height: 38px; border-radius: 8px; cursor: pointer; color: var(--text-primary);">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="timer-box" id="timerDisplay">
                    <i class="far fa-clock"></i> <span>00:00</span>
                </div>
                <button type="button" onclick="confirmSubmit()"
                    style="background: var(--runner-primary); color: white; border: none; padding: 0.5rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer;">
                    Finish Exam
                </button>
            </div>
        </header>

        <!-- Main Container -->
        <div class="runner-container">

            <!-- Left Pane: Passage (Usually only one for Reading, but handling loop for structure) -->
            <div class="pane-passage">
                <?php foreach ($sections as $index => $sec): ?>
                    <div class="section-content" id="passage-sec-<?php echo $sec['id']; ?>"
                        style="<?php echo $index === 0 ? '' : 'display:none;'; ?>">
                        <?php if ($sec['content_type'] === 'text'): ?>
                            <h2 style="margin-bottom: 1rem;">
                                <?php echo htmlspecialchars($sec['title']); ?>
                            </h2>
                            <?php echo nl2br(htmlspecialchars($sec['content_data'])); ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Right Pane: Questions -->
            <div class="pane-questions" id="questionPane">
                <?php
                $qCounter = 1;
                foreach ($sections as $sec):
                    foreach ($sec['questions'] as $q):
                        ?>
                        <div class="question-card" id="q-card-<?php echo $q['id']; ?>" data-qid="<?php echo $q['id']; ?>">
                            <div class="q-header">
                                <div class="q-num">
                                    <?php echo $qCounter; ?>
                                </div>
                                <div class="q-text">
                                    <?php echo htmlspecialchars($q['question_text']); ?>
                                </div>
                            </div>

                            <div class="options-group">
                                <?php
                                if ($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false'):
                                    $opts = json_decode($q['options'], true);
                                    $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                                    foreach ($opts as $idx => $opt):
                                        $optId = "opt-" . $q['id'] . "-" . md5($opt);
                                        $label = $labels[$idx] ?? '';
                                        ?>
                                        <label class="option-label" for="<?php echo $optId; ?>">
                                            <input type="radio" class="option-radio" name="ans[<?php echo $q['id']; ?>]"
                                                id="<?php echo $optId; ?>" value="<?php echo htmlspecialchars($opt); ?>"
                                                onchange="markAnswered(<?php echo $q['id']; ?>)">
                                            <div class="option-prefix"><?php echo $label; ?></div>
                                            <div class="option-text"><?php echo htmlspecialchars($opt); ?></div>
                                        </label>
                                        <?php
                                    endforeach;
                                endif;
                                ?>
                            </div>
                        </div>
                        <?php
                        $qCounter++;
                    endforeach;
                endforeach;
                ?>

                <div style="height: 100px;"></div> <!-- Spacer -->
            </div>
        </div>

        <!-- Footer for Navigation Dots -->
        <footer class="runner-footer">
            <div class="nav-dots">
                <?php
                $qCounter = 1;
                foreach ($sections as $sec):
                    foreach ($sec['questions'] as $q):
                        ?>
                        <div class="nav-dot-item" id="dot-<?php echo $q['id']; ?>"
                            onclick="scrollToQuestion(<?php echo $q['id']; ?>)">
                            <?php echo $qCounter++; ?>
                        </div>
                        <?php
                    endforeach;
                endforeach;
                ?>
            </div>
            <div style="font-size: 0.9rem; color: #64748b;">
                <?php echo $qCounter - 1; ?> Questions
            </div>
        </footer>

    </form>

    <script>
        // --- TIMER LOGIC ---
        const DURATION_SECS = <?php echo $sim['duration_minutes'] * 60; ?>;
        let timeLeft = DURATION_SECS;
        let timeSpent = 0;

        function updateTimer() {
            const m = Math.floor(timeLeft / 60);
            const s = timeLeft % 60;

            const display = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
            document.querySelector('#timerDisplay span').innerText = display;

            document.getElementById('timeSpentInput').value = timeSpent;

            if (timeLeft <= 0) {
                submitExam(true);
            } else {
                timeLeft--;
                timeSpent++;
                setTimeout(updateTimer, 1000);
            }
        }

        // Check local storage for consistency in a real app, simplified here
        updateTimer();

        // --- NAVIGATION LOGIC ---
        function scrollToQuestion(qid) {
            const el = document.getElementById(`q-card-${qid}`);
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });

            // Highlight active dot
            document.querySelectorAll('.nav-dot-item').forEach(d => d.classList.remove('active'));
            document.getElementById(`dot-${qid}`).classList.add('active');
        }

        function markAnswered(qid) {
            document.getElementById(`dot-${qid}`).classList.add('answered');
        }

        // --- SUBMISSION LOGIC ---
        function confirmSubmit() {
            if (confirm("Are you sure you want to finish the exam?")) {
                submitExam(false);
            }
        }

        function submitExam(auto = false) {
            if (auto) alert("Time is up! Submitting automatically.");
            document.getElementById('examForm').submit();
        }

        // --- THEME TOGGLE LOGIC ---
        const themeBtn = document.getElementById('runnerThemeToggle');
        function updateThemeIcon(theme) {
            const icon = themeBtn.querySelector('i');
            icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }

        // Initial icon state
        updateThemeIcon(localStorage.getItem('theme') || 'light');

        themeBtn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            const next = current === 'light' ? 'dark' : 'light';

            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            updateThemeIcon(next);
        });
    </script>

</body>

</html>