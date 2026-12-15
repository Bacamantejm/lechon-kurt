<?php
if (defined('LECHON_CHRISTMAS_THEME_RENDERED')) {
    return;
}
define('LECHON_CHRISTMAS_THEME_RENDERED', true);
?>
<!-- Lechon Delights Christmas Theme, Falling Snow & Flying Santa Sleigh -->
<style id="lechonChristmasThemeStyles">
/* Christmas Palette Tokens & Festive Flat Surface Harmony */
:root {
    --xmas-crimson: #b3261e;
    --xmas-crimson-dark: #981b15;
    --xmas-pine: #166534;
    --xmas-pine-soft: #ecfdf3;
    --xmas-gold: #d97706;
    --xmas-frost-bg: #f4f7fb;
    --xmas-frost-border: #dbe6f0;
    --xmas-snow-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
}

html.christmas-theme,
body.christmas-theme {
    background-color: var(--xmas-frost-bg);
}

html.dark-mode.christmas-theme,
body.dark-mode.christmas-theme,
html[data-theme="dark"].christmas-theme {
    background-color: #0f172a;
}

/* Festive Header & Admin Topbar Pine Accent */
body.christmas-theme .site-header,
body.christmas-theme .admin-topbar {
    border-top: 3px solid var(--xmas-pine) !important;
    border-bottom: 1px solid var(--xmas-frost-border) !important;
    box-shadow: var(--xmas-snow-shadow);
}

body.dark-mode.christmas-theme .site-header,
body.dark-mode.christmas-theme .admin-topbar {
    border-top-color: #15803d !important;
    border-bottom-color: #334155 !important;
}

/* Festive Footer Pine Trim */
body.christmas-theme .footer {
    border-top: 3px solid var(--xmas-pine);
}

/* Subtle Santa Cap Ornament on Brand Logo Icon */
body.christmas-theme .logo-icon {
    position: relative;
    overflow: visible !important;
}

body.christmas-theme .logo-icon::after {
    content: "";
    position: absolute;
    top: -9px;
    left: -6px;
    width: 20px;
    height: 16px;
    pointer-events: none;
    background-repeat: no-repeat;
    background-size: contain;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 24'%3E%3Cpath d='M4 18 C7 6, 17 2, 26 9 C22 10, 20 13, 19 18 Z' fill='%23b3261e'/%3E%3Crect x='2' y='16.5' width='19' height='4.5' rx='2.2' fill='%23ffffff' stroke='%23d0d5dd' stroke-width='0.8'/%3E%3Ccircle cx='27' cy='9.5' r='3' fill='%23ffffff' stroke='%23d0d5dd' stroke-width='0.8'/%3E%3C/svg%3E");
    transform: rotate(-16deg);
    z-index: 5;
}

/* Christmas Fairy Lights Garland along Top Edge */
.xmas-garland-wrap {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 28px;
    pointer-events: none;
    z-index: 1244;
    overflow: hidden;
    user-select: none;
}

.xmas-garland-svg {
    width: 100%;
    height: 28px;
    display: block;
}

.xmas-bulb {
    opacity: 0.88;
}

@media (prefers-reduced-motion: no-preference) {
    html:not(.xmas-motion-paused) .xmas-bulb-a {
        animation: xmasBulbGlow 4.2s ease-in-out infinite;
    }
    html:not(.xmas-motion-paused) .xmas-bulb-b {
        animation: xmasBulbGlow 4.8s ease-in-out 1.4s infinite;
    }
    html:not(.xmas-motion-paused) .xmas-bulb-c {
        animation: xmasBulbGlow 5.4s ease-in-out 2.6s infinite;
    }
}

@keyframes xmasBulbGlow {
    0%, 100% { opacity: 0.65; }
    50% { opacity: 1; }
}

/* Full-Viewport Falling Snow Canvas */
#xmasSnowCanvas {
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    pointer-events: none;
    z-index: 1242;
    display: block;
}

/* Santa & Reindeer Flying Across Top Sky Lane */
.xmas-sleigh-sky {
    position: fixed;
    top: 4px;
    left: 0;
    width: 100%;
    height: 72px;
    pointer-events: none;
    z-index: 1246;
    overflow: hidden;
    user-select: none;
}

.xmas-sleigh-carrier {
    position: absolute;
    top: 6px;
    left: 0;
    width: 248px;
    height: 58px;
    opacity: 0;
    transform: translate3d(-240px, 0, 0);
    will-change: transform, opacity;
}

