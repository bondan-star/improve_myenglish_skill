/**
 * English Learning Website - Main JavaScript
 */

// Theme Toggle
const ThemeManager = {
    init() {
        this.themeToggle = document.querySelector('.theme-toggle');
        this.currentTheme = localStorage.getItem('theme') || 'light';
        this.applyTheme(this.currentTheme);

        if (this.themeToggle) {
            this.themeToggle.addEventListener('click', () => this.toggle());
        }
    },

    applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        this.updateIcon(theme);
        localStorage.setItem('theme', theme);
    },

    updateIcon(theme) {
        if (!this.themeToggle) return;
        const icon = this.themeToggle.querySelector('i');
        if (icon) {
            icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
    },

    toggle() {
        this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(this.currentTheme);
    }
};

// Mobile Menu
const MobileMenu = {
    init() {
        this.toggle = document.querySelector('.mobile-menu-toggle');
        this.menu = document.querySelector('.nav-menu');

        if (this.toggle && this.menu) {
            this.toggle.addEventListener('click', () => {
                this.menu.classList.toggle('show');
            });

            // Close menu when clicking outside
            document.addEventListener('click', (e) => {
                if (!this.toggle.contains(e.target) && !this.menu.contains(e.target)) {
                    this.menu.classList.remove('show');
                }
            });
        }
    }
};

// Text-to-Speech Audio Player
const AudioPlayer = {
    synth: window.speechSynthesis,
    currentButton: null,
    voicesLoaded: false,
    voices: [],

    init() {
        // Load voices
        this.loadVoices();
        if (this.synth.onvoiceschanged !== undefined) {
            this.synth.onvoiceschanged = () => this.loadVoices();
        }

        // Add click handlers using event delegation for dynamic content
        // This covers .audio-btn (quiz, vocab), .wod-play-btn (home), 
        // and .audio-main-btn (audio match if unified)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.audio-btn, .wod-play-btn, .audio-main-btn');
            if (btn) {
                e.preventDefault();

                // For AudioMatchGame, it has its own logic, but we can handle it here too
                // if it uses data-word or we extract text.
                const word = btn.dataset.word || btn.closest('[data-word]')?.dataset.word;
                if (word) {
                    this.speak(word, btn);
                }
            }
        });

        console.log('🔊 AudioPlayer initialized with event delegation');
    },

    loadVoices() {
        this.voices = this.synth.getVoices();
        if (this.voices.length > 0) {
            this.voicesLoaded = true;
        }
    },

    speakTimeout: null,

    speak(text, button, lang = 'en-US', onEnd = null) {
        if (!text) return;

        // Clear any pending speak operations to prevent overlapping
        if (this.speakTimeout) {
            clearTimeout(this.speakTimeout);
            this.speakTimeout = null;
        }

        // Cancel any currently playing audio immediately
        this.synth.cancel();

        // Clean up UI - remove playing class from ALL potential buttons
        document.querySelectorAll('.playing').forEach(btn => btn.classList.remove('playing'));
        if (this.currentButton) {
            this.currentButton.classList.remove('playing');
            this.currentButton = null;
        }

        // Set button to loading state
        if (button) {
            button.classList.add('playing');
            this.currentButton = button;
        }

        const runSpeak = () => {
            // Re-check valid button state
            if (button && !document.body.contains(button)) {
                button = null;
            }

            // Double cancellation for safety
            this.synth.cancel();

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = lang;

            // Duolingo-like Style Settings:
            // Slightly slow but natural speed, higher pitch for cheerful tone
            utterance.rate = 0.85;
            utterance.pitch = 1.15;

            // Voice Priority Strategy:
            // 1. Google US English (Closest to Duolingo)
            // 2. Microsoft Edge "Natural" Voices (High Quality)
            // 3. Fallback to standard female voices

            const voices = this.synth.getVoices();
            if (voices.length > 0) {
                const targetLang = lang || 'en-US';
                let bestVoice = null;

                // 1. Google US English
                bestVoice = voices.find(v => v.name === 'Google US English');

                // 2. Microsoft Edge Online (Natural) - Excellent quality
                if (!bestVoice) bestVoice = voices.find(v => v.name.includes('Natural') && v.lang === targetLang);

                // 3. Google UK (also good quality)
                if (!bestVoice) bestVoice = voices.find(v => v.name.includes('Google UK English Female'));

                // 4. Microsoft Zira (Standard Windows)
                if (!bestVoice) bestVoice = voices.find(v => v.name.includes('Zira'));

                // 5. Any Female Voice
                if (!bestVoice) bestVoice = voices.find(v => v.lang === targetLang && (v.name.includes('Female') || v.name.includes('Woman')));

                // 6. Any Google Voice for target lang
                if (!bestVoice) bestVoice = voices.find(v => v.lang.startsWith('en') && v.name.includes('Google'));

                if (bestVoice) {
                    utterance.voice = bestVoice;
                    // Tweak specific voices
                    if (bestVoice.name === 'Google US English') {
                        utterance.pitch = 1.1;
                    }
                }
            }

            const cleanup = () => {
                if (button) button.classList.remove('playing');
                if (this.currentButton === button) this.currentButton = null;
                if (onEnd) onEnd();
            };

            utterance.onend = cleanup;
            utterance.onerror = (e) => {
                console.warn('AudioPlayer: TTS Warning/Error', e);
                cleanup();
            };

            this.synth.speak(utterance);
        };

        // Delay slightly to ensure browser clears previous audio buffer
        // (Chrome especially needs this breath)
        this.speakTimeout = setTimeout(runSpeak, 50);
    }
};

