<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && !$request->routeIs('password.change','password.change.update','logout')) {
            return redirect()->route('password.change')->with('warning','Demi keamanan, ubah password awal sebelum menggunakan sistem.');
        }
        return $next($request);
    }
}
