<?php
$pageTitle = 'Simulation Center';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// --- AUTO SETUP DATABASE START ---
try {
    $conn = getConnection();

    // Check if tables exist
    $tablesExist = false;
    try {
        $conn->query("SELECT 1 FROM simulations LIMIT 1");
        $tablesExist = true;
    } catch (PDOException $e) {
    }

    if (!$tablesExist) {
        // 1. Main Simulations Table
        $conn->exec("CREATE TABLE IF NOT EXISTS simulations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            type ENUM('IELTS', 'TOEFL', 'GENERAL') NOT NULL DEFAULT 'GENERAL',
            difficulty ENUM('Beginner', 'Intermediate', 'Advanced', 'Expert') DEFAULT 'Intermediate',
            duration_minutes INT NOT NULL,
            thumbnail VARCHAR(255) DEFAULT NULL,
            total_questions INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        // 2. Sections Table (Reading, Listening, etc.)
        $conn->exec("CREATE TABLE IF NOT EXISTS simulation_sections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            simulation_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            content_type ENUM('text', 'audio', 'image') DEFAULT 'text',
            content_data TEXT, 
            media_url VARCHAR(255) DEFAULT NULL,
            display_order INT DEFAULT 0,
            FOREIGN KEY (simulation_id) REFERENCES simulations(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");

        // 3. Questions Table
        $conn->exec("CREATE TABLE IF NOT EXISTS simulation_questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            section_id INT NOT NULL,
            question_text TEXT NOT NULL,
            question_type ENUM('multiple_choice', 'true_false', 'short_answer') DEFAULT 'multiple_choice',
            options JSON, -- Stores array of options
            correct_answer TEXT NOT NULL,
            points INT DEFAULT 1,
            display_order INT DEFAULT 0,
            FOREIGN KEY (section_id) REFERENCES simulation_sections(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");

        // 4. Results Table
        $conn->exec("CREATE TABLE IF NOT EXISTS simulation_results (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_session_id VARCHAR(255) NOT NULL,
            simulation_id INT NOT NULL,
            score_obtained INT DEFAULT 0,
            max_score INT DEFAULT 0,
            percentage DECIMAL(5,2) DEFAULT 0,
            time_spent_seconds INT DEFAULT 0,
            answers_json JSON, -- Store detailed user answers
            completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (simulation_id) REFERENCES simulations(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");

        // --- SEED SAMPLE DATA ---
        // IELTS Sample
        $conn->exec("INSERT INTO simulations (title, description, type, difficulty, duration_minutes, total_questions) VALUES 
        ('IELTS Academic Reading: The Future of Energy', 'Practice your reading skills with this academic text about renewable energy sources.', 'IELTS', 'Advanced', 20, 5)");
        $simId = $conn->lastInsertId();

        // Section
        $passage = "Renewable energy is energy that is collected from renewable resources, which are naturally replenished on a human timescale, such as sunlight, wind, rain, tides, waves, and geothermal heat. Renewable energy often provides energy in four important areas: electricity generation, air and water heating/cooling, transportation, and rural (off-grid) energy services.\n\nBased on REN21's 2017 report, renewables contributed 19.3% to humans' global energy consumption and 24.5% to their generation of electricity in 2015 and 2016, respectively. This energy consumption is divided as 8.9% coming from traditional biomass, 4.2% as heat energy (modern biomass, geothermal and solar heat), 3.9% hydro electricity and the remaining 2.2% is electricity from wind, solar, geothermal, and other forms of biomass.";

        $stmt = $conn->prepare("INSERT INTO simulation_sections (simulation_id, title, content_type, content_data) VALUES (?, ?, 'text', ?)");
        $stmt->execute([$simId, 'Passage 1: Renewable Energy', $passage]);
        $sectId = $conn->lastInsertId();

        // Questions
        $qs = [
            ['What are the four areas where renewable energy provides energy?', 'multiple_choice', '["Electricity, heating, transport, rural services", "Solar, wind, rain, tides", "Biomass, geothermal, hydro, nuclear", "None of the above"]', 'Electricity, heating, transport, rural services'],
            ['According to REN21 2017 report, how much did renewables contribute to global energy consumption?', 'multiple_choice', '["19.3%", "24.5%", "8.9%", "4.2%"]', '19.3%'],
            ['Traditional biomass accounts for 8.9% of energy consumption.', 'true_false', '["True", "False"]', 'True'],
            ['Renewable energy sources are replenished on a human timescale.', 'true_false', '["True", "False"]', 'True'],
            ['What is NOT mentioned as a source of renewable energy?', 'multiple_choice', '["Sunlight", "Nuclear", "Wind", "Tides"]', 'Nuclear']
        ];

        $qStmt = $conn->prepare("INSERT INTO simulation_questions (section_id, question_text, question_type, options, correct_answer) VALUES (?, ?, ?, ?, ?)");
        foreach ($qs as $q) {
            $qStmt->execute([$sectId, $q[0], $q[1], $q[2], $q[3]]);
        }
    }
} catch (Exception $e) { /* Ignore setup errors */
}
// --- AUTO SETUP END ---

require_once __DIR__ . '/../includes/header.php';

// Fetch Simulations
$sims = fetchAll("SELECT * FROM simulations ORDER BY created_at DESC");

// Fetch User Stats
$sessionId = session_id();
$completed = fetchOne("SELECT COUNT(*) as c FROM simulation_results WHERE user_session_id = ?", [$sessionId]);
$avgScore = fetchOne("SELECT AVG(percentage) as avg FROM simulation_results WHERE user_session_id = ?", [$sessionId]);
?>

<!-- Add Simulation CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/simulation.css?v=<?php echo time(); ?>">

<div class="container">

    <!-- Liquid Hero Section -->
    <header class="sim-hero">
        <div class="sim-hero-badge floating">
            <i class="fas fa-layer-group"></i>
            <span>Simulation Center V2.0</span>
        </div>
        <h1 class="sim-title">Master Your English Exams</h1>
        <p class="sim-subtitle">
            Experience real-world IELTS & TOEFL simulations with our high-fidelity testing environment.
            Get instant feedback, track your progress, and achieve your target score.
        </p>
    </header>

    <!-- Glass Stats Dashboard -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon-wrapper" style="color: #10b981;">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <div class="stat-value"><?php echo $completed['c'] ?? 0; ?></div>
                <div class="stat-label">Tests Completed</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="color: #f59e0b;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div>
                <div class="stat-value"><?php echo round($avgScore['avg'] ?? 0); ?>%</div>
                <div class="stat-label">Average Score</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon-wrapper" style="color: #6366f1;">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div>
                <div class="stat-value"><?php echo count($sims); ?></div>
                <div class="stat-label">Available Models</div>
            </div>
        </div>
    </div>

    <!-- Simulation Grid -->
    <div class="sim-grid">
        <?php foreach ($sims as $sim): ?>
            <article class="sim-card">
                <div class="sim-content">
                    <div class="sim-badges">
                        <span class="sim-badge badge-<?php echo strtolower($sim['type'] ?? 'general'); ?>">
                            <?php echo $sim['type']; ?>
                        </span>
                        <span class="sim-badge badge-general">
                            <?php echo $sim['difficulty']; ?>
                        </span>
                    </div>

                    <h2 class="sim-card-title">
                        <?php echo htmlspecialchars($sim['title']); ?>
                    </h2>

                    <p class="sim-card-desc">
                        <?php echo htmlspecialchars($sim['description']); ?>
                    </p>

                    <div class="sim-meta-grid">
                        <div class="meta-item">
                            <span class="meta-value"><?php echo $sim['duration_minutes']; ?></span>
                            <span class="meta-label">Minutes</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-value"><?php echo $sim['total_questions']; ?></span>
                            <span class="meta-label">Questions</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-value">N/A</span>
                            <span class="meta-label">Attempts</span>
                        </div>
                    </div>
                </div>

                <div class="sim-footer">
                    <a href="simulation_run.php?id=<?php echo $sim['id']; ?>" class="btn-start-sim">
                        Start Simulation <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>

        <?php if (empty($sims)): ?>
            <div class="empty-state">
                <i class="fas fa-folder-open empty-icon"></i>
                <h3>No Simulations Available</h3>
                <p style="color: var(--text-secondary); max-width: 400px; margin: 10px auto;">
                    We are currently curating high-quality examination content. Please check back later for new simulation
                    models.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>