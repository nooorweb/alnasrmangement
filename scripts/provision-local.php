<?php
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../backend/vendor/autoload.php';
$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (\App\Models\Admin::count()) {
    echo "An administrator already exists. Use php artisan alnasr:admin for another account.\n";
    exit(0);
}
$password = bin2hex(random_bytes(12));
\App\Models\Admin::create(['name'=>'Al-Nasr Administrator','email'=>'admin@alnasr.local','password'=>$password]);
file_put_contents(__DIR__.'/../LOCAL-ADMIN.txt', "Al-Nasr local administrator\nURL: http://localhost:8000/admin/\nEmail: admin@alnasr.local\nPassword: ".$password."\n\nChange this password in My profile after signing in. This file is excluded from Git and is outside Laravel's public directory.\n");
echo "Administrator created. Credentials are in LOCAL-ADMIN.txt outside the public directory.\n";
