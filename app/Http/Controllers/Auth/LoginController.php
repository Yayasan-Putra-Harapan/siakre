<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MasterDataClientService;
use App\Services\MasterDataSyncService;
use App\Services\OidcSsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient,
        private readonly MasterDataSyncService $syncService,
        private readonly OidcSsoService $oidcSso
    ) {}

    /**
     * Show the application login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole();
        }

        return view('auth.login');
    }

    /**
     * Handle a login request using Yayasan Master Data API when enabled, or local auth otherwise.
     */
    public function login(Request $request): RedirectResponse
    {
        $rawLogin = trim((string) ($request->input('login') ?? $request->input('email', '')));
        $request->merge(['email' => $rawLogin]);

        $rules = $this->mdmClient->isEnabled()
            ? ['email' => ['required', 'string'], 'password' => ['required', 'string']]
            : ['email' => ['required', 'email'], 'password' => ['required', 'string']];

        $credentials = $request->validate($rules, [
            'email.required' => $this->mdmClient->isEnabled()
                ? 'Email atau username akun Yayasan wajib diisi.'
                : 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if ($this->mdmClient->isEnabled()) {
            return $this->loginViaMasterData($request, $credentials['email'], $credentials['password'], $remember);
        }

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi yang Anda masukkan salah.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun Anda saat ini dinonaktifkan. Silakan hubungi Administrator Yayasan.',
            ])->onlyInput('email');
        }

        if (! $user->isAdmin() && ! $user->hasActiveOperatorAccess()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun Yayasan Anda tidak memiliki penugasan aktif sebagai Operator SISPENA atau Admin pada sistem SIAKRE.',
            ])->onlyInput('email');
        }

        $user->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        return $this->redirectBasedOnRole();
    }

    /**
     * Authenticate user against Master Data API (mdm.putraharapan.my.id) and enforce SIAKRE roles.
     */
    private function loginViaMasterData(Request $request, string $login, string $password, bool $remember): RedirectResponse
    {
        $result = $this->mdmClient->login($login, $password, 'siakre_web');

        if (! $result['ok']) {
            $claimedLogin = $this->attemptClaimedInviteOperatorLogin($request, $login, $password, $remember);
            if ($claimedLogin !== null) {
                return $claimedLogin;
            }

            return back()->withErrors([
                'email' => $result['message'],
            ])->onlyInput('email');
        }

        $token = (string) $result['data']['token'];
        $mdmUser = (array) $result['data']['user'];

        if ($this->syncService->isStudentOrParent($mdmUser)) {
            $this->mdmClient->logout($token);

            return back()->withErrors([
                'email' => 'Akun Siswa atau Orang Tua tidak memiliki akses ke portal akreditasi SIAKRE.',
            ])->onlyInput('email');
        }

        $user = $this->syncService->syncAuthenticatedUser($mdmUser, $this->mdmClient->resolveToken($token));

        if (! $user->is_active) {
            $this->mdmClient->logout($token);

            return back()->withErrors([
                'email' => 'Akun Anda saat ini dinonaktifkan di Master Data Yayasan.',
            ])->onlyInput('email');
        }

        if (! $user->isAdmin() && ! $user->hasActiveOperatorAccess()) {
            $this->mdmClient->logout($token);

            return back()->withErrors([
                'email' => 'Akun Yayasan Anda belum ditugaskan sebagai Administrator Yayasan atau Operator SISPENA aktif pada unit sekolah di SIAKRE. Hubungi Administrator Yayasan.',
            ])->onlyInput('email');
        }

        Auth::login($user, $remember);
        $user->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        // When SIAKRE uses a single static MDM system token, immediately revoke the temporary per-login token
        // so personal_access_tokens on Master Data never accumulate even if the user never clicks Logout.
        if ($this->mdmClient->hasSystemToken()) {
            $this->mdmClient->logout($token);
            $request->session()->forget('mdm_token');
        } else {
            $request->session()->put('mdm_token', $token);
        }

        return $this->redirectBasedOnRole();
    }

    /**
     * Allow an invited operator who claimed their personal SIAKRE password via invite link to sign in
     * seamlessly while enforcing Admin PIC authorization.
     */
    private function attemptClaimedInviteOperatorLogin(
        Request $request,
        string $login,
        string $password,
        bool $remember
    ): ?RedirectResponse {
        $localUser = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if ($localUser === null || $localUser->isAdmin() || ! $localUser->hasClaimedInvitePassword()) {
            return null;
        }

        if (! Hash::check($password, (string) $localUser->password)) {
            return null;
        }

        if (! $localUser->is_active) {
            return back()->withErrors([
                'email' => 'Akun Anda saat ini dinonaktifkan. Silakan hubungi Administrator Yayasan.',
            ])->onlyInput('email');
        }

        if (! $localUser->hasActiveOperatorAccess()) {
            return back()->withErrors([
                'email' => 'Akun Yayasan Anda belum ditugaskan atau aksesnya telah dicabut dari Penanggung Jawab (PJ) / Operator aktif pada unit sekolah di SIAKRE. Hubungi Administrator Yayasan.',
            ])->onlyInput('email');
        }

        Auth::login($localUser, $remember);
        $localUser->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->forget('mdm_token');

        return $this->redirectBasedOnRole();
    }

    /**
     * Log the user out of the application and revoke any active Master Data token.
     */
    public function logout(Request $request): RedirectResponse
    {
        $mdmToken = (string) $request->session()->get('mdm_token', '');
        $wasSso = (bool) $request->session()->get('sso_authenticated', false);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($mdmToken !== '' && $this->mdmClient->isEnabled()) {
            $this->mdmClient->logout($mdmToken);
        }

        if ($wasSso && $this->oidcSso->isEnabled()) {
            return redirect()->away($this->oidcSso->buildLogoutUrl());
        }

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari sistem.');
    }

    /**
     * Redirect authenticated user to their appropriate dashboard.
     */
    private function redirectBasedOnRole(): RedirectResponse
    {
        $user = Auth::user();

        if ($user && $user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('operator.dashboard'));
    }
}
