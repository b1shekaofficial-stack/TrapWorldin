<?php

declare(strict_types=1);

/**
 * Новогодний ивент: выдача приза по выбранной карточке.
 *  GET  ?action=preview&card=0..2  -> токен + приз (приз выбирает сервер)
 *  POST {nick, card, token}        -> заявка в очередь, агент выдаёт через RCON
 *
 * Один приз на никнейм. Окно ивента: 31 декабря 00:00 — 1 января 23:59:59.
 */

$cfgPath = __DIR__ . '/_config.php';
if (!is_file($cfgPath)) {
    json_out(['ok' => false, 'error' => 'config missing'], 500);
}
$cfg = require $cfgPath;

$claimsFile = dirname((string) $cfg['state_file']) . '/ny_claims.json';
$pendingFile = dirname((string) $cfg['state_file']) . '/ny_pending.json';

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json(string $file): array
{
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function write_json(string $file, array $data): void
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $tmp = $file . '.tmp';
    @file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    @rename($tmp, $file);
}

function event_active(): bool
{
    $y = (int) date('Y');
    $start = strtotime(sprintf('%d-12-31 00:00:00', $y));
    $end = strtotime(sprintf('%d-01-01 23:59:59', $y + 1));
    $now = time();
    return $now >= $start && $now <= $end;
}

/** Призы и шансы (в сумме 100). id совпадает с ny.html */
function prize_pool(): array
{
    return [
        ['id' => 'winter',     'icon' => '❄', 'name' => 'Донат Winter',        'desc' => 'Зимний донат-ранг навсегда',        'rare' => 'legend', 'label' => 'Донат',  'chance' => 5.5],
        ['id' => 'luxe',       'icon' => '👑', 'name' => 'Донат Luxe',          'desc' => 'Ранг Luxe навсегда',                'rare' => 'legend', 'label' => 'Донат',  'chance' => 8.0],
        ['id' => 'santa_set',  'icon' => '🎅', 'name' => 'Сет Деда Мороза',     'desc' => 'Полный новогодний сет',             'rare' => 'rare',   'label' => 'Сет',    'chance' => 12.0],
        ['id' => 'gift_box',   'icon' => '📦', 'name' => 'Новогодний кейс',     'desc' => 'Кейс с зимними предметами',         'rare' => 'rare',   'label' => 'Кейс',   'chance' => 12.0],
        ['id' => 'kit_winter', 'icon' => '🎁', 'name' => 'Кит Winter',          'desc' => 'Зимний набор предметов',            'rare' => 'common', 'label' => 'Кит',    'chance' => 19.0],
        ['id' => 'snowman',    'icon' => '⛄', 'name' => 'Головы снеговиков',   'desc' => 'Набор декоративных голов',          'rare' => 'common', 'label' => 'Декор',  'chance' => 12.0],
        ['id' => 'balls',      'icon' => '🔮', 'name' => 'Шары',                'desc' => '10 000 шаров на баланс',            'rare' => 'common', 'label' => 'Валюта', 'chance' => 20.5],
        ['id' => 'fireworks',  'icon' => '🎆', 'name' => 'Фейерверки',          'desc' => 'Стака фейерверков',                 'rare' => 'common', 'label' => 'Декор',  'chance' => 11.0],
    ];
}

function roll_prize(): array
{
    $pool = prize_pool();
    $roll = mt_rand(0, 100000) / 1000; // 0..100
    $acc = 0.0;
    foreach ($pool as $prize) {
        $acc += (float) $prize['chance'];
        if ($roll <= $acc) {
            unset($prize['chance']);
            return $prize;
        }
    }
    $last = $pool[count($pool) - 1];
    unset($last['chance']);
    return $last;
}

function clean_nick(string $nick): string
{
    return preg_replace('/[^A-Za-z0-9_]/', '', $nick) ?? '';
}

$action = strtolower(trim((string) ($_GET['action'] ?? '')));
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

