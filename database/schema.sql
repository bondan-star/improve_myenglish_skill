-- =====================================================
-- English Learning Website Database Schema
-- =====================================================

-- Drop tables if they exist to start fresh
DROP TABLE IF EXISTS settings, word_of_day, quiz_results, favorites, vocabularies, vocab_categories, grammar, users, resources, notes;

-- Create Database
CREATE DATABASE IF NOT EXISTS english_learning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE english_learning;

-- =====================================================
-- Table: users
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- =====================================================
-- Table: grammar
-- =====================================================
CREATE TABLE IF NOT EXISTS grammar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    content TEXT NOT NULL,
    example TEXT,
    difficulty ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_difficulty (difficulty),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- =====================================================
-- Table: vocab_categories
-- =====================================================
CREATE TABLE IF NOT EXISTS vocab_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'fas fa-folder',
    color VARCHAR(20) DEFAULT '#6366f1',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- =====================================================
-- Table: vocabularies
-- =====================================================
CREATE TABLE IF NOT EXISTS vocabularies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    word_en VARCHAR(100) NOT NULL,
    word_id VARCHAR(100) NOT NULL,
    pronunciation VARCHAR(100),
    audio VARCHAR(255),
    example_sentence TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES vocab_categories(id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_word_en (word_en),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- =====================================================
-- Table: favorites
-- =====================================================
CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    vocab_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (session_id, vocab_id),
    FOREIGN KEY (vocab_id) REFERENCES vocabularies(id) ON DELETE CASCADE,
    INDEX idx_session (session_id)
) ENGINE=InnoDB;

-- =====================================================
-- Table: quiz_results
-- =====================================================
CREATE TABLE IF NOT EXISTS quiz_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    mode ENUM('en_to_id', 'id_to_en') NOT NULL,
    score INT NOT NULL DEFAULT 0,
    total INT NOT NULL DEFAULT 0,
    percentage DECIMAL(5,2) DEFAULT 0.00,
    time_taken INT DEFAULT 0,
    quiz_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES vocab_categories(id) ON DELETE CASCADE,
    INDEX idx_session (session_id),
    INDEX idx_category (category_id),
    INDEX idx_date (quiz_date)
) ENGINE=InnoDB;

-- =====================================================
-- Table: word_of_day
-- =====================================================
CREATE TABLE IF NOT EXISTS word_of_day (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vocab_id INT NOT NULL,
    display_date DATE NOT NULL UNIQUE,
    FOREIGN KEY (vocab_id) REFERENCES vocabularies(id) ON DELETE CASCADE,
    INDEX idx_date (display_date)
) ENGINE=InnoDB;

