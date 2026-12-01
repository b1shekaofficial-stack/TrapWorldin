<?php

declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
echo <<<'HTML'
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Оплата принята — TrapWorld</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0a0f1d;color:#e8eefc;font-family:'Segoe UI',Arial,sans-serif;text-align:center}
.card{max-width:560px;padding:40px 28px}
.badge{width:72px;height:72px;border-radius:50%;background:rgba(52,211,153,.14);color:#34d399;font-size:34px;line-height:72px;margin:0 auto 20px}
h1{font-size:28px;margin:0 0 12px}
p{color:#9aabc9;line-height:1.65;margin:0 0 14px}
a{display:inline-block;margin-top:14px;padding:12px 26px;border-radius:10px;background:#2f6bff;color:#fff;text-decoration:none;font-weight:600}
</style>
</head>
<body>
<div class="card">
  <div class="badge">✓</div>
  <h1>Оплата прошла</h1>
  <p>Спасибо за поддержку TrapWorld! Привилегия выдаётся автоматически в течение пары минут — заходите на <b>mc.trapworld.pw</b>.</p>
  <p>Если привилегия не появилась, напишите нам в Discord и укажите свой ник.</p>
  <a href="../index.html">Вернуться на сайт</a>
</div>
</body>
</html>
HTML;
