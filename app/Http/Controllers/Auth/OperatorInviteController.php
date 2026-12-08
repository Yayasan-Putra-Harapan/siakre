<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OperatorInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OperatorInviteController extends Controller
{
    public function __construct(
        private readonly OperatorInvitationService $invitationService
    ) {}

    /**
     * Show the self-service activation & password creation screen for an invited unit operator.
     */
    public function show(Request $request, string $token): View|Response
    {
        $invitation = $this->invitationService->findValidByToken($token);

        if ($invitation === null) {
            $raw = $this->invitationService->findByToken($token);

            return response()->view('auth.invite-invalid', [
                'reason' => $this->invitationService->explainInvalidReason($raw),
            ], 410);
        }

        return view('auth.invite-claim', [
            'invitation' => $invitation,
            'token' => $token,
            'currentUser' => $request->user(),
        ]);
    }

    /**
     * Set the operator's personal password, burn the invite token, and sign them into SIAKRE.
     */
    public function claim(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitationService->findValidByToken($token);
        if ($invitation === null) {
            return redirect()->route('operator.invite.show', ['token' => $token]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $operator = $this->invitationService->claimInvitation($invitation, $validated['password']);

        Auth::login($operator);
        $request->session()->regenerate();
        $request->session()->forget('mdm_token');

        $unitName = $operator->effectiveSchoolName();

        return redirect()
            ->route('operator.dashboard')
            ->with('status', "Akun Operator untuk {$unitName} berhasil diaktifkan! Kata sandi pribadi Anda telah tersimpan.");
    }
}
