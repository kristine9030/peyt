<?php
// Copies what is on this PC (accounts, letters, pictures, video) into the online database. Run once:
//   C:\xampp\php\php.exe -d extension=pdo_pgsql tools\migrate.php
// First put the Neon connection string in storage/database-url.txt
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

$root = dirname(__DIR__);
$urlFile = "$root/storage/database-url.txt";
$url = trim((string)(getenv('DATABASE_URL') ?: (is_file($urlFile) ? file_get_contents($urlFile) : '')));
if (!preg_match('#^postgres(ql)?://#', $url)) {
    exit("Put the connection string (it starts with postgresql://) in storage/database-url.txt first.\n");
}
if (!extension_loaded('pdo_pgsql')) exit("Run it with: php -d extension=pdo_pgsql tools\\migrate.php\n");
putenv("DATABASE_URL=$url");
putenv('DATABASE_URL_UNPOOLED');
require "$root/app/bootstrap.php";

$from = open_sqlite();
$to = pg_connect_url($url);
create_cloud_schema($to);
if ((int)$to->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("The online database already has an account, so nothing was copied.\n");
}

$to->beginTransaction();
foreach (['journal', 'users', 'letters', 'settings', 'letter_reads', 'surprises', 'misses', 'files'] as $table) {
    $to->exec("DELETE FROM $table");
}
foreach (['users', 'letters', 'settings', 'journal', 'letter_reads', 'surprises', 'misses'] as $table) {
    $count = 0;
    foreach ($from->query("SELECT * FROM $table") as $row) {
        $columns = implode(',', array_keys($row));
        $marks = implode(',', array_fill(0, count($row), '?'));
        $to->prepare("INSERT INTO $table ($columns) VALUES ($marks)")->execute(array_values($row));
        $count++;
    }
    echo "$table: $count\n";
}
foreach (['users', 'letters', 'journal', 'surprises', 'misses'] as $table) {
    $to->exec("SELECT setval(pg_get_serial_sequence('$table','id'), COALESCE(MAX(id),0)+1, false) FROM $table");
}
$to->commit();

foreach (['video', 'thumb', 'companion', 'snoopy'] as $kind) {
    $name = setting($kind);
    if ($name === '') continue;
    $path = STORAGE . '/media/' . basename($name);
    if (!is_file($path)) { echo "$kind: file is missing, skipped\n"; set_setting($kind, ''); continue; }
    echo "$kind: uploading " . round(filesize($path) / 1048576, 1) . " MB...\n";
    $fh = fopen($path, 'rb');
    for ($offset = 0; ($data = fread($fh, CHUNK_BYTES)) !== false && $data !== ''; $offset += strlen($data)) {
        file_put_piece($name, $offset, $data);
    }
    fclose($fh);
}
echo "Done. Your online site now has your account and everything in it.\n";
