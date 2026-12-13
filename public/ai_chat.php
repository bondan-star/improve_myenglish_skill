<?php
$pageTitle = 'AI Partner';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/ai_chat.css?v=<?php echo time(); ?>">

<div class="container" style="margin-top: var(--spacing-8);">
    <div class="section-header">
        <h1 class="section-title">AI Conversation Partner</h1>
        <p class="section-description">
            Praktek dialog bahasa Inggris secara natural dengan AI. Pilih skenario dan mulailah berbicara!
        </p>
    </div>

    <div class="ai-partner-container">
        <!-- Sidebar: Scenarios -->
        <aside class="chat-sidebar">
            <div class="sidebar-section">
                <h3>Pilih Skenario</h3>
                <div class="scenario-list">
                    <button class="scenario-btn active" data-scenario="general">
                        <i class="fas fa-comments"></i>
                        <span>General Conversation</span>
                    </button>
                    <button class="scenario-btn" data-scenario="job_interview">
                        <i class="fas fa-briefcase"></i>
                        <span>Job Interview</span>
                    </button>
                    <button class="scenario-btn" data-scenario="restaurant">
                        <i class="fas fa-utensils"></i>
                        <span>At a Restaurant</span>
                    </button>
                    <button class="scenario-btn" data-scenario="travel">
                        <i class="fas fa-plane"></i>
                        <span>Travel Planning</span>
                    </button>
                    <button class="scenario-btn" data-scenario="ordering_coffee">
                        <i class="fas fa-coffee"></i>
                        <span>Ordering Coffee</span>
                    </button>
                </div>
            </div>

            <div class="sidebar-section" style="margin-top: auto;">
                <div class="card" style="padding: var(--spacing-4); background: var(--bg-tertiary);">
                    <p style="font-size: var(--font-size-xs); color: var(--text-tertiary);">
                        <i class="fas fa-info-circle"></i> AI ini akan memberikan koreksi jika terdapat kesalahan
                        grammar dalam chat Anda.
                    </p>
                </div>
            </div>
        </aside>

        <!-- Main Chat Area -->
        <main class="chat-main">
            <header class="chat-header">
                <div class="ai-profile">
                    <div class="ai-avatar">
                        <i class="fas fa-robot"></i>
                    </div>
                    <div>
                        <div style="font-weight: 600;">English Buddy AI</div>
                        <div class="ai-status">
                            <i class="fas fa-circle" style="font-size: 8px;"></i> Online
                        </div>
                    </div>
                </div>
                <div class="chat-actions">
                    <button class="btn btn-outline btn-sm" id="clearChat" title="Clear Chat">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </header>

            <div class="chat-messages" id="chatMessages">
                <!-- Messages will be injected here -->
                <div class="message ai">
                    <div class="message-bubble">
                        Hello! I'm your English practice partner. I'm ready to help you practice your conversation
                        skills. Currently, we are in <b>General Conversation</b> mode. How are you doing today?
                    </div>
                    <div class="message-time">Just now</div>
                </div>
            </div>

            <div class="typing-indicator" id="typingIndicator">
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
            </div>

            <div class="chat-input-area">
                <form id="chatForm">
                    <div class="input-wrapper">
                        <input type="text" id="userInput" class="chat-input"
                            placeholder="Type your message in English..." autocomplete="off">
                        <button type="submit" class="send-btn" id="sendBtn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>/assets/js/ai_chat.js?v=<?php echo time(); ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>