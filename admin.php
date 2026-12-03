<?php
require __DIR__ . '/config.php';

session_start();

// ---------- Admin login ----------
// The password hash lives in data/admin.json (git-ignored). If that file does not
// exist yet, the first visit asks you to create a password.
$authPath = __DIR__ . '/data/admin.json';
$auth = is_file($authPath) ? json_decode((string) file_get_contents($authPath), true) : null;
$passwordHash = is_array($auth) ? ($auth['passwordHash'] ?? '') : '';
$hasPassword = $passwordHash !== '';
$isLoggedIn = $hasPassword && !empty($_SESSION['birthday_admin']);
$authError = '';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    // PHP throws the whole form away when the upload is bigger than post_max_size.
    $authError = 'Those files were too big for the server all together. Try uploading fewer at once.';
    $action = '';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
    $authError = 'Your session expired. Please try again.';
    $action = '';
}

if ($action === 'setup' && !$hasPassword) {
    $newPassword = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (strlen($newPassword) < 8) {
        $authError = 'Please use at least 8 characters.';
    } elseif ($newPassword !== $confirm) {
        $authError = 'The two passwords do not match.';
    } else {
        if (!is_dir(dirname($authPath))) {
            mkdir(dirname($authPath), 0775, true);
        }
        $saved = file_put_contents(
            $authPath,
            json_encode(['passwordHash' => password_hash($newPassword, PASSWORD_DEFAULT)], JSON_PRETTY_PRINT)
        );

        if ($saved === false) {
            $authError = 'Could not save the password. Check folder permissions.';
        } else {
            session_regenerate_id(true);
            $_SESSION['birthday_admin'] = true;
            header('Location: admin.php');
            exit;
        }
    }
}

if ($action === 'login' && $hasPassword) {
    if (password_verify((string) ($_POST['password'] ?? ''), $passwordHash)) {
        session_regenerate_id(true);
        $_SESSION['birthday_admin'] = true;
        header('Location: admin.php');
        exit;
    }

    sleep(1); // slows down password guessing
    $authError = 'Wrong password.';
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: admin.php');
    exit;
}

if (!$isLoggedIn) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Birthday Card Admin</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            color: #311533;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #ffe0ee, #fff4cc 48%, #d6f3ff);
        }
        .panel {
            width: min(420px, calc(100vw - 28px));
            padding: 28px;
            border-radius: 28px;
            background: rgba(255,255,255,0.85);
            box-shadow: 0 24px 70px rgba(70, 25, 80, 0.18);
        }
        h1 { margin: 0 0 8px; font-family: Georgia, serif; font-size: 2.2rem; }
        p { line-height: 1.5; }
        label { display: grid; gap: 8px; margin-bottom: 14px; font-weight: 700; }
        input {
            width: 100%;
            border: 1px solid rgba(49, 21, 51, 0.18);
            border-radius: 14px;
            padding: 12px 14px;
            font: inherit;
        }
        button {
            width: 100%;
            border: 0;
            border-radius: 999px;
            padding: 14px 20px;
            cursor: pointer;
            color: white;
            font-weight: 900;
            background: linear-gradient(135deg, #ff67a8, #8b65ff);
        }
        .error { padding: 10px 14px; border-radius: 14px; font-weight: 700; background: rgba(255, 103, 168, 0.22); }
    </style>
</head>
<body>
    <main class="panel">
        <?php if ($hasPassword): ?>
            <h1>Admin login</h1>
            <p>Enter your admin password to edit the card.</p>
        <?php else: ?>
            <h1>Create a password</h1>
            <p>First time here. Choose a password so only you can edit the card.</p>
        <?php endif; ?>

        <?php if ($authError !== ''): ?>
            <p class="error"><?= e($authError) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="<?= $hasPassword ? 'login' : 'setup' ?>">
            <label>
                Password
                <input type="password" name="password" required autofocus
                       autocomplete="<?= $hasPassword ? 'current-password' : 'new-password' ?>">
            </label>
            <?php if (!$hasPassword): ?>
                <label>
                    Type it again
                    <input type="password" name="confirm" required autocomplete="new-password">
                </label>
            <?php endif; ?>
            <button type="submit"><?= $hasPassword ? 'Log in' : 'Save password' ?></button>
        </form>
    </main>
</body>
</html>
    <?php
    exit;
}

