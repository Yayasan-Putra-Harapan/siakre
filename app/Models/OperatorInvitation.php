<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class OperatorInvitation extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'school_unit_id',
        'operator_assignment_id',
        'invited_by',
        'token_hash',
        'encrypted_token',
        'expires_at',
        'claimed_at',
        'revoked_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'claimed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Scope query to active unclaimed invitations.
     */
    public function scopeActivePending(Builder $query): Builder
    {
        return $query
            ->whereNull('claimed_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Determine whether this invitation is still open and valid for claiming.
     */
    public function isActivePending(): bool
    {
        if ($this->claimed_at !== null || $this->revoked_at !== null) {
            return false;
        }

        return $this->expires_at !== null && $this->expires_at->isFuture();
    }

    /**
     * Decrypt the plain claim URL for Admin clipboard copy while invitation remains pending.
     */
    public function claimUrl(): ?string
    {
        if (! $this->isActivePending() || empty($this->encrypted_token)) {
            return null;
        }

        try {
            $plainToken = Crypt::decryptString($this->encrypted_token);

            return route('operator.invite.show', ['token' => $plainToken]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Format a ready-to-send WhatsApp invitation message for this operator.
     */
    public function whatsappMessage(): ?string
    {
        $name = $this->user?->name ?? 'Bapak/Ibu Operator';
        $unitName = $this->schoolUnit?->displayName() ?? 'Satuan Pendidikan Putra Harapan';

        if (app(\App\Services\OidcSsoService::class)->isEnabled()) {
            $portalUrl = route('login');

            return "Halo {$name},\n"
                ."Anda telah ditugaskan sebagai Operator Akreditasi unit *{$unitName}* pada portal *SIAKRE Yayasan Putra Harapan*.\n\n"
                ."Silakan buka portal SIAKRE berikut lalu klik *Masuk melalui SSO Portal Yayasan* menggunakan akun & kata sandi SSO Yayasan Anda:\n"
                ."{$portalUrl}";
        }

        $url = $this->claimUrl();
        if ($url === null) {
            return null;
        }

        return "Halo {$name},\n"
            ."Anda telah ditugaskan sebagai Operator Akreditasi unit *{$unitName}* pada portal *SIAKRE Yayasan Putra Harapan*.\n\n"
            ."Silakan buka tautan berikut untuk membuat kata sandi pribadi Anda dan langsung masuk ke sistem:\n"
            ."{$url}\n\n"
            ."(Tautan berlaku 7 hari dan hanya untuk 1 kali aktivasi.)";
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function schoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'school_unit_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(OperatorAssignment::class, 'operator_assignment_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
