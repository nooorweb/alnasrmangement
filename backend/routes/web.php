<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
Route::get('/media/{filename}', function (string $filename) {
    abort_unless(preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$/D',$filename),404);
    foreach (['courses', 'students'] as $folder) {
        try {
            $file = Storage::disk('public')->path($folder.'/'.$filename);
            if (is_file($file)) {
                return response()->file($file,[
                    'X-Content-Type-Options' => 'nosniff',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }
        } catch (\Throwable $error) {
            report($error);
        }
    }
    abort(404);
});
Route::get('/admin/{path?}', function () {
    $file = public_path('admin/index.html');
    abort_unless(is_file($file), 503, 'Build the React admin first.');
    return response()->file($file);
})->where('path', '.*');
Route::get('/', fn () => redirect('/admin/'));
