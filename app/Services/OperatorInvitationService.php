<?php

namespace App\Services;

use App\Models\OperatorAssignment;
use App\Models\OperatorInvitation;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OperatorInvitationService
{
    public const VALID_DAYS = 7;

    /**
     * Issue a fresh single-use invitation link for an assigned operator and revoke previous open links.
     *
     * @return array{
     *     invitation: OperatorInvitation,
     *     plain_token: string,
     *     url: string,
     *     expires_at: Carbon,
     *     whatsapp_message: string
     * }
     */
    public function issueForOperator(
        User $operator,
        SchoolUnit $unit,
        ?OperatorAssignment $assignment = null,
        ?User $invitedBy = null
    ): array {
        return DB::transaction(function () use ($operator, $unit, $assignment, $invitedBy): array {
            $this->revokeActiveForUser($operator);

            $plainToken = Str::random(64);
            $expiresAt = now()->addDays(self::VALID_DAYS);

            $invitation = OperatorInvitation::create([
                'user_id' => $operator->id,
                'school_unit_id' => $unit->id,
                'operator_assignment_id' => $assignment?->id,
                'invited_by' => $invitedBy?->id,
                'token_hash' => hash('sha256', $plainToken),
                'encrypted_token' => Crypt::encryptString($plainToken),
                'expires_at' => $expiresAt,
            ]);

            $invitation->setRelation('user', $operator);
            $invitation->setRelation('schoolUnit', $unit);

            $url = route('operator.invite.show', ['token' => $plainToken]);
            $whatsapp = $invitation->whatsappMessage() ?? $url;

            return [
                'invitation' => $invitation,
                'plain_token' => $plainToken,
                'url' => $url,
                'expires_at' => $expiresAt,
                'whatsapp_message' => $whatsapp,
            ];
        });
    }

    /**
     * Look up an invitation record by its raw token without filtering validity status.
     */
    public function findByToken(string $plainToken): ?OperatorInvitation
    {
        $clean = trim($plainToken);
        if ($clean === '') {
            return null;
        }

        return OperatorInvitation::with(['user', 'schoolUnit', 'assignment', 'invitedBy'])
            ->where('token_hash', hash('sha256', $clean))
            ->first();
    }

    /**
     * Look up a claimable, active, unrevoked, unexpired invitation belonging to an active operator assignment.
     */
    public function findValidByToken(string $plainToken): ?OperatorInvitation
    {
        $invitation = $this->findByToken($plainToken);
        if ($invitation === null || ! $invitation->isActivePending()) {
            return null;
        }

        $user = $invitation->user;
        if ($user === null || ! $user->is_active || ! $user->hasActiveOperatorAccess()) {
            return null;
        }

        return $invitation;
    }

    /**
     * Determine human-readable invalidation reason for expired/claimed/revoked invite pages.
     */
    public function explainInvalidReason(?OperatorInvitation $invitation): string
    {
        if ($invitation === null) {
            return 'Tautan undangan tidak dikenali atau sudah tidak berlaku.';
        }

        if ($invitation->claimed_at !== null) {
            return 'Tautan undangan ini sudah pernah digunakan untuk aktivasi akun. Silakan masuk melalui halaman Login memakai email/NIP dan kata sandi Anda.';
        }

        if ($invitation->revoked_at !== null) {
            return 'Tautan undangan ini telah dicabut oleh Administrator Yayasan. Hubungi Admin bila membutuhkan undangan baru.';
        }

        if ($invitation->expires_at->isPast()) {
            return 'Masa berlaku tautan undangan (7 hari) sudah berakhir. Minta Administrator Yayasan mengirimkan tautan undangan baru.';
        }

        $user = $invitation->user;
        if ($user === null || ! $user->is_active || ! $user->hasActiveOperatorAccess()) {
            return 'Penugasan Operator SISPENA Anda pada unit sekolah ini sedang nonaktif atau sudah dicabut. Silakan konfirmasi ke Administrator Yayasan.';
        }

        return 'Tautan undangan tidak dapat diproses.';
    }

    /**
     * Claim an invitation by saving the operator's chosen password and permanently burning the invite link.
     */
    public function claimInvitation(OperatorInvitation $invitation, string $password): User
    {
        return DB::transaction(function () use ($invitation, $password): User {
            /** @var User $operator */
            $operator = $invitation->user()->lockForUpdate()->firstOrFail();

            $operator->update([
                'password' => Hash::make($password),
                'invite_claimed_at' => now(),
                'last_login_at' => now(),
            ]);

            $invitation->update([
                'claimed_at' => now(),
                'encrypted_token' => null,
            ]);

            // Burn any other open links for the same operator
            OperatorInvitation::where('user_id', $operator->id)
                ->where('id', '!=', $invitation->id)
                ->whereNull('claimed_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'encrypted_token' => null,
                ]);

            return $operator->fresh();
        });
    }

    /**
     * Immediately invalidate any unclaimed invitations belonging to a user (e.g. on revoke or reissue).
     */
    public function revokeActiveForUser(User $user): void
    {
        OperatorInvitation::where('user_id', $user->id)
            ->whereNull('claimed_at')
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'encrypted_token' => null,
            ]);
    }

    /**
     * Build flash banner payload for displaying copyable invite URLs cleanly in Admin UI.
     *
     * @param  array{
     *     invitation: OperatorInvitation,
     *     plain_token: string,
     *     url: string,
     *     expires_at: Carbon,
     *     whatsapp_message: string
     * }  $issued
     * @return array{
     *     operator_name: string,
     *     operator_email: string,
     *     unit_name: string,
     *     url: string,
     *     whatsapp_message: string,
     *     expires_at_label: string
     * }
     */
    public function buildFlashPayload(User $operator, SchoolUnit $unit, array $issued): array
    {
        return [
            'operator_name' => $operator->name,
            'operator_email' => $operator->email,
            'unit_name' => $unit->displayName(),
            'url' => $issued['url'],
            'whatsapp_message' => $issued['whatsapp_message'],
            'expires_at_label' => $issued['expires_at']->translatedFormat('d M Y, H:i'),
        ];
    }
}
