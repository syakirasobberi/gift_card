<?php
require __DIR__ . '/config.php';
$config = birthday_load_config();
$friendName = $config['friendName'];
$photos = $config['photos'];

if (birthday_is_locked($config)) {
    header('Location: index.php'); // no peeking before the opening date
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffdbe9">
    <meta name="robots" content="noindex, nofollow">
    <title>Our little memories ♡</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Nunito:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #5a3a4f;
            --pink: #ff8fb8;
            --deep-pink: #f06a9b;
            --cream: #fffaf3;
            --peach: #ffcfa8;
            --lilac: #d9c6ff;
            --mint: #c9f2e1;
            --hand: 'Caveat', 'Segoe Print', 'Comic Sans MS', cursive;
            --soft: 'Nunito', 'Segoe UI', sans-serif;

            /* Polaroid width: as big as fits the screen (width and height), never over 460px. */
            --slide-w: max(220px, min(460px, calc(100vw - 88px), calc(100vh - 330px)));
        }

        @supports (height: 100svh) {
            :root { --slide-w: max(220px, min(460px, calc(100vw - 88px), calc(100svh - 330px))); }
        }

        * { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            min-height: 100vh;
            min-height: 100svh;
            margin: 0;
            display: grid;
            place-items: center;
            overflow-x: hidden;
            color: var(--ink);
            font-family: var(--soft);
            background:
                radial-gradient(circle at 14% 18%, rgba(255,255,255,0.9) 0 4px, transparent 5px),
                radial-gradient(circle at 84% 20%, rgba(255,255,255,0.8) 0 3px, transparent 4px),
                linear-gradient(160deg, #ffdbe9 0%, #fff0e4 50%, #efe4ff 100%);
        }

        .stage {
            position: relative;
            width: min(820px, calc(100vw - 28px));
            padding: max(20px, env(safe-area-inset-top)) 0 max(20px, env(safe-area-inset-bottom));
        }

        .memory-card {
            position: relative;
            overflow: hidden;
            border: 3px solid #fff;
            border-radius: 36px;
            background:
                radial-gradient(circle, rgba(255,143,184,0.16) 0 2px, transparent 3px) 0 0 / 26px 26px,
                var(--cream);
            box-shadow: 0 24px 60px rgba(214, 120, 160, 0.26);
            animation: arrive 750ms cubic-bezier(.2,.8,.2,1) both;
        }

        .memory-card::before,
        .memory-card::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }

        .memory-card::before {
            width: 220px;
            height: 220px;
            left: -80px;
            top: -80px;
            background: rgba(255,143,184,0.22);
        }

        .memory-card::after {
            width: 260px;
            height: 260px;
            right: -90px;
            bottom: -110px;
            background: rgba(201,242,225,0.6);
        }

        .header {
            position: relative;
            z-index: 2;
            padding: 30px 30px 0;
            text-align: center;
        }

        .kicker {
            margin: 0;
            color: var(--deep-pink);
            font: 700 1.7rem/1 var(--hand);
        }

        h1 {
            margin: 2px 0 0;
            font: 700 clamp(3rem, 9vw, 4.8rem)/1 var(--hand);
        }

        .slider {
            position: relative;
            z-index: 2;
            min-height: calc(var(--slide-w) + 120px);
            padding: 30px;
            display: grid;
            place-items: center;
            touch-action: pan-y;      /* sideways swipes change photo, up/down still scrolls */
            user-select: none;
            -webkit-user-select: none;
        }

        .slide {
            --tilt: -2.5deg;
            position: absolute;
            width: var(--slide-w);
            opacity: 0;
            transform: translateX(90px) rotate(8deg) scale(0.92);
            transition: opacity 600ms ease, transform 800ms cubic-bezier(.2,.8,.2,1);
        }

        .slide:nth-child(even) { --tilt: 2.5deg; }
        .slide:nth-child(3n) { --tilt: -1deg; }

        .slide.active {
            opacity: 1;
            transform: translateX(0) rotate(var(--tilt)) scale(1);
        }

        .photo-polaroid {
            position: relative;
            padding: 16px 16px 10px;
            border-radius: 6px;
            background: #fff;
            box-shadow: 0 18px 40px rgba(120, 60, 100, 0.2), 0 2px 6px rgba(120, 60, 100, 0.08);
        }

        /* washi tape */
        .photo-polaroid::before {
            content: '';
            position: absolute;
            top: -16px;
            left: 50%;
            width: 120px;
            height: 32px;
            transform: translateX(-50%) rotate(-3deg);
            background:
                repeating-linear-gradient(45deg, rgba(255,255,255,0.45) 0 6px, transparent 6px 12px),
                rgba(255,170,200,0.75);
            box-shadow: 0 2px 4px rgba(0,0,0,0.06);
        }

        .slide:nth-child(even) .photo-polaroid::before {
            background:
                repeating-linear-gradient(45deg, rgba(255,255,255,0.45) 0 6px, transparent 6px 12px),
                rgba(200,180,255,0.75);
            transform: translateX(-50%) rotate(4deg);
        }

        .photo-box {
            position: relative;
            aspect-ratio: 1 / 1;
            overflow: hidden;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #ffe6ef, #f1e8ff);
        }

        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            pointer-events: none;     /* stops the photo being dragged out while swiping */
        }

        .swipe-hint {
            display: none;
            flex-basis: 100%;
            margin: 0;
            text-align: center;
            color: rgba(90, 58, 79, 0.6);
            font: 600 1.3rem/1 var(--hand);
        }

        /* Touch screens get a "swipe" hint */
        @media (hover: none) and (pointer: coarse) {
            .swipe-hint { display: block; }
        }

        .placeholder {
            padding: 26px;
            color: rgba(90,58,79,0.55);
            font: 600 1.7rem/1.3 var(--hand);
            text-align: center;
        }

        .placeholder span {
            display: block;
            font-size: 3rem;
            color: var(--pink);
        }

        .caption {
            margin: 12px 0 4px;
            min-height: 2.6rem;
            text-align: center;
            font: 600 1.75rem/1.2 var(--hand);
        }

        .controls {
            position: relative;
            z-index: 3;
            padding: 0 30px 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .arrow {
            width: 48px;
            height: 48px;
            border: 3px solid #fff;
            border-radius: 50%;
            cursor: pointer;
            color: var(--deep-pink);
            font: 800 1.4rem/1 var(--soft);
            background: #ffe3ee;
            box-shadow: 0 6px 16px rgba(240, 106, 155, 0.2);
            transition: transform 180ms ease;
        }

        .arrow:active { transform: scale(0.94); }

        .arrow,
        .continue-link {
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        @media (hover: hover) {
            .arrow:hover { transform: scale(1.08); }
        }

        .continue-link {
            border: 3px solid #fff;
            border-radius: 999px;
            padding: 12px 24px;
            color: #fff;
            font: 800 1rem/1 var(--soft);
            text-decoration: none;
            background: var(--deep-pink);
            box-shadow: 0 10px 22px rgba(240, 106, 155, 0.3);
            transition: transform 180ms ease;
        }

        @media (hover: hover) {
            .continue-link:hover { transform: translateY(-2px) rotate(-1deg); }
        }

        .dots {
            display: flex;
            gap: 8px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: rgba(240,106,155,0.25);
            transition: width 250ms ease, background 250ms ease;
        }

        .dot.active {
            width: 26px;
            background: var(--deep-pink);
        }

        .floating-heart {
            position: fixed;
            width: 22px;
            height: 22px;
            background: var(--pink);
            opacity: 0.55;
            transform: rotate(45deg);
            animation: floatHeart 5.5s ease-in-out infinite;
        }

        .floating-heart::before,
        .floating-heart::after {
            content: '';
            position: absolute;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: inherit;
        }

        .floating-heart::before { left: -11px; }
        .floating-heart::after { top: -11px; }
        .floating-heart.one { left: 6%; top: 24%; }
        .floating-heart.two { right: 8%; top: 18%; background: var(--lilac); animation-delay: -1.5s; }
        .floating-heart.three { left: 14%; bottom: 14%; background: var(--peach); animation-delay: -2.6s; }

        @keyframes arrive {
            from { opacity: 0; transform: translateY(26px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes floatHeart {
            0%, 100% { transform: translateY(0) rotate(45deg) scale(1); }
            50% { transform: translateY(-22px) rotate(45deg) scale(1.1); }
        }

        /* ---------- Phones ---------- */
        @media (max-width: 600px) {
            .memory-card { border-radius: 30px; }
            .header { padding: 24px 18px 0; }
            .slider { padding: 22px 16px; }
            .controls { padding: 0 16px 24px; gap: 12px; }
            .continue-link { flex-basis: 100%; text-align: center; }  /* own row, easy to tap */
            .floating-heart { display: none; }
        }

        /* ---------- Phone turned sideways: title + buttons left, photo right ---------- */
        @media (max-height: 560px) and (orientation: landscape) {
            :root { --slide-w: max(200px, calc(100vh - 140px)); }

            @supports (height: 100svh) {
                :root { --slide-w: max(200px, calc(100svh - 140px)); }
            }

            .stage { width: min(900px, calc(100vw - 28px)); padding-top: 12px; padding-bottom: 12px; }

            .memory-card {
                display: grid;
                grid-template-columns: 1fr auto;
                grid-template-areas:
                    "header slider"
                    "controls slider";
                align-items: center;
            }

            .header { grid-area: header; align-self: end; padding: 20px 10px 0 24px; }
            h1 { font-size: 2.6rem; }
            .slider { grid-area: slider; width: calc(var(--slide-w) + 50px); min-height: calc(var(--slide-w) + 80px); padding: 20px; }
            .controls { grid-area: controls; align-self: start; padding: 14px 10px 20px 24px; }
            .caption { font-size: 1.4rem; min-height: 0; }
            .floating-heart { display: none; }
        }

        /* ---------- Desktop ---------- */
        @media (min-width: 1024px) {
            .stage { width: min(880px, calc(100vw - 80px)); }
            .header { padding-top: 36px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: 1ms !important; }
        }
    </style>
</head>
<body>
    <span class="floating-heart one" aria-hidden="true"></span>
    <span class="floating-heart two" aria-hidden="true"></span>
    <span class="floating-heart three" aria-hidden="true"></span>

    <main class="stage">
        <section class="memory-card" aria-label="Photo slideshow">
            <div class="header">
                <p class="kicker">for <?= e($friendName) ?> ♡</p>
                <h1>our little memories</h1>
            </div>

            <div class="slider" id="slider">
                <?php foreach ($photos as $index => $photo): ?>
                    <article class="slide<?= $index === 0 ? ' active' : '' ?>">
                        <div class="photo-polaroid">
                            <div class="photo-box">
                                <?php if (is_file(__DIR__ . '/' . $photo['src'])): ?>
                                    <img src="<?= e($photo['src']) ?>" alt="<?= e($photo['caption']) ?>">
                                <?php else: ?>
                                    <div class="placeholder">
                                        <span>♡</span>
                                        a photo of us goes here
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p class="caption"><?= e($photo['caption']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="controls">
                <p class="swipe-hint" aria-hidden="true">swipe for more ♡</p>
                <button type="button" class="arrow" id="prevButton" aria-label="Previous photo">‹</button>
                <div class="dots" id="dots" aria-label="Slide position"></div>
                <button type="button" class="arrow" id="nextButton" aria-label="Next photo">›</button>
                <a class="continue-link" href="giftcard.php">read your card ♡</a>
            </div>
        </section>
    </main>

    <script>
        const slides = [...document.querySelectorAll('.slide')];
        const dotsContainer = document.getElementById('dots');
        const nextButton = document.getElementById('nextButton');
        const prevButton = document.getElementById('prevButton');
        const SLIDE_TIME = 3200;
        const LAST_SLIDE_TIME = 3800;
        let currentSlide = 0;
        let timer = null;

        slides.forEach((_, index) => {
            const dot = document.createElement('span');
            dot.className = `dot${index === 0 ? ' active' : ''}`;
            dotsContainer.appendChild(dot);
        });

        const dots = [...document.querySelectorAll('.dot')];

        function goToCard() {
            window.location.href = 'giftcard.php';
        }

        // One timer only: either "next photo" or, on the last photo, "go to the card".
        function showSlide(index) {
            currentSlide = (index + slides.length) % slides.length;

            slides.forEach((slide, slideIndex) => {
                slide.classList.toggle('active', slideIndex === currentSlide);
            });

            dots.forEach((dot, dotIndex) => {
                dot.classList.toggle('active', dotIndex === currentSlide);
            });

            window.clearTimeout(timer);

            if (currentSlide === slides.length - 1) {
                timer = window.setTimeout(goToCard, LAST_SLIDE_TIME);
            } else {
                timer = window.setTimeout(() => showSlide(currentSlide + 1), SLIDE_TIME);
            }
        }

        nextButton.addEventListener('click', () => showSlide(currentSlide + 1));
        prevButton.addEventListener('click', () => showSlide(currentSlide - 1));

        // Phones: swipe left/right on the photo.
        const slider = document.getElementById('slider');
        let swipeStartX = null;
        let swipeStartY = null;

        slider.addEventListener('pointerdown', event => {
            swipeStartX = event.clientX;
            swipeStartY = event.clientY;
        });

        slider.addEventListener('pointerup', event => {
            if (swipeStartX === null) return;
            const dx = event.clientX - swipeStartX;
            const dy = event.clientY - swipeStartY;
            swipeStartX = null;

            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                showSlide(currentSlide + (dx < 0 ? 1 : -1));
            }
        });

        slider.addEventListener('pointercancel', () => { swipeStartX = null; });

        // Desktop: arrow keys.
        document.addEventListener('keydown', event => {
            if (event.key === 'ArrowRight') showSlide(currentSlide + 1);
            if (event.key === 'ArrowLeft') showSlide(currentSlide - 1);
        });

        if (slides.length === 0) {
            goToCard();
        } else {
            showSlide(0);
        }
    </script>
    <?= birthday_music_player($config) ?>
</body>
</html>