// Favorites Manager
const FavoriteManager = {
    async toggle(vocabId, button) {
        try {
            // Use global BASE_URL if defined, otherwise fallback to empty string (root relative)
            const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '/improve_myenglish_skill';
            const response = await fetch(`${baseUrl}/process/toggle_favorite.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `vocab_id=${vocabId}`
            });

            const data = await response.json();

            if (data.success) {
                button.classList.toggle('active', data.is_favorite);

                // Show toast notification
                Toast.show(data.message, 'success');
            } else {
                Toast.show(data.message || 'Error toggling favorite', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            Toast.show('Error toggling favorite', 'error');
        }
    },

    init() {
        document.querySelectorAll('.favorite-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const vocabId = btn.dataset.vocabId;
                if (vocabId) {
                    this.toggle(vocabId, btn);
                }
            });
        });
    }
};

// Toast Notifications
const Toast = {
    container: null,

    init() {
        this.container = document.createElement('div');
        this.container.id = 'toast-container';
        this.container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
        document.body.appendChild(this.container);
    },

    show(message, type = 'info', duration = 3000) {
        if (!this.container) this.init();

        const toast = document.createElement('div');
        toast.className = `alert alert-${type} animate-fade-in`;
        toast.style.cssText = 'min-width:250px;box-shadow:var(--shadow-lg);';

        const icons = {
            success: 'fa-check-circle',
            error: 'fa-times-circle',
            warning: 'fa-exclamation-circle',
            info: 'fa-info-circle'
        };

        toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span>${message}</span>`;
        this.container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
};

// Search functionality
const Search = {
    init() {
        const searchInput = document.querySelector('.search-input');
        const filterSelect = document.querySelector('.filter-select');

        if (searchInput) {
            let timeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    this.performSearch(e.target.value, filterSelect?.value);
                }, 300);
            });
        }

        if (filterSelect) {
            filterSelect.addEventListener('change', (e) => {
                const searchValue = searchInput?.value || '';
                this.performSearch(searchValue, e.target.value);
            });
        }
    },

    performSearch(query, category) {
        const params = new URLSearchParams(window.location.search);
        if (query) params.set('search', query);
        else params.delete('search');
        if (category) params.set('category', category);
        else params.delete('category');

        window.location.search = params.toString();
    }
};

// Modal Manager
const Modal = {
    open(modalId) {
        const backdrop = document.querySelector('.modal-backdrop');
        const modal = document.getElementById(modalId);
        if (backdrop && modal) {
            backdrop.classList.add('show');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    },

    close() {
        document.querySelectorAll('.modal-backdrop, .modal').forEach(el => {
            el.classList.remove('show');
        });
        document.body.style.overflow = '';
    },

    init() {
        // Close modal on backdrop click
        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
            backdrop.addEventListener('click', () => this.close());
        });

        // Close modal on close button click
        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', () => this.close());
        });

        // Close modal on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.close();
        });
    }
};

// Scroll Reveal Animation
const ScrollReveal = {
    init() {
        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };

        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                    observer.unobserve(entry.target); // Only animate once
                }
            });
        }, observerOptions);

        // Target all elements with .reveal class
        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // Auto-add reveal and stagger to major elements for consistency
        const targetSelectors = [
            '.stats-grid > *',
            '.feature-grid > *',
            '.category-grid > *',
            '.grammar-list > *',
            '.challenges-grid > *',
            '.vocab-grid > *',
            '.section-header',
            '.hero-text > *',
            '.hero-visual'
        ];

        targetSelectors.forEach(selector => {
            document.querySelectorAll(selector).forEach((el, index) => {
                if (!el.classList.contains('reveal')) {
                    el.classList.add('reveal');

                    // Add staggered delay based on index within its parent
                    const delayIndex = (index % 4) + 1;
                    el.classList.add(`stagger-delay-${delayIndex}`);
                }
                observer.observe(el);
            });
        });
    }
};

