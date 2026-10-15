<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // ログインしていて、かつ admin_status が true の場合のみ通す
        if (auth()->check() && auth()->user()->admin_status) {
            return $next($request);
        }

        return redirect('/login');
    }
}
