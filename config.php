<?php
const BIRTHDAY_MAX_WISHES = 8;
const BIRTHDAY_MAX_PHOTOS = 12;
const BIRTHDAY_MAX_PHOTO_BYTES = 15 * 1024 * 1024;   // 15 MB before resizing
const BIRTHDAY_MAX_MUSIC_BYTES = 20 * 1024 * 1024;   // 20 MB
const BIRTHDAY_PHOTO_MAX_SIDE = 1600;                // longest side in pixels after resizing
const BIRTHDAY_MAX_GIFT_ITEMS = 6;
const BIRTHDAY_GIFT_STYLES = ['off', 'scratch', 'pick', 'coupons'];
const BIRTHDAY_MAX_REPLIES = 50;
const BIRTHDAY_MAX_REPLY_LENGTH = 1000;

function birthday_default_config(): array
{
    return [
        'friendName' => 'My Close Friend',
        'senderName' => 'Your Friend',
        'coverNote' => 'A little birthday surprise is tied up with love. Pull the ribbon to read your gift card.',
        'birthdayLine' => 'Today is all about celebrating the kind, funny, unforgettable person you are.',
        'secretNote' => 'Small reminder: you are deeply appreciated, not just today, but on every normal day too. Keep being wonderfully you.',
        'wishes' => [
            'May this year bring you quiet wins, loud laughter, and every little thing your heart has been hoping for.',
            'Thank you for being the friend who makes ordinary days feel brighter.',
            'I hope this birthday feels as special as the friendship you have given me.'
        ],
        'photos' => [
            ['src' => 'assets/photo1.jpg', 'caption' => 'Our first favorite memory'],
            ['src' => 'assets/photo2.jpg', 'caption' => 'The laugh I will always remember'],
            ['src' => 'assets/photo3.jpg', 'caption' => 'A tiny moment that means a lot'],
            ['src' => 'assets/photo4.jpg', 'caption' => 'More memories, more birthdays, more us']
        ],
        'music' => '',            // e.g. assets/music-ab12cd.mp3
        'unlockAt' => '',         // local date/time the card opens, "YYYY-MM-DDTHH:MM"; empty = always open
        'unlockTimezone' => '',   // timezone that unlockAt is in, e.g. "Asia/Kuala_Lumpur"
        'giftStyle' => 'off',     // off | scratch | pick | coupons
        'giftItems' => [],        // scratch: the gift; pick: what's inside the boxes; coupons: one per coupon
        'giftPhoto' => ''         // optional photo shown with the scratch-card gift
    ];
}

function birthday_config_path(): string
{
    return __DIR__ . '/data/config.json';
}

function birthday_load_config(): array
{
    $defaults = birthday_default_config();
    $path = birthday_config_path();

    if (!is_file($path)) {
        return $defaults;
    }

    $saved = json_decode((string) file_get_contents($path), true);

    if (!is_array($saved)) {
        return $defaults;
    }

    $config = array_replace_recursive($defaults, $saved);

    // Lists are taken exactly as saved. A recursive merge would refill removed
    // items from the defaults, so a deleted wish would come back.
    foreach (['wishes', 'photos', 'giftItems'] as $listKey) {
        if (isset($saved[$listKey]) && is_array($saved[$listKey])) {
            $config[$listKey] = $saved[$listKey];
        }
    }

    $config['wishes'] = array_values(array_filter($config['wishes'], 'strlen'));
    $config['photos'] = array_values($config['photos']);
    $config['giftItems'] = array_values(array_filter($config['giftItems'], 'strlen'));

    if (!in_array($config['giftStyle'], BIRTHDAY_GIFT_STYLES, true)) {
        $config['giftStyle'] = 'off';
    }

    return $config;
}

function birthday_save_config(array $config): bool
{
    $directory = dirname(birthday_config_path());

    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    return file_put_contents(
        birthday_config_path(),
        json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    ) !== false;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/* ---------- Opening date (lock) ---------- */

function birthday_unlock_timestamp(array $config): ?int
{
    $local = trim((string) ($config['unlockAt'] ?? ''));

    if ($local === '') {
        return null;
    }

    try {
        $timezone = new DateTimeZone((string) ($config['unlockTimezone'] ?? '') ?: date_default_timezone_get());
    } catch (Exception $exception) {
        $timezone = new DateTimeZone('UTC');
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $local, $timezone);

    return $date ? $date->getTimestamp() : null;
}

/** True when the person viewing is logged in to admin.php (they can always preview). */
function birthday_viewer_is_admin(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        // Only resume an existing session; don't create one for every visitor.
        if (!isset($_COOKIE[session_name()])) {
            return false;
        }
        session_start();
    }

    return !empty($_SESSION['birthday_admin']);
}

function birthday_is_locked(array $config): bool
{
    $unlockAt = birthday_unlock_timestamp($config);

    return $unlockAt !== null && time() < $unlockAt && !birthday_viewer_is_admin();
}

/* ---------- Uploads ---------- */

