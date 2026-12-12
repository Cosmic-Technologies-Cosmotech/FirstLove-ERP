<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class ActiveSonta
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth('sonta')->user()?->status || !auth('sonta')->user()?->username) {
            auth('sonta')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return to_route('sonta.login')->withErrors(['username' => 'This Sonta account is inactive. Contact your administrator.']);
        }
        return $next($request);
    }
}
