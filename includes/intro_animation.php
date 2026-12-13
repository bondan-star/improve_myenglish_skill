<?php
// Public Intro Animation - Liquid Glass Style (iPhone Hello inspired)
?>
<style>
    /* Intro Overlay - Full Liquid Glass */
    #intro-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 9999;
        overflow: hidden;
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        transition: opacity 0.8s ease-in-out, visibility 0.8s;

        /* Liquid Glass Background */
        background: linear-gradient(135deg,
                rgba(99, 102, 241, 0.1) 0%,
                rgba(139, 92, 246, 0.1) 25%,
                rgba(236, 72, 153, 0.1) 50%,
                rgba(245, 158, 11, 0.1) 75%,
                rgba(99, 102, 241, 0.1) 100%);
        background-size: 400% 400%;
        animation: gradient-flow 15s ease infinite;
        backdrop-filter: blur(100px);
        -webkit-backdrop-filter: blur(100px);
    }

    /* Dark mode glass */
    [data-theme="dark"] #intro-overlay {
        background: linear-gradient(135deg,
                rgba(15, 23, 42, 0.95) 0%,
                rgba(30, 41, 59, 0.95) 50%,
                rgba(15, 23, 42, 0.95) 100%);
        background-size: 400% 400%;
        animation: gradient-flow 15s ease infinite;
    }

    @keyframes gradient-flow {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    /* Liquid Blobs - iPhone Style */
    .intro-liquid-blob {
        position: absolute;
        filter: blur(60px);
        opacity: 0.6;
        animation: blob-morph 20s infinite alternate ease-in-out;
        mix-blend-mode: screen;
    }

    .liquid-blob-1 {
        top: 10%;
        left: 10%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, #6366f1 0%, transparent 70%);
        animation-delay: 0s;
    }

    .liquid-blob-2 {
        bottom: 10%;
        right: 10%;
        width: 450px;
        height: 450px;
        background: radial-gradient(circle, #ec4899 0%, transparent 70%);
        animation-delay: -7s;
    }

    .liquid-blob-3 {
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 500px;
        height: 500px;
        background: radial-gradient(circle, #8b5cf6 0%, transparent 70%);
        animation-delay: -14s;
    }

    @keyframes blob-morph {

        0%,
        100% {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
            transform: translate(0, 0) scale(1);
        }

        33% {
            border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%;
            transform: translate(50px, -50px) scale(1.1);
        }

        66% {
            border-radius: 50% 60% 30% 60% / 30% 50% 70% 40%;
            transform: translate(-50px, 50px) scale(0.9);
        }
    }

    /* Glass Card Container */
    .intro-glass-card {
        position: relative;
        z-index: 10;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(30px) saturate(180%);
        -webkit-backdrop-filter: blur(30px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 40px;
        padding: 60px 80px;
        box-shadow:
            0 8px 32px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.3);
        text-align: center;
        max-width: 600px;
        animation: glass-float 3s ease-in-out infinite;
    }

    [data-theme="dark"] .intro-glass-card {
        background: rgba(15, 23, 42, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow:
            0 8px 32px rgba(0, 0, 0, 0.3),
            inset 0 1px 0 rgba(255, 255, 255, 0.1);
    }

    @keyframes glass-float {

        0%,
        100% {
            transform: translateY(0px);
        }

        50% {
            transform: translateY(-10px);
        }
    }

    /* Logo Icon - Liquid Glass Effect */
    .intro-logo {
        font-size: 5rem;
        margin-bottom: 30px;
        background: linear-gradient(135deg, #6366f1 0%, #ec4899 50%, #f59e0b 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        opacity: 0;
        transform: scale(0.5);
        animation: logo-liquid-pop 1.5s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        animation-delay: 0.3s;
        filter: drop-shadow(0 10px 40px rgba(99, 102, 241, 0.6));
        position: relative;
    }

    /* Shimmer Effect on Icon */
    .intro-logo::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(90deg,
                transparent,
                rgba(255, 255, 255, 0.3),
                transparent);
        animation: shimmer 3s infinite;
    }

    @keyframes shimmer {
        0% {
            transform: translateX(-100%) rotate(45deg);
        }

        100% {
            transform: translateX(100%) rotate(45deg);
        }
    }

    /* Text - Liquid Glass Typography */
    .intro-text {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 800;
        font-size: 3.5rem;
        line-height: 1.2;
        background: linear-gradient(135deg,
                #6366f1 0%,
                #8b5cf6 25%,
                #ec4899 50%,
                #f59e0b 75%,
                #6366f1 100%);
        background-size: 200% 200%;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        opacity: 0;
        transform: translateY(30px);
        animation:
            text-slide-up 1s ease-out forwards,
            text-gradient-shift 8s ease infinite;
        animation-delay: 0.8s, 1.8s;
        letter-spacing: -2px;
        text-shadow: 0 20px 60px rgba(99, 102, 241, 0.3);
    }

    @keyframes text-gradient-shift {

        0%,
        100% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }
    }

    .intro-subtext {
        font-family: 'Inter', sans-serif;
        color: rgba(100, 116, 139, 0.9);
        font-size: 1.3rem;
        margin-top: 15px;
        opacity: 0;
        animation: fadeIn 1s ease-out forwards;
        animation-delay: 1.3s;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    [data-theme="dark"] .intro-subtext {
        color: rgba(148, 163, 184, 0.9);
    }

    /* Liquid Progress Bar */
    .intro-liquid-bar {
        width: 250px;
        height: 6px;
        background: rgba(99, 102, 241, 0.2);
        border-radius: 10px;
        margin: 40px auto 0;
        overflow: hidden;
        opacity: 0;
        animation: fadeIn 0.8s ease-out forwards;
        animation-delay: 1.5s;
        position: relative;
        backdrop-filter: blur(10px);
    }

    .intro-liquid-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg,
                #6366f1 0%,
                #8b5cf6 25%,
                #ec4899 50%,
                #f59e0b 75%,
                #6366f1 100%);
        background-size: 200% 100%;
        border-radius: 10px;
        animation:
            liquid-fill 2.5s cubic-bezier(0.4, 0, 0.2, 1) forwards,
            liquid-flow 3s linear infinite;
        animation-delay: 1.5s, 1.5s;
        box-shadow: 0 0 20px rgba(99, 102, 241, 0.6);
    }

    @keyframes liquid-fill {
        0% {
            width: 0%;
        }

        100% {
            width: 100%;
        }
    }

    @keyframes liquid-flow {
        0% {
            background-position: 0% 0%;
        }

        100% {
            background-position: 200% 0%;
        }
    }

    /* Keyframes */
    @keyframes logo-liquid-pop {
        0% {
            opacity: 0;
            transform: scale(0.5) rotate(-15deg);
        }

        60% {
            transform: scale(1.1) rotate(5deg);
        }

        100% {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }
    }

    @keyframes text-slide-up {
        0% {
            opacity: 0;
            transform: translateY(30px);
        }

        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeIn {
        0% {
            opacity: 0;
        }

        100% {
            opacity: 1;
        }
    }

    /* Exit Animation */
    .intro-exit {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .intro-glass-card {
            padding: 40px 30px;
            border-radius: 30px;
        }

        .intro-logo {
            font-size: 3.5rem;
        }

        .intro-text {
            font-size: 2.2rem;
        }

        .intro-subtext {
            font-size: 1rem;
        }

        .liquid-blob-1,
        .liquid-blob-2,
        .liquid-blob-3 {
            width: 250px;
            height: 250px;
        }
    }
</style>

<div id="intro-overlay">
    <!-- Liquid Blobs -->
    <div class="intro-liquid-blob liquid-blob-1"></div>
    <div class="intro-liquid-blob liquid-blob-2"></div>
    <div class="intro-liquid-blob liquid-blob-3"></div>

    <!-- Glass Card -->
    <div class="intro-glass-card">
        <div class="intro-logo">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <h1 class="intro-text">Welcome to<br>English Learning</h1>
        <p class="intro-subtext">Level up your skills every day</p>

        <div class="intro-liquid-bar">
            <div class="intro-liquid-fill"></div>
        </div>
    </div>
</div>

<script>
    // Immediate check to prevent flash on refresh
    if (sessionStorage.getItem('hasSeenIntro')) {
        var overlay = document.getElementById('intro-overlay');
        if (overlay) overlay.style.display = 'none';
    }
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const introOverlay = document.getElementById('intro-overlay');

        if (!introOverlay) return;

        if (!sessionStorage.getItem('hasSeenIntro')) {
            // Show intro animation
            setTimeout(() => {
                introOverlay.classList.add('intro-exit');
                sessionStorage.setItem('hasSeenIntro', 'true');

                setTimeout(() => {
                    introOverlay.style.display = 'none';
                }, 800);
            }, 4000); // 4 seconds viewing time for liquid effect
        } else {
            introOverlay.style.display = 'none';
        }
    });
</script>