function birthday_upload_error_message(int $code, string $what): string
{
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return "That $what is too big for the server.";
    }

    return "That $what could not be uploaded. Please try again.";
}

function birthday_assets_dir(): string
{
    $directory = __DIR__ . '/assets';

    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    return $directory;
}

/**
 * Checks that an upload is a real photo, shrinks large ones, and stores it under a new name.
 * Returns the stored path (e.g. "assets/photo-1a2b3c.jpg"), or null with $error set.
 */
function birthday_store_photo(array $file, ?string &$error): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = birthday_upload_error_message((int) $file['error'], 'photo');
        return null;
    }

    if ($file['size'] > BIRTHDAY_MAX_PHOTO_BYTES) {
        $error = 'Photos must be smaller than 15 MB.';
        return null;
    }

    // Look at the actual file contents, not the file name.
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

    if ($info === false || !isset($types[$info[2]])) {
        $error = 'Only JPG, PNG, GIF, and WEBP photos are allowed.';
        return null;
    }

    $extension = $types[$info[2]];
    $relative = 'assets/photo-' . bin2hex(random_bytes(6)) . '.' . $extension;
    $destination = birthday_assets_dir() . '/' . basename($relative);

    if (birthday_resize_photo($file['tmp_name'], $destination, $extension, (int) $info[0], (int) $info[1])) {
        return $relative;
    }

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $relative;
    }

    $error = 'One photo could not be saved. Please try again.';
    return null;
}

/**
 * Shrinks a photo so its longest side is BIRTHDAY_PHOTO_MAX_SIDE. Returns false when it
 * should be stored unchanged (already small, a GIF that may be animated, or GD missing).
 */
function birthday_resize_photo(string $source, string $destination, string $extension, int $width, int $height): bool
{
    if ($extension === 'gif' || !extension_loaded('gd') || max($width, $height) <= BIRTHDAY_PHOTO_MAX_SIDE) {
        return false;
    }

    // Phone photos store their rotation in EXIF. Re-saving drops EXIF, so without the
    // exif extension a resized photo could end up sideways. Keep the original then.
    if ($extension === 'jpg' && !function_exists('exif_read_data')) {
        return false;
    }

    $image = match ($extension) {
        'jpg' => @imagecreatefromjpeg($source),
        'png' => @imagecreatefrompng($source),
        'webp' => @imagecreatefromwebp($source),
        default => false,
    };

    if ($image === false) {
        return false;
    }

    if ($extension === 'jpg') {
        $exif = @exif_read_data($source);
        $rotation = [3 => 180, 6 => 270, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;

        if ($rotation !== 0) {
            $rotated = imagerotate($image, $rotation, 0);
            if ($rotated !== false) {
                imagedestroy($image);
                $image = $rotated;
            }
        }
    }

    $width = imagesx($image);
    $height = imagesy($image);
    $scale = min(1, BIRTHDAY_PHOTO_MAX_SIDE / max($width, $height));
    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));

    $resized = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    $saved = match ($extension) {
        'jpg' => imagejpeg($resized, $destination, 85),
        'png' => imagepng($resized, $destination, 6),
        'webp' => imagewebp($resized, $destination, 85),
    };

    imagedestroy($image);
    imagedestroy($resized);

    return $saved;
}

function birthday_store_music(array $file, ?string &$error): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = birthday_upload_error_message((int) $file['error'], 'song');
        return null;
    }

    if ($file['size'] > BIRTHDAY_MAX_MUSIC_BYTES) {
        $error = 'The song must be smaller than 20 MB.';
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = [
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'video/mp4' => 'm4a',
        'audio/ogg' => 'ogg',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
    ];

    if (!isset($types[$mime])) {
        $error = 'Only MP3, M4A, OGG, and WAV songs are allowed.';
        return null;
    }

    $relative = 'assets/music-' . bin2hex(random_bytes(6)) . '.' . $types[$mime];

    if (move_uploaded_file($file['tmp_name'], birthday_assets_dir() . '/' . basename($relative))) {
        return $relative;
    }

    $error = 'The song could not be saved. Please try again.';
    return null;
}

/** Deletes a photo or song this app uploaded. Anything else is left alone. */
function birthday_delete_asset(string $src): void
{
    if (!preg_match('#^assets/(photo|music)[\w-]*\.(jpe?g|png|gif|webp|mp3|m4a|ogg|wav)$#', $src)) {
        return;
    }

    $path = __DIR__ . '/' . $src;

    if (is_file($path)) {
        unlink($path);
    }
}

/* ---------- Background music ---------- */

/**
 * Small floating music button + hidden <audio>. Music starts when the ribbon is pulled and
 * carries on (from the same spot) across the pages. If the browser blocks it, the button
 * gently asks for a tap instead.
 */
