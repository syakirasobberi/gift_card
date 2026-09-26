<?php
require __DIR__ . '/config.php';
$config = birthday_load_config();
$friendName = $config['friendName'];
$photos = $config['photos'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Memories</title>
    <style>
        :root {
            --ink: #341639;
            --pink: #ff67a8;
            --purple: #8b65ff;
            --peach: #ffc07d;
            --mint: #93f5cf;
            --blue: #85dcff;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            overflow-x: hidden;
            color: var(--ink);
            font-family: Georgia, 'Times New Roman', serif;
            background:
                radial-gradient(circle at 14% 18%, rgba(255,255,255,0.9) 0 5px, transparent 6px),
                radial-gradient(circle at 84% 20%, rgba(255,255,255,0.72) 0 4px, transparent 5px),
                linear-gradient(135deg, #ffd4e7 0%, #fff0c7 48%, #c7efff 100%);
        }

        .stage {
            position: relative;
            width: min(980px, calc(100vw - 28px));
            padding: 32px 0;
        }

        .memory-card {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.75);
            border-radius: 42px;
            background: rgba(255,255,255,0.68);
            box-shadow: 0 30px 86px rgba(87, 40, 99, 0.24);
            backdrop-filter: blur(18px);
            animation: arrive 750ms cubic-bezier(.2,.8,.2,1) both;
        }

        .memory-card::before,
        .memory-card::after {
            content: '';
            position: absolute;
            border-radius: 999px;
            pointer-events: none;
        }

        .memory-card::before {
            width: 240px;
            height: 240px;
            left: -90px;
            top: -80px;
            background: rgba(255,103,168,0.2);
        }

        .memory-card::after {
            width: 280px;
            height: 280px;
            right: -100px;
            bottom: -120px;
            background: rgba(147,245,207,0.32);
        }

        .header {
            position: relative;
            z-index: 2;
            padding: 34px 34px 0;
            text-align: center;
        }

        .kicker {
            margin: 0 0 10px;
            color: var(--purple);
            font: 900 0.78rem/1 Arial, sans-serif;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            font-size: clamp(2.4rem, 7vw, 5.2rem);
            line-height: 0.9;
            letter-spacing: -0.07em;
        }

        .slider {
            position: relative;
            z-index: 2;
            min-height: 520px;
            padding: 30px;
            display: grid;
            place-items: center;
        }

        .slide {
            position: absolute;
            width: min(600px, calc(100% - 60px));
            opacity: 0;
            transform: translateX(80px) rotate(3deg) scale(0.94);
            transition: opacity 600ms ease, transform 700ms cubic-bezier(.2,.8,.2,1);
        }

        .slide.active {
            opacity: 1;
            transform: translateX(0) rotate(0) scale(1);
        }

        .photo-polaroid {
            padding: 18px 18px 26px;
            border-radius: 28px;
            background: #fffdf8;
            box-shadow: 0 24px 52px rgba(66, 26, 78, 0.2);
        }

        .photo-box {
            position: relative;
            min-height: 320px;
            border-radius: 22px;
            overflow: hidden;
            display: grid;
            place-items: center;
            background:
                linear-gradient(135deg, rgba(255,103,168,0.1), rgba(133,220,255,0.16)),
                repeating-linear-gradient(-18deg, rgba(139,101,255,0.08) 0 2px, transparent 2px 22px);
        }

        .photo-box img {
            width: 100%;
            height: 100%;
            min-height: 320px;
            object-fit: cover;
            display: block;
        }

        .placeholder {
            padding: 26px;
            color: rgba(52,22,57,0.54);
            font: 900 0.78rem/1.7 Arial, sans-serif;
            letter-spacing: 0.14em;
            text-align: center;
            text-transform: uppercase;
        }

        .caption {
            margin: 18px 0 0;
            text-align: center;
            font-size: 1.2rem;
            line-height: 1.45;
        }

        .controls {
            position: relative;
            z-index: 3;
            padding: 0 30px 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        button,
        .continue-link {
            border: 0;
            border-radius: 999px;
            padding: 14px 20px;
            cursor: pointer;
            color: white;
            font: 900 0.78rem/1 Arial, sans-serif;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            text-decoration: none;
            background: linear-gradient(135deg, var(--pink), var(--purple));
            box-shadow: 0 12px 26px rgba(139,101,255,0.22);
            transition: transform 180ms ease;
        }

        button:hover,
        .continue-link:hover { transform: translateY(-3px); }

        .dots {
            display: flex;
            gap: 8px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: rgba(52,22,57,0.22);
            transition: width 220ms ease, background 220ms ease;
        }

        .dot.active {
            width: 28px;
            background: var(--pink);
        }

        .floating-heart {
            position: fixed;
            width: 24px;
            height: 24px;
            background: var(--pink);
            opacity: 0.5;
            transform: rotate(45deg);
            animation: floatHeart 5s ease-in-out infinite;
        }

        .floating-heart::before,
        .floating-heart::after {
            content: '';
            position: absolute;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: inherit;
        }

        .floating-heart::before { left: -12px; }
        .floating-heart::after { top: -12px; }
        .floating-heart.one { left: 6%; top: 24%; }
        .floating-heart.two { right: 8%; top: 18%; background: var(--purple); animation-delay: -1.5s; }
        .floating-heart.three { left: 15%; bottom: 14%; background: var(--peach); animation-delay: -2.6s; }

        @keyframes arrive {
            from { opacity: 0; transform: translateY(26px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes floatHeart {
            0%, 100% { transform: translateY(0) rotate(45deg) scale(1); }
            50% { transform: translateY(-24px) rotate(45deg) scale(1.12); }
        }

        @media (max-width: 680px) {
            .slider { min-height: 500px; padding: 22px; }
            .slide { width: calc(100% - 36px); }
            .photo-box,
            .photo-box img { min-height: 280px; }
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
                <p class="kicker"></p>
                <h1>Our Little Memories</h1>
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
                                        Add photo here:<br><?= e($photo['src']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p class="caption"><?= e($photo['caption']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="controls">
                <button type="button" id="prevButton">Previous</button>
                <div class="dots" id="dots" aria-label="Slide position"></div>
                <button type="button" id="nextButton">Next</button>
                <a class="continue-link" href="giftcard.php">Go To Card</a>
            </div>
        </section>
    </main>

    <script>
        const slides = [...document.querySelectorAll('.slide')];
        const dotsContainer = document.getElementById('dots');
        const nextButton = document.getElementById('nextButton');
        const prevButton = document.getElementById('prevButton');
        let currentSlide = 0;
        let autoTimer = null;

        slides.forEach((_, index) => {
            const dot = document.createElement('span');
            dot.className = `dot${index === 0 ? ' active' : ''}`;
            dotsContainer.appendChild(dot);
        });

        const dots = [...document.querySelectorAll('.dot')];

        function showSlide(index) {
            currentSlide = (index + slides.length) % slides.length;

            slides.forEach((slide, slideIndex) => {
                slide.classList.toggle('active', slideIndex === currentSlide);
            });

            dots.forEach((dot, dotIndex) => {
                dot.classList.toggle('active', dotIndex === currentSlide);
            });

            if (currentSlide === slides.length - 1) {
                window.clearTimeout(autoTimer);
                autoTimer = window.setTimeout(() => {
                    window.location.href = 'giftcard.php';
                }, 3200);
            }
        }

        function restartAutoSlide() {
            window.clearInterval(autoTimer);
            autoTimer = window.setInterval(() => showSlide(currentSlide + 1), 2800);
        }

        nextButton.addEventListener('click', () => {
            showSlide(currentSlide + 1);
            restartAutoSlide();
        });

        prevButton.addEventListener('click', () => {
            showSlide(currentSlide - 1);
            restartAutoSlide();
        });

        restartAutoSlide();
    </script>
</body>
</html>