.xmas-sleigh-bob {
    width: 100%;
    height: 100%;
    will-change: transform;
}

.xmas-sleigh-svg {
    width: 100%;
    height: 100%;
    display: block;
    filter: drop-shadow(0 2px 4px rgba(15, 23, 42, 0.18));
}

body.dark-mode .xmas-sleigh-svg {
    filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.55));
}

.xmas-rudolph-nose {
    fill: #ef4444;
}

.xmas-sparkle {
    opacity: 0.75;
}

@media (prefers-reduced-motion: no-preference) {
    html:not(.xmas-motion-paused) .xmas-sleigh-carrier {
        animation: xmasSleighFlyAcross 22s linear -1s infinite;
    }
    html:not(.xmas-motion-paused) .xmas-sleigh-bob {
        animation: xmasSleighGlideBob 2.6s ease-in-out infinite;
    }
    html:not(.xmas-motion-paused) .xmas-rudolph-nose {
        animation: xmasNoseGlow 2.4s ease-in-out infinite;
    }
    html:not(.xmas-motion-paused) .xmas-sparkle-1 {
        animation: xmasSparkleFade 1.8s ease-in-out infinite;
    }
    html:not(.xmas-motion-paused) .xmas-sparkle-2 {
        animation: xmasSparkleFade 2.2s ease-in-out 0.7s infinite;
    }
}

html.xmas-motion-active .xmas-sleigh-carrier {
    animation: xmasSleighFlyAcross 22s linear -1s infinite;
}
html.xmas-motion-active .xmas-sleigh-bob {
    animation: xmasSleighGlideBob 2.6s ease-in-out infinite;
}
html.xmas-motion-active .xmas-rudolph-nose {
    animation: xmasNoseGlow 2.4s ease-in-out infinite;
}
html.xmas-motion-active .xmas-sparkle-1 {
    animation: xmasSparkleFade 1.8s ease-in-out infinite;
}
html.xmas-motion-active .xmas-sparkle-2 {
    animation: xmasSparkleFade 2.2s ease-in-out 0.7s infinite;
}
html.xmas-motion-active .xmas-bulb-a {
    animation: xmasBulbGlow 4.2s ease-in-out infinite;
}
html.xmas-motion-active .xmas-bulb-b {
    animation: xmasBulbGlow 4.8s ease-in-out 1.4s infinite;
}
html.xmas-motion-active .xmas-bulb-c {
    animation: xmasBulbGlow 5.4s ease-in-out 2.6s infinite;
}

@keyframes xmasSleighFlyAcross {
    0% {
        transform: translate3d(-240px, 6px, 0);
        opacity: 0;
    }
    4% {
        opacity: 1;
    }
    50% {
        transform: translate3d(calc(50vw - 124px), -4px, 0);
        opacity: 1;
    }
    94% {
        opacity: 1;
    }
    100% {
        transform: translate3d(calc(100vw + 240px), 4px, 0);
        opacity: 0;
    }
}

@keyframes xmasSleighGlideBob {
    0%, 100% {
        transform: translate3d(0, 0, 0) rotate(-1deg);
    }
    50% {
        transform: translate3d(0, -5px, 0) rotate(1.2deg);
    }
}

@keyframes xmasNoseGlow {
    0%, 100% { opacity: 0.78; }
    50% { opacity: 1; }
}

@keyframes xmasSparkleFade {
    0%, 100% { opacity: 0.25; transform: scale(0.85); }
    50% { opacity: 0.95; transform: scale(1.1); }
}

/* WCAG 2.2.2 Pause / Play Motion Control Pill (Bottom-Left, away from chat/order widgets) */
.xmas-motion-toggle {
    position: fixed;
    left: 16px;
    bottom: 16px;
    z-index: 1255;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 12px;
    border-radius: 999px;
    border: 1px solid #d0d5dd;
    background: #ffffff;
    color: #101828;
    font-family: "Plus Jakarta Sans", "Segoe UI", sans-serif;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.2;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(16, 24, 40, 0.1);
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
}

.xmas-motion-toggle:hover {
    background: #f8f9fa;
    border-color: #b3261e;
    color: #b3261e;
}

.xmas-motion-toggle:focus-visible {
    outline: 2px solid #b3261e;
    outline-offset: 2px;
}

.xmas-motion-toggle i {
    color: #166534;
    font-size: 12px;
}

body.dark-mode .xmas-motion-toggle {
    background: #1e293b;
    border-color: #475569;
    color: #f8fafc;
}

