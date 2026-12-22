<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/art.php';
require __DIR__ . '/app/actions.php';
require __DIR__ . '/app/views/recipient.php';
require __DIR__ . '/app/views/sender.php';
require __DIR__ . '/app/views/auth.php';

set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;background:#fff8e1;text-align:center;padding:3em">'
        . '<h2>Oh no, a ribbon got tangled.</h2><p>Something went wrong. Please <a href="index.php">try again</a>.</p>';
});

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");

// On Vercel the disk is wiped, so running without the database would silently lose everything.
if (!is_cloud() && (getenv('VERCEL') || getenv('VERCEL_ENV'))) {
    http_response_code(503);
    exit('The database is not connected yet. In Vercel, connect the Neon database to this project and redeploy.');
}

start_session();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post($user);
}

$page = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'door';

if ($page === 'api-misses') {
    if (!$user) json_out(['error' => 'Please log in again.'], 403);
    $month = is_string($_GET['month'] ?? null) && preg_match('/^\d{4}-\d{2}$/', $_GET['month']) ? $_GET['month'] : date('Y-m');
    $columns = 'SELECT id, from_role, day, note, created_at FROM misses';
    json_out([
        'me' => $user['role'],
        'entries' => q("$columns WHERE substr(day,1,7)=? ORDER BY id", [$month])->fetchAll(),
        'unseen' => q("$columns WHERE from_role<>? AND seen=0 ORDER BY id", [$user['role']])->fetchAll(),
    ]);
}

$public = ['setup', 'claim', 'login', 'recover'];
$shared = ['door', 'home', 'letters', 'letter', 'peyt', 'journal', 'misses', 'account'];
$senderOnly = ['dashboard', 'manage-letters', 'edit-letter', 'manage-peyt', 'preview'];

if (!user_by_role('sender')) {
    // Visitors never see the account-creation screen; only the owner can open it.
    $page = setup_allowed() ? 'setup' : 'login';
} elseif (!$user) {
    if ($page === 'setup' || !in_array($page, $public, true)) {
        if ($page !== 'login') redirect(url('login'));
    }
} elseif (in_array($page, $public, true)) {
    redirect(url($user['role'] === 'sender' ? 'dashboard' : 'door'));
} elseif ($page === 'recovery-code') {
    if ($user['role'] !== 'recipient' || empty($_SESSION['recovery_code'])) redirect(url('home'));
} elseif (in_array($page, $senderOnly, true)) {
    if ($user['role'] !== 'sender') {
        http_response_code(403);
        redirect(url('home'));
    }
} elseif (!in_array($page, $shared, true)) {
    redirect(url('home'));
}

ob_start();
$view = 'view_' . str_replace('-', '_', $page);
in_array($page, $public, true) || $page === 'recovery-code' ? $view() : $view($user);
$content = ob_get_clean();
if ($page !== 'recovery-code' && $user) unset($_SESSION['recovery_code']);

$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$asset = fn(string $f) => "assets/$f?v=" . filemtime(__DIR__ . "/assets/$f");
$wide = in_array($page, $senderOnly, true) || ($page === 'misses' && $user['role'] === 'sender');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffe89a">
    <meta name="robots" content="noindex, nofollow">
    <title>Merry Christmas, Baby ♡</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><text y='26' font-size='28'>🎁</text></svg>">
    <link rel="stylesheet" href="<?= $asset('fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= $asset('style.css') ?>">
    <script src="<?= $asset('app.js') ?>" defer></script>
</head>
<body class="page-<?= e($page) ?>"<?php if ($user && $page !== 'recovery-code'): ?> data-role="<?= e($user['role']) ?>" data-csrf="<?= csrf() ?>"<?php endif; ?>>
    <?= festive_background() ?>
    <div class="sparkles" aria-hidden="true"><span>✦</span><span>♡</span><span>✧</span><span>✦</span><span>♡</span></div>
    <?php if ($user && $user['role'] === 'sender' && !$wide && $page !== 'account'): ?>
        <a class="preview-bar" href="<?= url('dashboard') ?>" target="_top">Previewing as your person · Back to dashboard</a>
    <?php endif; ?>
    <main class="<?= $wide ? 'wide' : '' ?>">
        <?php foreach ($flashes as [$type, $message]): ?>
            <p class="flash <?= e($type) ?>" role="status"><?= e($message) ?></p>
        <?php endforeach; ?>
        <?= $content ?>
        <?php if ($user && in_array($page, ['home', 'dashboard'], true)): ?>
            <footer>
                <a href="<?= url('account') ?>">Account</a>
                <form method="post"><?= csrf_field() ?><button class="link" name="action" value="logout">Log out</button></form>
            </footer>
        <?php endif; ?>
    </main>
</body>
</html>
