<?php
declare(strict_types=1);

const TIMEZONE = 'Asia/Manila';          // used for scheduled letter dates and journal dates
const SESSION_DAYS = 30;
const PBKDF2_ROUNDS = 200000;

date_default_timezone_set(TIMEZONE);
define('STORAGE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage');
require __DIR__ . '/store.php';
// The free database holds 1 GB, so videos are capped lower there.
define('MAX_VIDEO_BYTES', (is_cloud() ? 400 : 1024) * 1024 * 1024);

foreach (is_cloud() ? [] : ['', '/sessions', '/media', '/uploads'] as $dir) {
    if (!is_dir(STORAGE . $dir) && !@mkdir(STORAGE . $dir, 0700, true) && !is_dir(STORAGE . $dir)) {
        http_response_code(500);
        exit('The storage folder is not writable.');
    }
}

function is_https(): bool
{
    if (is_cloud() && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') return true;
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function cookie_options(int $expires): array
{
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    $path = implode('/', array_map('rawurlencode', array_map('rawurldecode', explode('/', $path))));
    return ['expires' => $expires, 'path' => $path, 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax'];
}

function start_session(): void
{
    ini_set('session.gc_maxlifetime', (string)(SESSION_DAYS * 86400));
    ini_set('session.use_strict_mode', '1');
    if (is_cloud()) session_set_save_handler(new DbSessions(SESSION_DAYS * 86400), true);
    else session_save_path(STORAGE . '/sessions');
    $o = cookie_options(0);
    unset($o['expires']);
    session_set_cookie_params($o + ['lifetime' => SESSION_DAYS * 86400]);
    session_name('peyt_session');
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    if (is_cloud()) {
        $pdo = pg_connect_url(database_url());
        // One query tells us both that the tables exist and that they are filled in.
        // Each query crosses the internet to the database, so the fewer the faster.
        try {
            seed($pdo);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42P01') throw $e;   // 42P01: the tables are not there yet
            create_cloud_schema($pdo);
            seed($pdo);
        }
        return $pdo;
    } else {
        $pdo = open_sqlite();
    }
    seed($pdo);
    return $pdo;
}

function open_sqlite(): PDO
{
    $pdo = new PDO('sqlite:' . STORAGE . '/app.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 4000; PRAGMA secure_delete = ON');
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY,
            role TEXT NOT NULL UNIQUE CHECK (role IN ('sender','recipient')),
            username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            password_hash TEXT NOT NULL,
            key_by_password TEXT,
            key_by_recovery TEXT,
            session_version INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS letters (
            id INTEGER PRIMARY KEY,
            title TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT '',
            preview TEXT NOT NULL DEFAULT '',
            body TEXT NOT NULL,
            unlock_mode TEXT NOT NULL DEFAULT 'locked' CHECK (unlock_mode IN ('locked','open','scheduled')),
            unlock_date TEXT,
            position INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS journal (
            id INTEGER PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            content TEXT NOT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT
        );
        CREATE TABLE IF NOT EXISTS letter_reads (letter_id INTEGER PRIMARY KEY);
        CREATE TABLE IF NOT EXISTS surprises (id INTEGER PRIMARY KEY, message TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS misses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            from_role TEXT NOT NULL CHECK (from_role IN ('sender','recipient')),
            day TEXT NOT NULL,
            note TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL,
            seen INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS attempts (who TEXT NOT NULL, at INTEGER NOT NULL);
    SQL);
    return $pdo;
}

function seed(PDO $pdo): void
{
    $done = $pdo->query("SELECT name FROM settings WHERE name IN ('seeded','surprises_seeded')")->fetchAll(PDO::FETCH_COLUMN);
    if (count($done) === 2) return;
    if (!in_array('seeded', $done, true)) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('INSERT INTO letters (title, category, preview, body, position) VALUES (?,?,?,?,?)');
        foreach (require __DIR__ . '/seed.php' as $i => $l) {
            $st->execute([$l[0], $l[1], $l[2], $l[3], $i + 1]);
        }
        $pdo->exec("INSERT INTO settings (name, value) VALUES ('seeded','1')");
        $pdo->commit();
    }
    if (!in_array('surprises_seeded', $done, true)) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('INSERT INTO surprises (message) VALUES (?)');
        foreach ([
            'Psst. You are my favorite thought of the day. ♡',
            'One day, one patient, one breath at a time, Doc. I am proud of you.',
            'Drink your water. Yes, even doctors. Especially you.',
            'If you are reading this, you owe me one hug. No refunds.',
            'Your kaingayan is my favorite sound.',
            'You did enough today. Come rest.',
        ] as $message) {
            $st->execute([$message]);
        }
        $pdo->exec("INSERT INTO settings (name, value) VALUES ('surprises_seeded','1')");
        $pdo->commit();
    }
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function setting(string $name, string $default = ''): string
{
    $v = q('SELECT value FROM settings WHERE name=?', [$name])->fetchColumn();
    return $v === false ? $default : (string)$v;
}

function set_setting(string $name, string $value): void
{
    q('INSERT INTO settings (name, value) VALUES (?,?) ON CONFLICT(name) DO UPDATE SET value=excluded.value', [$name, $value]);
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $page, array $extra = []): string
{
    return 'index.php?' . http_build_query(['p' => $page] + $extra);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

/* ---------- accounts ---------- */

function current_user(): ?array
{
    if (empty($_SESSION['uid'])) return null;
    $u = q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch();
    if (!$u || (int)$u['session_version'] !== ($_SESSION['ver'] ?? 0)) return null;
    return $u;
}

function user_by_role(string $role): ?array
{
    return q('SELECT * FROM users WHERE role=?', [$role])->fetch() ?: null;
}

function log_in(array $u): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$u['id'], 'ver' => (int)$u['session_version']];
}

function log_out(): void
{
    $_SESSION = [];
    session_destroy();
    setcookie('peyt_key', '', cookie_options(1));
    setcookie(session_name(), '', cookie_options(1));
}

function throttle_key(string $who): string
{
    // Behind Vercel the visitor's address arrives in a header that Vercel sets itself.
    $ip = is_cloud() ? explode(',', $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')[0] : ($_SERVER['REMOTE_ADDR'] ?? '');
    return $who . '|' . trim($ip);
}

function too_many_attempts(string $who): bool
{
    q('DELETE FROM attempts WHERE at < ?', [time() - 900]);
    return q('SELECT COUNT(*) FROM attempts WHERE who=?', [throttle_key($who)])->fetchColumn() >= 8;
}

function record_attempt(string $who): void
{
    q('INSERT INTO attempts (who, at) VALUES (?,?)', [throttle_key($who), time()]);
}

/** The "create the sender account" screen exists only for the very first setup, by someone who holds the key. */
function setup_allowed(): bool
{
    if (is_local_request()) return true;
    return is_cloud() ? (string)getenv('SETUP_KEY') !== '' : is_file(STORAGE . '/setup-key.txt');
}

function is_local_request(): bool
{
    return !is_cloud() && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/* ---------- journal encryption ----------
 * A random journal key is stored only in wrapped form: once under the recipient's password
 * and once under their recovery code. While they are logged in, the key is split between
 * the server session and a cookie on their device.
 */

function seal(string $plain, string $key): string
{
    $iv = random_bytes(12);
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function unseal(string $blob, string $key): ?string
{
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 28) return null;
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? null : $plain;
}

function wrap_key(string $key, string $secret): string
{
    $salt = random_bytes(16);
    return base64_encode($salt) . ':' . seal($key, hash_pbkdf2('sha256', $secret, $salt, PBKDF2_ROUNDS, 32, true));
}

function unwrap_key(string $wrapped, string $secret): ?string
{
    [$salt, $blob] = explode(':', $wrapped, 2) + [1 => ''];
    return unseal($blob, hash_pbkdf2('sha256', $secret, (string)base64_decode($salt), PBKDF2_ROUNDS, 32, true));
}

function hold_journal_key(string $key): void
{
    $pad = random_bytes(32);
    $_SESSION['jkey'] = base64_encode($key ^ $pad);
    setcookie('peyt_key', base64_encode($pad), cookie_options(time() + SESSION_DAYS * 86400));
    $_COOKIE['peyt_key'] = base64_encode($pad);
}

function journal_key(): ?string
{
    $a = base64_decode((string)($_SESSION['jkey'] ?? ''), true);
    $b = base64_decode((string)($_COOKIE['peyt_key'] ?? ''), true);
    return ($a && $b && strlen($a) === 32 && strlen($b) === 32) ? $a ^ $b : null;
}

function new_recovery_code(): string
{
    return implode('-', str_split(strtoupper(bin2hex(random_bytes(10))), 4));
}

function normalize_code(string $code): string
{
    return strtoupper(preg_replace('/[^0-9a-f]/i', '', $code));
}

/* ---------- letters ---------- */

function is_unlocked(array $l): bool
{
    return $l['unlock_mode'] === 'open'
        || ($l['unlock_mode'] === 'scheduled' && $l['unlock_date'] && date('Y-m-d') >= $l['unlock_date']);
}

function lock_message(array $l): string
{
    if ($l['unlock_mode'] === 'scheduled' && $l['unlock_date']) {
        return 'Patience, baby. This one opens on ' . date('F j, Y', strtotime($l['unlock_date'])) . '. ♡';
    }
    return 'Shhh, not yet, Doc. This little surprise is still wrapped, and it opens when your sender says it\'s time. ♡';
}

function has_new_letter(): bool
{
    $read = q('SELECT letter_id FROM letter_reads')->fetchAll(PDO::FETCH_COLUMN);
    foreach (letters() as $l) {
        if (is_unlocked($l) && !in_array($l['id'], $read)) return true;
    }
    return false;
}

function letters(): array
{
    return q('SELECT * FROM letters ORDER BY position, id')->fetchAll();
}

/* ---------- media ---------- */

function media_url(string $kind): string
{
    $file = setting($kind);
    return $file === '' ? '' : 'media.php?f=' . $kind . '&v=' . substr($file, 0, 8);
}

function replace_media(string $kind, string $newFile): void
{
    $old = setting($kind);
    set_setting($kind, $newFile);
    if ($old !== '' && $old !== $newFile) media_delete($old);
}
