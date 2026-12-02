<?php
/**
 * Приём заявок с сайта и пересылка в Telegram.
 *
 * Токен НЕ хранится в репозитории. Он лежит в файле tg-config.php
 * уровнем выше папки сайта (httpdocs), куда нет доступа из браузера:
 *
 *   <?php return ['token' => '123456:ABC...', 'chat_id' => '-100XXXXXXXXXX'];
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reply(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(['ok' => false, 'error' => 'method'], 405);
}

$configFile = dirname(__DIR__) . '/tg-config.php';
if (!is_file($configFile)) {
    reply(['ok' => false, 'error' => 'not_configured'], 500);
}
$config = require $configFile;
if (!is_array($config) || empty($config['token']) || empty($config['chat_id'])) {
    reply(['ok' => false, 'error' => 'not_configured'], 500);
}

$data = json_decode(file_get_contents('php://input', false, null, 0, 10000), true);
if (!is_array($data)) {
    reply(['ok' => false, 'error' => 'invalid'], 400);
}

// Ловушка для ботов: скрытое поле должно быть пустым.
if (!empty($data['website'])) {
    reply(['ok' => true]);
}

$clean = fn($v, $max) => is_scalar($v) ? mb_substr(trim((string)$v), 0, $max) : '';
$name  = $clean($data['name'] ?? '', 100);
$phone = $clean($data['phone'] ?? '', 30);
$cargo = $clean($data['cargo'] ?? '', 500);

if ($name === '' || !preg_match('/^[\d\s()+\-]{10,30}$/', $phone)) {
    reply(['ok' => false, 'error' => 'invalid'], 400);
}

// Простая защита от флуда: не больше 5 заявок с одного IP за 10 минут.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = sys_get_temp_dir() . '/kt_rate_' . md5($ip);
$now = time();
$hits = is_file($rateFile) ? array_filter(
    array_map('intval', explode(',', (string)file_get_contents($rateFile))),
    fn($t) => $t > $now - 600
) : [];
if (count($hits) >= 5) {
    reply(['ok' => false, 'error' => 'rate_limited'], 429);
}
$hits[] = $now;
file_put_contents($rateFile, implode(',', $hits), LOCK_EX);

$sources = [
    'contact' => 'Обращение к нам',
    'cta'     => 'Запрос расчёта с главной страницы',
];
$sourceKey = is_string($data['source'] ?? null) ? $data['source'] : '';
$source = $sources[$sourceKey] ?? 'Сайт';
$esc = fn($s) => htmlspecialchars($s, ENT_NOQUOTES, 'UTF-8');
$when = (new DateTime('now', new DateTimeZone('Asia/Almaty')))->format('d.m.Y H:i');

$text = "📋 <b>Новая заявка с сайта — {$source}</b>\n\n"
      . "👤 <b>Имя:</b> " . $esc($name) . "\n"
      . "📞 <b>Телефон:</b> " . $esc($phone) . "\n"
      . "📦 <b>Груз:</b> " . $esc($cargo !== '' ? $cargo : 'не указан') . "\n"
      . "🕐 <b>Дата и время:</b> {$when}";

$ch = curl_init('https://api.telegram.org/bot' . $config['token'] . '/sendMessage');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode([
        'chat_id'    => $config['chat_id'],
        'text'       => $text,
        'parse_mode' => 'HTML',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);
curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

reply(['ok' => $status === 200], $status === 200 ? 200 : 502);
