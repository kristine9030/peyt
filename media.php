<?php
// Serves private uploads to the two logged-in accounts only, with Range support for video seeking.
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

start_session();
$user = current_user();
session_write_close();   // do not block other requests while streaming

$kind = $_GET['f'] ?? '';
if (!$user) { http_response_code(403); exit; }
if (!in_array($kind, ['video', 'thumb', 'companion', 'snoopy'], true)) { http_response_code(404); exit; }

$name = setting($kind);
$size = $name === '' ? null : media_size($name);
if ($size === null) { http_response_code(404); exit; }

$types = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
          'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
$start = 0;
$end = $size - 1;

header('Content-Type: ' . ($types[pathinfo($name, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
header('Accept-Ranges: bytes');

if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') {
        $start = max(0, $size - (int)$m[2]);
    } else {
        $start = (int)$m[1];
        if ($m[2] !== '') $end = min($end, (int)$m[2]);
    }
    if ($start > $end) {
        http_response_code(416);
        header("Content-Range: bytes */$size");
        exit;
    }
    if (is_cloud()) $end = min($end, $start + CLOUD_RANGE_BYTES - 1);
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
// On Vercel a whole file is streamed without a length, which is allowed past the response size limit.
if (!is_cloud() || http_response_code() === 206) header('Content-Length: ' . ($end - $start + 1));

while (ob_get_level()) ob_end_clean();
set_time_limit(0);
media_output($name, $start, $end);
