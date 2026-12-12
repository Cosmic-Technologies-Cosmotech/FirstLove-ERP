<?php
namespace App\Http\Controllers\Sonta;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show() { return view('sonta.login'); }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        if (!Auth::guard('sonta')->attempt($data + ['status' => true])) {
            return back()->withErrors(['username' => 'Unable to sign in. Check your credentials or contact your administrator.'])->onlyInput('username');
        }
        Auth::guard('web')->logout();
        Auth::guard('bacenta')->logout();
        $request->session()->forget(['url.intended', 'auth.password_confirmed_at']);
        $request->session()->regenerate();
        return to_route('sonta.overview');
    }

    public function logout(Request $request)
    {
        foreach (['web', 'bacenta', 'sonta'] as $guard) Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('welcome');
    }
}
