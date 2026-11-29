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
        'name',
        'email',
        'password',
        'role',
        'school_unit_id',
        'jenjang',
        'school_name',
        'npsn',
        'phone',
        'avatar',
        'is_active',
        'last_login_at',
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
            'password' => 'hashed',
            'is_active' => 'boolean',
            'role' => UserRole::class,
            'jenjang' => Jenjang::class,
        ];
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
     * Effective school unit name prioritizing assigned SchoolUnit.
     */
    public function effectiveSchoolName(): string
    {
        $unit = $this->resolvedSchoolUnit();
        if ($unit !== null) {
            return $unit->name;
        }

        if ($this->school_name) {
            return $this->school_name;
        }

        return $this->jenjang ? ($this->jenjang->label().' Putra Harapan') : 'Putra Harapan';
    }

    /**
     * Scope a query to only include operators.
     */
    public function scopeOperators(Builder $query): Builder
    {
        return $query->where('role', UserRole::Operator->value);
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