-- =====================================================
-- Table: settings
-- =====================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- Insert Default Admin User (password: admin123)
-- =====================================================
INSERT INTO users (username, email, password, role) VALUES 
('admin', 'admin@english-learning.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- =====================================================
-- Insert Sample Vocabulary Categories
-- =====================================================
INSERT INTO vocab_categories (name, slug, description, icon, color) VALUES 
('Animals', 'animals', 'Learn vocabulary about animals', 'fas fa-paw', '#ef4444'),
('Food & Drinks', 'food-drinks', 'Learn vocabulary about food and drinks', 'fas fa-utensils', '#f97316'),
('Daily Activities', 'daily-activities', 'Words for everyday activities', 'fas fa-calendar-day', '#eab308'),
('Transportation', 'transportation', 'Vocabulary about vehicles and transport', 'fas fa-car', '#22c55e'),
('Household Items', 'household-items', 'Common household objects', 'fas fa-home', '#06b6d4'),
('Colors & Shapes', 'colors-shapes', 'Colors and geometric shapes', 'fas fa-palette', '#8b5cf6'),
('Body Parts', 'body-parts', 'Human body vocabulary', 'fas fa-user', '#ec4899'),
('Weather & Nature', 'weather-nature', 'Weather and nature terms', 'fas fa-cloud-sun', '#14b8a6'),
('Professions', 'professions', 'Job and career vocabulary', 'fas fa-briefcase', '#6366f1'),
('Emotions', 'emotions', 'Feelings and emotions vocabulary', 'fas fa-heart', '#f43f5e');

-- =====================================================
-- Insert Sample Vocabularies
-- =====================================================
INSERT INTO vocabularies (category_id, word_en, word_id, pronunciation, example_sentence) VALUES 
-- Animals (category_id = 1)
(1, 'Cat', 'Kucing', '/kæt/', 'The cat is sleeping on the sofa.'),
(1, 'Dog', 'Anjing', '/dɔːɡ/', 'My dog loves to play in the park.'),
(1, 'Bird', 'Burung', '/bɜːrd/', 'The bird is singing on the tree.'),
(1, 'Fish', 'Ikan', '/fɪʃ/', 'There are many fish in the aquarium.'),
(1, 'Elephant', 'Gajah', '/ˈelɪfənt/', 'The elephant is the largest land animal.'),
(1, 'Lion', 'Singa', '/ˈlaɪən/', 'The lion is the king of the jungle.'),
(1, 'Tiger', 'Harimau', '/ˈtaɪɡər/', 'Tigers have beautiful stripes.'),
(1, 'Rabbit', 'Kelinci', '/ˈræbɪt/', 'The rabbit eats carrots.'),
(1, 'Monkey', 'Monyet', '/ˈmʌŋki/', 'Monkeys love to eat bananas.'),
(1, 'Snake', 'Ular', '/sneɪk/', 'Be careful of the snake!'),

-- Food & Drinks (category_id = 2)
(2, 'Rice', 'Nasi', '/raɪs/', 'I eat rice every day.'),
(2, 'Bread', 'Roti', '/bred/', 'I had bread for breakfast.'),
(2, 'Water', 'Air', '/ˈwɔːtər/', 'Please give me a glass of water.'),
(2, 'Coffee', 'Kopi', '/ˈkɔːfi/', 'I drink coffee every morning.'),
(2, 'Tea', 'Teh', '/tiː/', 'Would you like some tea?'),
(2, 'Chicken', 'Ayam', '/ˈtʃɪkɪn/', 'We had fried chicken for dinner.'),
(2, 'Beef', 'Daging sapi', '/biːf/', 'This beef steak is delicious.'),
(2, 'Vegetable', 'Sayuran', '/ˈvedʒtəbl/', 'Eat your vegetables!'),
(2, 'Fruit', 'Buah', '/fruːt/', 'Fruits are good for your health.'),
(2, 'Milk', 'Susu', '/mɪlk/', 'Children need to drink milk.'),

-- Daily Activities (category_id = 3)
(3, 'Wake up', 'Bangun tidur', '/weɪk ʌp/', 'I wake up at 6 AM every day.'),
(3, 'Shower', 'Mandi', '/ˈʃaʊər/', 'I take a shower in the morning.'),
(3, 'Eat', 'Makan', '/iːt/', 'Let us eat together.'),
(3, 'Work', 'Bekerja', '/wɜːrk/', 'I work from 9 to 5.'),
(3, 'Study', 'Belajar', '/ˈstʌdi/', 'I study English every day.'),
(3, 'Sleep', 'Tidur', '/sliːp/', 'I sleep at 10 PM.'),
(3, 'Exercise', 'Olahraga', '/ˈeksərsaɪz/', 'I exercise in the morning.'),
(3, 'Cook', 'Memasak', '/kʊk/', 'My mother cooks delicious food.'),
(3, 'Read', 'Membaca', '/riːd/', 'I like to read books.'),
(3, 'Write', 'Menulis', '/raɪt/', 'Please write your name here.'),

-- Transportation (category_id = 4)
(4, 'Car', 'Mobil', '/kɑːr/', 'I drive my car to work.'),
(4, 'Motorcycle', 'Motor', '/ˈmoʊtərsaɪkl/', 'He rides a motorcycle.'),
(4, 'Bicycle', 'Sepeda', '/ˈbaɪsɪkl/', 'Cycling is good for health.'),
(4, 'Bus', 'Bus', '/bʌs/', 'I take the bus to school.'),
(4, 'Train', 'Kereta', '/treɪn/', 'The train is very fast.'),
(4, 'Airplane', 'Pesawat', '/ˈerpleɪn/', 'We will travel by airplane.'),
(4, 'Ship', 'Kapal', '/ʃɪp/', 'The ship sailed across the ocean.'),
(4, 'Taxi', 'Taksi', '/ˈtæksi/', 'Let us take a taxi.'),

-- Household Items (category_id = 5)
(5, 'Table', 'Meja', '/ˈteɪbl/', 'Put the book on the table.'),
(5, 'Chair', 'Kursi', '/tʃer/', 'Please sit on the chair.'),
(5, 'Bed', 'Tempat tidur', '/bed/', 'I sleep on my bed.'),
(5, 'Door', 'Pintu', '/dɔːr/', 'Please close the door.'),
(5, 'Window', 'Jendela', '/ˈwɪndoʊ/', 'Open the window for fresh air.'),
(5, 'Television', 'Televisi', '/ˈtelɪvɪʒn/', 'We watch television at night.'),
(5, 'Refrigerator', 'Kulkas', '/rɪˈfrɪdʒəreɪtər/', 'Put the milk in the refrigerator.'),
(5, 'Lamp', 'Lampu', '/læmp/', 'Turn on the lamp please.');

-- =====================================================
-- Insert Sample Grammar Materials
-- =====================================================
INSERT INTO grammar (title, slug, content, example, difficulty) VALUES 
('Simple Present Tense', 'simple-present-tense', 
'<h3>Pengertian</h3>
<p>Simple Present Tense adalah bentuk waktu yang digunakan untuk menyatakan kebiasaan, fakta umum, atau kebenaran yang berlaku umum.</p>

<h3>Rumus</h3>
<ul>
<li><strong>Positif:</strong> Subject + Verb 1 (s/es) + Object</li>
<li><strong>Negatif:</strong> Subject + do/does + not + Verb 1 + Object</li>
<li><strong>Tanya:</strong> Do/Does + Subject + Verb 1 + Object?</li>
</ul>

<h3>Penggunaan</h3>
<ol>
<li>Kebiasaan sehari-hari</li>
<li>Fakta umum atau kebenaran</li>
<li>Jadwal atau program yang tetap</li>
</ol>', 
'<ul>
<li>I <strong>go</strong> to school every day. (Saya pergi ke sekolah setiap hari)</li>
<li>She <strong>works</strong> in a hospital. (Dia bekerja di rumah sakit)</li>
<li>The sun <strong>rises</strong> in the east. (Matahari terbit dari timur)</li>
<li>Water <strong>boils</strong> at 100 degrees Celsius. (Air mendidih pada 100 derajat Celcius)</li>
</ul>', 
'beginner'),

('Simple Past Tense', 'simple-past-tense', 
'<h3>Pengertian</h3>
<p>Simple Past Tense adalah bentuk waktu yang digunakan untuk menyatakan kejadian yang terjadi di masa lampau dan sudah selesai.</p>

<h3>Rumus</h3>
<ul>
<li><strong>Positif:</strong> Subject + Verb 2 + Object</li>
<li><strong>Negatif:</strong> Subject + did + not + Verb 1 + Object</li>
<li><strong>Tanya:</strong> Did + Subject + Verb 1 + Object?</li>
</ul>

<h3>Time Signals</h3>
<p>yesterday, last week, last month, ago, in 1990, etc.</p>', 
'<ul>
<li>I <strong>went</strong> to Jakarta yesterday. (Saya pergi ke Jakarta kemarin)</li>
<li>She <strong>studied</strong> English last night. (Dia belajar bahasa Inggris tadi malam)</li>
<li>They <strong>visited</strong> the museum last week. (Mereka mengunjungi museum minggu lalu)</li>
</ul>', 
'beginner'),

('Present Continuous Tense', 'present-continuous-tense', 
'<h3>Pengertian</h3>
<p>Present Continuous Tense digunakan untuk menyatakan kejadian yang sedang berlangsung saat ini.</p>

<h3>Rumus</h3>
<ul>
<li><strong>Positif:</strong> Subject + am/is/are + Verb-ing + Object</li>
<li><strong>Negatif:</strong> Subject + am/is/are + not + Verb-ing + Object</li>
<li><strong>Tanya:</strong> Am/Is/Are + Subject + Verb-ing + Object?</li>
</ul>

<h3>Penggunaan</h3>
<ol>
<li>Kejadian yang sedang berlangsung saat ini</li>
<li>Rencana di masa depan yang sudah pasti</li>
<li>Perubahan yang sedang terjadi</li>
</ol>', 
'<ul>
<li>I <strong>am studying</strong> English now. (Saya sedang belajar bahasa Inggris sekarang)</li>
<li>She <strong>is cooking</strong> dinner. (Dia sedang memasak makan malam)</li>
<li>They <strong>are playing</strong> football. (Mereka sedang bermain sepak bola)</li>
</ul>', 
'beginner'),

('Present Perfect Tense', 'present-perfect-tense', 
'<h3>Pengertian</h3>
<p>Present Perfect Tense digunakan untuk menyatakan kejadian yang sudah terjadi tanpa menyebutkan waktu spesifik, atau kejadian yang dimulai di masa lalu dan masih berlanjut.</p>

<h3>Rumus</h3>
<ul>
<li><strong>Positif:</strong> Subject + have/has + Verb 3 + Object</li>
<li><strong>Negatif:</strong> Subject + have/has + not + Verb 3 + Object</li>
<li><strong>Tanya:</strong> Have/Has + Subject + Verb 3 + Object?</li>
</ul>

<h3>Time Signals</h3>
<p>already, yet, just, ever, never, since, for, recently, etc.</p>', 
'<ul>
<li>I <strong>have finished</strong> my homework. (Saya sudah menyelesaikan PR saya)</li>
<li>She <strong>has lived</strong> here for 5 years. (Dia sudah tinggal di sini selama 5 tahun)</li>
<li><strong>Have</strong> you <strong>eaten</strong>? (Sudahkah kamu makan?)</li>
</ul>', 
'intermediate'),

('Future Simple Tense', 'future-simple-tense', 
'<h3>Pengertian</h3>
<p>Future Simple Tense digunakan untuk menyatakan kejadian yang akan terjadi di masa depan.</p>

<h3>Rumus</h3>
<ul>
<li><strong>Positif:</strong> Subject + will + Verb 1 + Object</li>
<li><strong>Negatif:</strong> Subject + will + not + Verb 1 + Object</li>
<li><strong>Tanya:</strong> Will + Subject + Verb 1 + Object?</li>
</ul>

<h3>Penggunaan</h3>
<ol>
<li>Prediksi masa depan</li>
<li>Keputusan spontan</li>
<li>Janji</li>
<li>Penawaran atau permintaan</li>
</ol>', 
'<ul>
<li>I <strong>will call</strong> you tomorrow. (Saya akan meneleponmu besok)</li>
<li>It <strong>will rain</strong> tonight. (Akan hujan malam ini)</li>
<li>She <strong>will help</strong> you. (Dia akan membantumu)</li>
</ul>', 
'beginner'),

('Passive Voice', 'passive-voice', 
'<h3>Pengertian</h3>
<p>Passive Voice (kalimat pasif) digunakan ketika fokus kalimat adalah pada objek atau penerima aksi, bukan pada pelaku aksi.</p>

<h3>Rumus</h3>
<ul>
<li><strong>Simple Present:</strong> Object + am/is/are + Verb 3 + by + Subject</li>
<li><strong>Simple Past:</strong> Object + was/were + Verb 3 + by + Subject</li>
<li><strong>Present Perfect:</strong> Object + have/has been + Verb 3 + by + Subject</li>
</ul>', 
'<ul>
<li>Active: She writes a letter. → Passive: A letter <strong>is written</strong> by her.</li>
<li>Active: They built this house. → Passive: This house <strong>was built</strong> by them.</li>
<li>Active: Someone has stolen my wallet. → Passive: My wallet <strong>has been stolen</strong>.</li>
</ul>', 
'intermediate'),

('Conditional Sentences', 'conditional-sentences', 
'<h3>Pengertian</h3>
<p>Conditional Sentences (kalimat pengandaian) digunakan untuk menyatakan kondisi dan hasil yang mungkin terjadi.</p>

<h3>Type 0 (General Truth)</h3>
<p>If + Simple Present, Simple Present</p>

<h3>Type 1 (Real Possibility)</h3>
<p>If + Simple Present, will + Verb 1</p>

<h3>Type 2 (Unreal Present)</h3>
<p>If + Simple Past, would + Verb 1</p>

<h3>Type 3 (Unreal Past)</h3>
<p>If + Past Perfect, would have + Verb 3</p>', 
'<ul>
<li><strong>Type 0:</strong> If you heat water, it boils.</li>
<li><strong>Type 1:</strong> If it rains, I will stay home.</li>
<li><strong>Type 2:</strong> If I had money, I would buy a car.</li>
<li><strong>Type 3:</strong> If I had studied, I would have passed the exam.</li>
</ul>', 
'advanced'),

('Modal Verbs', 'modal-verbs', 
'<h3>Pengertian</h3>
<p>Modal verbs adalah kata kerja bantu yang digunakan untuk mengekspresikan kemampuan, kemungkinan, izin, kewajiban, dan lainnya.</p>

<h3>Jenis Modal Verbs</h3>
<ul>
<li><strong>can/could:</strong> kemampuan, kemungkinan, izin</li>
<li><strong>may/might:</strong> kemungkinan, izin</li>
<li><strong>must:</strong> kewajiban, kepastian</li>
<li><strong>should/ought to:</strong> saran</li>
<li><strong>will/would:</strong> kemauan, permintaan sopan</li>
</ul>

<h3>Rumus</h3>
<p>Subject + Modal + Verb 1 + Object</p>', 
'<ul>
<li>I <strong>can</strong> speak English. (Saya bisa berbicara bahasa Inggris)</li>
<li>You <strong>should</strong> study harder. (Kamu seharusnya belajar lebih giat)</li>
<li>She <strong>must</strong> be at home. (Dia pasti ada di rumah)</li>
<li><strong>May</strong> I come in? (Bolehkah saya masuk?)</li>
</ul>', 
'intermediate');

-- =====================================================
-- Insert Default Settings
-- =====================================================
INSERT INTO settings (setting_key, setting_value) VALUES 
('site_name', 'English Learning'),
('site_description', 'Learn English Grammar and Vocabulary'),
('quiz_time_limit', '0'),
('show_pronunciation', '1');

-- =====================================================
-- Table: notes (Writing Practice)
-- =====================================================
CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- Table: resources (PDF Files)
-- =====================================================
CREATE TABLE IF NOT EXISTS resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'article',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- Gamification Tables (XP, Streak, Achievements)
-- =====================================================

-- Table: user_progress
CREATE TABLE IF NOT EXISTS user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL UNIQUE,
    total_xp INT DEFAULT 0,
    current_level INT DEFAULT 1,
    current_streak INT DEFAULT 0,
    longest_streak INT DEFAULT 0,
    last_activity_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_level (current_level)
) ENGINE=InnoDB;