body.dark-mode .xmas-motion-toggle:hover {
    background: #334155;
    border-color: #f87171;
    color: #ffffff;
}

body.dark-mode .xmas-motion-toggle i {
    color: #4ade80;
}

@media (max-width: 768px) {
    .xmas-sleigh-sky {
        height: 54px;
    }
    .xmas-sleigh-carrier {
        width: 184px;
        height: 44px;
    }
    .xmas-motion-toggle {
        left: 12px;
        bottom: 84px;
        padding: 6px 10px;
        font-size: 11px;
    }
}

/* Print & Forced Colors Accessibility Compliance */
@media print {
    .xmas-garland-wrap,
    #xmasSnowCanvas,
    .xmas-sleigh-sky,
    .xmas-motion-toggle {
        display: none !important;
    }
}

@media (forced-colors: active) {
    .xmas-garland-wrap,
    #xmasSnowCanvas,
    .xmas-sleigh-sky {
        display: none !important;
    }
    .xmas-motion-toggle {
        background: ButtonFace;
        color: ButtonText;
        border: 1px solid ButtonText;
        box-shadow: none;
    }
}
</style>

<!-- Decorative Top Christmas Fairy Lights Strand -->
<div class="xmas-garland-wrap" aria-hidden="true">
    <svg class="xmas-garland-svg" viewBox="0 0 1440 28" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,4 Q90,15 180,5 T360,5 T540,5 T720,5 T900,5 T1080,5 T1260,5 T1440,5" fill="none" stroke="#166534" stroke-width="1.6" stroke-opacity="0.55"/>
        <!-- Alternating Festive Bulbs -->
        <g>
            <circle class="xmas-bulb xmas-bulb-a" cx="60" cy="11" r="3.4" fill="#b3261e"/>
            <circle class="xmas-bulb xmas-bulb-b" cx="150" cy="10" r="3.2" fill="#d97706"/>
            <circle class="xmas-bulb xmas-bulb-c" cx="240" cy="12" r="3.4" fill="#15803d"/>
            <circle class="xmas-bulb xmas-bulb-a" cx="330" cy="9" r="3.2" fill="#0284c7"/>
            <circle class="xmas-bulb xmas-bulb-b" cx="420" cy="12" r="3.4" fill="#b3261e"/>
            <circle class="xmas-bulb xmas-bulb-c" cx="510" cy="10" r="3.2" fill="#d97706"/>
            <circle class="xmas-bulb xmas-bulb-a" cx="600" cy="12" r="3.4" fill="#15803d"/>
            <circle class="xmas-bulb xmas-bulb-b" cx="690" cy="9" r="3.2" fill="#0284c7"/>
            <circle class="xmas-bulb xmas-bulb-c" cx="780" cy="12" r="3.4" fill="#b3261e"/>
            <circle class="xmas-bulb xmas-bulb-a" cx="870" cy="10" r="3.2" fill="#d97706"/>
            <circle class="xmas-bulb xmas-bulb-b" cx="960" cy="12" r="3.4" fill="#15803d"/>
            <circle class="xmas-bulb xmas-bulb-c" cx="1050" cy="9" r="3.2" fill="#0284c7"/>
            <circle class="xmas-bulb xmas-bulb-a" cx="1140" cy="12" r="3.4" fill="#b3261e"/>
            <circle class="xmas-bulb xmas-bulb-b" cx="1230" cy="10" r="3.2" fill="#d97706"/>
            <circle class="xmas-bulb xmas-bulb-c" cx="1320" cy="12" r="3.4" fill="#15803d"/>
            <circle class="xmas-bulb xmas-bulb-a" cx="1400" cy="9" r="3.2" fill="#b3261e"/>
        </g>
    </svg>
</div>

<!-- Falling Snow Canvas Layer -->
<canvas id="xmasSnowCanvas" aria-hidden="true"></canvas>

