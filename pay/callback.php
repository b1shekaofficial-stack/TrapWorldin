<?php

declare(strict_types=1);

$cfgPath = __DIR__ . '/_config.php';
if (!is_file($cfgPath)) {
    $cfgPath = __DIR__ . '/../../../private/rollypay.php';
}
if (!is_file($cfgPath)) {
    http_response_code(500);
    exit('config missing');
}
$cfg = require $cfgPath;

$raw = (string) file_get_contents('php://input');
$signature = (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? '');
$timestamp = (string) ($_SERVER['HTTP_X_TIMESTAMP'] ?? '');

if ($raw === '' || $signature === '' || $timestamp === '' || empty($cfg['signing_secret'])) {
    http_response_code(400);
    exit('bad request');
}

$expected = hash_hmac('sha256', $timestamp . '.' . $raw, (string) $cfg['signing_secret']);
if (!hash_equals($expected, strtolower($signature))) {
    http_response_code(403);
    exit('invalid signature');
}

$event = json_decode($raw, true);
if (!is_array($event)) {
    http_response_code(400);
    exit('bad json');
}

$paymentId = (string) ($event['payment_id'] ?? '');
$orderId = (string) ($event['order_id'] ?? '');
$status = (string) ($event['status'] ?? '');
$amount = (string) ($event['amount'] ?? '');
$currency = (string) ($event['currency'] ?? '');
$isTest = !empty($event['test']);
$meta = is_array($event['metadata'] ?? null) ? $event['metadata'] : [];
$rank = (string) ($meta['rank'] ?? '');
$nick = (string) ($meta['nick'] ?? '');
$type = (string) ($meta['type'] ?? 'rank');

if ($paymentId === '') {
    http_response_code(400);
    exit('payment id missing');
}

$stateFile = (string) $cfg['state_file'];
$logFile = (string) $cfg['log_file'];

$stateDir = dirname($stateFile);
if (!is_dir($stateDir)) {
    @mkdir($stateDir, 0750, true);
}

$handle = fopen($stateFile, 'c+');
if ($handle === false) {
    http_response_code(500);
    exit('state error');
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

$previous = (string) ($state[$paymentId]['status'] ?? '');
$record = [
    'order_id'   => $orderId,
    'status'     => $status,
    'amount'     => $amount,
    'currency'   => $currency,
    'rank'       => $rank,
    'type'       => $type,
    'nick'       => $nick,
    'qty'        => (int) ($meta['qty'] ?? 0),
    'test'       => $isTest,
    'updated_at' => gmdate('c'),
];
$state[$paymentId] = $record;

ftruncate($handle, 0);
rewind($handle);
fwrite($handle, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
fflush($handle);
flock($handle, LOCK_UN);
fclose($handle);

$logLine = json_encode(
    ['event_type' => $event['event_type'] ?? $status, 'payment_id' => $paymentId] + $record,
    JSON_UNESCAPED_UNICODE
);
file_put_contents($logFile, $logLine . PHP_EOL, FILE_APPEND | LOCK_EX);

if ($status === 'paid' && $previous !== 'paid') {
    deliver($cfg, $record, $paymentId);
}

http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
echo 'OK';

function deliver(array $cfg, array $record, string $paymentId): void
{
    $rank = strtoupper((string) $record['rank']);
    $nick = (string) $record['nick'];

    $rankKey = strtolower($rank);
    $rcon = $cfg['rcon'] ?? [];
    $type = (string) ($record['type'] ?? 'rank');
    $commands = $type === 'item'
        ? ($cfg['item_commands'][$rankKey] ?? [])
        : ($cfg['commands'][$rankKey] ?? []);

    if (!empty($rcon['enabled']) && $nick !== '' && is_array($commands)) {
        $queueFile = dirname((string) ($cfg['log_file'] ?? __DIR__ . '/../var/orders.log')) . '/commands.log';
        foreach ($commands as $template) {
            $command = trim(strtr((string) $template, [
                '%player%' => $nick,
                '{player}' => $nick,
                '{nick}'   => $nick,
                '%rank%'   => $rankKey,
                '{rank}'   => $rankKey,
                '%qty%'    => (string) (int) ($record['qty'] ?? 0),
                '{qty}'    => (string) (int) ($record['qty'] ?? 0),
            ]));
            if ($command === '') {
                continue;
            }
            $response = rconCommand(
                (string) ($rcon['host'] ?? '127.0.0.1'),
                (int) ($rcon['port'] ?? 25575),
                (string) ($rcon['password'] ?? ''),
                $command
            );
            file_put_contents(
                $queueFile,
                json_encode([
                    'time'     => gmdate('c'),
                    'order'    => $record['order_id'] ?? '',
                    'player'   => $nick,
                    'rank'     => $rankKey,
                    'command'  => $command,
                    'status'   => $response === null ? 'FAILED' : 'OK',
                    'response' => $response,
                ], JSON_UNESCAPED_UNICODE) . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        }
    }

    $webhook = (string) ($cfg['notify_webhook'] ?? '');
    if ($webhook === '') {
        return;
    }

    $message = 'Оплата: ' . $rank . ' для ' . $nick . ' — ' . $record['amount'] . ' ' . $record['currency']
        . ' (заказ ' . $record['order_id'] . ')';
    if (!empty($record['test'])) {
        $message = '[ТЕСТ] ' . $message;
    }

    $ch = curl_init($webhook);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode(['content' => $message], JSON_UNESCAPED_UNICODE),
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function rconCommand(string $host, int $port, string $password, string $command): ?string
{
    $socket = @fsockopen($host, $port, $errno, $errstr, 5);
    if ($socket === false) {
        return null;
    }
    stream_set_timeout($socket, 5);

    $requestId = random_int(1, 100000);

    $payload = pack('V', $requestId) . pack('V', 3) . $password . "\x00\x00";
    fwrite($socket, pack('V', strlen($payload)) . $payload);
    readPacket($socket);

    $payload = pack('V', $requestId + 1) . pack('V', 2) . $command . "\x00\x00";
    fwrite($socket, pack('V', strlen($payload)) . $payload);
    $response = readPacket($socket);

    fclose($socket);

    return $response;
}

function readPacket($socket): string
{
    $sizeData = fread($socket, 4);
    if ($sizeData === false || strlen($sizeData) !== 4) {
        return '';
    }
    $size = unpack('V', $sizeData)[1];
    if ($size < 10) {
        return '';
    }
    $data = (string) fread($socket, $size);

    return substr($data, 8, -2);
}