-- Table: xp_transactions
CREATE TABLE IF NOT EXISTS xp_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    activity_type ENUM('quiz', 'flashcard', 'reading', 'speaking', 'dictation', 'simulation', 'daily_login', 'writing') NOT NULL,
    xp_earned INT NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_type (activity_type),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;

-- Table: achievements
CREATE TABLE IF NOT EXISTS achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'fas fa-trophy',
    requirement_type ENUM('xp', 'streak', 'quiz_count', 'perfect_score') NOT NULL,
    requirement_value INT NOT NULL,
    xp_reward INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table: user_achievements
CREATE TABLE IF NOT EXISTS user_achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    achievement_id INT NOT NULL,
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_achievement (session_id, achievement_id),
    FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
    INDEX idx_session (session_id)
) ENGINE=InnoDB;

-- Insert default achievements (if not exist)
INSERT IGNORE INTO achievements (name, description, icon, requirement_type, requirement_value, xp_reward) VALUES
('Beginner', 'Reach Level 5', 'fas fa-seedling', 'xp', 500, 50),
('Intermediate', 'Reach Level 10', 'fas fa-star', 'xp', 1500, 100),
('Advanced', 'Reach Level 20', 'fas fa-crown', 'xp', 5000, 200),
('Streak Master', 'Maintain 7-day streak', 'fas fa-fire', 'streak', 7, 100),
('Dedicated Learner', 'Maintain 30-day streak', 'fas fa-calendar-check', 'streak', 30, 500),
('Quiz Champion', 'Complete 50 quizzes', 'fas fa-trophy', 'quiz_count', 50, 150),
('Perfect Score', 'Get 100% on a quiz', 'fas fa-medal', 'perfect_score', 1, 75);

