<?php
require __DIR__ . '/config.php';
$config = birthday_load_config();
$friendName = $config['friendName'];
$senderName = $config['senderName'];
$birthdayLine = $config['birthdayLine'];
$secretNote = $config['secretNote'];
$wishes = $config['wishes'];

if (birthday_is_locked($config)) {
    header('Location: index.php'); // no peeking before the opening date
    exit;
}

// Use the first uploaded photo on the card; if none exist, the photo is simply left out.
$cardPhoto = null;
foreach ($config['photos'] as $photo) {
    if (!empty($photo['src']) && is_file(__DIR__ . '/' . $photo['src'])) {
        $cardPhoto = $photo;
        break;
    }
}

// The present at the end ("one more thing…"). Her earlier choices are shown again if she comes back.
$giftStyle = $config['giftItems'] ? $config['giftStyle'] : 'off';
$giftItems = $config['giftItems'];
$giftPhoto = ($config['giftPhoto'] !== '' && is_file(__DIR__ . '/' . $config['giftPhoto'])) ? $config['giftPhoto'] : '';
$responses = birthday_load_responses();
$isPreview = birthday_viewer_is_admin();
$scratched = $responses['scratchedAt'] !== null;
$pick = $responses['pick'];
$boxCount = $pick !== null ? count($pick['order']) : count($giftItems);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffdbe9">
    <meta name="robots" content="noindex, nofollow">
    <title>Happy birthday, <?= e($friendName) ?> ♡</title>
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
            --butter: #fff3b8;
            --hand: 'Caveat', 'Segoe Print', 'Comic Sans MS', cursive;
            --soft: 'Nunito', 'Segoe UI', sans-serif;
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
                radial-gradient(circle at 10% 20%, rgba(255,255,255,0.9) 0 4px, transparent 5px),
                radial-gradient(circle at 84% 18%, rgba(255,255,255,0.8) 0 5px, transparent 6px),
                linear-gradient(160deg, #ffd3e4 0%, #ffe8d8 50%, #e9ddff 100%);
        }

        .stage {
            position: relative;
            width: min(1000px, calc(100vw - 28px));
            padding: max(24px, env(safe-area-inset-top)) 0 max(24px, env(safe-area-inset-bottom));
            display: grid;
            place-items: center;
        }

        .balloon {
            position: absolute;
            width: 64px;
            height: 82px;
            border-radius: 54% 54% 48% 48%;
            background: radial-gradient(circle at 32% 28%, #fff 0 8%, var(--pink) 40%, #f37aa6);
            animation: float 6s ease-in-out infinite;
        }

        .balloon::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: -86px;
            width: 1px;
            height: 90px;
            background: rgba(150,100,130,0.35);
        }

        .balloon.one { left: 2%; top: 14%; }
        .balloon.two { right: 3%; top: 10%; background: radial-gradient(circle at 32% 28%, #fff 0 8%, var(--lilac) 40%, #b9a0f5); animation-delay: -1.6s; }
        .balloon.three { left: 7%; bottom: 14%; background: radial-gradient(circle at 32% 28%, #fff 0 8%, var(--peach) 40%, #f5ad7a); animation-delay: -3s; }

        .card {
            position: relative;
            z-index: 2;
            width: min(900px, 100%);
            display: grid;
            grid-template-columns: 0.85fr 1.15fr;
            overflow: hidden;
            border: 3px solid #fff;
            border-radius: 36px;
            background: var(--cream);
            box-shadow: 0 26px 70px rgba(190, 100, 140, 0.3);
            animation: cardArrive 850ms cubic-bezier(.2,.8,.2,1) both;
        }

        .gift-side {
            position: relative;
            padding: 36px 30px;
            overflow: hidden;
            color: #fff;
            background:
                radial-gradient(circle, rgba(255,255,255,0.35) 0 3px, transparent 4px) 0 0 / 30px 30px,
                linear-gradient(160deg, #ff9cc2, #ffb3cf 55%, #ffcfa8);
        }

        .gift-side::after {
            content: '';
            position: absolute;
            right: -60px;
            bottom: -70px;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255,255,255,0.22);
            animation: pulse 3.5s ease-in-out infinite;
        }

        .gift-inner {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 22px;
        }

        .tag {
            position: relative;
            z-index: 1;
            padding: 6px 18px 8px;
            border-radius: 999px;
            color: var(--deep-pink);
            background: #fff;
            font: 700 1.6rem/1 var(--hand);
            transform: rotate(-3deg);
            box-shadow: 0 6px 14px rgba(200, 80, 130, 0.18);
        }

        h1 {
            position: relative;
            z-index: 1;
            margin: 0;
            font: 700 clamp(4rem, 10vw, 6.4rem)/0.85 var(--hand);
            text-shadow: 0 4px 0 rgba(240, 106, 155, 0.35);
        }

        .sparkle-row {
            position: relative;
            z-index: 1;
            font: 600 1.6rem/1.2 var(--hand);
        }

        .message-side {
            padding: 38px 40px;
            display: flex;
            flex-direction: column;
            gap: 26px;
        }

        .card-photo {
            position: relative;
            align-self: center;
            width: min(260px, 80%);
            padding: 12px 12px 8px;
            border-radius: 4px;
            background: #fff;
            box-shadow: 0 14px 30px rgba(120, 60, 100, 0.18);
            transform: rotate(-3deg);
        }

        .card-photo::before {
            content: '';
            position: absolute;
            top: -14px;
            left: 50%;
            width: 100px;
            height: 28px;
            transform: translateX(-50%) rotate(3deg);
            background:
                repeating-linear-gradient(45deg, rgba(255,255,255,0.45) 0 6px, transparent 6px 12px),
                rgba(201,242,225,0.9);
        }

        .card-photo img {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            display: block;
        }

        .card-photo p {
            margin: 8px 0 0;
            text-align: center;
            font: 600 1.4rem/1.1 var(--hand);
        }

        .letter {
            position: relative;
            padding: 26px 28px 28px 44px;
            border-radius: 10px;
            background:
                linear-gradient(90deg, transparent 30px, rgba(255,143,184,0.45) 30px 32px, transparent 32px),
                radial-gradient(circle, rgba(180,160,220,0.18) 0 1.5px, transparent 2px) 0 0 / 20px 20px,
                #fff;
            box-shadow: 0 12px 30px rgba(150, 80, 120, 0.1);
        }

        .dear {
            margin: 0 0 4px;
            color: var(--deep-pink);
            font: 700 2rem/1 var(--hand);
        }

        h2 {
            margin: 0;
            font: 700 clamp(2.2rem, 4.5vw, 2.9rem)/1.05 var(--hand);
        }

        .typed {
            min-height: 68px;
            margin: 14px 0 6px;
            font-size: 1.06rem;
            line-height: 1.7;
        }

        .wish-list {
            margin: 0;
            padding: 0;
            display: grid;
            gap: 10px;
            list-style: none;
            font-size: 1rem;
            line-height: 1.6;
        }

        .wish-list li {
            position: relative;
            padding-left: 28px;
            animation: popIn 520ms ease both;
        }

        .wish-list li::before {
            content: '♡';
            position: absolute;
            left: 0;
            top: -1px;
            color: var(--deep-pink);
            font-weight: 800;
            font-size: 1.15rem;
        }

        .wish-list li:nth-child(2) { animation-delay: 200ms; }
        .wish-list li:nth-child(3) { animation-delay: 400ms; }
        .wish-list li:nth-child(4) { animation-delay: 600ms; }

        .secret-note {
            position: relative;
            align-self: flex-end;
            width: min(360px, 100%);
            padding: 22px 22px 18px;
            background: var(--butter);
            box-shadow: 0 10px 22px rgba(160, 130, 60, 0.16);
            transform: rotate(1.8deg);
        }

        .secret-note::before {
            content: '';
            position: absolute;
            top: -12px;
            left: 50%;
            width: 80px;
            height: 24px;
            transform: translateX(-50%) rotate(-4deg);
            background: rgba(255,170,200,0.7);
        }

        .secret-note p {
            margin: 0;
            font: 500 1.45rem/1.25 var(--hand);
        }

        .secret-note strong {
            color: var(--deep-pink);
        }

        .signature {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .sign-off {
            font: 500 1.6rem/1 var(--hand);
        }

        .sign-off strong {
            display: block;
            margin-top: 4px;
            color: var(--deep-pink);
            font-size: 2.4rem;
            font-weight: 700;
        }

        .actions { display: flex; gap: 10px; flex-wrap: wrap; }

        button,
        .back-link {
            min-height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #fff;
            border-radius: 999px;
            padding: 11px 20px;
            cursor: pointer;
            font: 800 0.98rem/1 var(--soft);
            text-decoration: none;
            transition: transform 180ms ease;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        button:active,
        .back-link:active { transform: scale(0.96); }

        button {
            color: #fff;
            background: var(--deep-pink);
            box-shadow: 0 10px 22px rgba(240, 106, 155, 0.3);
        }

        .back-link {
            color: var(--deep-pink);
            background: #ffe3ee;
        }

        @media (hover: hover) {
            button:hover,
            .back-link:hover { transform: translateY(-2px) rotate(-1deg); }
        }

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
            50% { transform: translateY(-26px) rotate(4deg); }
        }

        @keyframes pulse {
            50% { transform: scale(1.1); opacity: 0.7; }
        }

        @keyframes popIn {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ---------- Present + reply (below the card) ---------- */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0 0 0 0);
            white-space: nowrap;
        }

        .preview-note {
            position: relative;
            z-index: 2;
            margin: 26px 0 0;
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 0.86rem;
            font-weight: 700;
            text-align: center;
            background: rgba(255, 255, 255, 0.75);
        }

        .panel {
            position: relative;
            z-index: 2;
            width: min(760px, 100%);
            margin-top: 28px;
            padding: 34px 30px 32px;
            border: 3px solid #fff;
            border-radius: 32px;
            text-align: center;
            background: var(--cream);
            box-shadow: 0 20px 50px rgba(190, 100, 140, 0.22);
            scroll-margin-top: 20px;
        }

        .panel h2 { margin: 2px 0 10px; }

        .kicker {
            margin: 0;
            color: var(--deep-pink);
            font: 700 1.7rem/1 var(--hand);
        }

        .hint {
            margin: 0 0 18px;
            font: 600 1.35rem/1.2 var(--hand);
            opacity: 0.8;
        }

        .soft-button {
            margin-top: 16px;
            color: var(--deep-pink);
            background: #ffe3ee;
            box-shadow: none;
        }

        /* scratch card */
        .scratch {
            position: relative;
            width: min(420px, 100%);
            margin: 8px auto 18px;
            overflow: hidden;
            border: 3px dashed var(--pink);
            border-radius: 24px;
            background: #fff;
            box-shadow: 0 14px 30px rgba(150, 80, 120, 0.14);
        }

        .scratch-prize {
            min-height: 240px;
            padding: 26px 20px;
            display: grid;
            place-items: center;
            align-content: center;
            gap: 8px;
            background:
                radial-gradient(circle, rgba(255,143,184,0.25) 0 1.5px, transparent 2px) 0 0 / 18px 18px,
                var(--butter);
        }

        .scratch-prize img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border: 6px solid #fff;
            border-radius: 6px;
            box-shadow: 0 8px 18px rgba(120, 60, 100, 0.16);
            transform: rotate(-3deg);
        }

        .prize-label { margin: 0; font: 600 1.4rem/1 var(--hand); }

        .prize-text {
            margin: 0;
            color: var(--deep-pink);
            font: 700 clamp(2rem, 6vw, 2.7rem)/1.05 var(--hand);
        }

        .scratch.is-revealed .scratch-prize > * { animation: popIn 520ms ease both; }

        .scratch-cover {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            cursor: grab;
            touch-action: none;   /* rubbing shouldn't scroll the page */
            transition: opacity 700ms ease;
        }

        .scratch-cover.is-gone { opacity: 0; pointer-events: none; }

        /* pick a box */
        .boxes {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px 22px;
            padding-top: 18px;
        }

        .box {
            all: unset;
            box-sizing: border-box;
            position: relative;
            --body-w: 96px;
            --body-h: 80px;
            width: 120px;
            padding-top: 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
            --c1: #ffb3cf;
            --c2: #fff3b8;
            animation: boxBob 2.8s ease-in-out infinite;
        }

        .box:nth-child(3n + 2) { --c1: #d9c6ff; --c2: #ff8fb8; animation-delay: -0.9s; }
        .box:nth-child(3n) { --c1: #c9f2e1; --c2: #ffcfa8; animation-delay: -1.8s; }
        .box:focus-visible { outline: 3px solid var(--deep-pink); outline-offset: 6px; border-radius: 14px; }
        .box:disabled { cursor: default; animation: none; }

        .box-body {
            width: var(--body-w);
            height: var(--body-h);
            border-radius: 6px 6px 12px 12px;
            background: linear-gradient(90deg, transparent calc(50% - 8px), var(--c2) calc(50% - 8px) calc(50% + 8px), transparent calc(50% + 8px)), var(--c1);
            box-shadow: 0 10px 18px rgba(150, 80, 120, 0.18);
        }

        .box-lid {
            position: absolute;
            top: 24px;
            left: 50%;
            z-index: 1;
            width: calc(var(--body-w) + 12px);
            height: 26px;
            margin-left: calc(var(--body-w) / -2 - 6px);
            border-radius: 7px;
            background: linear-gradient(90deg, transparent calc(50% - 8px), var(--c2) calc(50% - 8px) calc(50% + 8px), transparent calc(50% + 8px)), var(--c1);
            box-shadow: 0 4px 0 rgba(120, 60, 100, 0.08);
            transition: transform 600ms cubic-bezier(.3, 1.6, .5, 1);
        }

        .box-lid::before,
        .box-lid::after {
            content: '';
            position: absolute;
            bottom: calc(100% - 3px);
            width: 18px;
            height: 13px;
            border: 5px solid var(--c2);
            border-radius: 50%;
        }

        .box-lid::before { left: calc(50% - 25px); transform: rotate(-18deg); }
        .box-lid::after { left: calc(50% - 3px); transform: rotate(18deg); }

        .box-label {
            min-height: 1.2em;
            max-width: 140px;
            margin-top: 12px;
            font: 700 1.35rem/1.1 var(--hand);
            text-align: center;
        }

        .box.is-open .box-lid { transform: translate(-6px, -30px) rotate(-18deg); }
        .box.is-open .box-label { color: var(--deep-pink); font-size: 1.6rem; animation: popIn 520ms ease both; }
        .box.is-done:not(.is-open) { opacity: 0.5; }
        .box.is-done:not(.is-open) .box-label { font-size: 1.15rem; }

        @media (hover: hover) {
            .box:not(:disabled):hover { animation: wiggle 500ms ease-in-out; }
        }

        .pick-result {
            min-height: 1.2em;
            margin: 20px 0 0;
            font: 700 1.9rem/1.15 var(--hand);
        }

        .pick-result:empty { display: none; }
        .pick-result strong { color: var(--deep-pink); }

        /* coupons */
        .coupons {
            margin: 0;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            list-style: none;
            text-align: left;
        }

        .coupon {
            --paper: #fff;
            position: relative;
            padding: 18px 26px 16px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            border: 2px dashed var(--pink);
            border-radius: 14px;
            background:
                radial-gradient(circle at 0 50%, var(--cream) 0 11px, transparent 12px),
                radial-gradient(circle at 100% 50%, var(--cream) 0 11px, transparent 12px),
                var(--paper);
            box-shadow: 0 8px 18px rgba(150, 80, 120, 0.1);
        }

        .coupon:nth-child(4n + 2) { --paper: #fff8dc; }
        .coupon:nth-child(4n + 3) { --paper: #f4eeff; }
        .coupon:nth-child(4n) { --paper: #eefbf5; }

        .coupon-kicker {
            color: var(--deep-pink);
            font: 800 0.72rem/1 var(--soft);
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .coupon-text { margin: 0; font: 700 1.65rem/1.1 var(--hand); }
        .coupon.is-used .coupon-text { opacity: 0.6; }

        .coupon-use {
            min-height: 42px;
            margin-top: 4px;
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        .coupon-use.is-armed {
            color: var(--deep-pink);
            background: #fff;
            border-color: var(--deep-pink);
        }

        .coupon-stamp {
            margin-top: 4px;
            padding: 6px 12px 5px;
            border: 3px solid var(--deep-pink);
            border-radius: 10px;
            color: var(--deep-pink);
            font: 700 1.4rem/1 var(--hand);
            transform: rotate(-5deg);
            animation: stamp 380ms cubic-bezier(.3, 1.6, .5, 1) both;
        }

        .coupon-stamp small {
            display: block;
            margin-top: 3px;
            font: 700 0.68rem/1.2 var(--soft);
        }

        /* reply */
        .reply textarea {
            width: 100%;
            min-height: 140px;
            padding: 14px 18px;
            border: 2px solid #ffd3e4;
            border-radius: 18px;
            color: var(--ink);
            font: 500 1.5rem/1.3 var(--hand);   /* 16px+ so phones don't zoom in */
            background:
                radial-gradient(circle, rgba(180,160,220,0.18) 0 1.5px, transparent 2px) 0 0 / 20px 20px,
                #fff;
            resize: vertical;
        }

        .reply textarea:focus { outline: none; border-color: var(--deep-pink); }

        .reply-row {
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .reply-count { font-size: 0.85rem; opacity: 0.6; }
        .reply button:disabled { opacity: 0.6; cursor: wait; }

        .reply-status:empty { margin: 0; }

        .reply-status {
            margin: 12px 0 0;
            color: var(--deep-pink);
            font: 700 1.45rem/1.2 var(--hand);
        }

        @keyframes boxBob {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        @keyframes wiggle {
            25% { transform: rotate(-6deg); }
            75% { transform: rotate(6deg); }
        }

        @keyframes stamp {
            from { opacity: 0; transform: scale(1.8) rotate(-5deg); }
            to { opacity: 1; transform: scale(1) rotate(-5deg); }
        }

        @media (prefers-reduced-motion: no-preference) {
            html { scroll-behavior: smooth; }
        }

        /* ---------- Phones & tablets: one column, pink banner on top ---------- */
        @media (max-width: 1023px) {
            .card { grid-template-columns: 1fr; max-width: 680px; }
            .gift-side { padding: 30px 26px 34px; }
            .gift-inner { gap: 16px; }
            .message-side { padding: 30px 26px; }
            .secret-note { align-self: center; }
            .balloon { display: none; }   /* no room beside the card */
        }

        @media (max-width: 600px) {
            .stage { width: calc(100vw - 20px); }
            .card { border-radius: 28px; }
            .gift-side { padding: 26px 20px 30px; }
            .message-side { padding: 26px 16px 24px; gap: 24px; }
            .letter { padding: 22px 18px 22px 36px; }
            .letter { background-position: -6px 0, 0 0, 0 0; }
            .typed { min-height: 0; }
            .balloon { display: none; }

            /* signature centred, buttons side by side and full width */
            .signature { flex-direction: column; align-items: stretch; text-align: center; }
            .actions { width: 100%; }
            .actions > * { flex: 1 1 0; white-space: nowrap; }
            .actions > .present-link { flex-basis: 100%; }

            .panel { margin-top: 20px; padding: 26px 16px 24px; border-radius: 28px; }
            .boxes { gap: 14px 8px; }
            .box { width: 96px; --body-w: 76px; --body-h: 64px; }
            .box-label { max-width: 100px; font-size: 1.2rem; }
            .box.is-open .box-label { font-size: 1.4rem; }
            .reply-row button { width: 100%; }
            .reply-count { order: 2; width: 100%; text-align: right; }
        }

        /* ---------- Desktop: pink side stays in view, photo + note beside the letter ---------- */
        @media (min-width: 1024px) {
            .stage { width: min(1120px, calc(100vw - 80px)); }
            .card { width: 100%; grid-template-columns: 320px 1fr; }

            /* "clip" instead of "hidden" so the sticky pink side can follow the scroll */
            .card,
            .gift-side { overflow: clip; }

            .gift-inner {
                position: sticky;
                top: 36px;
                gap: 28px;
            }

            h1 { font-size: 5rem; }   /* fits the 320px pink column */

            /* balloons float outside the card, only where there is room */
            .balloon.one { left: -96px; top: 12%; }
            .balloon.two { right: -96px; top: 8%; }
            .balloon.three { left: -80px; bottom: 12%; }

            .message-side {
                display: grid;
                grid-template-columns: 250px 1fr;
                grid-template-areas:
                    "photo  letter"
                    "note   letter"
                    ".      sign";
                align-items: start;
                column-gap: 34px;
                row-gap: 30px;
                padding: 44px 44px 40px;
            }

            .card-photo { grid-area: photo; width: 100%; margin: 14px 0 0 !important; }
            .letter { grid-area: letter; }
            .secret-note { grid-area: note; width: 100%; align-self: start; }
            .signature { grid-area: sign; }
        }

        @media (min-width: 1024px) and (max-width: 1299px) {
            .balloon { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: 1ms !important; }
        }
    </style>
</head>
<body>
    <canvas id="confettiCanvas" aria-hidden="true"></canvas>

    <main class="stage">
        <div class="balloon one" aria-hidden="true"></div>
        <div class="balloon two" aria-hidden="true"></div>
        <div class="balloon three" aria-hidden="true"></div>

        <section class="card" aria-label="Birthday card">
            <div class="gift-side">
                <div class="gift-inner">
                    <div class="tag">for <?= e($friendName) ?> ♡</div>
                    <h1>happy birthday!</h1>
                    <div class="sparkle-row">made with love,<br>just for you ✿</div>
                </div>
            </div>

            <div class="message-side">
                <?php if ($cardPhoto !== null): ?>
                    <figure class="card-photo" style="margin: 10px auto 0;">
                        <img src="<?= e($cardPhoto['src']) ?>" alt="<?= e($cardPhoto['caption']) ?>">
                        <?php if ($cardPhoto['caption'] !== ''): ?>
                            <p><?= e($cardPhoto['caption']) ?></p>
                        <?php endif; ?>
                    </figure>
                <?php endif; ?>

                <article class="letter">
                    <p class="dear">Dear <?= e($friendName) ?>,</p>
                    <h2>you make life feel warmer.</h2>
                    <p class="typed" id="typedMessage" data-message="<?= e($birthdayLine) ?>"><?= e($birthdayLine) ?></p>

                    <?php if ($wishes): ?>
                        <ul class="wish-list">
                            <?php foreach ($wishes as $wish): ?>
                                <li><?= e($wish) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>

                <div class="secret-note">
                    <p><strong>p.s.</strong> <?= e($secretNote) ?></p>
                </div>

                <div class="signature">
                    <span class="sign-off">with love,<strong><?= e($senderName) ?></strong></span>
                    <div class="actions">
                        <?php if ($giftStyle !== 'off'): ?>
                            <a class="back-link present-link" href="#present">one more thing… 🎁</a>
                        <?php else: ?>
                            <a class="back-link present-link" href="#reply">write back ♡</a>
                        <?php endif; ?>
                        <button type="button" id="confettiButton">more confetti ✿</button>
                        <a class="back-link" href="index.php">open it again</a>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($isPreview): ?>
            <p class="preview-note">👀 You're logged in as admin, so taps below aren't saved. Her answers will be.</p>
        <?php endif; ?>

        <?php if ($giftStyle !== 'off'): ?>
            <section class="panel present" id="present" aria-labelledby="presentTitle">
                <p class="kicker">one more thing…</p>
                <h2 id="presentTitle">a little present for you 🎁</h2>

                <?php if ($giftStyle === 'scratch'): ?>
                    <div class="scratch<?= $scratched ? ' is-revealed' : '' ?>" id="scratch">
                        <div class="scratch-prize" id="scratchPrize"<?= $scratched ? '' : ' aria-hidden="true"' ?>>
                            <?php if ($giftPhoto !== ''): ?>
                                <img src="<?= e($giftPhoto) ?>" alt="">
                            <?php endif; ?>
                            <p class="prize-label">your present is…</p>
                            <p class="prize-text"><?= e($giftItems[0]) ?></p>
                        </div>
                        <?php if (!$scratched): ?>
                            <canvas class="scratch-cover" id="scratchCover" aria-hidden="true"></canvas>
                        <?php endif; ?>
                    </div>
                    <?php if (!$scratched): ?>
                        <p class="hint" id="scratchHint">rub the card with your finger to see it ✿</p>
                        <button type="button" class="soft-button" id="scratchSkip">or just tap here to open it</button>
                    <?php endif; ?>

                <?php elseif ($giftStyle === 'pick'): ?>
                    <?php if ($pick === null): ?>
                        <p class="hint" id="pickHint">pick one box. there's something different in each! ✿</p>
                    <?php endif; ?>
                    <div class="boxes" id="boxes">
                        <?php for ($i = 0; $i < $boxCount; $i += 1): ?>
                            <?php $isOpen = $pick !== null && (int) $pick['box'] === $i; ?>
                            <button type="button" class="box<?= $pick !== null ? ' is-done' : '' ?><?= $isOpen ? ' is-open' : '' ?>"
                                    data-box="<?= $i ?>" aria-label="Present box <?= $i + 1 ?>"<?= $pick !== null ? ' disabled' : '' ?>>
                                <span class="box-lid" aria-hidden="true"></span>
                                <span class="box-body" aria-hidden="true"></span>
                                <span class="box-label"><?= $pick !== null ? e($isOpen ? 'yours! ♡' : 'had: ' . $pick['order'][$i]) : '' ?></span>
                            </button>
                        <?php endfor; ?>
                    </div>
                    <p class="pick-result" id="pickResult" role="status"><?php if ($pick !== null): ?>you got: <strong><?= e($pick['order'][(int) $pick['box']]) ?></strong> ♡<?php endif; ?></p>

                <?php else: ?>
                    <p class="hint">a few coupons, just for you. use them whenever you like ✿</p>
                    <ul class="coupons">
                        <?php foreach ($giftItems as $item): ?>
                            <?php $usedAt = $responses['redeemed'][$item] ?? null; ?>
                            <li class="coupon<?= $usedAt !== null ? ' is-used' : '' ?>">
                                <span class="coupon-kicker">coupon ✿ good for</span>
                                <p class="coupon-text"><?= e($item) ?></p>
                                <?php if ($usedAt !== null): ?>
                                    <span class="coupon-stamp">used ♡<small><?= e(birthday_format_time((int) $usedAt, $config)) ?></small></span>
                                <?php else: ?>
                                    <button type="button" class="coupon-use" data-coupon="<?= e($item) ?>">use this coupon</button>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="panel reply" id="reply" aria-labelledby="replyTitle">
            <p class="kicker">your turn ♡</p>
            <h2 id="replyTitle">write something back</h2>
            <form id="replyForm">
                <label class="sr-only" for="replyMessage">Your message to <?= e($senderName) ?></label>
                <textarea id="replyMessage" maxlength="<?= BIRTHDAY_MAX_REPLY_LENGTH ?>" rows="4"
                          placeholder="dear <?= e($senderName) ?>, …"></textarea>
                <div class="reply-row">
                    <span class="reply-count" id="replyCount">0 / <?= BIRTHDAY_MAX_REPLY_LENGTH ?></span>
                    <button type="submit" id="replySend">send to <?= e($senderName) ?> ♡</button>
                </div>
                <p class="reply-status" id="replyStatus" role="status"></p>
            </form>
        </section>
    </main>

    <script>
        const typedMessage = document.getElementById('typedMessage');
        const confettiButton = document.getElementById('confettiButton');
        const canvas = document.getElementById('confettiCanvas');
        const ctx = canvas.getContext('2d');
        const colors = ['#ff8fb8', '#f06a9b', '#ffcfa8', '#d9c6ff', '#c9f2e1', '#fff3b8', '#ffffff'];
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let confetti = [];
        let animating = false;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }

        // Writes the message like someone typing by hand: small random pauses, longer after punctuation.
        function typeMessage() {
            const message = typedMessage.dataset.message;
            let index = 0;
            typedMessage.textContent = '';

            function typeNext() {
                if (index >= message.length) return;
                const char = message.charAt(index);
                typedMessage.textContent += char;
                index += 1;
                const pause = /[.,!?]/.test(char) ? 320 : 28 + Math.random() * 45;
                window.setTimeout(typeNext, pause);
            }

            window.setTimeout(typeNext, 600);
        }

        function makeConfetti(amount) {
            for (let i = 0; i < amount; i += 1) {
                confetti.push({
                    x: Math.random() * canvas.width,
                    y: -20 - Math.random() * canvas.height * 0.6,
                    size: 8 + Math.random() * 10,
                    speed: 1.2 + Math.random() * 2.6,
                    sway: Math.random() * Math.PI * 2,
                    swaySpeed: 0.02 + Math.random() * 0.03,
                    spin: Math.random() * Math.PI,
                    spinSpeed: -0.05 + Math.random() * 0.1,
                    shape: Math.random() < 0.5 ? 'heart' : 'dot',
                    color: colors[Math.floor(Math.random() * colors.length)]
                });
            }

            if (!animating) {
                animating = true;
                requestAnimationFrame(drawConfetti);
            }
        }

        function drawHeart(size) {
            const s = size;
            ctx.beginPath();
            ctx.moveTo(0, s * 0.3);
            ctx.bezierCurveTo(0, 0, -s * 0.5, 0, -s * 0.5, s * 0.3);
            ctx.bezierCurveTo(-s * 0.5, s * 0.6, 0, s * 0.75, 0, s);
            ctx.bezierCurveTo(0, s * 0.75, s * 0.5, s * 0.6, s * 0.5, s * 0.3);
            ctx.bezierCurveTo(s * 0.5, 0, 0, 0, 0, s * 0.3);
            ctx.fill();
        }

        function drawConfetti() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            confetti = confetti.filter(piece => piece.y < canvas.height + 30);

            confetti.forEach(piece => {
                piece.y += piece.speed;
                piece.sway += piece.swaySpeed;
                piece.x += Math.sin(piece.sway) * 1.2;
                piece.spin += piece.spinSpeed;

                ctx.save();
                ctx.translate(piece.x, piece.y);
                ctx.rotate(piece.spin);
                ctx.fillStyle = piece.color;

                if (piece.shape === 'heart') {
                    ctx.translate(0, -piece.size / 2);
                    drawHeart(piece.size);
                } else {
                    ctx.beginPath();
                    ctx.arc(0, 0, piece.size / 3, 0, Math.PI * 2);
                    ctx.fill();
                }

                ctx.restore();
            });

            if (confetti.length > 0) {
                requestAnimationFrame(drawConfetti);
            } else {
                animating = false;
            }
        }

        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        if (!reduceMotion) {
            typeMessage();
            makeConfetti(160);
        }

        confettiButton.addEventListener('click', () => makeConfetti(reduceMotion ? 40 : 120));

        /* ---------- Present + reply ---------- */

        // Saves her answer on the server (see respond.php).
        function sendToCard(payload) {
            return fetch('respond.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Birthday-Card': '1' },
                body: JSON.stringify(payload)
            }).then(response => response.json().catch(() => ({})).then(data => {
                if (!response.ok) throw new Error(data.error || 'Something went wrong. Please try again.');
                return data;
            }));
        }

        // Scratch card: rub the pink cover away to see the present.
        (function () {
            const cover = document.getElementById('scratchCover');
            if (!cover) return;

            const box = document.getElementById('scratch');
            const prize = document.getElementById('scratchPrize');
            const skip = document.getElementById('scratchSkip');
            const hint = document.getElementById('scratchHint');
            const paint = cover.getContext('2d');
            let ratio = 1;
            let scratching = false;
            let last = null;
            let moves = 0;
            let revealed = false;

            function drawCover() {
                ratio = window.devicePixelRatio || 1;
                cover.width = cover.offsetWidth * ratio;
                cover.height = cover.offsetHeight * ratio;

                const gradient = paint.createLinearGradient(0, 0, cover.width, cover.height);
                gradient.addColorStop(0, '#ff9cc2');
                gradient.addColorStop(0.55, '#ffb3cf');
                gradient.addColorStop(1, '#d9c6ff');
                paint.globalCompositeOperation = 'source-over';
                paint.fillStyle = gradient;
                paint.fillRect(0, 0, cover.width, cover.height);

                paint.fillStyle = 'rgba(255,255,255,0.35)';
                for (let x = 12; x < cover.width; x += 26 * ratio) {
                    for (let y = 12; y < cover.height; y += 26 * ratio) {
                        paint.beginPath();
                        paint.arc(x, y, 2.5 * ratio, 0, Math.PI * 2);
                        paint.fill();
                    }
                }

                paint.fillStyle = '#fff';
                paint.textAlign = 'center';
                paint.textBaseline = 'middle';
                paint.font = `700 ${44 * ratio}px Caveat, cursive`;
                paint.fillText('scratch me ✿', cover.width / 2, cover.height / 2 - 10 * ratio);
                paint.font = `600 ${15 * ratio}px Nunito, sans-serif`;
                paint.fillText('there\'s a present under here', cover.width / 2, cover.height / 2 + 30 * ratio);
            }

            function point(event) {
                const rect = cover.getBoundingClientRect();
                return { x: (event.clientX - rect.left) * ratio, y: (event.clientY - rect.top) * ratio };
            }

            function rub(from, to) {
                paint.globalCompositeOperation = 'destination-out';
                paint.lineWidth = 46 * ratio;
                paint.lineCap = 'round';
                paint.lineJoin = 'round';
                paint.beginPath();
                paint.moveTo(from.x, from.y);
                paint.lineTo(to.x, to.y);
                paint.stroke();
            }

            function clearedShare() {
                const pixels = paint.getImageData(0, 0, cover.width, cover.height).data;
                let clear = 0;
                let total = 0;
                for (let i = 3; i < pixels.length; i += 4 * 40) {
                    total += 1;
                    if (pixels[i] === 0) clear += 1;
                }
                return clear / total;
            }

            function reveal() {
                if (revealed) return;
                revealed = true;
                cover.classList.add('is-gone');
                box.classList.add('is-revealed');
                prize.removeAttribute('aria-hidden');
                if (skip) skip.remove();
                if (hint) hint.remove();
                makeConfetti(reduceMotion ? 40 : 140);
                sendToCard({ action: 'scratch' }).catch(() => {});
                window.setTimeout(() => cover.remove(), 800);
            }

            cover.addEventListener('pointerdown', event => {
                scratching = true;
                last = point(event);
                rub(last, { x: last.x + 0.1, y: last.y });
                cover.setPointerCapture(event.pointerId);
            });

            cover.addEventListener('pointermove', event => {
                if (!scratching || revealed) return;
                const next = point(event);
                rub(last, next);
                last = next;
                moves += 1;
                if (moves % 8 === 0 && clearedShare() > 0.5) reveal();
            });

            ['pointerup', 'pointercancel'].forEach(type => cover.addEventListener(type, () => {
                scratching = false;
                if (!revealed && clearedShare() > 0.5) reveal();
            }));

            skip.addEventListener('click', reveal);
            drawCover();
            // Redraw once the handwriting font has loaded (only if she hasn't started rubbing).
            if (document.fonts) document.fonts.ready.then(() => { if (moves === 0 && !scratching) drawCover(); });
        })();

        // Pick a box: the server decides what's inside when she taps one.
        (function () {
            const boxes = document.querySelectorAll('.box');
            const result = document.getElementById('pickResult');
            const hint = document.getElementById('pickHint');
            if (!boxes.length) return;

            boxes.forEach(button => button.addEventListener('click', () => {
                if (button.disabled) return;
                boxes.forEach(other => { other.disabled = true; });
                button.classList.add('is-open');

                sendToCard({ action: 'pick', box: Number(button.dataset.box) })
                    .then(data => {
                        if (hint) hint.remove();
                        boxes.forEach((other, index) => {
                            const isChosen = index === data.box;
                            other.classList.add('is-done');
                            other.classList.toggle('is-open', isChosen);
                            // The other boxes show what they had, a moment later.
                            window.setTimeout(() => {
                                other.querySelector('.box-label').textContent = isChosen ? 'yours! ♡' : 'had: ' + (data.order[index] || '');
                            }, isChosen ? 500 : 1400);
                        });
                        window.setTimeout(() => {
                            result.innerHTML = '';
                            result.append('you got: ');
                            const strong = document.createElement('strong');
                            strong.textContent = data.order[data.box];
                            result.append(strong, ' ♡');
                            makeConfetti(reduceMotion ? 40 : 140);
                        }, 500);
                    })
                    .catch(error => {
                        button.classList.remove('is-open');
                        boxes.forEach(other => { other.disabled = false; });
                        result.textContent = error.message;
                    });
            }));
        })();

        // Coupons: tap once to arm, tap again to use (so a stray tap doesn't use one up).
        document.querySelectorAll('.coupon-use').forEach(button => {
            let armTimer = null;

            button.addEventListener('click', () => {
                if (!button.classList.contains('is-armed')) {
                    button.classList.add('is-armed');
                    button.textContent = 'tap again to use it ♡';
                    armTimer = window.setTimeout(() => {
                        button.classList.remove('is-armed');
                        button.textContent = 'use this coupon';
                    }, 3500);
                    return;
                }

                window.clearTimeout(armTimer);
                button.disabled = true;

                sendToCard({ action: 'redeem', coupon: button.dataset.coupon })
                    .then(data => {
                        const stamp = document.createElement('span');
                        const when = document.createElement('small');
                        stamp.className = 'coupon-stamp';
                        stamp.textContent = 'used ♡';
                        when.textContent = data.usedOn;
                        stamp.append(when);
                        button.closest('.coupon').classList.add('is-used');
                        button.replaceWith(stamp);
                        makeConfetti(reduceMotion ? 20 : 60);
                    })
                    .catch(error => {
                        button.disabled = false;
                        button.classList.remove('is-armed');
                        button.textContent = error.message;
                    });
            });
        });

        // Reply box.
        (function () {
            const form = document.getElementById('replyForm');
            const message = document.getElementById('replyMessage');
            const count = document.getElementById('replyCount');
            const send = document.getElementById('replySend');
            const status = document.getElementById('replyStatus');
            const max = message.maxLength;

            message.addEventListener('input', () => {
                count.textContent = `${message.value.length} / ${max}`;
            });

            form.addEventListener('submit', event => {
                event.preventDefault();
                if (!message.value.trim()) {
                    status.textContent = 'write something first ♡';
                    message.focus();
                    return;
                }

                send.disabled = true;
                status.textContent = 'sending…';

                sendToCard({ action: 'reply', message: message.value })
                    .then(data => {
                        message.value = '';
                        count.textContent = `0 / ${max}`;
                        status.textContent = data.preview ? 'looks good! (not saved: admin preview)' : 'sent! ♡ thank you';
                        makeConfetti(reduceMotion ? 20 : 60);
                    })
                    .catch(error => { status.textContent = error.message; })
                    .finally(() => { send.disabled = false; });
            });
        })();
    </script>
    <?= birthday_music_player($config) ?>
</body>
</html>
