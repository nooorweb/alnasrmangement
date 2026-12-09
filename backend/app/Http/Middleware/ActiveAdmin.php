<?php
namespace App\Http\Middleware;
use App\Models\Admin;
class ActiveAdmin
{
    public function handle($request, \Closure $next)
    {
        abort_unless($request->user() instanceof Admin && $request->user()->is_active,403);
        return $next($request);
    }
}
