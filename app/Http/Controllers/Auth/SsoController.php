<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\MasterDataClientService;
use App\Services\MasterDataSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SsoController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient,
        private readonly MasterDataSyncService $syncService
    ) {}

    /**
     * Redirect user to centralized Portal Yayasan SSO login URL when configured.
     */
    public function redirect(): RedirectResponse
    {
        $ssoLoginUrl = $this->mdmClient->ssoLoginUrl();
        if ($ssoLoginUrl === null) {
            return redirect()->route('login')->with('status', 'Portal SSO terpusat belum diaktifkan. Silakan login menggunakan akun Master Data Yayasan.');
        }

        $separator = str_contains($ssoLoginUrl, '?') ? '&' : '?';

        return redirect()->away($ssoLoginUrl.$separator.'redirect_uri='.urlencode(route('sso.callback')));
    }

    /**
     * Verify SSO token handed back by Portal Yayasan against Master Data /api/v1/auth/me and sign the user in.
     */
    public function callback(Request $request): RedirectResponse
    {
        $token = trim((string) ($request->query('token') ?? $request->input('token', '')));
        if ($token === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Token SSO tidak ditemukan. Silakan masuk kembali melalui Portal Yayasan atau form login.',
            ]);
        }

        if (! $this->mdmClient->isEnabled()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Integrasi Master Data belum diaktifkan di SIAKRE.',
            ]);
        }

        $meResult = $this->mdmClient->me($token);
        if (! $meResult['ok']) {
            return redirect()->route('login')->withErrors([
                'email' => $meResult['message'],
            ]);
        }

        $mdmUser = $meResult['user'];
        if ($this->syncService->isStudentOrParent($mdmUser)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Siswa atau Orang Tua tidak memiliki akses ke portal SIAKRE.',
            ]);
        }

        $user = $this->syncService->syncAuthenticatedUser($mdmUser, $this->mdmClient->resolveToken($token));
        if (! $user->is_active || (! $user->isAdmin() && ! $user->hasActiveOperatorAccess())) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Yayasan Anda belum memiliki penugasan aktif sebagai Administrator atau Operator SISPENA di SIAKRE.',
            ]);
        }

        Auth::login($user);
        $user->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        if ($this->mdmClient->hasSystemToken()) {
            $request->session()->forget('mdm_token');
        } else {
            $request->session()->put('mdm_token', $token);
        }

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('operator.dashboard');
    }
}
