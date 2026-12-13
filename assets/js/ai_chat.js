document.addEventListener('DOMContentLoaded', () => {
    const chatForm = document.getElementById('chatForm');
    const userInput = document.getElementById('userInput');
    const chatMessages = document.getElementById('chatMessages');
    const typingIndicator = document.getElementById('typingIndicator');
    const scenarioBtns = document.querySelectorAll('.scenario-btn');
    const clearChatBtn = document.getElementById('clearChat');
    const sendBtn = document.getElementById('sendBtn');

    let currentScenario = 'general';
    let chatHistory = [];

    // Scenario Switching
    scenarioBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            scenarioBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentScenario = btn.dataset.scenario;

            // Clear or reset context
            addMessage(`Switched to <b>${btn.querySelector('span').innerText}</b> mode. Let's start!`, 'ai');
        });
    });

    // Handle Form submission
    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = userInput.value.trim();
        if (!message) return;

        // User Message
        addMessage(message, 'user');
        userInput.value = '';

        // Disable input
        setLoading(true);

        try {
            const response = await fetch(`${BASE_URL}/process/ai_partner_handler.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    message: message,
                    scenario: currentScenario,
                    history: chatHistory
                })
            });

            const data = await response.json();

            if (data.success) {
                // Check if it's offline mode
                if (data.reply.includes('[System: Offline Mode]')) {
                    document.querySelector('.ai-status').innerHTML = '<i class="fas fa-circle" style="font-size: 8px; color: #f59e0b;"></i> Offline Mode';
                    console.warn('AI Partner is in Offline Mode. Debug:', data.debug);
                } else {
                    document.querySelector('.ai-status').innerHTML = '<i class="fas fa-circle" style="font-size: 8px; color: #22c55e;"></i> Online';
                }

                // Simulate thinking time
                setTimeout(() => {
                    addMessage(data.reply, 'ai', data.correction);
                    setLoading(false);
                }, 800);
            } else {
                throw new Error(data.message || 'Unknown backend error');
            }
        } catch (error) {
            console.error('Chat Error:', error);
            addMessage(`Sorry, I'm having trouble responding right now. (Error: ${error.message})`, 'ai');
            setLoading(false);
        }
    });

    function addMessage(text, type, correction = null) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;

        const now = new Date();
        const timeStr = `${now.getHours()}:${now.getMinutes().toString().padStart(2, '0')}`;

        let html = `
            <div class="message-bubble">${text}</div>
            <div class="message-time">${timeStr}</div>
        `;

        if (correction) {
            html += `<div class="message-correction"><i class="fas fa-magic"></i> ${correction}</div>`;
        }

        messageDiv.innerHTML = html;
        chatMessages.appendChild(messageDiv);

        // Scroll to bottom
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Add to history
        chatHistory.push({ role: type, content: text });
    }

    function setLoading(isLoading) {
        typingIndicator.style.display = isLoading ? 'flex' : 'none';
        userInput.disabled = isLoading;
        sendBtn.disabled = isLoading;

        if (isLoading) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    clearChatBtn.addEventListener('click', () => {
        if (confirm('Clear all messages?')) {
            chatMessages.innerHTML = '';
            chatHistory = [];
            addMessage('Chat cleared. How can I help you practice today?', 'ai');
        }
    });
});
