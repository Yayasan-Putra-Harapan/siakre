<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\MasterDataClientService;
use App\Services\MasterDataSyncService;
use App\Services\OidcSsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient,
        private readonly MasterDataSyncService $syncService,
        private readonly OidcSsoService $oidcSso
    ) {}

    /**
     * Redirect user to centralized Portal Yayasan OIDC SSO login (or legacy MDM SSO URL).
     */
    public function redirect(Request $request): RedirectResponse
    {
        if ($this->oidcSso->isEnabled()) {
            $state = Str::random(40);
            $nonce = Str::random(40);
            $codeVerifier = Str::random(64);

            $request->session()->put([
                'sso_state' => $state,
                'sso_nonce' => $nonce,
                'sso_code_verifier' => $codeVerifier,
            ]);

            return redirect()->away(
                $this->oidcSso->buildAuthorizationUrl($state, $nonce, $codeVerifier)
            );
        }

        $ssoLoginUrl = $this->mdmClient->ssoLoginUrl();
        if ($ssoLoginUrl === null) {
            return redirect()->route('login')->with('status', 'Portal SSO terpusat belum diaktifkan. Silakan login menggunakan akun Master Data Yayasan.');
        }

        $separator = str_contains($ssoLoginUrl, '?') ? '&' : '?';

        return redirect()->away($ssoLoginUrl.$separator.'redirect_uri='.urlencode(route('sso.callback')));
    }

    /**
     * Handle OIDC Authorization Code callback (with RS256 JWKS verification) or legacy MDM SSO token callback.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($this->oidcSso->isEnabled() && ($request->has('code') || $request->has('state') || $request->has('error'))) {
            return $this->handleOidcCallback($request);
        }

        return $this->handleLegacyTokenCallback($request);
    }

    private function handleOidcCallback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('sso_state', '');
        $expectedNonce = (string) $request->session()->pull('sso_nonce', '');
        $codeVerifier = (string) $request->session()->pull('sso_code_verifier', '');
        $incomingState = (string) $request->query('state', '');

        abort_if(
            $expectedState === '' || $incomingState === '' || ! hash_equals($expectedState, $incomingState),
            419,
            'State SSO tidak cocok atau sesi login telah kedaluwarsa.'
        );

        if ($request->filled('error')) {
            $description = trim((string) $request->query('error_description', 'Akses SSO ditolak oleh portal Yayasan.'));

            return redirect()->route('login')->withErrors([
                'email' => $description,
            ]);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '' || $codeVerifier === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Kode otorisasi SSO tidak ditemukan. Silakan coba masuk kembali.',
            ]);
        }

        $tokenResult = $this->oidcSso->exchangeCodeForTokens($code, $codeVerifier);
        if (! $tokenResult['ok']) {
            return redirect()->route('login')->withErrors([
                'email' => $tokenResult['message'] ?? 'Gagal menukar kode otorisasi SSO.',
            ]);
        }

        $tokens = $tokenResult['tokens'] ?? [];
        $idToken = (string) ($tokens['id_token'] ?? '');
        if ($idToken === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'ID Token tidak diterima dari server SSO Yayasan.',
            ]);
        }

        $verifyResult = $this->oidcSso->verifyIdToken($idToken, $expectedNonce);
        if (! $verifyResult['ok']) {
            return redirect()->route('login')->withErrors([
                'email' => $verifyResult['message'] ?? 'Verifikasi ID Token SSO gagal.',
            ]);
        }

        $claims = $verifyResult['claims'] ?? [];
        if ((! isset($claims['email']) || ! isset($claims['role'])) && ! empty($tokens['access_token'])) {
            $userInfo = $this->oidcSso->fetchUserInfo((string) $tokens['access_token']);
            $claims = array_merge($userInfo, $claims);
        }

        $mdmUser = $this->oidcSso->mapClaimsToMdmUser($claims);

        if ($this->syncService->isStudentOrParent($mdmUser)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Siswa atau Orang Tua tidak memiliki akses ke portal SIAKRE.',
            ]);
        }

        $user = $this->syncService->syncAuthenticatedUser($mdmUser);
        if (! $user->is_active || (! $user->isAdmin() && ! $user->hasActiveOperatorAccess())) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Yayasan Anda belum memiliki penugasan aktif sebagai Administrator atau Operator SISPENA di SIAKRE.',
            ]);
        }

        Auth::login($user, true);
        $user->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->forget('mdm_token');
        $request->session()->put('sso_authenticated', true);

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('operator.dashboard');
    }

    private function handleLegacyTokenCallback(Request $request): RedirectResponse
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

        Auth::login($user, true);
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
