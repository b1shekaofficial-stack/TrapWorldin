<?php

declare(strict_types=1);

$cfgPath = __DIR__ . '/_config.php';
if (!is_file($cfgPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'config missing']);
    exit;
}
$cfg = require $cfgPath;

$expected = (string) ($cfg['agent_token'] ?? '');
$given = (string) ($_SERVER['HTTP_X_AGENT_TOKEN'] ?? ($_GET['token'] ?? ''));

if ($expected === '' || !hash_equals($expected, $given)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$stateFile = (string) $cfg['state_file'];
$stateDir = dirname($stateFile);
if (!is_dir($stateDir)) {
    @mkdir($stateDir, 0750, true);
}

$handle = fopen($stateFile, 'c+');
if ($handle === false) {
    http_response_code(500);
    echo json_encode(['error' => 'state error']);
    exit;
}
flock($handle, LOCK_EX);
$state = [];
$existing = stream_get_contents($handle);
if (is_string($existing) && $existing !== '') {
    $decoded = json_decode($existing, true);
    if (is_array($decoded)) {
        $state = $decoded;
    }
}

$action = strtolower(trim((string) ($_GET['action'] ?? 'pending')));
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'POST' || $action === 'mark') {
    $raw = (string) file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        body_lock_release($handle);
        json_out(['error' => 'bad json'], 400);
    }

    $orderId = (string) ($body['order_id'] ?? '');
    $status = strtolower((string) ($body['status'] ?? ''));
    $note = mb_substr((string) ($body['note'] ?? ''), 0, 500);
    $found = false;

    foreach ($state as $paymentId => $record) {
        if ((string) ($record['order_id'] ?? '') !== $orderId) {
            continue;
        }
        $state[$paymentId]['attempts'] = (int) ($record['attempts'] ?? 0) + 1;
        $state[$paymentId]['last_attempt'] = gmdate('c');
        if ($status === 'ok') {
            $state[$paymentId]['delivered_at'] = gmdate('c');
            $state[$paymentId]['delivered_status'] = 'ok';
        } else {
            $state[$paymentId]['delivered_status'] = 'failed';
        }
        $state[$paymentId]['delivered_note'] = $note;
        $found = true;
        break;
    }

    if (!$found) {
        body_lock_release($handle);
        json_out(['error' => 'order not found'], 404);
    }

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($handle);
    body_lock_release($handle);

    json_out(['ok' => true]);
}

$pending = [];
foreach ($state as $paymentId => $record) {
    if ((string) ($record['status'] ?? '') !== 'paid') {
        continue;
    }
    if (!empty($record['delivered_at'])) {
        continue;
    }
    if (($record['delivered_status'] ?? '') === 'failed' && (int) ($record['attempts'] ?? 0) >= 20) {
        continue;
    }

    $rank = strtolower((string) ($record['rank'] ?? ''));
    $nick = (string) ($record['nick'] ?? '');
    $qty = (int) ($record['qty'] ?? 0);
    $type = (string) ($record['type'] ?? 'rank');
    $templates = $type === 'item'
        ? ($cfg['item_commands'][$rank] ?? [])
        : ($cfg['commands'][$rank] ?? []);
    $commands = [];
    if (is_array($templates)) {
        foreach ($templates as $template) {
            $command = trim(strtr((string) $template, [
                '%player%' => $nick,
                '{player}' => $nick,
                '{nick}'   => $nick,
                '%rank%'   => $rank,
                '{rank}'   => $rank,
                '%qty%'    => (string) $qty,
                '{qty}'    => (string) $qty,
            ]));
            if ($command !== '') {
                $commands[] = $command;
            }
        }
    }

    $pending[] = [
        'payment_id' => $paymentId,
        'order_id'   => (string) ($record['order_id'] ?? ''),
        'rank'       => $rank,
        'nick'       => $nick,
        'amount'     => (string) ($record['amount'] ?? ''),
        'type'       => $type,
        'qty'        => $qty,
        'commands'   => $commands,
    ];
}

body_lock_release($handle);

json_out(['ok' => true, 'orders' => $pending]);

function body_lock_release($handle): void
{
    if (is_resource($handle)) {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
