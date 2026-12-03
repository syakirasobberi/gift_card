<?php
require __DIR__ . '/config.php';
$config = birthday_load_config();
$friendName = $config['friendName'];
$coverNote = $config['coverNote'];
$locked = birthday_is_locked($config);
$secondsLeft = $locked ? max(0, birthday_unlock_timestamp($config) - time()) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffdbe9">
    <meta name="robots" content="noindex, nofollow">
    <!-- What WhatsApp / Instagram / Telegram show when you send the link (it doesn't give away the surprise) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="a little surprise for <?= e($friendName) ?> ♡">
    <meta property="og:description" content="something is waiting for you. pull the ribbon to open it 🎀">
    <meta property="og:url" content="<?= e(birthday_base_url()) ?>">
    <meta property="og:image" content="<?= e(birthday_base_url()) ?>preview.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="A pink wrapped present with a yellow bow">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="description" content="something is waiting for you. pull the ribbon to open it 🎀">
    <title>A little surprise for <?= e($friendName) ?> ♡</title>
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

            /* Sizes that change between phone and desktop (see media queries at the bottom) */
            --card-width: 560px;
            --band: 78px;            /* ribbon thickness */
            --band-top: 74px;        /* where the horizontal ribbon sits */
            --bow-scale: 1;
            --tag-top: 170px;        /* space above the gift tag for the bow */
        }

        * { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            min-height: 100vh;
            min-height: 100svh;      /* phones: ignore the browser bar */
            margin: 0;
            display: grid;
            place-items: center;
            overflow-x: hidden;
            color: var(--ink);
            font-family: var(--soft);
            background:
                radial-gradient(circle at 15% 20%, rgba(255,255,255,0.9) 0 4px, transparent 5px),
                radial-gradient(circle at 85% 15%, rgba(255,255,255,0.8) 0 3px, transparent 4px),
                radial-gradient(circle at 75% 85%, rgba(255,255,255,0.8) 0 5px, transparent 6px),
                linear-gradient(160deg, #ffdbe9 0%, #fff0e4 50%, #efe4ff 100%);
        }

        .sparkles {
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                radial-gradient(circle, rgba(255,255,255,0.95) 0 2px, transparent 3px),
                radial-gradient(circle, rgba(255,143,184,0.35) 0 3px, transparent 4px);
            background-size: 90px 90px, 140px 140px;
            animation: sparkleMove 14s linear infinite;
        }

        .stage {
            position: relative;
            width: min(var(--card-width), calc(100vw - 32px));
            padding: max(20px, env(safe-area-inset-top)) 0 max(20px, env(safe-area-inset-bottom));
            display: grid;
            place-items: center;
        }

        .heart {
            position: absolute;
            width: 26px;
            height: 26px;
            background: var(--pink);
            transform: rotate(45deg);
            opacity: 0.7;
            animation: floatHeart 5s ease-in-out infinite;
        }

        .heart::before,
        .heart::after {
            content: '';
            position: absolute;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: inherit;
        }

        .heart::before { left: -13px; }
        .heart::after { top: -13px; }
        .heart.one { left: -70px; top: 22%; }
        .heart.two { right: -60px; top: 12%; background: var(--lilac); animation-delay: -1.4s; }
        .heart.three { right: -80px; bottom: 16%; background: var(--peach); animation-delay: -2.8s; }

        /* ---------- The wrapped present ---------- */
        .cover-card {
            position: relative;
            width: 100%;
            padding: var(--tag-top) 26px 30px;
            overflow: hidden;
            border: 3px solid #fff;
            border-radius: 36px;
            background:
                radial-gradient(circle, rgba(255,143,184,0.18) 0 2px, transparent 3px) 0 0 / 26px 26px,
                var(--cream);
            box-shadow: 0 24px 60px rgba(214, 120, 160, 0.28);
            animation: cardEnter 850ms cubic-bezier(.2,.8,.2,1) both, cuteBounce 4.5s ease-in-out infinite 1s;
        }

        .cover-card::before,
        .cover-card::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            opacity: 0.7;
        }

        .cover-card::before {
            width: 200px;
            height: 200px;
            left: -80px;
            bottom: -70px;
            background: var(--mint);
        }

        .cover-card::after {
            width: 220px;
            height: 220px;
            right: -90px;
            top: -90px;
            background: var(--lilac);
        }

        .ribbon-band {
            position: absolute;
            z-index: 1;
            background:
                linear-gradient(90deg, rgba(255,255,255,0.55), transparent 20% 80%, rgba(255,255,255,0.45)),
                linear-gradient(135deg, #ff9cc2, #ffc2d9 50%, #ff8fb8);
            box-shadow: 0 6px 18px rgba(240, 106, 155, 0.18);
            transition: transform 1000ms cubic-bezier(.2,.8,.2,1), opacity 600ms ease;
        }

        .ribbon-band.vertical {
            top: 0;
            bottom: 0;
            left: 50%;
            width: var(--band);
            transform: translateX(-50%);
        }

        .ribbon-band.horizontal {
            top: var(--band-top);
            left: 0;
            right: 0;
            height: var(--band);
            background:
                linear-gradient(0deg, rgba(255,255,255,0.55), transparent 20% 80%, rgba(255,255,255,0.45)),
                linear-gradient(135deg, #ff9cc2, #ffc2d9 50%, #ff8fb8);
        }

        .bow {
            position: absolute;
            z-index: 3;
            left: 50%;
            top: calc(var(--band-top) + var(--band) / 2);
            width: 180px;
            height: 140px;
            transform: translate(-50%, -50%) scale(var(--bow-scale));
            transition: transform 1000ms cubic-bezier(.2,.8,.2,1), opacity 600ms ease;
        }

        .bow::before,
        .bow::after {
            content: '';
            position: absolute;
            top: 22px;
            width: 84px;
            height: 80px;
            border-radius: 70% 20% 70% 30%;
            background: linear-gradient(135deg, #fff0f6, #ff9cc2 45%, #f06a9b);
            box-shadow: inset -10px -14px 20px rgba(200, 60, 120, 0.18), 0 12px 22px rgba(214, 120, 160, 0.25);
        }

        .bow::before { left: 0; transform: rotate(-22deg); }
        .bow::after { right: 0; transform: rotate(22deg) scaleX(-1); }

        .knot {
            position: absolute;
            left: 50%;
            top: 50%;
            z-index: 1;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fff0f6, #ff8fb8 60%, #f06a9b);
            box-shadow: 0 8px 20px rgba(214, 120, 160, 0.3);
            transform: translate(-50%, -50%);
        }

        /* The gift tag sits on top of the ribbon, so nothing covers the words. */
        .gift-tag {
            position: relative;
            z-index: 2;
            margin: 0 auto;
            max-width: 400px;
            padding: 26px 24px 24px;
            border: 2px dashed rgba(240, 106, 155, 0.35);
            border-radius: 26px;
            text-align: center;
            background: #fff;
            box-shadow: 0 14px 34px rgba(214, 120, 160, 0.2);
            transition: transform 700ms cubic-bezier(.2,.8,.2,1);
        }

        /* little hole + string on the tag */
        .gift-tag::before {
            content: '';
            position: absolute;
            top: 12px;
            left: 50%;
            width: 12px;
            height: 12px;
            border: 2px solid rgba(240, 106, 155, 0.45);
            border-radius: 50%;
            transform: translateX(-50%);
            background: var(--cream);
        }

        .kicker {
            margin: 10px 0 2px;
            color: var(--deep-pink);
            font: 700 1.9rem/1 var(--hand);
        }

        h1 {
            margin: 0;
            font: 700 clamp(3.8rem, 14vw, 6rem)/0.95 var(--hand);
            color: var(--ink);
        }

        .note {
            margin: 12px auto 0;
            max-width: 330px;
            font-size: 1.05rem;
            line-height: 1.65;
        }

        .ribbon-button {
            margin-top: 20px;
            min-height: 48px;          /* comfy tap size on phones */
            border: 3px solid #fff;
            border-radius: 999px;
            padding: 12px 26px;
            cursor: pointer;
            white-space: nowrap;
            color: #fff;
            font: 800 1.05rem/1 var(--soft);
            background: var(--deep-pink);
            box-shadow: 0 10px 24px rgba(240, 106, 155, 0.35);
            animation: wiggle 2.4s ease-in-out infinite;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .ribbon-button:active { transform: scale(0.96); }

        @media (hover: hover) {
            .ribbon-button:hover { background: #e85a8f; }
        }

        /* Opening animation */
        .cover-card.opening .ribbon-band.vertical {
            transform: translateX(-50%) translateY(-112%) rotate(-5deg);
            opacity: 0;
        }

        .cover-card.opening .ribbon-band.horizontal {
            transform: translateX(112%) rotate(4deg);
            opacity: 0;
        }

        .cover-card.opening .bow {
            transform: translate(-50%, -50%) translateY(-240px) rotate(18deg) scale(calc(var(--bow-scale) * 0.7));
            opacity: 0;
        }

        .cover-card.opening .gift-tag { transform: translateY(-14px) rotate(-2deg); }
        .cover-card.opening .ribbon-button { animation: none; }

        .cover-card.opening {
            animation: openCard 950ms cubic-bezier(.2,.8,.2,1) 250ms forwards;
        }

        .tiny-stars span {
            position: absolute;
            z-index: 3;
            width: 16px;
            height: 16px;
            background: #ffc94d;
            clip-path: polygon(50% 0, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%);
            animation: twinkle 2s ease-in-out infinite;
        }

        .tiny-stars span:nth-child(1) { left: 12%; top: 26px; }
        .tiny-stars span:nth-child(2) { right: 14%; top: 34px; animation-delay: -0.6s; }
        .tiny-stars span:nth-child(3) { left: 16%; bottom: 22px; animation-delay: -1.2s; }

        /* ---------- Countdown (before the opening date) ---------- */
        .countdown {
            margin: 18px 0 6px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .countdown div {
            padding: 12px 4px 10px;
            border: 3px solid #fff;
            border-radius: 18px;
            background: #ffe3ee;
            box-shadow: 0 8px 18px rgba(240, 106, 155, 0.18);
        }

        .countdown span {
            display: block;
            color: var(--deep-pink);
            font: 800 clamp(1.4rem, 6vw, 2rem)/1 var(--soft);
            font-variant-numeric: tabular-nums;
        }

        .countdown small {
            display: block;
            margin-top: 4px;
            font: 600 1.2rem/1 var(--hand);
        }

        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(26px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes cuteBounce {
            0%, 100% { translate: 0 0; }
            50% { translate: 0 -8px; }
        }

        @keyframes openCard {
            to { opacity: 0; transform: translateY(-20px) scale(0.95) rotate(-2deg); }
        }

        @keyframes floatHeart {
            0%, 100% { transform: translateY(0) rotate(45deg) scale(1); }
            50% { transform: translateY(-22px) rotate(45deg) scale(1.1); }
        }

        @keyframes sparkleMove {
            to { background-position: 90px 90px, -140px 140px; }
        }

        @keyframes twinkle {
            50% { transform: rotate(30deg) scale(0.7); opacity: 0.5; }
        }

        @keyframes wiggle {
            0%, 80%, 100% { transform: rotate(0); }
            85% { transform: rotate(-4deg); }
            90% { transform: rotate(4deg); }
            95% { transform: rotate(-2deg); }
        }

        /* ---------- Desktop: a bigger present ---------- */
        @media (min-width: 1024px) {
            :root {
                --card-width: 620px;
                --band: 90px;
                --band-top: 84px;
                --bow-scale: 1.1;
                --tag-top: 196px;
            }

            .gift-tag { padding: 30px 32px 28px; }
            .note { font-size: 1.12rem; }
        }

        /* ---------- Phones ---------- */
        @media (max-width: 600px) {
            :root {
                --band: 60px;
                --band-top: 58px;
                --bow-scale: 0.8;
                --tag-top: 140px;
            }

            .cover-card { padding-left: 16px; padding-right: 16px; border-radius: 30px; }
            .gift-tag { padding: 24px 16px 20px; }
            .heart { display: none; }      /* no room beside the card */
        }

        @media (max-width: 360px) {
            :root { --tag-top: 128px; --bow-scale: 0.7; }
            .kicker { font-size: 1.6rem; }
            .note { font-size: 0.98rem; }
        }

        /* ---------- Phone turned sideways (short screen) ---------- */
        @media (max-height: 560px) and (orientation: landscape) {
            :root {
                --card-width: 620px;
                --band: 44px;
                --band-top: 22px;
                --bow-scale: 0.55;
                --tag-top: 74px;
            }

            .cover-card { padding-bottom: 18px; }
            .gift-tag { padding: 18px 20px 16px; }
            .kicker { font-size: 1.5rem; }
            h1 { font-size: 3.2rem; }
            .note { margin-top: 6px; font-size: 0.95rem; line-height: 1.5; }
            .ribbon-button { margin-top: 12px; }
            .heart { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: 1ms !important; }
        }
    </style>
</head>
<body>
    <div class="sparkles" aria-hidden="true"></div>

    <main class="stage">
        <span class="heart one" aria-hidden="true"></span>
        <span class="heart two" aria-hidden="true"></span>
        <span class="heart three" aria-hidden="true"></span>

        <?php if ($locked): ?>
        <section class="cover-card waiting" aria-label="Countdown to your surprise">
            <div class="tiny-stars" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </div>

            <span class="ribbon-band vertical" aria-hidden="true"></span>
            <span class="ribbon-band horizontal" aria-hidden="true"></span>
            <span class="bow" aria-hidden="true"><span class="knot"></span></span>

            <div class="gift-tag">
                <p class="kicker">for <?= e($friendName) ?> ♡</p>
                <h1>not yet!</h1>
                <p class="note">your surprise opens in…</p>
                <div class="countdown" id="countdown" data-seconds="<?= (int) $secondsLeft ?>" role="timer">
                    <div><span id="cdDays">0</span><small>days</small></div>
                    <div><span id="cdHours">0</span><small>hours</small></div>
                    <div><span id="cdMinutes">0</span><small>mins</small></div>
                    <div><span id="cdSeconds">0</span><small>secs</small></div>
                </div>
                <p class="note">no peeking ♡ come back then!</p>
            </div>
        </section>
    </main>

    <script>
        // Counts down using the server's time, so a wrong clock on her phone doesn't matter.
        const countdown = document.getElementById('countdown');
        const endsAt = Date.now() + Number(countdown.dataset.seconds) * 1000;
        const parts = {
            days: document.getElementById('cdDays'),
            hours: document.getElementById('cdHours'),
            minutes: document.getElementById('cdMinutes'),
            seconds: document.getElementById('cdSeconds')
        };

        function tick() {
            const left = Math.max(0, Math.round((endsAt - Date.now()) / 1000));
            parts.days.textContent = Math.floor(left / 86400);
            parts.hours.textContent = String(Math.floor(left % 86400 / 3600)).padStart(2, '0');
            parts.minutes.textContent = String(Math.floor(left % 3600 / 60)).padStart(2, '0');
            parts.seconds.textContent = String(left % 60).padStart(2, '0');

            if (left === 0) {
                window.setTimeout(() => window.location.reload(), 1200);
                return;
            }

            window.setTimeout(tick, 1000);
        }

        tick();
    </script>
</body>
</html>
<?php
        exit;
        endif;
?>
        <section class="cover-card" id="coverCard" aria-label="Birthday present">
            <div class="tiny-stars" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </div>

            <span class="ribbon-band vertical" aria-hidden="true"></span>
            <span class="ribbon-band horizontal" aria-hidden="true"></span>
            <span class="bow" aria-hidden="true"><span class="knot"></span></span>

            <div class="gift-tag">
                <p class="kicker">for <?= e($friendName) ?> ♡</p>
                <h1>open me</h1>
                <p class="note"><?= e($coverNote) ?></p>
                <button type="button" class="ribbon-button" id="ribbonButton">pull the ribbon ♡</button>
            </div>
        </section>
    </main>

    <script>
        const card = document.getElementById('coverCard');
        const ribbonButton = document.getElementById('ribbonButton');

        ribbonButton.addEventListener('click', () => {
            ribbonButton.disabled = true;
            ribbonButton.textContent = 'unwrapping…';
            card.classList.add('opening');

            // The ribbon tap counts as permission to play sound.
            if (window.birthdayMusicStart) window.birthdayMusicStart();

            window.setTimeout(() => {
                window.location.href = 'slideshow.php';
            }, 1200);
        });
    </script>
    <?= birthday_music_player($config) ?>
</body>
</html>