// Back to Top Button Removed

// PWA Manager
const PWAManager = {
    deferredPrompt: null,
    installButton: null,

    init() {
        this.installButton = document.getElementById('installApp');

        window.addEventListener('beforeinstallprompt', (e) => {
            // Prevent Chrome 67 and earlier from automatically showing the prompt
            e.preventDefault();
            // Stash the event so it can be triggered later.
            this.deferredPrompt = e;
            // Update UI notify the user they can add to home screen
            if (this.installButton) {
                this.installButton.style.display = 'flex';
                this.installButton.classList.add('animate-bounce');
            }
        });

        if (this.installButton) {
            this.installButton.addEventListener('click', () => {
                // hide our user interface that shows our A2HS button
                this.installButton.style.display = 'none';
                // Show the prompt
                if (this.deferredPrompt) {
                    this.deferredPrompt.prompt();
                    // Wait for the user to respond to the prompt
                    this.deferredPrompt.userChoice.then((choiceResult) => {
                        if (choiceResult.outcome === 'accepted') {
                            console.log('User accepted the A2HS prompt');
                            Toast.show('Terima kasih telah menginstal aplikasi!', 'success');
                        } else {
                            console.log('User dismissed the A2HS prompt');
                        }
                        this.deferredPrompt = null;
                    });
                }
            });
        }

        window.addEventListener('appinstalled', (evt) => {
            console.log('PWA was installed');
            if (this.installButton) this.installButton.style.display = 'none';
            Toast.show('Aplikasi berhasil diinstal!', 'success');
        });
    }
};

// QR Code Manager - FIXED VERSION
const QRManager = {
    init() {
        console.log('QRManager: Initializing...');

        this.btn = document.getElementById('showQRCode');
        this.container = document.getElementById('qrcode-container');
        this.urlText = document.getElementById('qr-url-text');
        this.modal = document.getElementById('qrModal');
        this.backdrop = document.getElementById('qrModalBackdrop');

        console.log('QRManager: Elements check:', {
            btn: !!this.btn,
            container: !!this.container,
            modal: !!this.modal,
            backdrop: !!this.backdrop
        });

        if (!this.btn) {
            console.error('QRManager: Button #showQRCode NOT FOUND!');
            return;
        }

        console.log('QRManager: Adding click listener to button');

        this.btn.addEventListener('click', (e) => {
            e.preventDefault();
            console.log('QRManager: === BUTTON CLICKED ===');

            // Check if QRCode library is loaded
            if (typeof QRCode === 'undefined') {
                console.error('QRCode library not loaded');
                alert('QRCode library belum dimuat. Silakan refresh halaman.');
                return;
            }

            const currentUrl = window.location.href;
            console.log('QRManager: Generating QR for:', currentUrl);

            // Set text URL
            if (this.urlText) this.urlText.innerText = currentUrl;

            // Clear previous QR
            if (this.container) this.container.innerHTML = '';

            // Generate QR
            try {
                console.log('QRManager: Creating QR code...');
                new QRCode(this.container, {
                    text: currentUrl,
                    width: 200,
                    height: 200,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });

                console.log('QRManager: QR code generated successfully');

                // Open modal
                if (this.modal && this.backdrop) {
                    this.backdrop.classList.add('show');
                    this.modal.classList.add('show');
                    document.body.style.overflow = 'hidden';
                    console.log('QRManager: Modal opened');
                } else {
                    console.error('QRManager: Modal elements not found!');
                }
            } catch (e) {
                console.error("QR Generation failed:", e);
                alert("Gagal membuat kode QR: " + e.message);
            }
        });

        // Close modal handlers
        const closeButtons = document.querySelectorAll('#qrModal .modal-close');
        console.log('QRManager: Found', closeButtons.length, 'close buttons');

        closeButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.closeModal();
            });
        });

        if (this.backdrop) {
            this.backdrop.addEventListener('click', () => this.closeModal());
        }

        console.log('QRManager: Initialization complete');
    },

    closeModal() {
        console.log('QRManager: Closing modal');
        if (this.modal && this.backdrop) {
            this.backdrop.classList.remove('show');
            this.modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    }
};

// Initialize all modules
document.addEventListener('DOMContentLoaded', () => {
    ThemeManager.init();
    MobileMenu.init();
    AudioPlayer.init();
    FavoriteManager.init();
    Modal.init();
    Toast.init();
    ScrollReveal.init();
    // BackToTop.init();
    PWAManager.init();
    QRManager.init();
});

// Export for use in other scripts
window.EnglishLearning = {
    ThemeManager,
    AudioPlayer,
    FavoriteManager,
    Toast,
    Modal,
    Search,
    ScrollReveal
};
