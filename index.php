<?php
require __DIR__ . '/config.php';
$config = birthday_load_config();
$friendName = $config['friendName'];
$coverNote = $config['coverNote'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A Birthday Surprise for <?= e($friendName) ?></title>
    <style>
        :root {
            --ink: #3b183a;
            --pink: #ff6fae;
            --hot-pink: #ff3f8f;
            --cream: #fff8ef;
            --peach: #ffc184;
            --purple: #8c62ff;
            --blue: #86dcff;
            --mint: #99f7d1;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            overflow: hidden;
            color: var(--ink);
            font-family: Georgia, 'Times New Roman', serif;
            background:
                radial-gradient(circle at 12% 18%, rgba(255,255,255,0.9) 0 5px, transparent 6px),
                radial-gradient(circle at 82% 14%, rgba(255,255,255,0.75) 0 4px, transparent 5px),
                radial-gradient(circle at 74% 80%, rgba(255,255,255,0.7) 0 6px, transparent 7px),
                linear-gradient(135deg, #ff9ac8 0%, #ffd1a8 45%, #bfefff 100%);
        }

        .sparkles {
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                radial-gradient(circle, rgba(255,255,255,0.95) 0 2px, transparent 3px),
                radial-gradient(circle, rgba(255,111,174,0.45) 0 3px, transparent 4px);
            background-size: 90px 90px, 130px 130px;
            animation: sparkleMove 9s linear infinite;
        }

        .stage {
            position: relative;
            width: min(760px, calc(100vw - 28px));
            min-height: 620px;
            display: grid;
            place-items: center;
        }

        .heart {
            position: absolute;
            width: 28px;
            height: 28px;
            background: var(--hot-pink);
            transform: rotate(45deg);
            opacity: 0.78;
            animation: floatHeart 4.5s ease-in-out infinite;
        }

        .heart::before,
        .heart::after {
            content: '';
            position: absolute;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: inherit;
        }

        .heart::before { left: -14px; }
        .heart::after { top: -14px; }
        .heart.one { left: 6%; top: 20%; }
        .heart.two { right: 8%; top: 16%; background: var(--purple); animation-delay: -1.2s; }
        .heart.three { right: 17%; bottom: 15%; background: var(--peach); animation-delay: -2.4s; }

        .cover-card {
            position: relative;
            width: min(660px, 100%);
            min-height: 500px;
            display: grid;
            place-items: center;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
            border-radius: 44px;
            background:
                linear-gradient(135deg, rgba(255,255,255,0.72), rgba(255,248,239,0.92)),
                repeating-linear-gradient(-18deg, rgba(255,111,174,0.1) 0 2px, transparent 2px 24px);
            box-shadow: 0 32px 90px rgba(101, 42, 107, 0.28);
            backdrop-filter: blur(18px);
            animation: cardEnter 850ms cubic-bezier(.2,.8,.2,1) both, cuteBounce 3.8s ease-in-out infinite 1s;
        }

        .cover-card::before,
        .cover-card::after {
            content: '';
            position: absolute;
            border-radius: 999px;
            opacity: 0.58;
        }

        .cover-card::before {
            width: 230px;
            height: 230px;
            left: -86px;
            top: -80px;
            background: var(--mint);
        }

        .cover-card::after {
            width: 260px;
            height: 260px;
            right: -90px;
            bottom: -105px;
            background: var(--blue);
        }

        .cover-content {
            position: relative;
            z-index: 2;
            width: min(420px, 82%);
            padding: 44px 28px;
            border-radius: 34px;
            text-align: center;
            background: rgba(255,255,255,0.66);
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.9), 0 18px 42px rgba(140, 98, 255, 0.13);
        }

        .kicker {
            margin: 0 0 14px;
            color: var(--purple);
            font: 900 0.78rem/1 Arial, sans-serif;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            font-size: clamp(3rem, 11vw, 6.1rem);
            line-height: 0.82;
            letter-spacing: -0.08em;
        }

        .note {
            margin: 24px auto 0;
            max-width: 310px;
            font-size: 1.08rem;
            line-height: 1.6;
        }

        .ribbon-cover {
            position: absolute;
            inset: 0;
            z-index: 4;
            pointer-events: none;
        }

        .ribbon-band {
            position: absolute;
            background:
                linear-gradient(90deg, rgba(255,255,255,0.5), transparent 18% 82%, rgba(255,255,255,0.42)),
                linear-gradient(135deg, #ff2f87, #ffd36e 50%, #ff66ad);
            box-shadow: 0 15px 38px rgba(171, 35, 100, 0.26);
            transition: transform 950ms cubic-bezier(.2,.8,.2,1), opacity 500ms ease;
        }

        .ribbon-band.vertical {
            top: 0;
            bottom: 0;
            left: 50%;
            width: 96px;
            transform: translateX(-50%);
        }

        .ribbon-band.horizontal {
            top: 50%;
            left: 0;
            right: 0;
            height: 96px;
            transform: translateY(-50%);
        }

        .bow {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 190px;
            height: 150px;
            transform: translate(-50%, -50%);
            transition: transform 950ms cubic-bezier(.2,.8,.2,1), opacity 500ms ease;
        }

        .bow::before,
        .bow::after {
            content: '';
            position: absolute;
            top: 25px;
            width: 88px;
            height: 86px;
            border-radius: 72% 18% 72% 28%;
            background: linear-gradient(135deg, #fff7c9, #ff4f9b 45%, #b51c68);
            box-shadow: inset -12px -16px 24px rgba(103, 10, 61, 0.22), 0 16px 28px rgba(60, 20, 70, 0.22);
        }

        .bow::before { left: 0; transform: rotate(-22deg); }
        .bow::after { right: 0; transform: rotate(22deg) scaleX(-1); }

        .knot {
            position: absolute;
            left: 50%;
            top: 50%;
            z-index: 1;
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: linear-gradient(135deg, #fff0a5, #ff5f9f 58%, #8c62ff);
            box-shadow: 0 12px 30px rgba(60, 20, 70, 0.25);
            transform: translate(-50%, -50%) rotate(45deg);
        }

        .ribbon-button {
            position: absolute;
            left: 50%;
            top: 50%;
            z-index: 6;
            border: 0;
            border-radius: 999px;
            padding: 16px 24px;
            cursor: pointer;
            color: white;
            font: 900 0.82rem/1 Arial, sans-serif;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            background: linear-gradient(135deg, var(--hot-pink), var(--purple));
            box-shadow: 0 14px 34px rgba(140, 98, 255, 0.28);
            transform: translate(-50%, -50%);
            animation: buttonPulse 1.6s ease-in-out infinite;
            transition: transform 180ms ease, opacity 400ms ease;
        }

        .ribbon-button:hover { transform: translate(-50%, -54%) scale(1.04); }

        .cover-card.opening .ribbon-band.vertical {
            transform: translateX(-50%) translateY(-112%) rotate(-5deg);
            opacity: 0;
        }

        .cover-card.opening .ribbon-band.horizontal {
            transform: translateY(-50%) translateX(112%) rotate(4deg);
            opacity: 0;
        }

        .cover-card.opening .bow,
        .cover-card.opening .ribbon-button {
            transform: translate(-50%, -50%) translateY(-240px) rotate(18deg) scale(0.7);
            opacity: 0;
        }

        .cover-card.opening {
            animation: openCard 900ms cubic-bezier(.2,.8,.2,1) forwards;
        }

        .tiny-stars span {
            position: absolute;
            z-index: 3;
            width: 18px;
            height: 18px;
            background: #fff;
            clip-path: polygon(50% 0, 60% 38%, 100% 50%, 60% 62%, 50% 100%, 40% 62%, 0 50%, 40% 38%);
            animation: twinkle 1.5s ease-in-out infinite;
        }

        .tiny-stars span:nth-child(1) { left: 18%; top: 17%; }
        .tiny-stars span:nth-child(2) { right: 22%; top: 25%; animation-delay: -0.4s; }
        .tiny-stars span:nth-child(3) { left: 24%; bottom: 22%; animation-delay: -0.8s; }

        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(26px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes cuteBounce {
            0%, 100% { translate: 0 0; }
            50% { translate: 0 -10px; }
        }

        @keyframes openCard {
            to { opacity: 0; transform: translateY(-24px) scale(0.94) rotate(-2deg); filter: blur(10px); }
        }

        @keyframes floatHeart {
            0%, 100% { transform: translateY(0) rotate(45deg) scale(1); }
            50% { transform: translateY(-24px) rotate(45deg) scale(1.12); }
        }

        @keyframes sparkleMove {
            to { background-position: 90px 90px, -130px 130px; }
        }

        @keyframes twinkle {
            50% { transform: rotate(90deg) scale(0.65); opacity: 0.45; }
        }

        @keyframes buttonPulse {
            50% { box-shadow: 0 20px 48px rgba(255, 63, 143, 0.48); }
        }

        @media (max-width: 640px) {
            .stage { min-height: 560px; }
            .cover-card { min-height: 520px; border-radius: 34px; }
            .ribbon-band.vertical { width: 74px; }
            .ribbon-band.horizontal { height: 74px; }
            .bow { width: 150px; height: 120px; }
            .bow::before,
            .bow::after { width: 70px; height: 68px; }
        }
    </style>
</head>
<body>
    <div class="sparkles" aria-hidden="true"></div>

    <main class="stage">
        <span class="heart one" aria-hidden="true"></span>
        <span class="heart two" aria-hidden="true"></span>
        <span class="heart three" aria-hidden="true"></span>

        <section class="cover-card" id="coverCard" aria-label="Birthday card cover">
            <div class="tiny-stars" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </div>

            <div class="cover-content">
                <p class="kicker">For <?= e($friendName) ?></p>
                <h1>Open Me</h1>
                <p class="note"><?= e($coverNote) ?></p>
            </div>

            <div class="ribbon-cover" aria-hidden="true">
                <span class="ribbon-band vertical"></span>
                <span class="ribbon-band horizontal"></span>
                <span class="bow"><span class="knot"></span></span>
            </div>

            <button type="button" class="ribbon-button" id="ribbonButton">Pull Ribbon</button>
        </section>
    </main>

    <script>
        const card = document.getElementById('coverCard');
        const ribbonButton = document.getElementById('ribbonButton');

        ribbonButton.addEventListener('click', () => {
            ribbonButton.disabled = true;
            ribbonButton.textContent = 'Opening...';
            card.classList.add('opening');

            window.setTimeout(() => {
                window.location.href = 'slideshow.php';
            }, 950);
        });
    </script>
</body>
</html>
