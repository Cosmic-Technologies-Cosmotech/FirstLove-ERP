<?php

namespace App\Http\Controllers;

use App\Services\DashboardOverview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardOverview $overview): View
    {
        $validated = $request->validate([
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ]);

        // Match the web-first guard order on the shared dashboard route.
        $isAdmin = Auth::guard('web')->check() && !$request->is('bacenta/*');
        $bacenta = $isAdmin ? null : Auth::guard('bacenta')->user();
        $viewer = $isAdmin ? Auth::guard('web')->user()->name : $bacenta->bacenta_name;

        return view('dashboard2', [
            ...$overview->build($bacenta, isset($validated['service_id']) ? (int) $validated['service_id'] : null),
            'isAdmin' => $isAdmin,
            'viewer' => $viewer,
        ]);
    }
}