/* ---------- предпросмотр: сервер решает, что в карточке ---------- */
if ($method === 'GET' && $action === 'preview') {
    if (!event_active()) {
        json_out(['ok' => false, 'error' => 'Ивент ещё не начался или уже закончился'], 403);
    }
    $card = (int) ($_GET['card'] ?? -1);
    if ($card < 0 || $card > 2) {
        json_out(['ok' => false, 'error' => 'Неверная карточка'], 400);
    }
    $prize = roll_prize();
    $token = bin2hex(random_bytes(12));

    $pending = read_json($pendingFile);
    $now = time();
    foreach ($pending as $key => $row) {
        if ((int) ($row['created'] ?? 0) < $now - 900) {
            unset($pending[$key]);
        }
    }
    $pending[$token] = ['card' => $card, 'prize' => $prize, 'created' => $now];
    write_json($pendingFile, $pending);

    json_out(['ok' => true, 'token' => $token, 'card' => $card, 'prize' => $prize]);
}

/* ---------- выдача ---------- */
if ($method === 'POST') {
    $raw = (string) file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        json_out(['ok' => false, 'error' => 'bad json'], 400);
    }
    if (!event_active()) {
        json_out(['ok' => false, 'error' => 'Ивент ещё не начался или уже закончился'], 403);
    }

    $nick = clean_nick((string) ($body['nick'] ?? ''));
    $card = (int) ($body['card'] ?? -1);
    $token = (string) ($body['token'] ?? '');

    if (strlen($nick) < 3 || strlen($nick) > 16) {
        json_out(['ok' => false, 'error' => 'Никнейм: 3–16 символов, латиница, цифры и _'], 400);
    }
    if ($card < 0 || $card > 2) {
        json_out(['ok' => false, 'error' => 'Неверная карточка'], 400);
    }

    $claims = read_json($claimsFile);
    $key = strtolower($nick);
    if (isset($claims[$key])) {
        json_out(['ok' => false, 'error' => 'Этот никнейм уже забирал приз'], 409);
    }

    $pending = read_json($pendingFile);
    if (!isset($pending[$token])) {
        json_out(['ok' => false, 'error' => 'Карточка устарела — обновите страницу'], 409);
    }
    $row = $pending[$token];
    if ((int) $row['card'] !== $card) {
        json_out(['ok' => false, 'error' => 'Карточка не совпадает'], 409);
    }
    if ((int) ($row['created'] ?? 0) < time() - 900) {
        unset($pending[$token]);
        write_json($pendingFile, $pending);
        json_out(['ok' => false, 'error' => 'Карточка устарела — обновите страницу'], 409);
    }

    $prize = $row['prize'];
    unset($pending[$token]);
    write_json($pendingFile, $pending);

    /* заявка в общую очередь агента как псевдо-заказ */
    $stateFile = (string) $cfg['state_file'];
    $state = read_json($stateFile);
    $orderId = 'ny-' . bin2hex(random_bytes(6));
    $paymentId = 'ny_' . time() . '_' . bin2hex(random_bytes(4));
    $state[$paymentId] = [
        'order_id'   => $orderId,
        'rank'       => 'ny_' . $prize['id'],
        'nick'       => $nick,
        'amount'     => '0',
        'type'       => 'item',
        'qty'        => 1,
        'status'     => 'paid',
        'created_at' => gmdate('c'),
        'source'     => 'newyear',
    ];
    write_json($stateFile, $state);

    $claims[$key] = [
        'nick'     => $nick,
        'card'     => $card,
        'prize'    => $prize['id'],
        'order_id' => $orderId,
        'created'  => gmdate('c'),
        'ip'       => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
    ];
    write_json($claimsFile, $claims);

    json_out(['ok' => true, 'prize' => $prize, 'order_id' => $orderId]);
}

json_out(['ok' => false, 'error' => 'unsupported'], 405);
