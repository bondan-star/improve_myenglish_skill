<?php
/**
 * Public Reading Comprehension
 */
$pageTitle = 'Reading Comprehension';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$id = intval($_GET['id'] ?? 0);
$passage = null;
$questions = [];

if ($id) {
    $passage = fetchOne("SELECT * FROM reading_passages WHERE id = ? AND is_active = 1", [$id]);
    if ($passage) {
        $questions = fetchAll("SELECT * FROM reading_questions WHERE passage_id = ?", [$id]);
    }
}

$passages = fetchAll("SELECT * FROM reading_passages WHERE is_active = 1 ORDER BY created_at DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/">Home</a>
                <span>/</span>
                <span class="breadcrumb-current">Reading</span>
            </nav>
            <h1 class="page-title">Reading Comprehension</h1>
            <p class="page-subtitle">Tingkatkan pemahaman bacaan Anda dengan teks interaktif</p>
        </div>
    </div>
</div>

<div class="container" style="padding-bottom: var(--spacing-16);">
    <?php if ($passage): ?>
        <!-- Interactive Reading View -->
        <div style="display: grid; grid-template-columns: 1fr 400px; gap: 40px;">
            <!-- Content Area -->
            <div class="card animate-fade-in-up" style="padding: 40px; position: sticky; top: 100px; height: fit-content;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <span class="badge badge-<?php
                    echo $passage['difficulty'] === 'beginner' ? 'success' : ($passage['difficulty'] === 'intermediate' ? 'warning' : 'error');
                    ?>">
                        <?php echo ucfirst($passage['difficulty']); ?>
                    </span>
                    <a href="reading.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
                <h2 style="margin-bottom: 20px; font-size: 2rem; color: var(--text-primary);">
                    <?php echo htmlspecialchars($passage['title']); ?>
                </h2>
                <div class="reading-content"
                    style="font-size: 1.2rem; line-height: 1.8; color: var(--text-primary); opacity: 0.9;">
                    <?php echo nl2br(htmlspecialchars($passage['content'])); ?>
                </div>
            </div>

            <!-- Quiz Area -->
            <div class="quiz-sidebar" id="readingQuiz">
                <div class="card" style="padding: 30px;">
                    <h3 style="margin-bottom: 24px;"><i class="fas fa-tasks"></i> Comprehension Quiz</h3>

                    <?php foreach ($questions as $index => $q): ?>
                        <div class="question-block" data-id="<?php echo $q['id']; ?>" style="margin-bottom: 30px;">
                            <p class="question-text"
                                style="font-weight: 700; margin-bottom: 15px; color: var(--text-primary); font-size: 1.1rem;">
                                <?php echo ($index + 1) . '. ' . htmlspecialchars($q['question']); ?>
                            </p>
                            <div class="reading-options" style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                                    <button class="btn-reading-option" data-question="<?php echo $q['id']; ?>"
                                        data-option="<?php echo $opt; ?>"
                                        data-correct="<?php echo ($opt === $q['correct_option'] ? 'true' : 'false'); ?>">
                                        <span class="opt-key">
                                            <?php echo $opt; ?>
                                        </span>
                                        <span class="opt-val">
                                            <?php echo htmlspecialchars($q['option_' . strtolower($opt)]); ?>
                                        </span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div id="quizResult" class="reading-result-card" style="display: none;">
                        <h4 style="margin-bottom: 10px;">Bagus Sekali!</h4>
                        <p>Skor Anda: <span id="currentScore">0</span> /
                            <?php echo count($questions); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- List View -->
        <div class="section-header">
            <h2 class="section-title">Pilih Bahan Bacaan</h2>
            <p class="section-description">Berbagai teks menarik untuk melatih kemampuan reading Anda</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 24px;">
            <?php foreach ($passages as $p): ?>
                <div class="card reading-card animate-fade-in-up">
                    <div style="padding: 24px;">
                        <span class="badge badge-<?php
                        echo $p['difficulty'] === 'beginner' ? 'success' : ($p['difficulty'] === 'intermediate' ? 'warning' : 'error');
                        ?>" style="margin-bottom: 15px;">
                            <?php echo ucfirst($p['difficulty']); ?>
                        </span>
                        <h3 style="margin-bottom: 12px;">
                            <?php echo htmlspecialchars($p['title']); ?>
                        </h3>
                        <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 20px;">
                            <?php echo substr(strip_tags($p['content']), 0, 120) . '...'; ?>
                        </p>
                        <a href="?id=<?php echo $p['id']; ?>" class="btn btn-primary w-full">
                            Mulai Membaca <i class="fas fa-book-open" style="margin-left: 8px;"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
    .btn-reading-option {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px 16px;
        background: var(--bg-secondary);
        border: 2px solid var(--border-light);
        border-radius: 10px;
        width: 100%;
        text-align: left;
        transition: all var(--transition-fast);
        cursor: pointer;
    }

    .btn-reading-option:hover {
        border-color: var(--primary-500);
        background: var(--primary-50);
    }

    .opt-key {
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-tertiary);
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.85rem;
        color: var(--text-secondary);
        flex-shrink: 0;
    }

    .btn-reading-option.correct {
        border-color: var(--success-500);
        background: var(--success-50);
    }

    .btn-reading-option.correct .opt-key {
        background: var(--success-500);
        color: white;
    }

    .btn-reading-option.incorrect {
        border-color: var(--error-500);
        background: var(--error-50);
    }

    .btn-reading-option.incorrect .opt-key {
        background: var(--error-500);
        color: white;
    }

    .opt-val {
        color: var(--text-primary);
        font-weight: 500;
    }

    .question-text {
        color: var(--text-primary);
    }

    h3 i {
        color: var(--primary-500);
        margin-right: 8px;
    }

    [data-theme="dark"] .btn-reading-option {
        background: var(--bg-card);
    }

    [data-theme="dark"] .btn-reading-option:hover {
        background: rgba(99, 102, 241, 0.1);
    }

    [data-theme="dark"] .btn-reading-option.correct {
        background: rgba(34, 197, 94, 0.1);
    }

    [data-theme="dark"] .btn-reading-option.incorrect {
        background: rgba(239, 68, 68, 0.1);
    }

    .reading-result-card {
        padding: 20px;
        border-radius: 12px;
        text-align: center;
        background: var(--primary-50);
        color: var(--primary-700);
        margin-top: 20px;
        border: 1px solid var(--primary-100);
    }

    [data-theme="dark"] .reading-result-card {
        background: rgba(99, 102, 241, 0.1);
        color: var(--primary-100);
        border-color: rgba(99, 102, 241, 0.2);
    }

    .reading-card {
        transition: transform var(--transition-normal), box-shadow var(--transition-normal);
    }

    .reading-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-xl);
    }

    @media (max-width: 992px) {
        div[style*="grid-template-columns: 1fr 400px"] {
            grid-template-columns: 1fr !important;
        }

        .card[style*="position: sticky"] {
            position: relative !important;
            top: 0 !important;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const optionButtons = document.querySelectorAll('.btn-reading-option');
        const answeredQuestions = new Set();
        let correctCount = 0;
        const totalQuestions = <?php echo count($questions); ?>;

        optionButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                const qId = this.dataset.question;
                if (answeredQuestions.has(qId)) return;

                const isCorrect = this.dataset.correct === 'true';
                answeredQuestions.add(qId);

                // Find all buttons for this question
                const siblings = document.querySelectorAll(`.btn-reading-option[data-question="${qId}"]`);

                if (isCorrect) {
                    this.classList.add('correct');
                    correctCount++;
                } else {
                    this.classList.add('incorrect');
                    // Find and highlight correct answer
                    siblings.forEach(s => {
                        if (s.dataset.correct === 'true') {
                            s.classList.add('correct');
                        }
                    });
                }

                // Show result if all answered
                if (answeredQuestions.size === totalQuestions) {
                    const resultDiv = document.getElementById('quizResult');
                    const scoreSpan = document.getElementById('currentScore');
                    if (resultDiv) {
                        scoreSpan.innerText = correctCount;
                        resultDiv.style.display = 'block';
                        resultDiv.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>