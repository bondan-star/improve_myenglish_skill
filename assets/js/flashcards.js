/**
 * Flashcards Module with SRS Support
 */

const Flashcards = {
    currentIndex: 0,
    words: [],
    container: null,
    card: null,
    srsControls: null,

    init(words) {
        this.words = words;
        this.currentIndex = 0;
        this.container = document.getElementById('flashcards-game');
        this.card = document.getElementById('flashcard');
        this.srsControls = document.getElementById('srs-controls');

        if (this.words.length > 0) {
            this.render();
            this.bindEvents();
        } else {
            this.showEmpty();
        }
    },

    render() {
        const word = this.words[this.currentIndex];
        const progress = ((this.currentIndex + 1) / this.words.length) * 100;

        // Update Progress
        const progressFill = document.querySelector('.fc-progress-fill');
        const progressText = document.querySelector('.fc-progress-text');
        if (progressFill) progressFill.style.width = `${progress}%`;
        if (progressText) progressText.innerText = `Card ${this.currentIndex + 1} of ${this.words.length}`;

        if (!this.card) return;

        // Reset Flip
        this.card.classList.remove('flipped');

        const layout = this.card.closest('.fc-game-layout');
        if (layout) layout.classList.remove('is-flipped');

        // Update Content
        setTimeout(() => {
            if (!this.card) return;
            const front = this.card.querySelector('.flashcard-front');
            const back = this.card.querySelector('.flashcard-back');

            if (!front || !back) {
                console.error('Card structure missing front or back');
                return;
            }

            front.innerHTML = `
                <div class="fc-label">English</div>
                <div class="fc-word">${word.word_en}</div>
                ${word.pronunciation ? `<div class="fc-pronunciation">${word.pronunciation}</div>` : ''}
                <div class="flip-icon">
                    <i class="fas fa-hand-pointer"></i> Tap to flip
                </div>
            `;

            back.innerHTML = `
                <div class="fc-label">Indonesian</div>
                <div class="fc-meaning">${word.word_id}</div>
                ${word.example_sentence ? `
                    <div style="width: 100%; height: 1px; background: var(--border-light); margin: 20px 0; opacity: 0.5;"></div>
                    <div class="fc-example">"${word.example_sentence}"</div>
                ` : ''}
                <div class="flip-icon">
                    <i class="fas fa-hand-pointer"></i> Tap to flip
                </div>
            `;
        }, 150);
    },

    bindEvents() {
        this.card.onclick = () => {
            if (!this.card) return;
            this.card.classList.toggle('flipped');
            const layout = this.card.closest('.fc-game-layout');
            if (layout) layout.classList.toggle('is-flipped', this.card.classList.contains('flipped'));
        };

        const prevBtn = document.getElementById('fc-prev');
        const nextBtn = document.getElementById('fc-next');
        const audioBtn = document.getElementById('fc-audio');
        const micBtn = document.getElementById('fc-mic');

        if (prevBtn) {
            prevBtn.onclick = (e) => {
                e.stopPropagation();
                this.prev();
            };
        }

        if (nextBtn) {
            nextBtn.onclick = (e) => {
                e.stopPropagation();
                this.next();
            };
        }

        if (audioBtn) {
            audioBtn.onclick = (e) => {
                e.stopPropagation();
                const word = this.words[this.currentIndex].word_en;
                this.playAudio(word);
            };
        }

        if (micBtn) {
            micBtn.onclick = (e) => {
                e.stopPropagation();
                const word = this.words[this.currentIndex].word_en;
                this.startListening(word);
            };
        }

        // SRS Rating Buttons
        document.querySelectorAll('.srs-btn').forEach(btn => {
            btn.onclick = (e) => {
                e.stopPropagation();
                const rating = btn.dataset.rating;
                this.saveRating(rating);
            };
        });

        // Keyboard support
        document.onkeydown = (e) => {
            const key = e.key.toLowerCase();
            if (e.code === 'Space') {
                e.preventDefault();
                this.card.classList.toggle('flipped');
                const layout = this.card.closest('.fc-game-layout');
                if (layout) layout.classList.toggle('is-flipped', this.card.classList.contains('flipped'));
            } else if (e.code === 'ArrowLeft') {
                this.prev();
            } else if (e.code === 'ArrowRight') {
                this.next();
            } else if (key === 'v') {
                const word = this.words[this.currentIndex].word_en;
                this.startListening(word);
            } else if (key === 'a') {
                const word = this.words[this.currentIndex].word_en;
                this.playAudio(word);
            } else if (this.card && this.card.classList.contains('flipped')) {
                // Ratings when flipped
                if (key === '1') this.saveRating(0);
                else if (key === '2') this.saveRating(1);
                else if (key === '3') this.saveRating(2);
                else if (key === '4') this.saveRating(3);
            }
        };
    },

    async saveRating(rating) {
        const word = this.words[this.currentIndex];

        try {
            const formData = new FormData();
            formData.append('vocab_id', word.id);
            formData.append('rating', rating);

            const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '/improve_myenglish_skill';
            const response = await fetch(`${baseUrl}/process/save_srs_rating.php`, {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            if (result.success) {
                // Show floating XP notification if xp_gained > 0
                if (result.xp_gained > 0) {
                    this.showXPNotification(result.xp_gained);
                }

                // Move to next card
                this.next();
            }
        } catch (e) {
            console.error('SRS save error:', e);
            // Move anyway to not block user
            this.next();
        }
    },

    showXPNotification(amount) {
        const notify = document.createElement('div');
        notify.className = 'xp-notification';
        notify.innerHTML = `<i class="fas fa-star"></i> +${amount} XP`;
        document.body.appendChild(notify);

        setTimeout(() => notify.classList.add('show'), 10);
        setTimeout(() => {
            notify.classList.remove('show');
            setTimeout(() => notify.remove(), 500);
        }, 2000);
    },

    startListening(word) {
        if (window.PronunciationChecker) {
            const micBtn = document.getElementById('fc-mic');
            window.PronunciationChecker.start(word, micBtn, (result) => {
                this.showSpeechFeedback(result);
            });
        }
    },

    showSpeechFeedback(result) {
        const feedbackArea = document.getElementById('speech-feedback');
        if (!feedbackArea) return;

        const msgSpan = feedbackArea.querySelector('.feedback-msg');
        const textSpan = feedbackArea.querySelector('.speech-result-text');
        const icon = feedbackArea.querySelector('i');

        // Update content
        msgSpan.innerText = result.feedback;
        textSpan.innerText = `"${result.text}"`;

        // Update styling
        feedbackArea.className = `speech-feedback active ${result.accuracy}`;

        if (result.accuracy === 'excellent') icon.className = 'fas fa-check-circle';
        else if (result.accuracy === 'good') icon.className = 'fas fa-star';
        else icon.className = 'fas fa-exclamation-circle';

        // Auto hide after 3 seconds
        clearTimeout(this.feedbackTimeout);
        this.feedbackTimeout = setTimeout(() => {
            feedbackArea.classList.remove('active');
        }, 4000);
    },

    next() {
        if (this.currentIndex < this.words.length - 1) {
            this.currentIndex++;
            this.render();
        } else {
            this.showFinish();
        }
    },

    prev() {
        if (this.currentIndex > 0) {
            this.currentIndex--;
            this.render();
        }
    },

    playAudio(word) {
        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(word, document.getElementById('fc-audio'));
        } else {
            // Fallback
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(word);
            utterance.lang = 'en-US';
            utterance.rate = 0.8;
            utterance.pitch = 1.1;

            const voices = window.speechSynthesis.getVoices();
            let voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Google') && v.name.includes('US'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Zira'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && (v.name.includes('Aria') || v.name.includes('Jenny') || v.name.includes('Natural')));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Female'));
            if (!voice) voice = voices.find(v => v.lang.includes('en-US') && !v.name.includes('David') && !v.name.includes('Mark') && !v.name.includes('Male'));

            if (voice) utterance.voice = voice;

            window.speechSynthesis.speak(utterance);
        }
    },

    showFinish() {
        this.container.innerHTML = `
            <div class="card" style="text-align: center; padding: 60px 40px; border-radius: 20px;">
                <div style="font-size: 4rem; color: #f59e0b; margin-bottom: 20px;">
                    <i class="fas fa-medal"></i>
                </div>
                <h2 style="margin-bottom: 10px;">Selesai!</h2>
                <p style="color: var(--text-secondary); margin-bottom: 30px;">
                    Anda telah menyelesaikan semua kartu untuk sesi ini.<br>
                    Data hafalan Anda telah diperbarui.
                </p>
                <div style="display: flex; gap: 15px; justify-content: center;">
                    <a href="flashcards.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Pilih Kategori Lagi
                    </a>
                    <button onclick="location.reload()" class="btn btn-primary">
                        <i class="fas fa-redo"></i> Ulangi Kapsul
                    </button>
                </div>
            </div>
        `;
    },

    showEmpty() {
        this.container.innerHTML = `
            <div class="card" style="text-align: center; padding: 40px;">
                <div style="font-size: 3rem; color: var(--border-medium); margin-bottom: 20px;">
                    <i class="fas fa-check-double"></i>
                </div>
                <h3>Semua Sudah Beres!</h3>
                <p style="color: var(--text-secondary); margin-top: 10px;">
                    Belum ada kartu yang perlu diulang saat ini.<br>
                    Silakan pelajari kategori baru.
                </p>
                <a href="flashcards.php" class="btn btn-primary" style="margin-top: 20px;">Kembali</a>
            </div>
        `;
    }
};
