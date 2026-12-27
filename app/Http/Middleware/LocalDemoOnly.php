<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class LocalDemoOnly {
    public function handle(Request $request, Closure $next) {
        abort_unless(app()->environment(['local','testing']),404);
        if (!app()->environment('testing')) abort_unless(in_array($request->ip(),['127.0.0.1','::1'],true),403);
        return $next($request);
    }
}
