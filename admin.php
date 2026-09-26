<?php
require __DIR__ . '/config.php';

$config = birthday_load_config();
$message = '';
$error = '';
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $config['friendName'] = trim($_POST['friendName'] ?? $config['friendName']);
    $config['senderName'] = trim($_POST['senderName'] ?? $config['senderName']);
    $config['coverNote'] = trim($_POST['coverNote'] ?? $config['coverNote']);
    $config['birthdayLine'] = trim($_POST['birthdayLine'] ?? $config['birthdayLine']);
    $config['secretNote'] = trim($_POST['secretNote'] ?? $config['secretNote']);

    $postedWishes = $_POST['wishes'] ?? [];
    $config['wishes'] = array_values(array_filter(array_map('trim', $postedWishes), 'strlen'));

    for ($i = 0; $i < 4; $i += 1) {
        $caption = trim($_POST['photoCaptions'][$i] ?? ($config['photos'][$i]['caption'] ?? ''));
        $config['photos'][$i]['caption'] = $caption;

        if (!isset($_FILES['photos']['error'][$i]) || $_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }

        $originalName = $_FILES['photos']['name'][$i] ?? '';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowedExtensions, true)) {
            $error = 'Only JPG, PNG, GIF, and WEBP photos are allowed.';
            continue;
        }

        $assetsDirectory = __DIR__ . '/assets';
        if (!is_dir($assetsDirectory)) {
            mkdir($assetsDirectory, 0775, true);
        }

        $filename = 'photo' . ($i + 1) . '.' . $extension;
        $destination = $assetsDirectory . '/' . $filename;

        if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $destination)) {
            $config['photos'][$i]['src'] = 'assets/' . $filename;
        } else {
            $error = 'One photo could not be uploaded. Please try again.';
        }
    }

    if ($error === '' && birthday_save_config($config)) {
        $message = 'Saved successfully.';
    } elseif ($error === '') {
        $error = 'Could not save changes. Check folder permissions.';
    }
}

while (count($config['wishes']) < 3) {
    $config['wishes'][] = '';
}

while (count($config['photos']) < 4) {
    $index = count($config['photos']) + 1;
    $config['photos'][] = ['src' => 'assets/photo' . $index . '.jpg', 'caption' => ''];
}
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

        @media (max-width: 760px) {
            .grid { grid-template-columns: 1fr; }
            .panel { padding: 20px; }
        }
    </style>
</head>
<body>
    <main>
        <section class="panel">
            <h1>Birthday Admin</h1>
            <p class="intro">Update the card text, slideshow captions, and photos here. Leave a photo upload empty if you do not want to change that photo.</p>

            <?php if ($message !== ''): ?>
                <p class="notice success"><?= e($message) ?></p>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <p class="notice error"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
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
                    <?php for ($i = 0; $i < 3; $i += 1): ?>
                        <label>
                            Wish <?= $i + 1 ?>
                            <textarea name="wishes[]"><?= e($config['wishes'][$i] ?? '') ?></textarea>
                        </label>
                    <?php endfor; ?>
                </fieldset>

                <fieldset>
                    <legend>Slideshow Photos</legend>
                    <div class="grid">
                        <?php for ($i = 0; $i < 4; $i += 1): ?>
                            <?php $photo = $config['photos'][$i]; ?>
                            <div class="photo-admin">
                                <div class="preview">
                                    <?php if (is_file(__DIR__ . '/' . $photo['src'])): ?>
                                        <img src="<?= e($photo['src']) ?>" alt="Photo <?= $i + 1 ?> preview">
                                    <?php else: ?>
                                        Empty Photo Slot <?= $i + 1 ?>
                                    <?php endif; ?>
                                </div>
                                <label>
                                    Caption <?= $i + 1 ?>
                                    <input type="text" name="photoCaptions[]" value="<?= e($photo['caption']) ?>">
                                </label>
                                <label>
                                    Upload Photo <?= $i + 1 ?>
                                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/gif,image/webp">
                                </label>
                            </div>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <div class="actions">
                    <button type="submit">Save Changes</button>
                    <a class="link-button" href="index.php">View Card</a>
                    <a class="link-button" href="slideshow.php">View Slideshow</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
