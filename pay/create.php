<?php

declare(strict_types=1);

$cfgPath = __DIR__ . '/_config.php';
if (!is_file($cfgPath)) {
    $cfgPath = __DIR__ . '/../../../private/rollypay.php';
}
if (!is_file($cfgPath)) {
    fail(500, 'Оплата временно недоступна', 'На сервере нет файла конфигурации pay/_config.php.');
}
$cfg = require $cfgPath;

$rank = strtolower(trim((string) ($_GET['rank'] ?? '')));
$item = strtolower(trim((string) ($_GET['item'] ?? '')));
$nick = trim((string) ($_GET['nick'] ?? ''));
$promo = strtolower(trim((string) ($_GET['promo'] ?? '')));
$cur = (int) round((float) ($_GET['cur'] ?? 0));
$product = $item !== '' ? $item : $rank;

$currencyKey = strtolower((string) ($cfg['currency']['key'] ?? 'trapiki'));
$isCurrency = $product !== '' && $product === $currencyKey;
$isItem = !$isCurrency && isset($cfg['items'][$product]);

if (!$isCurrency && !$isItem && !isset($cfg['ranks'][$product])) {
    fail(400, 'Товар не выбран', 'Вернитесь на сайт и нажмите «Купить» у нужного товара.');
}
if (!preg_match('/^[A-Za-z0-9_]{3,16}$/', $nick)) {
    fail(400, 'Неверный ник', 'Укажите игровой ник: 3–16 символов, латиница, цифры и подчёркивание.');
}

$qty = 0;
if ($isCurrency) {
    $rate = max(1, (int) ($cfg['currency']['rate'] ?? 2));
    $min = max(1, (int) ($cfg['currency']['min'] ?? 10));
    $max = max($min, (int) ($cfg['currency']['max'] ?? 5000));
    if ($cur < $min || $cur > $max) {
        fail(400, 'Неверная сумма', 'Сумма пополнения — от ' . $min . ' до ' . $max . ' ₽.');
    }
    $price = (float) $cur;
    $qty = $cur * $rate;
} else {
    $price = $isItem ? (float) $cfg['items'][$product] : (float) $cfg['ranks'][$product];
}

if ($price <= 0) {
    fail(400, 'Бесплатная привилегия', 'Эту привилегию нельзя купить — она выдаётся бесплатно.');
}
$percent = 0;

if ($promo !== '') {
    $promos = is_array($cfg['promo'] ?? null) ? $cfg['promo'] : [];
    if (!isset($promos[$promo])) {
        fail(400, 'Промокод не найден', 'Проверьте код и попробуйте снова.');
    }
    $percent = max(0, min(95, (int) ($promos[$promo]['percent'] ?? 0)));
}

$amountValue = round($price * (100 - $percent) / 100, 2);
if ($amountValue < 1.0) {
    $amountValue = 1.0;
}

$amount = number_format($amountValue, 2, '.', '');
$orderId = $product . '-' . $nick . '-' . bin2hex(random_bytes(4));

$productName = $isCurrency
    ? (string) ($cfg['item_names'][$product] ?? 'Трапики')
    : ($isItem ? (string) ($cfg['item_names'][$product] ?? $product) : strtoupper($product));

if ($isCurrency) {
    $description = 'Пополнение ' . $qty . ' трапиков для ' . $nick;
} else {
    $description = ($isItem ? 'Предмет ' : 'Привилегия ') . $productName . ' для ' . $nick;
}
if ($percent > 0) {
    $description .= ' (промокод ' . strtoupper($promo) . ', -' . $percent . '%)';
}

$payload = [
    'amount'               => $amount,
    'payment_currency'     => 'RUB',
    'order_id'             => $orderId,
    'terminal_id'          => $cfg['terminal_id'],
    'description'          => $description,
    'customer_id'          => $nick,
    'success_redirect_url' => $cfg['success_url'],
    'fail_redirect_url'    => $cfg['fail_url'],
    'metadata'             => ['rank' => $product, 'type' => $isCurrency || $isItem ? 'item' : 'rank', 'nick' => $nick, 'promo' => $promo, 'percent' => $percent, 'qty' => $qty],
];

if (!empty($cfg['test_mode']) || isset($_GET['test'])) {
    $payload['test'] = true;
}

$ch = curl_init(rtrim((string) $cfg['api_base'], '/') . '/api/v1/payments');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 25,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-API-Key: ' . $cfg['api_key'],
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
]);
$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($body === false || $code === 0) {
    fail(502, 'Платёжный шлюз недоступен', $curlError !== '' ? $curlError : 'Нет ответа от RollyPay.');
}
if ($code >= 400) {
    fail(502, 'Не удалось создать платёж', 'Код ответа ' . $code . ': ' . mb_substr((string) $body, 0, 300));
}

$data = json_decode((string) $body, true);
if (!is_array($data) || empty($data['pay_url'])) {
    fail(502, 'Платёж не создан', 'Шлюз не вернул ссылку на оплату.');
}

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('Location: ' . $data['pay_url'], true, 302);
exit;

function fail(int $status, string $title, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $m = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $t . ' — TrapWorld</title></head>'
        . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
        . 'background:#0a0f1d;color:#e8eefc;font-family:\'Segoe UI\',Arial,sans-serif;text-align:center">'
        . '<div style="max-width:520px;padding:32px">'
        . '<h1 style="font-size:26px;margin:0 0 12px">' . $t . '</h1>'
        . '<p style="color:#9aabc9;line-height:1.6;margin:0 0 24px">' . $m . '</p>'
        . '<a href="../index.html" style="display:inline-block;padding:12px 24px;border-radius:10px;'
        . 'background:#2f6bff;color:#fff;text-decoration:none;font-weight:600">Вернуться на сайт</a>'
        . '</div></body></html>';
    exit;
}
