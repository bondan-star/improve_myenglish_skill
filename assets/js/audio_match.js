/**
 * Audio Match Game - Duolingo Style
 * Supports Multiple Choice and Matching Pairs
 */

const AudioMatchGame = {
    vocabularies: [],
    mode: '',
    currentIndex: 0,
    score: 0,
    startTime: null,
    totalQuestions: 0,
    currentQuestion: null,
    isAnswered: false,

    // Matching Pairs State
    leftSelected: null,
    rightSelected: null,
    matchedCount: 0,
    activePairs: [],

    init(vocabularies, mode) {
        this.vocabularies = this.shuffleArray(vocabularies);
        this.mode = mode;
        this.currentIndex = 0;
        this.score = 0;
        this.startTime = Date.now();
        this.totalQuestions = vocabularies.length;

        this.renderLayout();
        this.loadExercise();
    },

    shuffleArray(array) {
        return [...array].sort(() => Math.random() - 0.5);
    },

    renderLayout() {
        const container = document.getElementById('audio-game-container');
        container.innerHTML = `
            <div class="quiz-progress">
                <div class="quiz-progress-bar">
                    <div id="game-progress" class="quiz-progress-fill" style="width: 0%"></div>
                </div>
                <div class="quiz-stats">
                    <span id="progress-text">Pertanyaan 1/${this.totalQuestions}</span>
                    <span>Skor: <span id="game-score">0</span></span>
                </div>
            </div>

            <div class="card quiz-card" style="position: relative; overflow: hidden; min-height: 480px; display: flex; flex-direction: column; justify-content: space-between; padding: 30px;">
                <h2 id="exercise-title" class="quiz-question-number" style="margin-bottom: 10px; font-weight: 700;"></h2>
                
                <div id="exercise-content"></div>
                
                <div class="quiz-feedback" id="quiz-feedback"></div>
                
                <!-- Overlay Feedback (From Quiz) -->
                <div id="feedback-overlay" class="quiz-overlay">
                    <div class="quiz-overlay-icon"></div>
                </div>
            </div>

            <div class="game-footer" style="margin-top: 30px; display: flex; gap: 20px;">
                <button id="skip-btn" class="btn btn-secondary" onclick="AudioMatchGame.skip()">
                    <i class="fas fa-forward"></i> Lewati
                </button>
                
                <div id="action-buttons" style="flex: 1; display: flex; gap: 10px;">
                    <button id="check-btn" class="btn btn-primary" style="flex: 1; padding: 15px; opacity: 0.5; pointer-events: none;" onclick="AudioMatchGame.check()">
                        Periksa
                    </button>
                    
                    <button id="retry-btn" class="btn btn-warning" style="display: none; flex: 1;" onclick="AudioMatchGame.retry()">
                        <i class="fas fa-redo"></i> Coba Lagi
                    </button>
                    
                    <button id="next-btn" class="btn btn-success" style="display: none; flex: 1;" onclick="AudioMatchGame.next()">
                        Lanjut <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        `;
    },

    loadExercise() {
        if (this.currentIndex >= this.totalQuestions) {
            this.showResults();
            return;
        }

        const progress = (this.currentIndex / this.totalQuestions) * 100;
        document.getElementById('game-progress').style.width = progress + '%';
        document.getElementById('progress-text').innerText = `Pertanyaan ${this.currentIndex + 1}/${this.totalQuestions}`;

        // Reset feedback
        const feedback = document.getElementById('quiz-feedback');
        feedback.className = 'quiz-feedback';
        feedback.innerHTML = '';

        const overlay = document.getElementById('feedback-overlay');
        overlay.className = 'quiz-overlay';

        // Reset Buttons
        document.getElementById('check-btn').style.display = 'block';
        document.getElementById('check-btn').style.opacity = '0.5';
        document.getElementById('check-btn').style.pointerEvents = 'none';
        document.getElementById('retry-btn').style.display = 'none';
        document.getElementById('next-btn').style.display = 'none';
        document.getElementById('skip-btn').style.display = 'inline-flex';

        // Check for matching pairs (every 4th question if enough remain)
        if (this.currentIndex % 4 === 3 && (this.currentIndex + 4) <= this.totalQuestions) {
            this.setupMatchingPairs();
        } else {
            this.setupMultipleChoice();
        }
    },

    setupMultipleChoice() {
        this.isAnswered = false;
        this.currentQuestion = this.vocabularies[this.currentIndex];
        document.getElementById('exercise-title').innerText = 'Ketuk yang kamu dengar';

        const content = document.getElementById('exercise-content');

        // Generate options (correct + 3 random)
        const others = this.vocabularies.filter(v => v.id !== this.currentQuestion.id);
        const shuffledOthers = this.shuffleArray(others).slice(0, 3);
        const options = this.shuffleArray([this.currentQuestion, ...shuffledOthers]);

        content.innerHTML = `
            <div class="audio-main-container">
                <button class="audio-main-btn" onclick="AudioMatchGame.playMainAudio()">
                    <i class="fas fa-volume-up"></i>
                </button>
            </div>
            <div class="audio-match-grid">
                ${options.map(opt => `
                    <div class="match-item choice-item" data-id="${opt.id}" onclick="AudioMatchGame.selectChoice(this)">
                        ${this.mode === 'en_to_id' ? opt.word_id : opt.word_en}
                    </div>
                `).join('')}
            </div>
        `;

        this.playMainAudio();
    },

    setupMatchingPairs() {
        this.isAnswered = false;
        this.currentQuestion = null;
        document.getElementById('exercise-title').innerText = 'Ketuk pasangan yang cocok';

        const pairs = this.vocabularies.slice(this.currentIndex, this.currentIndex + 4);
        this.activePairs = pairs;
        this.matchedCount = 0;

        const audioSide = this.shuffleArray([...pairs]);
        const textSide = this.shuffleArray([...pairs]);

        const content = document.getElementById('exercise-content');
        content.innerHTML = `
            <div class="audio-match-grid" style="margin-top: 10px;">
                <div class="match-column">
                    ${audioSide.map(p => `
                        <div class="match-item audio-pair-item" data-id="${p.id}" onclick="AudioMatchGame.handlePairSelect(this, 'left')" style="height: 56px;">
                            <div class="audio-btn-content">
                                <i class="fas fa-volume-up audio-icon"></i>
                                <div class="waveform">
                                    <div class="wave-bar"></div><div class="wave-bar"></div><div class="wave-bar"></div>
                                    <div class="wave-bar"></div><div class="wave-bar"></div>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <div class="match-column">
                    ${textSide.map(p => `
                        <div class="match-item text-pair-item" data-id="${p.id}" onclick="AudioMatchGame.handlePairSelect(this, 'right')" style="height: 56px; font-size: 0.95rem;">
                            ${this.mode === 'en_to_id' ? p.word_id : p.word_en}
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    },

    playMainAudio() {
        if (!this.currentQuestion) return;
        const word = this.mode === 'en_to_id' ? this.currentQuestion.word_en : this.currentQuestion.word_id;
        const lang = this.mode === 'en_to_id' ? 'en-US' : 'id-ID';

        const btn = document.querySelector('.audio-main-btn');
        if (btn) btn.classList.add('playing');

        this.speak(word, lang, () => {
            if (btn) btn.classList.remove('playing');
        });
    },

    handlePairSelect(el, side) {
        if (el.classList.contains('matched')) return;

        if (side === 'left') {
            const pair = this.activePairs.find(p => p.id == el.dataset.id);
            const word = this.mode === 'en_to_id' ? pair.word_en : pair.word_id;
            const lang = this.mode === 'en_to_id' ? 'en-US' : 'id-ID';

            el.classList.add('playing');
            this.speak(word, lang, () => el.classList.remove('playing'));

            if (this.leftSelected) this.leftSelected.classList.remove('selected');
            this.leftSelected = el;
        } else {
            if (this.rightSelected) this.rightSelected.classList.remove('selected');
            this.rightSelected = el;
        }

        el.classList.add('selected');

        if (this.leftSelected && this.rightSelected) {
            if (this.leftSelected.dataset.id === this.rightSelected.dataset.id) {
                this.leftSelected.classList.replace('selected', 'matched');
                this.rightSelected.classList.replace('selected', 'matched');
                this.leftSelected = null;
                this.rightSelected = null;
                this.matchedCount++;
                this.score++;
                document.getElementById('game-score').innerText = this.score;

                if (this.matchedCount === 4) {
                    document.getElementById('check-btn').style.display = 'none';
                    document.getElementById('next-btn').style.display = 'block';
                    document.getElementById('skip-btn').style.display = 'none';
                    this.hasMatchedPairs = true;
                }
            } else {
                const l = this.leftSelected;
                const r = this.rightSelected;
                l.classList.add('error');
                r.classList.add('error');
                this.leftSelected = null;
                this.rightSelected = null;

                setTimeout(() => {
                    l.classList.remove('selected', 'error');
                    r.classList.remove('selected', 'error');
                }, 500);
            }
        }
    },

    selectChoice(el) {
        if (this.isAnswered) return;

        document.querySelectorAll('.choice-item').forEach(c => c.classList.remove('selected'));
        el.classList.add('selected');

        const checkBtn = document.getElementById('check-btn');
        checkBtn.style.opacity = '1';
        checkBtn.style.pointerEvents = 'all';
        this.selectedId = el.dataset.id;
    },

    check() {
        if (this.isAnswered) return;
        this.isAnswered = true;

        const overlay = document.getElementById('feedback-overlay');
        const overlayIcon = overlay.querySelector('.quiz-overlay-icon');
        const feedback = document.getElementById('quiz-feedback');

        const q = this.currentQuestion;
        const correctAnswer = this.mode === 'en_to_id' ? q.word_id : q.word_en;

        document.getElementById('check-btn').style.display = 'none';
        document.getElementById('skip-btn').style.display = 'none';

        if (this.selectedId == q.id) {
            this.score++;
            document.getElementById('game-score').innerText = this.score;

            feedback.className = 'quiz-feedback show correct';
            feedback.innerHTML = `<i class="fas fa-check-circle"></i> Benar! Jawaban: <strong>${correctAnswer}</strong>`;

            overlay.className = 'quiz-overlay active correct';
            overlayIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
            setTimeout(() => overlay.classList.remove('active'), 1000);

            document.getElementById('next-btn').style.display = 'block';
        } else {
            const selectedItem = document.querySelector('.choice-item.selected');
            if (selectedItem) selectedItem.classList.add('error');

            feedback.className = 'quiz-feedback show incorrect';
            feedback.innerHTML = `<i class="fas fa-times-circle"></i> Jawaban salah! Silakan coba lagi.`;

            overlay.className = 'quiz-overlay active incorrect';
            overlayIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
            setTimeout(() => overlay.classList.remove('active'), 1000);

            document.getElementById('retry-btn').style.display = 'block';
        }
    },

    retry() {
        this.isAnswered = false;
        document.querySelectorAll('.choice-item').forEach(c => c.classList.remove('selected', 'error'));
        document.getElementById('retry-btn').style.display = 'none';
        document.getElementById('check-btn').style.display = 'block';
        document.getElementById('check-btn').style.opacity = '0.5';
        document.getElementById('check-btn').style.pointerEvents = 'none';
        document.getElementById('skip-btn').style.display = 'inline-flex';

        const feedback = document.getElementById('quiz-feedback');
        feedback.className = 'quiz-feedback';
        feedback.innerHTML = '';
    },

    next() {
        if (this.hasMatchedPairs) {
            this.currentIndex += 4;
            this.hasMatchedPairs = false;
        } else {
            this.currentIndex++;
        }
        this.loadExercise();
    },

    speak(text, lang, onEnd) {
        // Prefer global AudioPlayer for consistency and better voice handling
        const targetButton = document.querySelector('.playing') || document.querySelector('.audio-main-btn') || document.querySelector('.selected');

        if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
            window.EnglishLearning.AudioPlayer.speak(text, targetButton, lang, onEnd);
            return;
        }

        // Fallback robust speak implementation
        window.speechSynthesis.cancel();

        setTimeout(() => {
            // Double tap cancel
            window.speechSynthesis.cancel();

            const msg = new SpeechSynthesisUtterance(text);
            msg.lang = lang || 'en-US';
            msg.rate = 0.8;
            msg.pitch = 1.1;

            // Strict Female Voice Selection
            const voices = window.speechSynthesis.getVoices();
            let voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Google') && v.name.includes('US'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Zira'));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && (v.name.includes('Aria') || v.name.includes('Jenny') || v.name.includes('Natural')));
            if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Female'));
            // Last resort: avoid known males
            if (!voice) voice = voices.find(v => v.lang.includes('en-US') && !v.name.includes('David') && !v.name.includes('Mark') && !v.name.includes('Male'));

            if (voice) msg.voice = voice;

            msg.onend = () => {
                if (targetButton) targetButton.classList.remove('playing');
                if (onEnd) onEnd();
            };

            msg.onerror = (e) => {
                console.error('TTS Error', e);
                if (targetButton) targetButton.classList.remove('playing');
                if (onEnd) onEnd();
            };

            window.speechSynthesis.speak(msg);
        }, 50);
    },

    formatTime(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return mins > 0 ? `${mins}m ${secs}s` : `${secs}s`;
    },

    showResults() {
        const timeTaken = Math.floor((Date.now() - this.startTime) / 1000);
        const percentage = Math.round((this.score / this.totalQuestions) * 100);

        let iconClass = 'poor';
        let message = 'Tetap semangat belajar!';
        if (percentage >= 80) {
            iconClass = 'excellent';
            message = 'Luar biasa! Kamu menguasai materi ini!';
        } else if (percentage >= 60) {
            iconClass = 'good';
            message = 'Bagus! Terus tingkatkan kemampuanmu!';
        }

        const container = document.getElementById('audio-game-container');
        container.innerHTML = `
            <div class="card quiz-result">
                <div class="quiz-result-icon ${iconClass}">
                    <i class="fas ${iconClass === 'excellent' ? 'fa-trophy' : iconClass === 'good' ? 'fa-star' : 'fa-book'}"></i>
                </div>
                
                <div class="quiz-result-score">${percentage}%</div>
                <div class="quiz-result-label">${message}</div>
                
                <div class="quiz-result-details">
                    <div class="quiz-result-item">
                        <div class="quiz-result-item-value">${this.score}</div>
                        <div class="quiz-result-item-label">Benar</div>
                    </div>
                    <div class="quiz-result-item">
                        <div class="quiz-result-item-value">${Math.max(0, this.totalQuestions - this.score)}</div>
                        <div class="quiz-result-item-label">Salah</div>
                    </div>
                    <div class="quiz-result-item">
                        <div class="quiz-result-item-value">${this.formatTime(timeTaken)}</div>
                        <div class="quiz-result-item-label">Waktu</div>
                    </div>
                </div>
                
                <div class="quiz-buttons">
                    <a href="audio_match.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kategori
                    </a>
                    <button type="button" class="btn btn-primary" onclick="location.reload()">
                        <i class="fas fa-redo"></i> Ulangi Game
                    </button>
                </div>
            </div>
        `;

        this.saveResults(percentage, timeTaken);
    },

    async saveResults(percentage, timeTaken) {
        try {
            const catId = new URLSearchParams(window.location.search).get('category');
            await fetch('../process/save_audio_game_result.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    category_id: catId,
                    mode: this.mode,
                    score: this.score,
                    total: this.totalQuestions,
                    percentage: percentage,
                    time_taken: timeTaken
                })
            });
        } catch (e) {
            console.error('Error saving results:', e);
        }
    },

    skip() {
        if (this.currentIndex % 4 === 3 && (this.currentIndex + 4) <= this.totalQuestions) {
            this.currentIndex += 4;
        } else {
            this.currentIndex++;
        }
        this.loadExercise();
    }
};

window.AudioMatchGame = AudioMatchGame;
