<?php
namespace App\Http\Middleware;
use App\Models\Admin;
use Illuminate\Support\Str;

class SharedAdministration
{
    public function handle($request, \Closure $next)
    {
        // Login-free payments still need a persistent receiver for receipt history.
        $request->setUserResolver(fn () => Admin::firstOrCreate(
            ['email' => 'administration@alnasrenglishacademy.com'],
            ['name' => 'Academy administration', 'password' => Str::random(64)]
        ));
        return $next($request);
    }
}
