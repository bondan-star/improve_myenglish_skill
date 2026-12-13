<?php
// Admin Intro Animation - Liquid Glass Style (iPhone Hello inspired)
?>
<style>
    /* Admin Intro Overlay - Liquid Glass */
    #admin-intro-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 99999;
        overflow: hidden;
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        transition: opacity 0.8s ease-in-out, visibility 0.8s;

        /* Liquid Glass Background - Admin Theme */
        background: linear-gradient(135deg,
                rgba(15, 23, 42, 0.95) 0%,
                rgba(30, 41, 59, 0.95) 25%,
                rgba(51, 65, 85, 0.95) 50%,
                rgba(30, 41, 59, 0.95) 75%,
                rgba(15, 23, 42, 0.95) 100%);
        background-size: 400% 400%;
        animation: admin-gradient-flow 15s ease infinite;
        backdrop-filter: blur(100px);
        -webkit-backdrop-filter: blur(100px);
    }

    /* Light mode glass */
    [data-theme="light"] #admin-intro-overlay {
        background: linear-gradient(135deg,
                rgba(248, 250, 252, 0.95) 0%,
                rgba(226, 232, 240, 0.95) 50%,
                rgba(248, 250, 252, 0.95) 100%);
        background-size: 400% 400%;
        animation: admin-gradient-flow 15s ease infinite;
    }

    @keyframes admin-gradient-flow {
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

    /* Liquid Blobs - Admin Purple/Indigo Theme */
    .admin-liquid-blob {
        position: absolute;
        filter: blur(70px);
        opacity: 0.5;
        animation: admin-blob-morph 25s infinite alternate ease-in-out;
        mix-blend-mode: screen;
    }

    .admin-liquid-blob-1 {
        top: 15%;
        left: 15%;
        width: 450px;
        height: 450px;
        background: radial-gradient(circle, #6366f1 0%, transparent 70%);
        animation-delay: 0s;
    }

    .admin-liquid-blob-2 {
        bottom: 15%;
        right: 15%;
        width: 500px;
        height: 500px;
        background: radial-gradient(circle, #8b5cf6 0%, transparent 70%);
        animation-delay: -8s;
    }

    .admin-liquid-blob-3 {
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 550px;
        height: 550px;
        background: radial-gradient(circle, #a855f7 0%, transparent 70%);
        animation-delay: -16s;
    }

    @keyframes admin-blob-morph {

        0%,
        100% {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
            transform: translate(0, 0) scale(1) rotate(0deg);
        }

        33% {
            border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%;
            transform: translate(60px, -60px) scale(1.15) rotate(120deg);
        }

        66% {
            border-radius: 50% 60% 30% 60% / 30% 50% 70% 40%;
            transform: translate(-60px, 60px) scale(0.85) rotate(240deg);
        }
    }

    /* Glass Card Container - Admin */
    .admin-glass-card {
        position: relative;
        z-index: 10;
        background: rgba(30, 41, 59, 0.3);
        backdrop-filter: blur(40px) saturate(180%);
        -webkit-backdrop-filter: blur(40px) saturate(180%);
        border: 1px solid rgba(139, 92, 246, 0.3);
        border-radius: 45px;
        padding: 70px 90px;
        box-shadow:
            0 8px 32px rgba(99, 102, 241, 0.2),
            inset 0 1px 0 rgba(255, 255, 255, 0.1),
            0 0 80px rgba(139, 92, 246, 0.3);
        text-align: center;
        max-width: 650px;
        animation: admin-glass-float 4s ease-in-out infinite;
    }

    [data-theme="light"] .admin-glass-card {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(99, 102, 241, 0.3);
        box-shadow:
            0 8px 32px rgba(99, 102, 241, 0.15),
            inset 0 1px 0 rgba(255, 255, 255, 0.4),
            0 0 80px rgba(99, 102, 241, 0.2);
    }

    @keyframes admin-glass-float {

        0%,
        100% {
            transform: translateY(0px) scale(1);
        }

        50% {
            transform: translateY(-15px) scale(1.02);
        }
    }

    /* Shield Icon - Liquid Glass Effect */
    .admin-intro-icon {
        font-size: 6rem;
        margin-bottom: 35px;
        background: linear-gradient(135deg,
                #6366f1 0%,
                #8b5cf6 33%,
                #a855f7 66%,
                #6366f1 100%);
        background-size: 200% 200%;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        opacity: 0;
        transform: scale(0.3) rotate(-180deg);
        animation:
            admin-icon-liquid-pop 1.8s cubic-bezier(0.34, 1.56, 0.64, 1) forwards,
            admin-icon-gradient-shift 6s ease infinite;
        animation-delay: 0.2s, 2s;
        filter: drop-shadow(0 15px 50px rgba(139, 92, 246, 0.8));
        position: relative;
    }

    /* Shimmer Effect on Shield */
    .admin-intro-icon::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(90deg,
                transparent,
                rgba(255, 255, 255, 0.4),
                transparent);
        animation: admin-shimmer 4s infinite;
    }

    @keyframes admin-shimmer {
        0% {
            transform: translateX(-100%) rotate(45deg);
        }

        100% {
            transform: translateX(100%) rotate(45deg);
        }
    }

    @keyframes admin-icon-gradient-shift {

        0%,
        100% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }
    }

    /* Pulse Ring Effect */
    .admin-intro-icon::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 120%;
        height: 120%;
        border: 3px solid rgba(139, 92, 246, 0.6);
        border-radius: 50%;
        animation: admin-pulse-ring 3s infinite;
        opacity: 0;
    }

    @keyframes admin-pulse-ring {
        0% {
            transform: translate(-50%, -50%) scale(0.8);
            opacity: 0.8;
        }

        100% {
            transform: translate(-50%, -50%) scale(1.8);
            opacity: 0;
        }
    }

    /* Title Text - Liquid Glass Typography */
    .admin-intro-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 800;
        font-size: 3.8rem;
        line-height: 1.1;
        background: linear-gradient(135deg,
                #6366f1 0%,
                #8b5cf6 25%,
                #a855f7 50%,
                #c084fc 75%,
                #6366f1 100%);
        background-size: 200% 200%;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        opacity: 0;
        transform: translateY(40px);
        animation:
            admin-text-slide-up 1.2s ease-out forwards,
            admin-text-gradient-shift 8s ease infinite;
        animation-delay: 0.9s, 2.1s;
        letter-spacing: -2.5px;
        margin-bottom: 15px;
    }

    @keyframes admin-text-gradient-shift {

        0%,
        100% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }
    }

    .admin-intro-subtitle {
        font-family: 'Inter', sans-serif;
        color: rgba(165, 180, 252, 0.9);
        font-size: 1.4rem;
        margin-top: 10px;
        opacity: 0;
        animation: fadeIn 1s ease-out forwards;
        animation-delay: 1.4s;
        font-weight: 600;
        letter-spacing: 0.8px;
    }

    [data-theme="light"] .admin-intro-subtitle {
        color: rgba(99, 102, 241, 0.8);
    }

    /* Role Badge - Liquid Glass */
    .admin-role-badge {
        display: inline-block;
        padding: 12px 28px;
        background: rgba(139, 92, 246, 0.2);
        backdrop-filter: blur(10px);
        border: 2px solid rgba(139, 92, 246, 0.5);
        border-radius: 50px;
        color: #c4b5fd;
        font-weight: 700;
        font-size: 0.95rem;
        margin-top: 25px;
        opacity: 0;
        animation: fadeIn 0.8s ease-out forwards;
        animation-delay: 1.8s;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        box-shadow: 0 4px 20px rgba(139, 92, 246, 0.3);
    }

    [data-theme="light"] .admin-role-badge {
        background: rgba(99, 102, 241, 0.15);
        border: 2px solid rgba(99, 102, 241, 0.4);
        color: #6366f1;
    }

    /* Liquid Progress Dots */
    .admin-liquid-dots {
        display: flex;
        gap: 10px;
        justify-content: center;
        margin-top: 45px;
        opacity: 0;
        animation: fadeIn 0.8s ease-out forwards;
        animation-delay: 2s;
    }

    .admin-liquid-dot {
        width: 14px;
        height: 14px;
        background: linear-gradient(135deg, #6366f1, #a855f7);
        border-radius: 50%;
        animation: admin-dot-liquid 1.6s infinite ease-in-out;
        box-shadow: 0 0 15px rgba(139, 92, 246, 0.6);
    }

    .admin-liquid-dot:nth-child(1) {
        animation-delay: 0s;
    }

    .admin-liquid-dot:nth-child(2) {
        animation-delay: 0.3s;
    }

    .admin-liquid-dot:nth-child(3) {
        animation-delay: 0.6s;
    }

    @keyframes admin-dot-liquid {

        0%,
        80%,
        100% {
            transform: scale(0.7);
            opacity: 0.4;
        }

        40% {
            transform: scale(1.3);
            opacity: 1;
            box-shadow: 0 0 25px rgba(139, 92, 246, 1);
        }
    }

    /* Keyframes */
    @keyframes admin-icon-liquid-pop {
        0% {
            opacity: 0;
            transform: scale(0.3) rotate(-180deg);
        }

        60% {
            transform: scale(1.15) rotate(10deg);
        }

        100% {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }
    }

    @keyframes admin-text-slide-up {
        0% {
            opacity: 0;
            transform: translateY(40px);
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
    .admin-intro-exit {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .admin-glass-card {
            padding: 50px 35px;
            border-radius: 35px;
        }

        .admin-intro-icon {
            font-size: 4rem;
        }

        .admin-intro-title {
            font-size: 2.5rem;
        }

        .admin-intro-subtitle {
            font-size: 1.1rem;
        }

        .admin-liquid-blob-1,
        .admin-liquid-blob-2,
        .admin-liquid-blob-3 {
            width: 280px;
            height: 280px;
        }
    }
</style>

<div id="admin-intro-overlay">
    <!-- Liquid Blobs -->
    <div class="admin-liquid-blob admin-liquid-blob-1"></div>
    <div class="admin-liquid-blob admin-liquid-blob-2"></div>
    <div class="admin-liquid-blob admin-liquid-blob-3"></div>

    <!-- Glass Card -->
    <div class="admin-glass-card">
        <div class="admin-intro-icon">
            <i class="fas fa-user-shield"></i>
        </div>
        <h1 class="admin-intro-title">Admin Control<br>Center</h1>
        <p class="admin-intro-subtitle">Manage your platform with power</p>
        <div class="admin-role-badge">
            <i class="fas fa-crown"></i> Administrator Access
        </div>

        <div class="admin-liquid-dots">
            <div class="admin-liquid-dot"></div>
            <div class="admin-liquid-dot"></div>
            <div class="admin-liquid-dot"></div>
        </div>
    </div>
</div>

<script>
    // Immediate check to prevent flash on refresh
    if (sessionStorage.getItem('hasSeenAdminIntro')) {
        var overlay = document.getElementById('admin-intro-overlay');
        if (overlay) overlay.style.display = 'none';
    }
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const adminIntroOverlay = document.getElementById('admin-intro-overlay');

        if (!adminIntroOverlay) return;

        if (!sessionStorage.getItem('hasSeenAdminIntro')) {
            // Show intro animation
            setTimeout(() => {
                adminIntroOverlay.classList.add('admin-intro-exit');
                sessionStorage.setItem('hasSeenAdminIntro', 'true');

                setTimeout(() => {
                    adminIntroOverlay.style.display = 'none';
                }, 800);
            }, 4500); // 4.5 seconds for admin liquid effect
        } else {
            adminIntroOverlay.style.display = 'none';
        }
    });
</script>