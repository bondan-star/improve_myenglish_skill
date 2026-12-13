/**
 * Pronunciation Checker Module
 * Uses Web Speech API for voice recognition
 */

const PronunciationChecker = {
    recognition: null,
    isRecording: false,
    targetWord: '',
    onResult: null,
    activeButton: null,
    silenceTimer: null,

    init() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            console.warn('Speech Recognition not supported in this browser.');
            return false;
        }

        this.recognition = new SpeechRecognition();
        this.recognition.continuous = false;
        this.recognition.lang = 'en-US';
        this.recognition.interimResults = true;
        this.recognition.maxAlternatives = 1;

        this.setupHandlers();
        return true;
    },

    setupHandlers() {
        this.recognition.onstart = () => {
            this.isRecording = true;
            this.updateUI('recording');
            console.log('🎤 Speech recognition started');
        };

        this.recognition.onresult = (event) => {
            let interimTranscript = '';
            let finalTranscript = '';

            for (let i = event.resultIndex; i < event.results.length; ++i) {
                if (event.results[i].isFinal) {
                    finalTranscript += event.results[i][0].transcript;
                } else {
                    interimTranscript += event.results[i][0].transcript;
                }
            }

            if (finalTranscript) {
                const result = finalTranscript.toLowerCase().replace(/[.,/#!$%^&*;:{}=\-_`~()]/g, "").trim();
                const target = this.targetWord.toLowerCase().replace(/[.,/#!$%^&*;:{}=\-_`~()]/g, "").trim();
                console.log('✅ Final Result:', result, '| Target:', target);
                this.processResult(result, target);
            } else if (interimTranscript) {
                console.log('⏳ Interim:', interimTranscript);
            }
        };

        this.recognition.onerror = (event) => {
            console.error('❌ Speech recognition error:', event.error);
            this.stop();

            let errorMsg = 'Error: ' + event.error;
            if (event.error === 'not-allowed') {
                errorMsg = '🔒 Akses mikrofon ditolak. Klik ikon gembok di browser dan izinkan mikrofon.';
            } else if (event.error === 'no-speech') {
                errorMsg = '🔇 Tidak ada suara terdeteksi. Silakan bicara lebih keras.';
            } else if (event.error === 'network') {
                errorMsg = '📡 Koneksi internet bermasalah. Pengenalan suara membutuhkan internet.';
            } else if (event.error === 'aborted') {
                errorMsg = '⚠️ Pengenalan suara dibatalkan.';
            }

            this.showToast(errorMsg, 'error');
        };

        this.recognition.onend = () => {
            console.log('🛑 Speech recognition ended');
            this.isRecording = false;
            this.updateUI('idle');
            setTimeout(() => { this.activeButton = null; }, 100);
        };
    },

    async start(target, button, onResultCallback) {
        console.log('🚀 Starting pronunciation check for:', target);

        if (!this.recognition) {
            const initialized = this.init();
            if (!initialized) {
                alert('❌ Browser Anda tidak mendukung pengenalan suara.\n\nGunakan Google Chrome atau Microsoft Edge versi terbaru.');
                return;
            }
        }

        if (this.isRecording) {
            console.log('⏸️ Already recording, stopping...');
            this.stop();
            return;
        }

        // Request microphone permission
        try {
            console.log('🎙️ Requesting microphone permission...');
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            stream.getTracks().forEach(track => track.stop());
            console.log('✅ Microphone permission granted');
        } catch (e) {
            console.error('❌ Mic permission denied:', e);
            this.showToast('🔒 Akses mikrofon ditolak!\n\nKlik ikon gembok di alamat bar browser, lalu izinkan akses mikrofon.', 'error');
            return;
        }

        this.targetWord = target;
        this.onResult = onResultCallback;
        this.activeButton = button;

        try {
            this.recognition.start();
            console.log('✅ Recognition started successfully');
        } catch (e) {
            console.error('❌ Recognition start error:', e);
            this.stop();
            setTimeout(() => {
                try {
                    this.recognition.start();
                    console.log('🔄 Retrying recognition start');
                } catch (err) {
                    console.error('❌ Retry failed:', err);
                }
            }, 100);
        }
    },

    stop() {
        if (this.recognition) {
            try {
                this.recognition.stop();
            } catch (e) {
                console.warn('⚠️ Error stopping recognition:', e);
            }
        }
    },

    processResult(result, target) {
        let accuracy = 'try-again';
        let feedback = 'Try Again';

        // Exact match
        if (result === target) {
            accuracy = 'excellent';
            feedback = '🎉 Excellent!';
        }
        // Partial match
        else if (target.includes(result) || result.includes(target)) {
            accuracy = 'good';
            feedback = '👍 Good enough!';
        }
        // Word-by-word matching
        else {
            const targetWords = target.split(/\s+/);
            const resultWords = result.split(/\s+/);
            let matches = 0;

            targetWords.forEach(tw => {
                if (resultWords.includes(tw)) matches++;
            });

            const matchRatio = matches / targetWords.length;
            if (matchRatio >= 0.7) {
                accuracy = 'excellent';
                feedback = '🎉 Excellent!';
            } else if (matchRatio >= 0.4) {
                accuracy = 'good';
                feedback = '💪 Nice try!';
            } else {
                accuracy = 'try-again';
                feedback = '🔄 Try again!';
            }
        }

        console.log('📊 Result:', { result, target, accuracy, feedback });

        if (this.onResult) {
            this.onResult({
                text: result,
                accuracy: accuracy,
                feedback: feedback
            });
        }
    },

    updateUI(state) {
        if (!this.activeButton) return;

        const icon = this.activeButton.querySelector('i');

        if (state === 'recording') {
            this.activeButton.classList.add('recording', 'listening');
            if (icon) {
                this.activeButton.dataset.oldIcon = icon.className;
                icon.className = 'fas fa-stop';
            }

            // Add Mic Wave animation
            if (!this.activeButton.querySelector('.mic-wave')) {
                const wave = document.createElement('div');
                wave.className = 'mic-wave';
                wave.innerHTML = '<span></span><span></span><span></span><span></span><span></span>';
                this.activeButton.appendChild(wave);
            }

            // Add Status Label
            if (!this.activeButton.querySelector('.btn-status')) {
                const badge = document.createElement('span');
                badge.className = 'btn-status';
                badge.innerText = 'Listening...';
                badge.style.cssText = 'position:absolute; bottom:-30px; left:50%; transform:translateX(-50%); font-size:11px; color:var(--primary-600); font-weight:800; white-space:nowrap; animation: fadePulse 1s infinite; text-shadow: 0 0 10px rgba(255,255,255,0.8); z-index: 100;';
                this.activeButton.appendChild(badge);
            }
        } else {
            this.activeButton.classList.remove('recording', 'listening');
            if (icon && this.activeButton.dataset.oldIcon) {
                icon.className = this.activeButton.dataset.oldIcon;
            }
            const wave = this.activeButton.querySelector('.mic-wave');
            if (wave) wave.remove();

            const badge = this.activeButton.querySelector('.btn-status');
            if (badge) badge.remove();
        }
    },

    showToast(msg, type = 'info') {
        // Try using global Toast
        if (window.EnglishLearning?.Toast) {
            window.EnglishLearning.Toast.show(msg, type);
            return;
        }

        // Fallback: Use speech-feedback area
        const feedbackArea = document.getElementById('speech-feedback');
        if (feedbackArea) {
            const msgSpan = feedbackArea.querySelector('.feedback-msg');
            const textSpan = feedbackArea.querySelector('.speech-result-text');

            if (msgSpan) msgSpan.innerText = msg;
            if (textSpan) textSpan.innerText = '';

            feedbackArea.className = `speech-feedback active ${type === 'error' ? 'try-again' : 'good'}`;
            setTimeout(() => feedbackArea.classList.remove('active'), 4000);
            return;
        }

        // Last resort: console + alert for critical errors
        console.warn('⚠️ No toast or feedback area available:', msg);
        if (type === 'error') {
            alert(msg);
        }
    }
};

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechRecognition) {
        console.error('❌ FATAL: Speech Recognition API not supported in this browser.');
        console.log('💡 Please use Google Chrome, Microsoft Edge, or Safari.');
    } else {
        console.log('✅ Speech Recognition API available');
        PronunciationChecker.init();
    }
});

// Also expose globally
window.PronunciationChecker = PronunciationChecker;