-- =====================================================
-- Table: vocab_progress (Spaced Repetition)
-- =====================================================
CREATE TABLE IF NOT EXISTS vocab_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    session_id VARCHAR(255) DEFAULT NULL,
    vocab_id INT NOT NULL,
    box INT DEFAULT 0 COMMENT 'Basic Leitner box tracking',
    ease_factor DECIMAL(5,2) DEFAULT 2.50 COMMENT 'SM-2 Ease Factor',
    interval_days INT DEFAULT 0,
    repetitions INT DEFAULT 0,
    next_review_date DATE,
    last_review_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_vocab (user_id, vocab_id),
    INDEX idx_session_vocab (session_id, vocab_id),
    INDEX idx_next_review (next_review_date),
    FOREIGN KEY (vocab_id) REFERENCES vocabularies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: user_daily_challenges
-- =====================================================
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

-- =====================================================
-- Subscription Tables
-- =====================================================
-- Subscription Orders Table
CREATE TABLE IF NOT EXISTS subscription_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(100) UNIQUE NOT NULL,
    user_id INT NULL,
    session_id VARCHAR(255) NULL,
    package_type ENUM('monthly', 'yearly', 'family') NOT NULL,
    amount INT NOT NULL,
    status ENUM('pending', 'success', 'failed', 'expired') DEFAULT 'pending',
    payment_type VARCHAR(50) NULL,
    transaction_id VARCHAR(255) NULL,
    paid_at DATETIME NULL,
    expires_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_session (session_id),
    INDEX idx_status (status),
    INDEX idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User Subscriptions Table
CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_type ENUM('monthly', 'yearly', 'family') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    order_id VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_active (is_active),
    INDEX idx_dates (start_date, end_date),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Learning Path System
-- =====================================================

-- Table: learning_paths (e.g., "Beginner English", "Business English")
CREATE TABLE IF NOT EXISTS learning_paths (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) UNIQUE NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    difficulty_level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table: path_levels (e.g., "Level 1: Basics", "Level 2: Greetings")
CREATE TABLE IF NOT EXISTS path_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    path_id INT NOT NULL,
    level_order INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    FOREIGN KEY (path_id) REFERENCES learning_paths(id) ON DELETE CASCADE,
    INDEX idx_path_order (path_id, level_order)
) ENGINE=InnoDB;

-- Table: path_modules (The actual lessons in a level)
CREATE TABLE IF NOT EXISTS path_modules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level_id INT NOT NULL,
    module_order INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    module_type ENUM('grammar', 'vocab', 'reading', 'quiz', 'checkpoint') NOT NULL,
    reference_id INT DEFAULT NULL COMMENT 'ID of the specific content (grammar_id, category_id, etc.)',
    xp_reward INT DEFAULT 50,
    FOREIGN KEY (level_id) REFERENCES path_levels(id) ON DELETE CASCADE,
    INDEX idx_level_order (level_id, module_order)
) ENGINE=InnoDB;

