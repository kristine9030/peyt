<?php
// Replaces ALL accounts with exactly two: the sender and the recipient.
//   php tools\set-accounts.php SENDER_NAME SENDER_PASSWORD RECIPIENT_NAME RECIPIENT_PASSWORD
// Works on this PC's database, or on the online one when storage/database-url.txt exists
// (then run it with: php -d extension=pdo_pgsql tools\set-accounts.php ...).
// Pass --force to also erase the recipient's journal, which cannot be opened without her old password.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

$args = array_values(array_filter($argv, fn($a) => $a !== '--force'));
$force = in_array('--force', $argv, true);
if (count($args) !== 5) exit("Usage: php tools\\set-accounts.php SENDER_NAME SENDER_PASSWORD RECIPIENT_NAME RECIPIENT_PASSWORD\n");
[, $senderName, $senderPass, $recipientName, $recipientPass] = $args;
if (strcasecmp($senderName, $recipientName) === 0) exit("The two usernames must be different.\n");

$urlFile = dirname(__DIR__) . '/storage/database-url.txt';
$online = is_file($urlFile);
if ($online) {
    if (!extension_loaded('pdo_pgsql')) exit("Run it with: php -d extension=pdo_pgsql tools\\set-accounts.php ...\n");
    putenv('DATABASE_URL=' . trim((string)file_get_contents($urlFile)));
    putenv('DATABASE_URL_UNPOOLED');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();
$journal = (int)$pdo->query('SELECT COUNT(*) FROM journal')->fetchColumn();
if ($journal > 0 && !$force) {
    exit("There are $journal journal entries. Replacing the recipient would lock them forever. Add --force if that is okay.\n");
}

$key = random_bytes(32);
$code = new_recovery_code();
$pdo->beginTransaction();
$pdo->exec('DELETE FROM journal');
$pdo->exec('DELETE FROM users');
q("INSERT INTO users (role, username, password_hash) VALUES ('sender',?,?)", [$senderName, password_hash($senderPass, PASSWORD_DEFAULT)]);
q("INSERT INTO users (role, username, password_hash, key_by_password, key_by_recovery) VALUES ('recipient',?,?,?,?)",
    [$recipientName, password_hash($recipientPass, PASSWORD_DEFAULT), wrap_key($key, $recipientPass), wrap_key($key, normalize_code($code))]);
set_setting('invite', '');   // nobody else can claim an account
$pdo->commit();

echo ($online ? 'ONLINE' : 'THIS PC') . " database now has exactly 2 accounts:\n";
echo "  sender    : $senderName\n  recipient : $recipientName\n";
echo "Recovery code for $recipientName (lets her reset her password and keeps her journal): $code\n";
