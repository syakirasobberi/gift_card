<?php
/**
 * Saves what she does on the card: opening a present box, scratching the gift,
 * using a coupon, or writing a reply. Answers go to data/responses.json and show up in admin.php.
 * While you're logged in to admin, nothing is saved, so you can test without using up her gift.
 */
require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond_json(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// The custom header can only be sent by the card's own pages (other sites can't add it without permission).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_BIRTHDAY_CARD'] ?? '') !== '1') {
    respond_json(400, ['error' => 'Bad request.']);
}

$config = birthday_load_config();

if (birthday_is_locked($config)) {
    respond_json(403, ['error' => 'Not yet! ♡']);
}

$input = json_decode((string) file_get_contents('php://input', false, null, 0, 16384), true);

if (!is_array($input)) {
    respond_json(400, ['error' => 'Bad request.']);
}

$preview = birthday_viewer_is_admin();
$items = $config['giftItems'];
$style = $config['giftStyle'];
$action = (string) ($input['action'] ?? '');

if ($action === 'scratch') {
    if ($style !== 'scratch') {
        respond_json(400, ['error' => 'Bad request.']);
    }

    if (!$preview) {
        birthday_update_responses(static function (array &$responses): void {
            $responses['scratchedAt'] ??= time();
        });
    }

    respond_json(200, ['ok' => true, 'preview' => $preview]);
}

if ($action === 'pick') {
    $box = (int) ($input['box'] ?? -1);

    if ($style !== 'pick' || $box < 0 || $box >= count($items)) {
        respond_json(400, ['error' => 'Bad request.']);
    }

    // The gifts are shuffled into the boxes only when she taps one, so peeking at the page can't spoil it.
    $order = $items;
    shuffle($order);
    $pick = ['box' => $box, 'order' => $order, 'at' => time()];

    if (!$preview) {
        $saved = birthday_update_responses(static function (array &$responses) use ($pick): void {
            $responses['pick'] ??= $pick; // only her first choice counts
        });

        if ($saved === null) {
            respond_json(500, ['error' => 'Could not save that. Please try again.']);
        }

        $pick = $saved['pick'];
    }

    respond_json(200, ['box' => (int) $pick['box'], 'order' => $pick['order'], 'preview' => $preview]);
}

if ($action === 'redeem') {
    $coupon = (string) ($input['coupon'] ?? '');

    if ($style !== 'coupons' || !in_array($coupon, $items, true)) {
        respond_json(400, ['error' => 'Bad request.']);
    }

    $redeemedAt = time();

    if (!$preview) {
        $saved = birthday_update_responses(static function (array &$responses) use ($coupon): void {
            $responses['redeemed'][$coupon] ??= time();
        });

        if ($saved === null) {
            respond_json(500, ['error' => 'Could not save that. Please try again.']);
        }

        $redeemedAt = (int) $saved['redeemed'][$coupon];
    }

    respond_json(200, ['usedOn' => birthday_format_time($redeemedAt, $config), 'preview' => $preview]);
}

if ($action === 'reply') {
    // Keep line breaks, drop other invisible control characters.
    $message = trim(preg_replace('/[^\P{C}\n]/u', '', (string) ($input['message'] ?? '')) ?? '');
    $length = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);

    if ($message === '') {
        respond_json(400, ['error' => 'Write something first ♡']);
    }

    if ($length > BIRTHDAY_MAX_REPLY_LENGTH) {
        respond_json(400, ['error' => 'That one is a bit too long. Try a shorter message.']);
    }

    if (!$preview) {
        $full = false;
        $saved = birthday_update_responses(static function (array &$responses) use ($message, &$full): void {
            if (count($responses['replies']) >= BIRTHDAY_MAX_REPLIES) {
                $full = true;
                return;
            }
            $responses['replies'][] = ['message' => $message, 'at' => time()];
        });

        if ($full) {
            respond_json(400, ['error' => 'The mailbox is full! Message ' . $config['senderName'] . ' directly ♡']);
        }

        if ($saved === null) {
            respond_json(500, ['error' => 'Could not send that. Please try again.']);
        }
    }

    respond_json(200, ['ok' => true, 'preview' => $preview]);
}

respond_json(400, ['error' => 'Bad request.']);
