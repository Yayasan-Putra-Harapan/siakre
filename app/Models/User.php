<?php

namespace App\Models;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'master_user_id',
        'sso_sub',
        'name',
        'username',
        'email',
        'password',
        'role',
        'master_role',
        'school_unit_id',
        'master_unit_id',
        'master_karyawan_id',
        'jenjang',
        'school_name',
        'npsn',
        'phone',
        'avatar',
        'is_active',
        'last_login_at',
        'master_synced_at',
        'invite_claimed_at',
        'workflow_state',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'master_synced_at' => 'datetime',
            'invite_claimed_at' => 'datetime',
            'workflow_state' => 'array',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'role' => UserRole::class,
            'jenjang' => Jenjang::class,
        ];
    }

    /**
     * Check whether this operator has set their personal access password via an invite claim link.
     */
    public function hasClaimedInvitePassword(): bool
    {
        return $this->invite_claimed_at !== null && ! empty($this->password);
    }

    /**
     * Timestamp from which this user's dashboard workflow progress is measured (null if never reset).
     */
    public function workflowResetAt(): ?Carbon
    {
        $raw = $this->workflow_state['reset_at'] ?? null;

        return is_string($raw) && $raw !== '' ? Carbon::parse($raw) : null;
    }

    /**
     * Determine whether this user has completed Step 4 of the workflow since the last reset.
     */
    public function hasCompletedWorkflowStep4Since(?Carbon $since = null): bool
    {
        $raw = $this->workflow_state['step4_at'] ?? null;
        if (! is_string($raw) || $raw === '') {
            return false;
        }

        $completedAt = Carbon::parse($raw);

        return $since === null || $completedAt->greaterThanOrEqualTo($since);
    }

    /**
     * Record that this user has completed Step 4 of the dashboard workflow.
     */
    public function markWorkflowStep4Completed(): void
    {
        $state = is_array($this->workflow_state) ? $this->workflow_state : [];
        $state['step4_at'] = now()->toIso8601String();

        $this->forceFill(['workflow_state' => $state])->save();
    }

    /**
     * Reset this user's dashboard workflow progress back to step 1 (e.g. after access revocation).
     */
    public function resetWorkflowProgress(): void
    {
        $this->forceFill([
            'workflow_state' => [
                'reset_at' => now()->toIso8601String(),
            ],
        ])->save();
    }

    /**
     * Compute per-account 4-step workflow completion state for an Admin user.
     * Steps evaluate independently so skipping Step 1 still marks Steps 2–4 as fulfilled when completed.
     *
     * @return array{1: bool, 2: bool, 3: bool, 4: bool}
     */
    public function adminWorkflowSteps(): array
    {
        $since = $this->workflowResetAt();

        $step1Done = OperatorAssignment::where('is_active', true)
            ->when($since, static fn ($q) => $q->where('created_at', '>=', $since))
            ->exists()
            || OperatorInvitation::query()
                ->when($since, static fn ($q) => $q->where('created_at', '>=', $since))
                ->exists()
            || self::operators()
                ->where('is_active', true)
                ->when($since, static fn ($q) => $q->where('created_at', '>=', $since))
                ->exists();

        $step2Done = AssessmentRegulation::where('status', 'active')
            ->when($since, static fn ($q) => $q->where('updated_at', '>=', $since))
            ->exists();

        $step3Done = AccreditationDocument::forPrediction()
            ->where(static function ($q): void {
                $q->whereNotNull('reviewed_by')
                    ->orWhereNotNull('reviewed_at');
            })
            ->when($since, static fn ($q) => $q->where('reviewed_at', '>=', $since))
            ->exists();

        $step4Done = $step3Done && $this->hasCompletedWorkflowStep4Since($since);

        return [
            1 => $step1Done,
            2 => $step2Done,
            3 => $step3Done,
            4 => $step4Done,
        ];
    }

    /**
     * Compute 4-step workflow completion state for an Operator user.
     * Steps 2–4 evaluate independently of Step 1 (Drive), so uploading directly in Simulation still marks Steps 2–4 fulfilled.
     *
     * @return array{1: bool, 2: bool, 3: bool, 4: bool}
     */
    public function operatorWorkflowSteps(): array
    {
        $since = $this->workflowResetAt();
        $unitId = $this->activeUnitId();

        $step1Done = ArchiveFile::forSchoolUnit($unitId, $this->id)
            ->when($since, static fn ($q) => $q->where('created_at', '>=', $since))
            ->exists();

        $step2Done = AccreditationPrediction::forSchoolUnit($unitId, $this->id)
            ->active()
            ->when($since, static fn ($q) => $q->where('created_at', '>=', $since))
            ->whereHas('documents')
            ->exists();

        $step3Done = AccreditationPrediction::forSchoolUnit($unitId, $this->id)
            ->active()
            ->where('status', 'calculated')
            ->when($since, static fn ($q) => $q->where('calculated_at', '>=', $since))
            ->exists();

        $step4Done = $step3Done && $this->hasCompletedWorkflowStep4Since($since);

        return [
            1 => $step1Done,
            2 => $step2Done,
            3 => $step3Done,
            4 => $step4Done,
        ];
    }

    /**
     * Mark Admin workflow Step 4 completed if Steps 1-3 are already satisfied.
     */
    public function markAdminWorkflowStep4IfReady(): bool
    {
        $steps = $this->adminWorkflowSteps();
        if (! $steps[3]) {
            return false;
        }

        if (! $steps[4]) {
            $this->markWorkflowStep4Completed();
        }

        return true;
    }

    /**
     * Mark Operator workflow Step 4 completed if Steps 1-3 are already satisfied.
     */
    public function markOperatorWorkflowStep4IfReady(): bool
    {
        $steps = $this->operatorWorkflowSteps();
        if (! $steps[3]) {
            return false;
        }

        if (! $steps[4]) {
            $this->markWorkflowStep4Completed();
        }

        return true;
    }

    /**
     * Check whether this user identity originates from Yayasan Master Data.
     */
    public function isMasterManaged(): bool
    {
        return $this->master_user_id !== null;
    }

    /**
     * Check if user is an Administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Check if user is an Operator.
     */
    public function isOperator(): bool
    {
        return $this->role === UserRole::Operator;
    }

    /**
     * Determine whether this user holds an active SISPENA operator assignment in SIAKRE.
     */
    public function hasActiveOperatorAccess(): bool
    {
        if (! $this->is_active || ! $this->isOperator()) {
            return false;
        }

        if ($this->activeOperatorAssignment !== null) {
            return true;
        }

        if ($this->operatorAssignments()->exists()) {
            return false;
        }

        return $this->school_unit_id !== null || $this->jenjang !== null;
    }

    /**
     * Resolve the active SchoolUnit currently assigned to this operator (or derive cleanly for legacy/factory operators).
     */
    public function resolvedSchoolUnit(): ?SchoolUnit
    {
        $assignmentUnit = $this->activeOperatorAssignment?->schoolUnit;
        if ($assignmentUnit !== null) {
            return $assignmentUnit;
        }

        if ($this->schoolUnit !== null) {
            return $this->schoolUnit;
        }

        if ($this->isOperator() && $this->jenjang !== null && ! $this->operatorAssignments()->exists()) {
            return SchoolUnit::resolveForJenjang($this->jenjang, $this->school_name, $this->npsn);
        }

        return null;
    }

    /**
     * Active SchoolUnit ID for scoping Drive, Predictions, and Documents across operator handovers.
     */
    public function activeUnitId(): ?int
    {
        return $this->resolvedSchoolUnit()?->id;
    }

    /**
     * Effective school jenjang prioritizing assigned SchoolUnit over cached column on users.
     */
    public function effectiveJenjang(): ?Jenjang
    {
        return $this->resolvedSchoolUnit()?->jenjang ?? $this->jenjang;
    }

    /**
     * Effective school unit name prioritizing UI-aligned SchoolUnit presentation name.
     */
    public function effectiveSchoolName(): string
    {
        $unit = $this->resolvedSchoolUnit();
        if ($unit !== null) {
            return $unit->displayName();
        }

        if ($this->jenjang === Jenjang::Tpa || $this->jenjang === Jenjang::Paud) {
            return $this->jenjang->displayUnitName();
        }

        if ($this->school_name) {
            return $this->school_name;
        }

        return $this->jenjang ? $this->jenjang->displayUnitName() : 'Putra Harapan';
    }

    /**
     * Scope a query to only include operators.
     */
    public function scopeOperators(Builder $query): Builder
    {
        return $query->where('role', UserRole::Operator->value);
    }

    /**
     * Scope a query to order users by canonical school level (TPA -> PAUD/PG -> TK -> SD -> SMP -> SMA).
     */
    public function scopeOrderedByJenjang(Builder $query): Builder
    {
        return $query
            ->orderByRaw(Jenjang::orderSqlCase('jenjang'))
            ->orderByDesc('is_active')
            ->orderBy('school_name')
            ->orderBy('name');
    }

    /**
     * Primary assigned school unit.
     */
    public function schoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'school_unit_id');
    }

    /**
     * All SISPENA operator assignment records for this Yayasan user.
     */
    public function operatorAssignments(): HasMany
    {
        return $this->hasMany(OperatorAssignment::class, 'user_id')->latest('id');
    }

    /**
     * Currently active SISPENA operator assignment for this Yayasan user.
     */
    public function activeOperatorAssignment(): HasOne
    {
        return $this->hasOne(OperatorAssignment::class, 'user_id')
            ->where('is_active', true)
            ->latestOfMany();
    }

    /**
     * All SIAKRE onboarding invitations issued for this user.
     */
    public function operatorInvitations(): HasMany
    {
        return $this->hasMany(OperatorInvitation::class, 'user_id')->latest('id');
    }

    /**
     * Latest open, unclaimed, unexpired invitation for this operator.
     */
    public function pendingInvitation(): HasOne
    {
        return $this->hasOne(OperatorInvitation::class, 'user_id')
            ->whereNull('claimed_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latestOfMany();
    }

    /**
     * Documents uploaded by this operator.
     */
    public function accreditationDocuments(): HasMany
    {
        return $this->hasMany(AccreditationDocument::class, 'user_id');
    }

    /**
     * Regulations uploaded by this user (admin).
     */
    public function uploadedRegulations(): HasMany
    {
        return $this->hasMany(AssessmentRegulation::class, 'uploaded_by');
    }

    /**
     * Private archive drive folders owned strictly by this operator.
     */
    public function archiveFolders(): HasMany
    {
        return $this->hasMany(ArchiveFolder::class, 'user_id');
    }

    /**
     * Private archive drive files owned strictly by this operator.
     */
    public function archiveFiles(): HasMany
    {
        return $this->hasMany(ArchiveFile::class, 'user_id');
    }

    /**
     * Accreditation prediction runs owned by this operator.
     */
    public function predictions(): HasMany
    {
        return $this->hasMany(AccreditationPrediction::class, 'user_id');
    }
}
