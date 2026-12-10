<?php
declare(strict_types=1);

// Never send PHP diagnostics into the binary image response.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

/**
 * IP 签名档 - PHP 8.5 compatible
 * Requirements: PHP 8.1+, GD (FreeType), cURL, mbstring (optional).
 */

use UAParser\Parser;

header('Content-Type: image/gif');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/vendor/autoload.php';

const IMAGE_FILE = __DIR__ . '/xhxh.jpg';
const FONT_FILE  = __DIR__ . '/msyh.ttc';

function requestIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '未知';
}

function clientUserAgent(): string
{
    return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? '未知浏览器'), 0, 1024);
}


function ipLocation(string $ip): string
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return '火星';
    }

    if (!function_exists('curl_init')) {
        return '';
    }

    $url = 'https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country,region,city';
    $ch = curl_init($url);
    if ($ch === false) {
        return '';
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'IP-Signature/2.0',
    ]);

    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if (!is_string($body) || $status !== 200) {
        return '';
    }

    try {
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        return '';
    }

    if (!is_array($data) || ($data['success'] ?? false) !== true) {
        return '';
    }

    $parts = [];
    foreach (['country', 'region', 'city'] as $key) {
        $value = trim((string)($data[$key] ?? ''));
        if ($value !== '' && !in_array($value, $parts, true)) {
            $parts[] = $value;
        }
    }

    return implode(' ', $parts);
}

function safeText(string $text, int $maxLength = 120): string
{
    $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text) ?? '';
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }
    return substr($text, 0, $maxLength);
}

function writeLine(GdImage $image, int $size, int $x, int $y, int $color, string $font, string $text): void
{
    $result = imagettftext($image, $size, 0, $x, $y, $color, $font, safeText($text));
    // Keep rendering resilient if a font/text combination is unsupported.
    if ($result === false) {
        imagestring($image, 3, $x, max(0, $y - 18), safeText($text, 90), $color);
    }
}

if (!extension_loaded('gd') || !function_exists('imagecreatefromjpeg') || !function_exists('imagettftext')) {
    http_response_code(500);
    exit;
}

if (!is_file(IMAGE_FILE) || !is_readable(IMAGE_FILE) || !is_file(FONT_FILE) || !is_readable(FONT_FILE)) {
    http_response_code(500);
    exit;
}

$image = imagecreatefromjpeg(IMAGE_FILE);
if (!$image instanceof GdImage) {
    http_response_code(500);
    exit;
}

$ip = requestIp();
$ua = clientUserAgent();
$extra = (string)($_GET['s'] ?? '');
$extra = str_replace(' ', '+', $extra);
$decodedExtra = base64_decode($extra, true);
$extra = is_string($decodedExtra) ? $decodedExtra : '';
$extra = safeText($extra, 100);

$os = '未知系统';
$browser = '未知浏览器';

try {
    $parser = Parser::create();
    $parsed = $parser->parse($ua);
    $osValue = $parsed->os->toString();
    $browserValue = $parsed->ua->family;
    if (is_string($osValue) && $osValue !== '') {
        $os = $osValue;
    }
    if (is_string($browserValue) && $browserValue !== '') {
        $browser = $browserValue;
    }
} catch (Throwable $e) {
    // null
}

$location = ipLocation($ip);
$weekdays = ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六'];

$black = imagecolorallocate($image, 0, 0, 0);
$pink = imagecolorallocate($image, 255, 98, 221);
$font = FONT_FILE;

writeLine($image, 15, 10, 30, $pink, $font, '欢迎您');
writeLine($image, 15, 10, 62, $pink, $font, '现在是' . date('Y年n月j日') . $weekdays[(int)date('w')]);
writeLine($image, 15, 10, 94, $pink, $font, '您当前IP是' . $ip);
writeLine($image, 15, 10, 126, $pink, $font, '您现在在' . ($location !== '' ? $location : 'Mars'));
writeLine($image, 15, 10, 158, $pink, $font, '您使用的是' . $os . '操作系统');
writeLine($image, 15, 10, 190, $pink, $font, '您使用的是' . $browser . '浏览器');
if ($extra !== '') {
    writeLine($image, 13, 10, 204, $black, $font, $extra);
}

imagegif($image);
