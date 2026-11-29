<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsOperator
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isOperator()) {
            abort(403, 'Akses ditolak. Portal ini khusus untuk Operator SISPENA Satuan Pendidikan.');
        }

        if (! $user->is_active || ! $user->hasActiveOperatorAccess()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Penugasan Operator SISPENA Anda pada SIAKRE tidak aktif atau telah diserahterimakan ke guru pengganti.',
            ]);
        }

        return $next($request);
    }
}