<!-- Santa & Reindeer Crossing Above -->
<div class="xmas-sleigh-sky" aria-hidden="true">
    <div class="xmas-sleigh-carrier">
        <div class="xmas-sleigh-bob">
            <svg class="xmas-sleigh-svg" viewBox="0 0 320 76" xmlns="http://www.w3.org/2000/svg">
                <!-- Trailing Sparkle Stardust -->
                <g fill="#f59e0b">
                    <circle class="xmas-sparkle xmas-sparkle-1" cx="10" cy="36" r="2.2"/>
                    <circle class="xmas-sparkle xmas-sparkle-2" cx="22" cy="46" r="1.6"/>
                    <circle class="xmas-sparkle xmas-sparkle-1" cx="32" cy="28" r="1.8"/>
                    <path class="xmas-sparkle xmas-sparkle-2" d="M18 22 l1.5 3.5 l3.5 1.5 l-3.5 1.5 l-1.5 3.5 l-1.5 -3.5 l-3.5 -1.5 l3.5 -1.5 z"/>
                </g>

                <!-- Golden Reins Connecting Sleigh to Reindeer -->
                <path d="M124 38 Q168 43 210 34 Q245 31 278 27" fill="none" stroke="#d97706" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M124 41 Q168 48 205 38" fill="none" stroke="#f59e0b" stroke-width="1.2" stroke-linecap="round" stroke-opacity="0.85"/>

                <!-- Sleigh Runners (Gold) -->
                <path d="M40 60 L124 60 C134 60 140 53 136 46 C133 43 128 45 129 49" fill="none" stroke="#d97706" stroke-width="3" stroke-linecap="round"/>
                <line x1="58" y1="53" x2="54" y2="60" stroke="#d97706" stroke-width="2.4"/>
                <line x1="106" y1="53" x2="104" y2="60" stroke="#d97706" stroke-width="2.4"/>

                <!-- Gift Sack & Presents in Back of Sleigh -->
                <ellipse cx="62" cy="34" rx="14" ry="12" fill="#92400e"/>
                <rect x="49" y="24" width="11" height="10" rx="1.5" fill="#166534"/>
                <line x1="54.5" y1="24" x2="54.5" y2="34" stroke="#f59e0b" stroke-width="1.8"/>
                <rect x="64" y="21" width="10" height="9" rx="1.5" fill="#d97706"/>
                <line x1="69" y1="21" x2="69" y2="30" stroke="#b3261e" stroke-width="1.6"/>

                <!-- Santa Claus in Sleigh -->
                <g>
                    <!-- Coat & Body -->
                    <path d="M84 44 C84 31 102 31 104 44 Z" fill="#b3261e"/>
                    <!-- Waving Arm -->
                    <path d="M98 35 L112 24" stroke="#b3261e" stroke-width="4.5" stroke-linecap="round"/>
                    <circle cx="113" cy="23" r="2.6" fill="#1f2937"/>
                    <!-- Head & Face -->
                    <circle cx="95" cy="26" r="6.5" fill="#fde68a"/>
                    <!-- Fluffy White Beard -->
                    <path d="M89 27 C89 35 102 35 102 27 C99 30 92 30 89 27 Z" fill="#ffffff"/>
                    <!-- Santa Hat -->
                    <path d="M88 22 C90 12 100 11 105 17 L99 22 Z" fill="#b3261e"/>
                    <rect x="87" y="20.5" width="15" height="3" rx="1.5" fill="#ffffff"/>
                    <circle cx="106" cy="17.5" r="2.4" fill="#ffffff"/>
                </g>

                <!-- Sleigh Body (Festive Crimson with Gold Trim) -->
                <path d="M44 36 C46 51 54 54 70 54 L112 54 C124 54 130 47 132 37 C124 38 118 44 106 44 L66 44 C56 44 50 38 44 36 Z" fill="#b3261e"/>
                <path d="M45 37 C51 40 57 44 66 44 L106 44 C118 44 124 39 131 38" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>

                <!-- Rear Reindeer (Prancing) -->
                <g transform="translate(174, 14)">
                    <!-- Body -->
                    <ellipse cx="26" cy="28" rx="16" ry="7.5" fill="#854d27"/>
                    <!-- Neck & Head -->
                    <path d="M36 25 L44 14 L52 16 L49 21 L41 29 Z" fill="#854d27"/>
                    <!-- Tail -->
                    <path d="M10 26 L6 23" stroke="#f8fafc" stroke-width="2.5" stroke-linecap="round"/>
                    <!-- Antlers -->
                    <path d="M44 14 L42 6 M42 10 L38 8 M46 14 L49 6 M48 9 L52 7" fill="none" stroke="#5c3317" stroke-width="1.6" stroke-linecap="round"/>
                    <!-- Leaping Legs -->
                    <path d="M36 33 L46 42 L51 40" fill="none" stroke="#713f12" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M32 34 L38 45" fill="none" stroke="#713f12" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M16 33 L8 42" fill="none" stroke="#713f12" stroke-width="2.6" stroke-linecap="round"/>
                    <path d="M20 34 L14 45" fill="none" stroke="#713f12" stroke-width="2.4" stroke-linecap="round"/>
                    <!-- Festive Red Collar -->
                    <path d="M37 22 L42 26" stroke="#b3261e" stroke-width="2.4" stroke-linecap="round"/>
                    <circle cx="40.5" cy="25.5" r="1.5" fill="#f59e0b"/>
                </g>

                <!-- Lead Reindeer (Rudolph with Glowing Red Nose) -->
                <g transform="translate(242, 8)">
                    <!-- Body -->
                    <ellipse cx="26" cy="28" rx="16.5" ry="7.5" fill="#9a5b2c"/>
                    <!-- Neck & Head -->
                    <path d="M36 25 L45 14 L55 16 L51 21 L42 29 Z" fill="#9a5b2c"/>
                    <!-- Tail -->
                    <path d="M10 26 L6 23" stroke="#f8fafc" stroke-width="2.5" stroke-linecap="round"/>
                    <!-- Antlers -->
                    <path d="M45 14 L43 5 M43 9 L39 7 M47 14 L51 5 M50 8 L54 6" fill="none" stroke="#5c3317" stroke-width="1.6" stroke-linecap="round"/>
                    <!-- Leaping Legs -->
                    <path d="M36 33 L48 41 L53 38" fill="none" stroke="#713f12" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M32 34 L40 44" fill="none" stroke="#713f12" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M16 33 L7 41" fill="none" stroke="#713f12" stroke-width="2.6" stroke-linecap="round"/>
                    <path d="M20 34 L13 44" fill="none" stroke="#713f12" stroke-width="2.4" stroke-linecap="round"/>
                    <!-- Festive Collar & Bell -->
                    <path d="M38 22 L43 26" stroke="#166534" stroke-width="2.6" stroke-linecap="round"/>
                    <circle cx="41.5" cy="25.5" r="1.6" fill="#f59e0b"/>
                    <!-- Rudolph Glowing Red Nose -->
                    <circle class="xmas-rudolph-nose" cx="56" cy="17.5" r="2.7"/>
                </g>
            </svg>
        </div>
    </div>
