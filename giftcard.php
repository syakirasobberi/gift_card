<?php
require __DIR__ . '/config.php';
$config = birthday_load_config();
$friendName = $config['friendName'];
$senderName = $config['senderName'];
$birthdayLine = $config['birthdayLine'];
$secretNote = $config['secretNote'];
$wishes = $config['wishes'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Birthday Gift Card for <?= e($friendName) ?></title>
    <style>
        :root {
            --ink: #2f1736;
            --rose: #ff5f9e;
            --peach: #ffbd78;
            --violet: #8a64ff;
            --mint: #91f5cf;
            --blue: #7cdaff;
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
                radial-gradient(circle at 10% 20%, rgba(255,255,255,0.85) 0 4px, transparent 5px),
                radial-gradient(circle at 84% 18%, rgba(255,255,255,0.75) 0 5px, transparent 6px),
                linear-gradient(135deg, #381468, #ba55b5 48%, #ff9d81);
        }

        .stage {
            position: relative;
            width: min(1040px, calc(100vw - 28px));
            padding: 34px 0;
            display: grid;
            place-items: center;
        }

        .balloon {
            position: absolute;
            width: 70px;
            height: 92px;
            border-radius: 54% 54% 48% 48%;
            background: linear-gradient(145deg, #fff, var(--rose) 35%, #d82f78);
            box-shadow: inset -12px -18px 26px rgba(0,0,0,0.12);
            animation: float 5.5s ease-in-out infinite;
        }

        .balloon::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: -88px;
            width: 1px;
            height: 94px;
            background: rgba(255,255,255,0.72);
        }

        .balloon.one { left: 2%; top: 17%; }
        .balloon.two { right: 4%; top: 12%; background: linear-gradient(145deg, #fff, var(--blue) 35%, #348be9); animation-delay: -1.4s; }
        .balloon.three { left: 8%; bottom: 15%; background: linear-gradient(145deg, #fff, var(--peach) 35%, #ef7145); animation-delay: -2.2s; }

        .card {
            position: relative;
            z-index: 2;
            width: min(920px, 100%);
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.52);
            border-radius: 36px;
            background: rgba(255,248,241,0.94);
            box-shadow: 0 32px 88px rgba(39,18,54,0.3);
            animation: cardArrive 850ms cubic-bezier(.2,.8,.2,1) both;
        }

        .gift-side {
            position: relative;
            min-height: 620px;
            padding: 38px 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            color: white;
            background:
                linear-gradient(90deg, transparent 45%, rgba(255,255,255,0.24) 45% 55%, transparent 55%),
                linear-gradient(0deg, transparent 46%, rgba(255,255,255,0.25) 46% 56%, transparent 56%),
                linear-gradient(145deg, #ff4f95, #8a64ff 62%, #2ed3ff);
        }

        .gift-side::after {
            content: '';
            position: absolute;
            right: -70px;
            bottom: -85px;
            width: 230px;
            height: 230px;
            border-radius: 45% 55% 50% 50%;
            background: rgba(145,245,207,0.22);
            animation: pulse 3s ease-in-out infinite;
        }

        .tag {
            position: relative;
            z-index: 1;
            align-self: flex-start;
            padding: 12px 18px;
            border: 1px solid rgba(255,255,255,0.45);
            border-radius: 999px;
            background: rgba(255,255,255,0.16);
            font: 800 0.78rem/1 Arial, sans-serif;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        h1 {
            position: relative;
            z-index: 1;
            margin: 0;
            font-size: clamp(3rem, 8vw, 6rem);
            line-height: 0.86;
            letter-spacing: -0.07em;
        }

        .sparkle-row {
            position: relative;
            z-index: 1;
            font: 800 0.85rem/1 Arial, sans-serif;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .message-side {
            padding: 42px;
            display: flex;
            flex-direction: column;
            gap: 24px;
            background:
                linear-gradient(135deg, rgba(255,255,255,0.9), rgba(255,247,239,0.96)),
                repeating-linear-gradient(-14deg, rgba(138,100,255,0.08) 0 1px, transparent 1px 18px);
        }

        .photo-frame {
            min-height: 188px;
            border: 2px dashed rgba(138,100,255,0.28);
            border-radius: 28px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, rgba(255,95,158,0.08), rgba(124,218,255,0.15));
        }

        .empty-image {
            width: min(310px, 82%);
            min-height: 112px;
            display: grid;
            place-items: center;
            border-radius: 22px;
            color: rgba(47,23,54,0.5);
            font: 800 0.76rem/1.5 Arial, sans-serif;
            letter-spacing: 0.14em;
            text-align: center;
            text-transform: uppercase;
            background: rgba(255,255,255,0.58);
        }

        .letter {
            position: relative;
            padding: 28px;
            border-radius: 28px;
            background: white;
            box-shadow: 0 18px 40px rgba(47,23,54,0.09);
        }

        .dear {
            margin: 0 0 10px;
            color: var(--violet);
            font: 900 0.8rem/1 Arial, sans-serif;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        h2 {
            margin: 0;
            font-size: clamp(1.9rem, 4vw, 3.2rem);
            line-height: 0.95;
            letter-spacing: -0.055em;
        }

        .typed {
            min-height: 76px;
            margin: 18px 0 0;
            font-size: 1.09rem;
            line-height: 1.7;
        }

        .wish-list {
            margin: 0;
            padding: 0;
            display: grid;
            gap: 12px;
            list-style: none;
            font-size: 0.99rem;
            line-height: 1.55;
        }

        .wish-list li {
            padding: 14px 16px;
            border-left: 5px solid var(--rose);
            border-radius: 16px;
            background: rgba(255,95,158,0.08);
            animation: slideIn 520ms ease both;
        }

        .wish-list li:nth-child(2) { animation-delay: 150ms; }
        .wish-list li:nth-child(3) { animation-delay: 300ms; }

        .secret-note p {
            margin: 0;
            padding: 16px 18px;
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(145,245,207,0.3), rgba(124,218,255,0.22));
            line-height: 1.6;
        }

        .signature {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .signature strong { color: var(--rose); }

        button,
        .back-link {
            border: 0;
            border-radius: 999px;
            padding: 14px 20px;
            cursor: pointer;
            color: white;
            font: 800 0.8rem/1 Arial, sans-serif;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            text-decoration: none;
            background: linear-gradient(135deg, var(--rose), var(--violet));
            box-shadow: 0 12px 24px rgba(138,100,255,0.24);
            transition: transform 180ms ease;
        }

        button:hover,
        .back-link:hover { transform: translateY(-3px); }

        .actions { display: flex; gap: 12px; flex-wrap: wrap; }

        #confettiCanvas {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 5;
        }

        @keyframes cardArrive {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(-3deg); }
            50% { transform: translateY(-28px) rotate(4deg); }
        }

        @keyframes pulse {
            50% { transform: scale(1.12); opacity: 0.78; }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(16px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @media (max-width: 820px) {
            .card { grid-template-columns: 1fr; }
            .gift-side { min-height: 340px; }
            .message-side { padding: 26px; }
            .balloon { opacity: 0.45; }
        }
    </style>
</head>
<body>
    <canvas id="confettiCanvas" aria-hidden="true"></canvas>

    <main class="stage">
        <div class="balloon one" aria-hidden="true"></div>
        <div class="balloon two" aria-hidden="true"></div>
        <div class="balloon three" aria-hidden="true"></div>

        <section class="card" aria-label="Birthday gift card">
            <div class="gift-side">
                <div class="tag">For <?= e($friendName) ?></div>
                <h1>Happy Birthday</h1>
                <div class="sparkle-row">Your surprise is open</div>
            </div>

            <div class="message-side">
                <div class="photo-frame">
                    <!-- Image area intentionally left empty. Add an <img> tag here later if you want a photo. -->
                    <div class="empty-image">Image space intentionally empty</div>
                </div>

                <article class="letter">
                    <p class="dear">Dear <?= e($friendName) ?>,</p>
                    <h2>You make life feel warmer.</h2>
                    <p class="typed" id="typedMessage" data-message="<?= e($birthdayLine) ?>"></p>

                    <ul class="wish-list">
                        <?php foreach ($wishes as $wish): ?>
                            <li><?= e($wish) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>

                <div class="secret-note">
                    <p><?= e($secretNote) ?></p>
                </div>

                <div class="signature">
                    <span>With love, <strong><?= e($senderName) ?></strong></span>
                    <div class="actions">
                        <button type="button" id="confettiButton">Confetti</button>
                        <a class="back-link" href="index.php">Open Again</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        const typedMessage = document.getElementById('typedMessage');
        const confettiButton = document.getElementById('confettiButton');
        const canvas = document.getElementById('confettiCanvas');
        const ctx = canvas.getContext('2d');
        const colors = ['#ff5f9e', '#ffbd78', '#8a64ff', '#91f5cf', '#7cdaff', '#ffffff'];
        let confetti = [];

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }

        function typeMessage() {
            const message = typedMessage.dataset.message;
            let index = 0;
            typedMessage.textContent = '';

            const timer = window.setInterval(() => {
                typedMessage.textContent += message.charAt(index);
                index += 1;

                if (index >= message.length) {
                    window.clearInterval(timer);
                }
            }, 34);
        }

        function makeConfetti(amount = 170) {
            for (let i = 0; i < amount; i += 1) {
                confetti.push({
                    x: Math.random() * canvas.width,
                    y: -20 - Math.random() * canvas.height * 0.5,
                    size: 6 + Math.random() * 10,
                    speed: 2 + Math.random() * 5,
                    drift: -2 + Math.random() * 4,
                    spin: Math.random() * Math.PI,
                    spinSpeed: -0.18 + Math.random() * 0.36,
                    color: colors[Math.floor(Math.random() * colors.length)]
                });
            }
        }

        function drawConfetti() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            confetti = confetti.filter(piece => piece.y < canvas.height + 30);

            confetti.forEach(piece => {
                piece.y += piece.speed;
                piece.x += piece.drift;
                piece.spin += piece.spinSpeed;

                ctx.save();
                ctx.translate(piece.x, piece.y);
                ctx.rotate(piece.spin);
                ctx.fillStyle = piece.color;
                ctx.fillRect(-piece.size / 2, -piece.size / 2, piece.size, piece.size * 0.55);
                ctx.restore();
            });

            requestAnimationFrame(drawConfetti);
        }

        resizeCanvas();
        drawConfetti();
        typeMessage();
        makeConfetti(220);

        confettiButton.addEventListener('click', () => makeConfetti(150));
        window.addEventListener('resize', resizeCanvas);
    </script>
</body>
</html>