-- Table: user_path_progress (Tracking completion)
CREATE TABLE IF NOT EXISTS user_path_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    module_id INT NOT NULL,
    is_completed TINYINT(1) DEFAULT 0,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    score INT DEFAULT 0,
    FOREIGN KEY (module_id) REFERENCES path_modules(id) ON DELETE CASCADE,
    UNIQUE KEY unique_pogress (session_id, module_id),
    INDEX idx_session (session_id)
) ENGINE=InnoDB;
-- =====================================================
-- Table: idioms
-- =====================================================
CREATE TABLE IF NOT EXISTS idioms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phrase VARCHAR(255) NOT NULL,
    meaning TEXT NOT NULL,
    example TEXT,
    category VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: phrasal_verbs
-- =====================================================
CREATE TABLE IF NOT EXISTS phrasal_verbs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    verb VARCHAR(255) NOT NULL,
    meaning TEXT NOT NULL,
    example TEXT,
    category VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Additional Grammar Materials
-- =====================================================
INSERT INTO grammar (title, category, slug, content, example, difficulty, order_no, is_active) VALUES 
('Idioms (Ungkapan)', 'Others', 'idioms-grammar', '<h3>Apa itu Idiom?</h3><p>Idiom adalah serangkaian kata yang memiliki makna kiasan yang tidak dapat dipahami hanya dari arti kata-kata penyusunnya secara individu. Dalam bahasa Indonesia, ini mirip dengan "peribahasa" atau "ungkapan".</p><h3>Mengapa Harus Belajar Idiom?</h3><ul><li><strong>Terdengar lebih natural:</strong> Penutur asli sering menggunakan idiom dalam percakapan sehari-hari.</li><li><strong>Memahami budaya:</strong> Idiom seringkali mencerminkan sejarah atau budaya suatu bahasa.</li><li><strong>Meningkatkan skor tes:</strong> Penggunaan idiom yang tepat sangat dihargai dalam tes seperti IELTS atau TOEFL.</li></ul><h3>Cara Mempelajari Idiom:</h3><p>Jangan terjemahkan kata per kata. Pelajari idiom dalam konteks kalimat dan bayangkan situasinya.</p>', '<ul><li><strong>A piece of cake:</strong> Sesuatu yang sangat mudah. (Contoh: "The exam was a piece of cake.")</li><li><strong>Break a leg:</strong> Semoga beruntung (biasanya untuk pertunjukan). (Contoh: "Break a leg on your presentation!")</li><li><strong>Under the weather:</strong> Sedang merasa tidak enak badan atau sakit ringan. (Contoh: "I\'m feeling a bit under the weather today.")</li></ul>', 'intermediate', 10, 1),
('Phrasal Verbs', 'Others', 'phrasal-verbs-grammar', '<h3>Apa itu Phrasal Verbs?</h3><p>Phrasal verbs adalah kombinasi dari kata kerja (verb) dasar dengan preposisi (preposition) atau adverbia (adverb). Kombinasi ini menciptakan makna baru yang seringkali berbeda jauh dari arti kata kerja aslinya.</p><h3>Struktur Phrasal Verbs:</h3><p><strong>Verb + Particle (Preposition/Adverb)</strong></p><p>Contoh: <em>Give</em> (memberi) + <em>Up</em> (atas) = <strong>Give up</strong> (menyerah).</p><h3>Jenis Phrasal Verbs:</h3><ul><li><strong>Transitive:</strong> Membutuhkan objek (Contoh: <em>I\'m looking for my keys</em>).</li><li><strong>Intransitive:</strong> Tidak membutuhkan objek (Contoh: <em>The plane took off</em>).</li><li><strong>Separable:</strong> Bisa dipisah (Contoh: <em>Turn the lights off</em> atau <em>Turn off the lights</em>).</li></ul>', '<ul><li><strong>Call off:</strong> Membatalkan sesuatu. (Contoh: "They had to call off the meeting.")</li><li><strong>Look forward to:</strong> Menantikan sesuatu dengan gembira. (Contoh: "I look forward to meeting you.")</li><li><strong>Get along with:</strong> Memiliki hubungan yang baik dengan seseorang. (Contoh: "I get along with my new roommate.")</li></ul>', 'intermediate', 11, 1);
