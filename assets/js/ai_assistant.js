/**
 * AI Grammar Assistant Module
 */

const AIAssistant = {
    isOpen: false,
    messages: [],
    containerInited: false,

    init() {
        this.renderToggle();
        this.bindGlobalEvents();
    },

    renderToggle() {
        const wrapper = document.createElement('div');
        wrapper.className = 'ai-assistant-wrapper';
        wrapper.innerHTML = `
            <button class="ai-toggle-btn" id="ai-toggle">
                <i class="fas fa-robot"></i>
                <div class="badge"></div>
            </button>
            <div class="ai-chat-window" id="ai-window">
                <div class="ai-chat-header">
                    <div class="ai-avatar">
                        <i class="fas fa-robot"></i>
                    </div>
                    <div class="ai-info">
                        <h4>Grammar Buddy</h4>
                        <span>Online & Ready to Help</span>
                    </div>
                    <button class="ai-chat-close" id="ai-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="ai-chat-messages" id="ai-messages">
                    <!-- Messages will appear here -->
                </div>
                <div class="ai-chat-input">
                    <input type="text" id="ai-input" placeholder="Tanya tentang Grammar..." autocomplete="off">
                    <button class="ai-send-btn" id="ai-send">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(wrapper);

        this.toggleBtn = document.getElementById('ai-toggle');
        this.window = document.getElementById('ai-window');
        this.messagesContainer = document.getElementById('ai-messages');
        this.inputField = document.getElementById('ai-input');
        this.sendBtn = document.getElementById('ai-send');

        this.toggleBtn.onclick = () => this.toggle();
        document.getElementById('ai-close').onclick = () => this.toggle(false);

        this.sendBtn.onclick = () => this.handleSendMessage();
        this.inputField.onkeypress = (e) => {
            if (e.key === 'Enter') this.handleSendMessage();
        };
    },

    toggle(force) {
        this.isOpen = force !== undefined ? force : !this.isOpen;
        this.window.classList.toggle('active', this.isOpen);

        if (this.isOpen && this.messages.length === 0) {
            this.sendInitialMessage();
        }

        // Hide badge when opened
        if (this.isOpen) {
            const badge = this.toggleBtn.querySelector('.badge');
            if (badge) badge.style.display = 'none';
        }
    },

    sendInitialMessage() {
        // Context aware greeting
        let greeting = "Halo! Saya Grammar Buddy. Ada yang bisa saya bantu tentang bahasa Inggris hari ini?";

        // Check if we are on a grammar detail page
        const urlParams = new URLSearchParams(window.location.search);
        const slug = urlParams.get('slug');
        const pageTitle = document.querySelector('.section-title')?.innerText;

        if (window.location.pathname.includes('grammar-detail.php') && pageTitle) {
            greeting = `Halo! Saya lihat kamu sedang mempelajari tentang **${pageTitle}**. Ada bagian yang kurang jelas atau ingin contoh tambahan?`;
            this.addMessage(greeting, 'ai', [
                "Beri contoh kalimat lain",
                "Apa rumus negatifnya?",
                "Kapan harus menggunakan ini?"
            ]);
        } else {
            this.addMessage(greeting, 'ai', [
                "Jelaskan Simple Present",
                "Tips belajar Vocabulary",
                "Cara menggunakan Passive Voice"
            ]);
        }
    },

    addMessage(text, role, suggestions = []) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${role}`;

        // Convert simple markdown-like formatting to HTML
        let formattedText = text
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\n/g, '<br>');

        msgDiv.innerHTML = formattedText;

        this.messagesContainer.appendChild(msgDiv);
        this.messages.push({ role, text });

        if (suggestions.length > 0) {
            const suggestionWrapper = document.createElement('div');
            suggestionWrapper.className = 'ai-suggestions';
            suggestions.forEach(s => {
                const chip = document.createElement('div');
                chip.className = 'suggestion-chip';
                chip.innerText = s;
                chip.onclick = () => {
                    this.inputField.value = s;
                    this.handleSendMessage();
                    suggestionWrapper.remove();
                };
                suggestionWrapper.appendChild(chip);
            });
            this.messagesContainer.appendChild(suggestionWrapper);
        }

        this.scrollToBottom();
    },

    showTyping() {
        const typingDiv = document.createElement('div');
        typingDiv.className = 'ai-typing';
        typingDiv.id = 'ai-typing';
        typingDiv.innerHTML = '<span></span><span></span><span></span>';
        this.messagesContainer.appendChild(typingDiv);
        this.scrollToBottom();
        return typingDiv;
    },

    async handleSendMessage() {
        const text = this.inputField.value.trim();
        if (!text) return;

        this.inputField.value = '';
        this.addMessage(text, 'user');

        const typing = this.showTyping();

        try {
            const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '/improve_myenglish_skill';
            const response = await fetch(`${baseUrl}/process/ai_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    query: text,
                    context: {
                        page: window.location.pathname,
                        title: document.querySelector('.section-title')?.innerText
                    }
                })
            });

            const data = await response.json();
            typing.remove();

            if (data.success) {
                this.addMessage(data.response, 'ai', data.suggestions);
            } else {
                this.addMessage("Maaf, terjadi kesalahan pada sistem asisten. Silakan coba lagi.", 'ai');
            }
        } catch (error) {
            console.error('AI Error:', error);
            typing.remove();
            this.addMessage("Koneksi ke asisten terputus. Pastikan server Anda aktif.", 'ai');
        }
    },

    processResponse(query) {
        // This is now handled by the backend
    },

    scrollToBottom() {
        this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
    },

    bindGlobalEvents() {
        // Shortcut to open AI (Alt + A)
        document.addEventListener('keydown', (e) => {
            if (e.altKey && e.key === 'a') {
                this.toggle();
            }
        });
    }
};

// Auto init
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => AIAssistant.init());
} else {
    AIAssistant.init();
}
