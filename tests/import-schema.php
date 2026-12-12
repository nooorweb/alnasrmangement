<?php
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../backend/vendor/autoload.php';
$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$config = config('database.connections.mysql');
$pdo = new PDO('mysql:host='.$config['host'].';port='.$config['port'].';charset=utf8mb4',$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$database = 'alnasr_import_check_'.bin2hex(random_bytes(4));
try {
    $quote = chr(96);
    $sql = str_replace($quote.'alnasr_academy'.$quote,$quote.$database.$quote,file_get_contents(__DIR__.'/../schema.sql'));
    $pdo->exec($sql);
    if ((int)$pdo->query('SELECT COUNT(*) FROM '.$database.'.courses')->fetchColumn() !== 10) throw new RuntimeException('Expected ten seeded courses.');
    foreach (['students','enrollments','fees','payments','admins','personal_access_tokens'] as $table) {
        if ((int)$pdo->query('SELECT COUNT(*) FROM '.$database.'.'.$table)->fetchColumn() !== 0) throw new RuntimeException('Seed SQL contains personal or authentication records.');
    }
    config(['database.connections.mysql.database' => $database]);
    \Illuminate\Support\Facades\DB::purge('mysql');
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
    $admin = $pdo->query("SELECT password FROM ".$database.".admins WHERE email = 'admin@alnasrenglishacademy.com'")->fetchColumn();
    if (!$admin || !password_verify('admin', $admin)) throw new RuntimeException('Default administrator migration did not provision the requested credentials.');
    $migrations = $pdo->query('SELECT migration FROM '.$database.'.migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
    $expected = array_map(fn ($file) => basename($file, '.php'), glob(__DIR__.'/../backend/database/migrations/*.php'));
    sort($expected);
    if ($migrations !== $expected) throw new RuntimeException('Migration history does not match the application.');
    echo "PASS: schema.sql imports into MariaDB, with ten courses, matching migration history, no personal records and a migrated default administrator.\n";
} finally {
    if (!preg_match('/^alnasr_import_check_[a-f0-9]{8}$/D',$database)) throw new RuntimeException('Unexpected test database.');
    $pdo->exec('DROP DATABASE IF EXISTS '.$database);
}