// ---------- Card editor (logged in only) ----------
$config = birthday_load_config();
$message = '';
$error = $authError;

/** One entry of a multi-file upload field, or null when nothing was chosen. */
function admin_uploaded_file(string $field, ?int $index = null): ?array
{
    if (!isset($_FILES[$field])) {
        return null;
    }

    $part = static fn (string $key) => $index === null ? ($_FILES[$field][$key] ?? null) : ($_FILES[$field][$key][$index] ?? null);
    $errorCode = $part('error');

    if ($errorCode === null || (int) $errorCode === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    return [
        'name' => (string) $part('name'),
        'tmp_name' => (string) $part('tmp_name'),
        'size' => (int) $part('size'),
        'error' => (int) $errorCode,
    ];
}

if ($action === 'save') {
    $problems = [];
    $filesToDelete = [];

    foreach (['friendName', 'senderName', 'coverNote', 'birthdayLine', 'secretNote'] as $field) {
        $config[$field] = trim((string) ($_POST[$field] ?? $config[$field]));
    }

    // Wishes: keep the filled-in ones, up to the limit.
    $postedWishes = array_map(static fn ($wish) => trim((string) $wish), (array) ($_POST['wishes'] ?? []));
    $config['wishes'] = array_slice(array_values(array_filter($postedWishes, 'strlen')), 0, BIRTHDAY_MAX_WISHES);

    // Photos: slot i in the form is photo i in the config; extra slots are new photos.
    $oldPhotos = $config['photos'];
    $postedCaptions = (array) ($_POST['photoCaptions'] ?? []);
    $slotCount = min(BIRTHDAY_MAX_PHOTOS, max(count($oldPhotos), $postedCaptions ? max(array_keys($postedCaptions)) + 1 : 0));
    $newPhotos = [];

    for ($i = 0; $i < $slotCount; $i += 1) {
        $existing = $oldPhotos[$i] ?? ['src' => '', 'caption' => ''];
        $src = (string) $existing['src'];
        $caption = trim((string) ($postedCaptions[$i] ?? $existing['caption']));

        if (!empty($_POST['removePhoto'][$i])) {
            $filesToDelete[] = $src;
            continue;
        }

        $upload = admin_uploaded_file('photos', $i);

        if ($upload !== null) {
            $uploadError = null;
            $stored = birthday_store_photo($upload, $uploadError);

            if ($stored !== null) {
                $filesToDelete[] = $src; // the photo it replaces
                $src = $stored;
            } else {
                $problems[] = 'Photo ' . ($i + 1) . ': ' . $uploadError;
            }
        }

        if ($src === '' && $caption === '') {
            continue; // empty slot
        }

        $newPhotos[] = ['src' => $src, 'caption' => $caption];
    }

    $config['photos'] = $newPhotos;

    // Background music.
    if (!empty($_POST['removeMusic'])) {
        $filesToDelete[] = $config['music'];
        $config['music'] = '';
    }

    $musicUpload = admin_uploaded_file('music');

    if ($musicUpload !== null) {
        $uploadError = null;
        $stored = birthday_store_music($musicUpload, $uploadError);

        if ($stored !== null) {
            $filesToDelete[] = $config['music'];
            $config['music'] = $stored;
        } else {
            $problems[] = $uploadError;
        }
    }

    // The present at the end of the card.
    $postedStyle = (string) ($_POST['giftStyle'] ?? $config['giftStyle']);
    $config['giftStyle'] = in_array($postedStyle, BIRTHDAY_GIFT_STYLES, true) ? $postedStyle : 'off';
    $postedItems = array_map(
        static fn ($item) => function_exists('mb_substr') ? mb_substr(trim((string) $item), 0, 200) : substr(trim((string) $item), 0, 200),
        (array) ($_POST['giftItems'] ?? [])
    );
    $config['giftItems'] = array_slice(array_values(array_unique(array_filter($postedItems, 'strlen'))), 0, BIRTHDAY_MAX_GIFT_ITEMS);

    if ($config['giftStyle'] !== 'off' && !$config['giftItems']) {
        $problems[] = 'The present is switched on but has nothing in it yet, so it is hidden. Fill in at least one gift.';
    }

    if (!empty($_POST['removeGiftPhoto'])) {
        $filesToDelete[] = $config['giftPhoto'];
        $config['giftPhoto'] = '';
    }

    $giftPhotoUpload = admin_uploaded_file('giftPhoto');

    if ($giftPhotoUpload !== null) {
        $uploadError = null;
        $stored = birthday_store_photo($giftPhotoUpload, $uploadError);

        if ($stored !== null) {
            $filesToDelete[] = $config['giftPhoto'];
            $config['giftPhoto'] = $stored;
        } else {
            $problems[] = 'Present photo: ' . $uploadError;
        }
    }

    // Opening date. The timezone comes from your browser, so the countdown is right
    // for the time you meant even if the server is somewhere else.
    $unlockAt = trim((string) ($_POST['unlockAt'] ?? ''));
    $unlockTimezone = (string) ($_POST['unlockTimezone'] ?? '');

    if ($unlockAt === '') {
        $config['unlockAt'] = '';
        $config['unlockTimezone'] = '';
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $unlockAt)) {
        $config['unlockAt'] = $unlockAt;
        $config['unlockTimezone'] = in_array($unlockTimezone, DateTimeZone::listIdentifiers(), true)
            ? $unlockTimezone
            : ($config['unlockTimezone'] ?: date_default_timezone_get());
    } else {
        $problems[] = 'The opening date was not understood, so it was not changed.';
    }

    if (birthday_save_config($config)) {
        // Only remove replaced files once the new config is safely saved.
        foreach (array_unique(array_filter($filesToDelete)) as $oldFile) {
            if ($oldFile !== $config['music'] && $oldFile !== $config['giftPhoto'] && !in_array($oldFile, array_column($config['photos'], 'src'), true)) {
                birthday_delete_asset($oldFile);
            }
        }

        if ($problems) {
            $error = 'Saved your other changes, but: ' . implode(' ', $problems);
        } else {
            $message = 'Saved successfully.';
        }
    } else {
        $error = 'Could not save changes. Check folder permissions.';
    }
}

