<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
Route::get('/media/{filename}', function (string $filename) {
    abort_unless(preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$/D',$filename),404);
    $disk = Storage::disk('public');
    $file = $disk->path('students/'.$filename);
    if (!is_file($file)) $file = $disk->path('courses/'.$filename);
    abort_unless(is_file($file),404);
    return response()->file($file,[
        'X-Content-Type-Options' => 'nosniff',
        'Access-Control-Allow-Origin' => '*',
    ]);
});
Route::get('/admin/{path?}', function () {
    $file = public_path('admin/index.html');
    abort_unless(is_file($file), 503, 'Build the React admin first.');
    return response()->file($file);
})->where('path', '.*');
Route::get('/', fn () => redirect('/admin/'));