</div>

<!-- Pause/Play Motion Control for Snow & Sleigh (WCAG 2.2.2) -->
<button type="button" id="xmasMotionToggle" class="xmas-motion-toggle" aria-label="Pause snow and Santa sleigh animation">
    <i class="fas fa-snowflake" aria-hidden="true"></i>
    <span id="xmasMotionToggleLabel">Pause Snow</span>
</button>

<script>
(function() {
    if (window.__lechonChristmasInitialized) return;
    window.__lechonChristmasInitialized = true;

    const STORAGE_KEY = 'lechon_xmas_motion';
    const rootEl = document.documentElement;
    const bodyEl = document.body;
    rootEl.classList.add('christmas-theme');
    if (bodyEl) bodyEl.classList.add('christmas-theme');

    const canvas = document.getElementById('xmasSnowCanvas');
    const toggleBtn = document.getElementById('xmasMotionToggle');
    const toggleLabel = document.getElementById('xmasMotionToggleLabel');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const reducedMotionMq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    const savedPref = (function() {
        try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
    })();

    let isPaused = savedPref === 'paused' || (savedPref !== 'playing' && !!(reducedMotionMq && reducedMotionMq.matches));
    let rafId = null;
    let flakes = [];
    let viewW = 0;
    let viewH = 0;
    let lastTime = 0;

    function isDarkMode() {
        return rootEl.classList.contains('dark-mode')
            || rootEl.getAttribute('data-theme') === 'dark'
            || (bodyEl && bodyEl.classList.contains('dark-mode'));
    }

    function applyMotionState() {
        if (isPaused) {
            rootEl.classList.add('xmas-motion-paused');
            rootEl.classList.remove('xmas-motion-active');
            if (toggleLabel) toggleLabel.textContent = 'Play Snow';
            if (toggleBtn) toggleBtn.setAttribute('aria-label', 'Play snow and Santa sleigh animation');
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            ctx.clearRect(0, 0, viewW, viewH);
        } else {
            rootEl.classList.remove('xmas-motion-paused');
            // Explicit opt-in class allows users with prefers-reduced-motion to still resume if they click Play
            if (savedPref === 'playing' || (reducedMotionMq && reducedMotionMq.matches)) {
                rootEl.classList.add('xmas-motion-active');
            }
            if (toggleLabel) toggleLabel.textContent = 'Pause Snow';
            if (toggleBtn) toggleBtn.setAttribute('aria-label', 'Pause snow and Santa sleigh animation');
            if (rafId === null && document.visibilityState !== 'hidden') {
                lastTime = performance.now();
                rafId = requestAnimationFrame(renderSnow);
            }
        }
    }

    function createFlake(randomY) {
        const depth = Math.random(); // 0 = far, 1 = close
        const radius = 1.4 + depth * 2.8;
        return {
            x: Math.random() * viewW,
            y: randomY ? Math.random() * viewH : -10 - Math.random() * 40,
            r: radius,
            speedY: 22 + depth * 42,
            driftAmp: 10 + depth * 18,
            driftFreq: 0.4 + Math.random() * 0.7,
            phase: Math.random() * Math.PI * 2,
            alpha: 0.48 + depth * 0.42,
            crystal: Math.random() < 0.22 && radius >= 2.6,
            rot: Math.random() * Math.PI,
            rotSpeed: (Math.random() - 0.5) * 0.8
        };
    }

    function resizeCanvas() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        viewW = window.innerWidth;
        viewH = window.innerHeight;
        canvas.width = Math.floor(viewW * dpr);
        canvas.height = Math.floor(viewH * dpr);
        canvas.style.width = viewW + 'px';
        canvas.style.height = viewH + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const targetCount = viewW < 640 ? 40 : (viewW < 1100 ? 60 : 80);
        if (flakes.length === 0) {
            for (let i = 0; i < targetCount; i++) {
                flakes.push(createFlake(true));
            }
        } else if (flakes.length > targetCount) {
            flakes.length = targetCount;
        } else {
            while (flakes.length < targetCount) {
                flakes.push(createFlake(true));
            }
        }
    }

    function drawCrystal(x, y, r, rot, strokeStyle) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(rot);
        ctx.strokeStyle = strokeStyle;
        ctx.lineWidth = 1;
        for (let i = 0; i < 3; i++) {
            ctx.beginPath();
            ctx.moveTo(-r * 1.45, 0);
            ctx.lineTo(r * 1.45, 0);
            ctx.stroke();
            ctx.rotate(Math.PI / 3);
        }
        ctx.restore();
    }

    function renderSnow(now) {
        if (isPaused || document.visibilityState === 'hidden') {
            rafId = null;
            return;
        }
        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;
        const dark = isDarkMode();

        ctx.clearRect(0, 0, viewW, viewH);

        for (let i = 0; i < flakes.length; i++) {
            const f = flakes[i];
            f.y += f.speedY * dt;
            f.phase += f.driftFreq * dt;
            f.rot += f.rotSpeed * dt;
            const drawX = f.x + Math.sin(f.phase) * f.driftAmp;

            if (f.y > viewH + 14) {
                flakes[i] = createFlake(false);
                continue;
            }

            if (f.crystal) {
                const crystalColor = dark
                    ? `rgba(241, 245, 249, ${f.alpha.toFixed(2)})`
                    : `rgba(125, 165, 206, ${Math.min(0.85, f.alpha + 0.1).toFixed(2)})`;
                drawCrystal(drawX, f.y, f.r, f.rot, crystalColor);
            } else {
                // Soft icy halo in light mode so snow is clearly visible on white cards; crisp white in dark mode
                if (!dark) {
                    ctx.beginPath();
                    ctx.arc(drawX, f.y, f.r + 0.7, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(148, 184, 219, ${(f.alpha * 0.65).toFixed(2)})`;
                    ctx.fill();
                }
                ctx.beginPath();
                ctx.arc(drawX, f.y, f.r, 0, Math.PI * 2);
                ctx.fillStyle = dark
                    ? `rgba(255, 255, 255, ${f.alpha.toFixed(2)})`
                    : `rgba(255, 255, 255, ${Math.min(0.96, f.alpha + 0.15).toFixed(2)})`;
                ctx.fill();
            }
        }

        rafId = requestAnimationFrame(renderSnow);
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            isPaused = !isPaused;
            try {
                localStorage.setItem(STORAGE_KEY, isPaused ? 'paused' : 'playing');
            } catch (e) {}
            if (!isPaused) {
                rootEl.classList.add('xmas-motion-active');
            }
            applyMotionState();
        });
    }

    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'hidden') {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        } else if (!isPaused && rafId === null) {
            lastTime = performance.now();
            rafId = requestAnimationFrame(renderSnow);
        }
    });

    window.addEventListener('resize', resizeCanvas, { passive: true });
    resizeCanvas();
    applyMotionState();
})();
</script>