function birthday_music_player(array $config): string
{
    $music = (string) ($config['music'] ?? '');

    if ($music === '' || !is_file(__DIR__ . '/' . $music)) {
        return '';
    }

    ob_start();
    ?>
    <audio id="birthdayMusic" src="<?= e($music) ?>" loop preload="auto"></audio>
    <button type="button" class="music-toggle" id="musicToggle" aria-pressed="false">♪ play music</button>
    <style>
        .music-toggle {
            position: fixed;
            right: max(14px, env(safe-area-inset-right));
            bottom: max(14px, env(safe-area-inset-bottom));
            z-index: 20;
            min-height: 44px;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
            border: 3px solid #fff;
            border-radius: 999px;
            padding: 9px 16px;
            cursor: pointer;
            color: #f06a9b;
            font: 800 0.92rem/1 'Nunito', 'Segoe UI', sans-serif;
            background: #ffe3ee;
            box-shadow: 0 8px 20px rgba(240, 106, 155, 0.25);
        }

        .music-toggle.playing { color: #fff; background: #f06a9b; }
        .music-toggle.nudge { animation: musicNudge 1.6s ease-in-out infinite; }

        @keyframes musicNudge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }
    </style>
    <script>
        (function () {
            const audio = document.getElementById('birthdayMusic');
            const button = document.getElementById('musicToggle');
            const STATE = 'birthdayMusicState';
            const TIME = 'birthdayMusicTime';
            let resumed = false;

            function showPlaying(playing) {
                button.classList.toggle('playing', playing);
                button.classList.remove('nudge');
                button.setAttribute('aria-pressed', String(playing));
                button.textContent = playing ? '♪ music on' : '♪ play music';
            }

            function start() {
                if (!resumed) {
                    const savedTime = parseFloat(sessionStorage.getItem(TIME) || '0');
                    if (savedTime > 0) audio.currentTime = savedTime;
                    resumed = true;
                }

                return audio.play()
                    .then(() => {
                        sessionStorage.setItem(STATE, 'on');
                        showPlaying(true);
                    })
                    .catch(() => {
                        // Browser wants a tap first.
                        showPlaying(false);
                        button.textContent = '♪ tap for music';
                        button.classList.add('nudge');
                    });
            }

            button.addEventListener('click', () => {
                if (audio.paused) {
                    start();
                } else {
                    audio.pause();
                    sessionStorage.setItem(STATE, 'off');
                    showPlaying(false);
                }
            });

            window.addEventListener('pagehide', () => {
                sessionStorage.setItem(TIME, String(audio.currentTime));
            });

            // Lets the cover page start the music when the ribbon is pulled,
            // unless she switched it off earlier.
            window.birthdayMusicStart = () => {
                if (sessionStorage.getItem(STATE) !== 'off') start();
            };

            if (sessionStorage.getItem(STATE) === 'on') {
                start();
            }
        })();
    </script>
    <?php
    return (string) ob_get_clean();
}

/* ---------- Her answers: gift pick, coupons, scratch, replies ---------- */

function birthday_responses_path(): string
{
    return __DIR__ . '/data/responses.json';
}

function birthday_normalize_responses($data): array
{
    $data = is_array($data) ? $data : [];

    return [
        'scratchedAt' => isset($data['scratchedAt']) ? (int) $data['scratchedAt'] : null,
        'pick' => isset($data['pick']['order'], $data['pick']['box']) && is_array($data['pick']['order']) ? $data['pick'] : null,
        'redeemed' => isset($data['redeemed']) && is_array($data['redeemed']) ? $data['redeemed'] : [],
        'replies' => isset($data['replies']) && is_array($data['replies']) ? array_values($data['replies']) : [],
    ];
}

function birthday_load_responses(): array
{
    $path = birthday_responses_path();

    return birthday_normalize_responses(is_file($path) ? json_decode((string) file_get_contents($path), true) : null);
}

/**
 * Changes the saved answers safely (file lock, so two taps at once can't lose data).
 * $change receives the answers by reference. Returns the saved answers, or null on failure.
 */
function birthday_update_responses(callable $change): ?array
{
    $path = birthday_responses_path();

    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }

    $handle = fopen($path, 'c+');

    if ($handle === false) {
        return null;
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            return null;
        }

        $responses = birthday_normalize_responses(json_decode((string) stream_get_contents($handle), true));
        $change($responses);

        ftruncate($handle, 0);
        rewind($handle);
        $written = fwrite($handle, (string) json_encode($responses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($handle);
        flock($handle, LOCK_UN);

        return $written === false ? null : $responses;
    } finally {
        fclose($handle);
    }
}

/** A time like "3 Dec 2026, 9:15 pm" in the card's timezone. */
function birthday_format_time(int $timestamp, array $config): string
{
    try {
        $timezone = new DateTimeZone((string) ($config['unlockTimezone'] ?? '') ?: date_default_timezone_get());
    } catch (Exception $exception) {
        $timezone = new DateTimeZone('UTC');
    }

    return (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone)->format('j M Y, g:i a');
}

/** The web address of this folder, e.g. "https://example.com/gift_card/" (for link previews). */
function birthday_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $path = rtrim(str_replace('\\', '/',dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');

    return ($https ? 'https' : 'http') . '://' . $host . $path . '/';
}