// Her answers: let her pick/scratch again, or delete a reply.
if ($action === 'resetGift') {
    $saved = birthday_update_responses(static function (array &$responses): void {
        $responses['scratchedAt'] = null;
        $responses['pick'] = null;
        $responses['redeemed'] = [];
    });
    if ($saved !== null) {
        $message = 'The present is wrapped up again. She can open it fresh.';
    } else {
        $error = 'Could not reset. Check folder permissions.';
    }
}

if ($action === 'deleteReply') {
    $index = (int) ($_POST['reply'] ?? -1);
    $saved = birthday_update_responses(static function (array &$responses) use ($index): void {
        if (isset($responses['replies'][$index])) {
            array_splice($responses['replies'], $index, 1);
        }
    });
    if ($saved !== null) {
        $message = 'Message deleted.';
    } else {
        $error = 'Could not delete. Check folder permissions.';
    }
}

$responses = birthday_load_responses();
$visibleGiftItems = min(BIRTHDAY_MAX_GIFT_ITEMS, max(3, count($config['giftItems']) + 1));

// How many wish/photo boxes to show: what you have, plus one empty box (at least 3 wishes / 4 photos).
$visibleWishes = min(BIRTHDAY_MAX_WISHES, max(3, count($config['wishes']) + 1));
$visiblePhotos = min(BIRTHDAY_MAX_PHOTOS, max(4, count($config['photos']) + 1));
$unlockTimestamp = birthday_unlock_timestamp($config);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Birthday Card Admin</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            color: #311533;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #ffe0ee, #fff4cc 48%, #d6f3ff);
        }

        main {
            width: min(960px, calc(100vw - 28px));
            margin: 0 auto;
            padding: 34px 0;
        }

        .panel {
            padding: 28px;
            border-radius: 28px;
            background: rgba(255,255,255,0.78);
            box-shadow: 0 24px 70px rgba(70, 25, 80, 0.18);
            backdrop-filter: blur(14px);
        }

        h1 {
            margin: 0 0 8px;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: clamp(2.2rem, 6vw, 4rem);
            letter-spacing: -0.06em;
        }

        .intro {
            margin: 0 0 24px;
            line-height: 1.6;
        }

        form {
            display: grid;
            gap: 22px;
        }

        fieldset {
            border: 1px solid rgba(139, 101, 255, 0.2);
            border-radius: 22px;
            padding: 20px;
            background: rgba(255,255,255,0.5);
        }

        legend {
            padding: 0 8px;
            color: #8b65ff;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        label {
            display: grid;
            gap: 8px;
            margin-bottom: 14px;
            font-weight: 700;
        }

        input,
        textarea {
            width: 100%;
            border: 1px solid rgba(49, 21, 51, 0.18);
            border-radius: 14px;
            padding: 12px 14px;
            color: #311533;
            font: inherit;
            background: white;
        }

        textarea {
            min-height: 96px;
            resize: vertical;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .photo-admin {
            padding: 14px;
            border-radius: 18px;
            background: rgba(255, 103, 168, 0.08);
        }

        .preview {
            min-height: 130px;
            margin-bottom: 12px;
            display: grid;
            place-items: center;
            overflow: hidden;
            border-radius: 16px;
            color: rgba(49, 21, 51, 0.48);
            font-size: 0.82rem;
            font-weight: 800;
            text-align: center;
            text-transform: uppercase;
            background: rgba(255,255,255,0.68);
        }

        .preview img {
            width: 100%;
            height: 170px;
            object-fit: cover;
            display: block;
        }

        .notice {
            padding: 12px 16px;
            border-radius: 16px;
            font-weight: 700;
        }

        .success { background: rgba(126, 231, 179, 0.35); }
        .error { background: rgba(255, 103, 168, 0.22); }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        button,
        .link-button {
            border: 0;
            border-radius: 999px;
            padding: 14px 20px;
            cursor: pointer;
            color: white;
            font-weight: 900;
            letter-spacing: 0.08em;
            text-decoration: none;
            text-transform: uppercase;
            background: linear-gradient(135deg, #ff67a8, #8b65ff);
            box-shadow: 0 12px 26px rgba(139,101,255,0.22);
        }

        .link-button { display: inline-block; }

        .hint { margin: 0 0 14px; color: rgba(49, 21, 51, 0.7); line-height: 1.5; }
        .is-hidden { display: none !important; }
        .lock { background: rgba(139, 101, 255, 0.16); }

        label.check {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        label.check input { width: auto; }

        .add-button {
            padding: 10px 16px;
            color: #8b65ff;
            background: white;
            border: 2px dashed rgba(139, 101, 255, 0.45);
            box-shadow: none;
            letter-spacing: 0.04em;
            text-transform: none;
        }

        .photo-admin + .add-button,
        .grid + .add-button { margin-top: 16px; }

        audio { width: 100%; margin-bottom: 12px; }

        .date-row { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
        .date-row label { flex: 1 1 260px; }
        .date-row .add-button { margin-bottom: 14px; }

        .styles {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 18px;
        }

        label.style-choice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0;
            padding: 12px 14px;
            border: 2px solid transparent;
            border-radius: 16px;
            font-weight: 400;
            line-height: 1.4;
            cursor: pointer;
            background: rgba(255,255,255,0.75);
        }

        label.style-choice input { width: auto; margin-top: 3px; }
        label.style-choice strong { display: block; }
        label.style-choice:has(input:checked) { border-color: #ff67a8; background: #fff; }

        .gift-photo { margin-top: 16px; }

        .answers {
            margin-top: 28px;
            padding: 20px;
            border-radius: 22px;
            line-height: 1.5;
            background: rgba(255, 103, 168, 0.08);
        }

        .answers h2 { margin: 0 0 6px; font-family: Georgia, serif; }
        .answers h3 { margin: 22px 0 10px; }
        .inline-form { display: inline; }

        .reply-item {
            position: relative;
            margin-bottom: 12px;
            padding: 14px 16px;
            border-radius: 16px;
            background: #fff;
        }

        .reply-when { margin: 0 0 4px; font-size: 0.82rem; opacity: 0.6; }
        .reply-text { margin: 0 0 8px; white-space: normal; overflow-wrap: anywhere; }

        .delete-button {
            padding: 6px 12px;
            font-size: 0.75rem;
            background: rgba(49, 21, 51, 0.45);
            box-shadow: none;
        }

        .logout { display: block; margin-top: 18px; }
        .logout button { background: rgba(49, 21, 51, 0.55); box-shadow: none; }

        @media (max-width: 760px) {
            .grid,
            .styles { grid-template-columns: 1fr; }
            .panel { padding: 20px; }
        }
    </style>
</head>
<body>
    <main>
        <section class="panel">
            <h1>Birthday Admin</h1>
            <p class="intro">Update the card text, wishes, photos, music and opening date here. Leave a photo upload empty if you do not want to change that photo.</p>

            <?php if ($message !== ''): ?>
                <p class="notice success"><?= e($message) ?></p>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <p class="notice error"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="save">
                <fieldset>
                    <legend>Main Info</legend>
                    <div class="grid">
                        <label>
                            Friend Name
                            <input type="text" name="friendName" value="<?= e($config['friendName']) ?>">
                        </label>
                        <label>
                            Your Name
                            <input type="text" name="senderName" value="<?= e($config['senderName']) ?>">
                        </label>
                    </div>
                    <label>
                        Cover Note
                        <textarea name="coverNote"><?= e($config['coverNote']) ?></textarea>
                    </label>
                    <label>
                        Main Birthday Message
                        <textarea name="birthdayLine"><?= e($config['birthdayLine']) ?></textarea>
                    </label>
                    <label>
                        Secret Note
                        <textarea name="secretNote"><?= e($config['secretNote']) ?></textarea>
                    </label>
                </fieldset>

                <fieldset>
                    <legend>Wishes</legend>
                    <p class="hint">Empty boxes are skipped. You can have up to <?= BIRTHDAY_MAX_WISHES ?> wishes.</p>
                    <?php for ($i = 0; $i < BIRTHDAY_MAX_WISHES; $i += 1): ?>
                        <label class="wish-slot<?= $i >= $visibleWishes ? ' is-hidden' : '' ?>">
                            Wish <?= $i + 1 ?>
                            <textarea name="wishes[]"><?= e($config['wishes'][$i] ?? '') ?></textarea>
                        </label>
                    <?php endfor; ?>
                    <?php if ($visibleWishes < BIRTHDAY_MAX_WISHES): ?>
                        <button type="button" class="add-button" data-reveal="wish-slot">+ Add another wish</button>
                    <?php endif; ?>
                </fieldset>

                <fieldset>
                    <legend>Slideshow Photos</legend>
                    <p class="hint">Big phone photos are shrunk automatically so the slideshow loads fast. The first photo also appears on the card. Up to <?= BIRTHDAY_MAX_PHOTOS ?> photos.</p>
                    <div class="grid">
                        <?php for ($i = 0; $i < BIRTHDAY_MAX_PHOTOS; $i += 1): ?>
                            <?php
                            $photo = $config['photos'][$i] ?? ['src' => '', 'caption' => ''];
                            $hasFile = $photo['src'] !== '' && is_file(__DIR__ . '/' . $photo['src']);
                            $isUsed = $photo['src'] !== '' || $photo['caption'] !== '';
                            ?>
                            <div class="photo-admin photo-slot<?= $i >= $visiblePhotos ? ' is-hidden' : '' ?>">
                                <div class="preview">
                                    <?php if ($hasFile): ?>
                                        <img src="<?= e($photo['src']) ?>" alt="Photo <?= $i + 1 ?> preview">
                                    <?php else: ?>
                                        Empty Photo Slot <?= $i + 1 ?>
                                    <?php endif; ?>
                                </div>
                                <label>
                                    Caption <?= $i + 1 ?>
                                    <input type="text" name="photoCaptions[<?= $i ?>]" value="<?= e($photo['caption']) ?>">
                                </label>
                                <label>
                                    <?= $hasFile ? 'Replace' : 'Upload' ?> Photo <?= $i + 1 ?>
                                    <input type="file" name="photos[<?= $i ?>]" accept="image/jpeg,image/png,image/gif,image/webp">
                                </label>
                                <?php if ($isUsed): ?>
                                    <label class="check">
                                        <input type="checkbox" name="removePhoto[<?= $i ?>]" value="1">
                                        Remove this photo
                                    </label>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <?php if ($visiblePhotos < BIRTHDAY_MAX_PHOTOS): ?>
                        <button type="button" class="add-button" data-reveal="photo-slot">+ Add another photo</button>
                    <?php endif; ?>
                </fieldset>

                <fieldset>
                    <legend>Background Music</legend>
                    <p class="hint">Starts playing when she pulls the ribbon and keeps going through the slideshow and card. She can turn it off with the ♪ button. MP3, M4A, OGG or WAV, up to 20 MB.</p>
                    <?php if ($config['music'] !== '' && is_file(__DIR__ . '/' . $config['music'])): ?>
                        <audio controls preload="none" src="<?= e($config['music']) ?>"></audio>
                        <label class="check">
                            <input type="checkbox" name="removeMusic" value="1">
                            Remove the music
                        </label>
                    <?php endif; ?>
                    <label>
                        <?= $config['music'] !== '' ? 'Replace Song' : 'Upload Song' ?>
                        <input type="file" name="music" accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/ogg,audio/wav">
                    </label>
                </fieldset>

                <fieldset>
                    <legend>The Present</legend>
                    <p class="hint">Shown under the card as "one more thing…". Pick how she opens it.</p>
                    <div class="styles">
                        <?php
                        $styleChoices = [
                            'off' => ['No present', 'Just the card and the reply box.'],
                            'scratch' => ['Scratch card', 'She rubs the screen to reveal Gift 1 (plus the photo below, if you add one).'],
                            'pick' => ['Pick a box', 'One wrapped box per gift. She taps one and gets what\'s inside. Only her first pick counts.'],
                            'coupons' => ['Coupon book', 'One coupon per gift, e.g. "a movie night". She taps to use them, and you see which.'],
                        ];
                        ?>
                        <?php foreach ($styleChoices as $value => [$label, $about]): ?>
                            <label class="style-choice">
                                <input type="radio" name="giftStyle" value="<?= $value ?>"<?= $config['giftStyle'] === $value ? ' checked' : '' ?>>
                                <span><strong><?= e($label) ?></strong><?= e($about) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="hint">Gifts: up to <?= BIRTHDAY_MAX_GIFT_ITEMS ?>. Keep them short, like "dinner at your favourite place 🍝".</p>
                    <?php for ($i = 0; $i < BIRTHDAY_MAX_GIFT_ITEMS; $i += 1): ?>
                        <label class="gift-slot<?= $i >= $visibleGiftItems ? ' is-hidden' : '' ?>">
                            Gift <?= $i + 1 ?>
                            <input type="text" name="giftItems[]" maxlength="200" value="<?= e($config['giftItems'][$i] ?? '') ?>">
                        </label>
                    <?php endfor; ?>
                    <?php if ($visibleGiftItems < BIRTHDAY_MAX_GIFT_ITEMS): ?>
                        <button type="button" class="add-button" data-reveal="gift-slot">+ Add another gift</button>
                    <?php endif; ?>

                    <div class="photo-admin gift-photo">
                        <div class="preview">
                            <?php if ($config['giftPhoto'] !== '' && is_file(__DIR__ . '/' . $config['giftPhoto'])): ?>
                                <img src="<?= e($config['giftPhoto']) ?>" alt="Present photo preview">
                            <?php else: ?>
                                Optional photo for the scratch card
                            <?php endif; ?>
                        </div>
                        <label>
                            <?= $config['giftPhoto'] !== '' ? 'Replace' : 'Upload' ?> present photo (scratch card only)
                            <input type="file" name="giftPhoto" accept="image/jpeg,image/png,image/gif,image/webp">
                        </label>
                        <?php if ($config['giftPhoto'] !== ''): ?>
                            <label class="check">
                                <input type="checkbox" name="removeGiftPhoto" value="1">
                                Remove this photo
                            </label>
                        <?php endif; ?>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Opening Date</legend>
                    <p class="hint">Optional. Until this moment, she'll see a cute countdown instead of the card. Leave empty to keep the card open. You can still preview it while you're logged in.</p>
                    <?php if ($unlockTimestamp !== null && $unlockTimestamp > time()): ?>
                        <p class="notice lock">🔒 Locked for everyone else until <?= e(str_replace('T', ' at ', $config['unlockAt'])) ?> (<?= e($config['unlockTimezone']) ?>).</p>
                    <?php elseif ($unlockTimestamp !== null): ?>
                        <p class="notice success">🔓 The card is open. The opening date has passed.</p>
                    <?php endif; ?>
                    <div class="date-row">
                        <label>
                            Card opens on
                            <input type="datetime-local" name="unlockAt" id="unlockAt" value="<?= e($config['unlockAt']) ?>">
                        </label>
                        <button type="button" class="add-button" id="clearUnlock">Clear date</button>
                    </div>
                    <input type="hidden" name="unlockTimezone" id="unlockTimezone" value="<?= e($config['unlockTimezone']) ?>">
                </fieldset>

                <div class="actions">
                    <button type="submit">Save Changes</button>
                    <a class="link-button" href="index.php">View Card</a>
                    <a class="link-button" href="slideshow.php">View Slideshow</a>
                </div>
            </form>

            <section class="answers">
                <h2>Her answers ♡</h2>
                <p class="hint">What she did on the card. Nothing you do while logged in is saved here.</p>

                <?php if ($config['giftStyle'] === 'scratch'): ?>
                    <p><strong>Scratch card:</strong>
                        <?= $responses['scratchedAt'] !== null ? 'opened on ' . e(birthday_format_time($responses['scratchedAt'], $config)) . ' 🎉' : 'not opened yet.' ?></p>
                <?php elseif ($config['giftStyle'] === 'pick'): ?>
                    <p><strong>Pick a box:</strong>
                        <?php if ($responses['pick'] !== null): ?>
                            she opened box <?= (int) $responses['pick']['box'] + 1 ?> and got
                            <em><?= e((string) ($responses['pick']['order'][(int) $responses['pick']['box']] ?? '')) ?></em>
                            (<?= e(birthday_format_time((int) ($responses['pick']['at'] ?? 0), $config)) ?>) 🎉
                        <?php else: ?>
                            not opened yet.
                        <?php endif; ?>
                    </p>
                <?php elseif ($config['giftStyle'] === 'coupons'): ?>
                    <p><strong>Coupons used:</strong>
                        <?php if (!$responses['redeemed']): ?>none yet.<?php endif; ?>
                    </p>
                    <?php if ($responses['redeemed']): ?>
                        <ul>
                            <?php foreach ($responses['redeemed'] as $coupon => $usedAt): ?>
                                <li><?= e((string) $coupon) ?> (<?= e(birthday_format_time((int) $usedAt, $config)) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($responses['scratchedAt'] !== null || $responses['pick'] !== null || $responses['redeemed']): ?>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="resetGift">
                        <button type="submit" class="add-button">Wrap the present up again</button>
                    </form>
                <?php endif; ?>

                <h3>Messages from her (<?= count($responses['replies']) ?>)</h3>
                <?php if (!$responses['replies']): ?>
                    <p class="hint">No messages yet.</p>
                <?php endif; ?>
                <?php foreach (array_reverse($responses['replies'], true) as $index => $reply): ?>
                    <article class="reply-item">
                        <p class="reply-when"><?= e(birthday_format_time((int) ($reply['at'] ?? 0), $config)) ?></p>
                        <p class="reply-text"><?= nl2br(e((string) ($reply['message'] ?? ''))) ?></p>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="action" value="deleteReply">
                            <input type="hidden" name="reply" value="<?= (int) $index ?>">
                            <button type="submit" class="delete-button">Delete</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>

            <form method="post" class="logout">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit">Log Out</button>
            </form>
        </section>
    </main>

    <script>
        // "+ Add another" buttons show the next hidden box.
        document.querySelectorAll('[data-reveal]').forEach(button => {
            button.addEventListener('click', () => {
                const next = document.querySelector('.' + button.dataset.reveal + '.is-hidden');
                if (next) next.classList.remove('is-hidden');
                if (!document.querySelector('.' + button.dataset.reveal + '.is-hidden')) button.remove();
            });
        });

        // Remember which timezone the opening date is in (the one this computer uses).
        const unlockAt = document.getElementById('unlockAt');
        const unlockTimezone = document.getElementById('unlockTimezone');
        const setTimezone = () => {
            try {
                unlockTimezone.value = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            } catch (error) {}
        };
        unlockAt.addEventListener('change', setTimezone);
        if (!unlockTimezone.value) setTimezone();

        document.getElementById('clearUnlock').addEventListener('click', () => {
            unlockAt.value = '';
        });
    </script>
</body>
</html>
