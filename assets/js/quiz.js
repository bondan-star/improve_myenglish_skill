/**
 * Quiz Module - English Learning Website
 */

const Quiz = {
    currentQuestion: 0,
    score: 0,
    questions: [],
    mode: 'en_to_id', // or 'id_to_en'
    answered: false,
    startTime: null,

    init(questions, mode = 'en_to_id') {
        this.questions = questions;
        this.mode = mode;
        this.currentQuestion = 0;
        this.score = 0;
        this.answered = false;
        this.startTime = Date.now();

        this.render();
        this.bindEvents();
    },

    render() {
        if (this.currentQuestion >= this.questions.length) {
            this.showResults();
            return;
        }

        const q = this.questions[this.currentQuestion];
        const progress = ((this.currentQuestion) / this.questions.length) * 100;
        const isMC = this.mode.endsWith('_mc');
        const cleanMode = this.mode.replace('_mc', '');

        const container = document.getElementById('quiz-container');
        if (!container) return;

        const displayWord = cleanMode === 'en_to_id' ? q.word_en : q.word_id;
        const hint = cleanMode === 'en_to_id' ? 'Terjemahkan ke Bahasa Indonesia' : 'Translate to English';

        let optionsHtml = '';
        if (isMC) {
            const options = this.generateOptions(q, cleanMode);
            optionsHtml = `
                <div class="quiz-options">
                    ${options.map((opt, idx) => `
                        <button type="button" class="btn-option" data-answer="${opt.replace(/"/g, '&quot;')}">
                            <span class="option-label">${String.fromCharCode(65 + idx)}</span>
                            <span class="option-text">${opt}</span>
                        </button>
                    `).join('')}
                </div>
            `;
        } else {
            optionsHtml = `
                <div class="quiz-input-group">
                    <input type="text" class="quiz-input" id="quiz-answer" placeholder="Ketik jawaban..." autocomplete="off">
                </div>
            `;
        }

        container.innerHTML = `
            <div class="quiz-progress">
                <div class="quiz-progress-bar">
                    <div class="quiz-progress-fill" style="width: ${progress}%"></div>
                </div>
                <div class="quiz-stats">
                    <span>Pertanyaan ${this.currentQuestion + 1}/${this.questions.length}</span>
                    <span>Skor: ${this.score}</span>
                </div>
            </div>
            
            <div class="card quiz-card">
                <div class="quiz-question-number">${hint}</div>
                <div class="quiz-word" data-word="${q.word_en}">${displayWord}</div>
                
                ${cleanMode === 'en_to_id' && q.pronunciation ? `
                    <button type="button" class="audio-btn" data-word="${q.word_en.replace(/"/g, '&quot;')}" style="margin: 0 auto var(--spacing-4);">
                        <i class="fas fa-volume-up"></i>
                    </button>
                ` : ''}
                
                ${optionsHtml}
                
                <div class="quiz-feedback" id="quiz-feedback"></div>
                
                <!-- Overlay Feedback -->
                <div id="feedback-overlay" class="quiz-overlay">
                    <div class="quiz-overlay-icon"></div>
                </div>
                
                <div class="quiz-buttons">
                    ${!isMC ? `
                        <button type="button" class="btn btn-primary" id="btn-check">
                            <i class="fas fa-check"></i> Cek Jawaban
                        </button>
                    ` : ''}
                    <button type="button" class="btn btn-warning" id="btn-retry" style="display: none; background: #f59e0b; color: white;">
                        <i class="fas fa-redo"></i> Coba Lagi
                    </button>
                    <button type="button" class="btn btn-secondary" id="btn-next" style="display: none;">
                        Selanjutnya <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        `;

        // Focus input if not MC
        if (!isMC) {
            document.getElementById('quiz-answer')?.focus();
        } else {
            this.bindMCOptions();
        }
    },

    generateOptions(currentVocab, cleanMode) {
        const correct = cleanMode === 'en_to_id' ? currentVocab.word_id : currentVocab.word_en;
        let distractors = [];

        // Pick 3 random distractors from the current pool of questions
        const pool = this.questions
            .filter(v => v.id !== currentVocab.id)
            .map(v => cleanMode === 'en_to_id' ? v.word_id : v.word_en);

        // Shuffle pool and pick 3
        distractors = pool.sort(() => 0.5 - Math.random()).slice(0, 3);

        // Sometimes we might not have enough distractors in the same category
        while (distractors.length < 3) {
            distractors.push("Contoh Salah " + (distractors.length + 1));
        }

        const options = [correct, ...distractors];
        return options.sort(() => 0.5 - Math.random());
    },

    bindMCOptions() {
        const options = document.querySelectorAll('.btn-option');
        options.forEach(btn => {
            btn.addEventListener('click', () => {
                if (this.answered) return;
                this.checkAnswer(btn.dataset.answer, btn);
            });
        });
    },

    bindEvents() {
        // Clear previous event listeners (to avoid duplication if re-rendering)
        // Note: In this simple structure, we use the global click handler in the original code
        document.addEventListener('click', (e) => {
            if (e.target.closest('#btn-check')) {
                this.checkAnswer();
            } else if (e.target.closest('#btn-next')) {
                this.nextQuestion();
            } else if (e.target.closest('#btn-retry')) {
                this.retryQuestion();
            } else if (e.target.closest('.audio-btn')) {
                const btn = e.target.closest('.audio-btn');
                const word = btn.dataset.word;
                if (word && 'speechSynthesis' in window) {
                    if (window.EnglishLearning && window.EnglishLearning.AudioPlayer) {
                        window.EnglishLearning.AudioPlayer.speak(word, btn);
                    } else {
                        window.speechSynthesis.cancel();
                        const utterance = new SpeechSynthesisUtterance(word);
                        utterance.lang = 'en-US';
                        utterance.rate = 0.8;
                        utterance.pitch = 1.1;

                        // Strict Female Voice Selection
                        const voices = window.speechSynthesis.getVoices();
                        let voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Google') && v.name.includes('US'));
                        if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Zira'));
                        if (!voice) voice = voices.find(v => v.lang === 'en-US' && (v.name.includes('Aria') || v.name.includes('Jenny') || v.name.includes('Natural')));
                        if (!voice) voice = voices.find(v => v.lang === 'en-US' && v.name.includes('Female'));
                        // Last resort: avoid known males
                        if (!voice) voice = voices.find(v => v.lang.includes('en-US') && !v.name.includes('David') && !v.name.includes('Mark') && !v.name.includes('Male'));

                        if (voice) utterance.voice = voice;

                        window.speechSynthesis.speak(utterance);
                    }
                }
            }
        });

        document.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                const btnCheck = document.getElementById('btn-check');
                const btnRetry = document.getElementById('btn-retry');
                const btnNext = document.getElementById('btn-next');

                if (btnCheck && btnCheck.style.display !== 'none') {
                    this.checkAnswer();
                } else if (btnRetry && btnRetry.style.display !== 'none') {
                    this.retryQuestion();
                } else if (btnNext && btnNext.style.display !== 'none') {
                    this.nextQuestion();
                }
            }
        });
    },

    checkAnswer(selectedAnswer = null, selectedBtn = null) {
        const feedback = document.getElementById('quiz-feedback');
        const btnCheck = document.getElementById('btn-check');
        const btnNext = document.getElementById('btn-next');
        const btnRetry = document.getElementById('btn-retry');
        const overlay = document.getElementById('feedback-overlay');
        const overlayIcon = overlay ? overlay.querySelector('.quiz-overlay-icon') : null;

        const isMC = this.mode.endsWith('_mc');
        const cleanMode = this.mode.replace('_mc', '');
        const q = this.questions[this.currentQuestion];
        const correctAnswer = cleanMode === 'en_to_id' ? q.word_id : q.word_en;

        let userAnswer = '';
        if (isMC) {
            userAnswer = selectedAnswer;
        } else {
            const input = document.getElementById('quiz-answer');
            if (!input) return;
            userAnswer = input.value.trim();
        }

        if (!userAnswer && !isMC) return;

        const isCorrect = userAnswer.toLowerCase() === correctAnswer.toLowerCase();

        feedback.classList.remove('correct', 'incorrect', 'show');
        void feedback.offsetWidth;

        if (overlay) {
            overlay.classList.remove('active', 'correct', 'incorrect');
        }

        if (isCorrect) {
            this.answered = true;
            this.score++;

            if (isMC && selectedBtn) {
                selectedBtn.classList.add('correct');
            } else if (!isMC) {
                const input = document.getElementById('quiz-answer');
                input.classList.remove('incorrect');
                input.classList.add('correct');
            }

            feedback.className = 'quiz-feedback show correct';
            feedback.innerHTML = `<i class="fas fa-check-circle"></i> Benar! Jawaban: <strong>${correctAnswer}</strong>`;

            if (overlay && overlayIcon) {
                overlay.className = 'quiz-overlay active correct';
                overlayIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
                setTimeout(() => { overlay.classList.remove('active'); }, 1000);
            }

            if (btnCheck) btnCheck.style.display = 'none';
            if (btnRetry) btnRetry.style.display = 'none';
            btnNext.style.display = 'inline-flex';
            btnNext.focus();
        } else {
            if (isMC && selectedBtn) {
                selectedBtn.classList.add('incorrect');
            } else if (!isMC) {
                const input = document.getElementById('quiz-answer');
                input.classList.add('incorrect');
            }

            feedback.className = 'quiz-feedback show incorrect';
            feedback.innerHTML = `<i class="fas fa-times-circle"></i> Jawaban salah!`;

            if (overlay && overlayIcon) {
                overlay.className = 'quiz-overlay active incorrect';
                overlayIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
                setTimeout(() => { overlay.classList.remove('active'); }, 1000);
            }

            if (btnCheck) btnCheck.style.display = 'none';
            btnNext.style.display = 'none';
            if (btnRetry) {
                btnRetry.style.display = 'inline-flex';
                btnRetry.focus();
            }
        }
    },

    retryQuestion() {
        const isMC = this.mode.endsWith('_mc');
        const feedback = document.getElementById('quiz-feedback');
        const btnCheck = document.getElementById('btn-check');
        const btnRetry = document.getElementById('btn-retry');

        if (isMC) {
            const options = document.querySelectorAll('.btn-option');
            options.forEach(btn => btn.classList.remove('correct', 'incorrect'));
        } else {
            const input = document.getElementById('quiz-answer');
            if (input) {
                input.value = '';
                input.classList.remove('correct', 'incorrect');
                input.focus();
            }
        }

        feedback.className = 'quiz-feedback';
        feedback.innerHTML = '';
        if (btnRetry) btnRetry.style.display = 'none';
        if (btnCheck) btnCheck.style.display = 'inline-flex';
    },

    nextQuestion() {
        this.answered = false;
        this.currentQuestion++;
        this.render();
    },

    showResults() {
        const container = document.getElementById('quiz-container');
        if (!container) return;

        const total = this.questions.length;
        const percentage = Math.round((this.score / total) * 100);
        const timeTaken = Math.round((Date.now() - this.startTime) / 1000);

        let iconClass = 'poor';
        let message = 'Tetap semangat belajar!';

        if (percentage >= 80) {
            iconClass = 'excellent';
            message = 'Luar biasa! Kamu menguasai materi ini!';
        } else if (percentage >= 60) {
            iconClass = 'good';
            message = 'Bagus! Terus tingkatkan kemampuanmu!';
        }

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
                        <div class="quiz-result-item-value">${total - this.score}</div>
                        <div class="quiz-result-item-label">Salah</div>
                    </div>
                    <div class="quiz-result-item">
                        <div class="quiz-result-item-value">${this.formatTime(timeTaken)}</div>
                        <div class="quiz-result-item-label">Waktu</div>
                    </div>
                </div>
                
                <div class="quiz-buttons">
                    <a href="quiz.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Pilih Kategori
                    </a>
                    <button type="button" class="btn btn-primary" onclick="location.reload()">
                        <i class="fas fa-redo"></i> Ulangi Quiz
                    </button>
                </div>
            </div>
        `;

        // Save result to server
        this.saveResult(percentage, timeTaken);
    },

    formatTime(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return mins > 0 ? `${mins}m ${secs}s` : `${secs}s`;
    },

    async saveResult(percentage, timeTaken) {
        const urlParams = new URLSearchParams(window.location.search);
        const categoryId = urlParams.get('category');

        if (!categoryId) {
            console.error('No category ID found in URL');
            return;
        }

        try {
            // Use global BASE_URL
            const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '/improve_myenglish_skill';
            const url = `${baseUrl}/process/save_quiz_result.php`;

            console.log('Saving quiz result:', {
                category_id: categoryId,
                mode: this.mode,
                score: this.score,
                total: this.questions.length,
                percentage: percentage,
                time_taken: timeTaken
            });

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `category_id=${categoryId}&mode=${this.mode}&score=${this.score}&total=${this.questions.length}&percentage=${percentage}&time_taken=${timeTaken}`
            });

            const data = await response.json();
            console.log('Save result response:', data);

            if (data.success) {
                console.log('✓ Quiz result saved successfully!');
                if (data.xp) {
                    console.log('XP earned:', data.xp);
                }
                if (data.streak) {
                    console.log('Streak updated:', data.streak);
                }
            } else {
                console.error('Failed to save quiz result:', data.message);
            }
        } catch (error) {
            console.error('Error saving quiz result:', error);
        }
    }
};

// Export
window.Quiz = Quiz;
