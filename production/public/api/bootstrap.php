<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
function reply(array $data, int $status = 200): never {
    http_response_code($status); echo json_encode($data, JSON_THROW_ON_ERROR); exit;
}
set_exception_handler(function(Throwable $e): void {
    error_log('TIP request failed: ' . get_class($e)); reply(['error'=>'Service temporarily unavailable.'], 500);
});
$config = require dirname(__DIR__, 2) . '/tip-config.php';
if (strlen($config['rate_limit_key'] ?? '') < 32) reply(['error'=>'Service not configured.'], 503);
$db = new PDO($config['db_dsn'], $config['db_user'], $config['db_password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec("SET time_zone = '+00:00'");
function input(): array {
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''),'application/json')) reply(['error'=>'Expected a JSON request.'],415);
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) reply(['error'=>'Request too large.'],413);
    $raw = file_get_contents('php://input', false, null, 0, 16385);
    if (strlen($raw) > 16384) reply(['error'=>'Request too large.'],413);
    try { $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR); } catch (JsonException) { reply(['error'=>'Invalid request.'],400); }
    if (!is_array($data)) reply(['error'=>'Invalid request.'],400); return $data;
}
function field(array $data, string $key, int $max, bool $required = false): string {
    $value = $data[$key] ?? ''; if (!is_string($value)) reply(['error'=>'Invalid '.$key],422);
    $value = trim($value); if (($required && $value === '') || mb_strlen($value) > $max) reply(['error'=>'Check '.$key],422); return $value;
}
function reference(string $prefix): string { return $prefix . '-' . strtoupper(bin2hex(random_bytes(10))); }
function rate_limit(string $action, int $max, int $seconds): void {
    global $db, $config;
    $key = hash_hmac('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), $config['rate_limit_key']);
    $db->prepare('INSERT INTO rate_limits(bucket,hits,expires_at) VALUES(?,1,DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND)) ON DUPLICATE KEY UPDATE hits=IF(expires_at<=UTC_TIMESTAMP(),1,hits+1), expires_at=IF(expires_at<=UTC_TIMESTAMP(),VALUES(expires_at),expires_at)')->execute([$key,$seconds]);
    $q=$db->prepare('SELECT hits FROM rate_limits WHERE bucket=?'); $q->execute([$key]);
    if ((int)$q->fetchColumn()>$max) reply(['error'=>'Too many attempts. Please try later.'],429);
}
function require_post(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(['error'=>'Method not allowed.'],405); }
function email_field(array $data, string $key, bool $required): string {
    $email=field($data,$key,254,$required); if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) reply(['error'=>'Enter a valid email.'],422); return $email;
}
