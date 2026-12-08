<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MasterDataClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly MasterDataClientService $mdmClient
    ) {}

    /**
     * Show the Administrator Yayasan profile and security settings page.
     */
    public function edit(Request $request): View
    {
        $admin = $request->user();

        return view('admin.profile.edit', [
            'admin' => $admin,
            'isMasterManaged' => $admin->isMasterManaged() || $this->mdmClient->isEnabled(),
            'mdmProfileUrl' => $this->mdmClient->ssoProfileUrl(),
            'mdmBaseUrl' => $this->mdmClient->baseUrl(),
        ]);
    }

    /**
     * Update the authenticated Administrator's basic profile details (local accounts only).
     */
    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user();
        if ($admin->isMasterManaged()) {
            return redirect()
                ->route('admin.profile.edit')
                ->with('info', 'Identitas akun dikelola terpusat oleh Master Data Yayasan. Silakan ubah profil Anda di Portal Master Data.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama lengkap administrator wajib diisi.',
            'email.required' => 'Alamat email login wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'phone.max' => 'Nomor kontak maksimal 30 karakter.',
        ]);

        $admin->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Profil akun Administrator Yayasan berhasil diperbarui.');
    }

    /**
     * Update the authenticated Administrator's account password (local accounts only).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $admin = $request->user();
        if ($admin->isMasterManaged()) {
            return redirect()
                ->route('admin.profile.edit')
                ->with('info', 'Kata sandi akun Master Data diubah melalui Portal Master Data / SSO Yayasan.');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai dengan akun Anda.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $admin->update([
            'password' => Hash::make($validated['password']),
        ]);

        $request->session()->regenerate();

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Kata sandi akun Administrator berhasil diperbarui.');
    }
}
