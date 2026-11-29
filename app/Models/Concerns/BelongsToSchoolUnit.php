<?php

namespace App\Models\Concerns;

use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchoolUnit
{
    /**
     * School unit owning this record across operator handovers.
     */
    public function schoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'school_unit_id');
    }

    /**
     * Scope records to the operator's currently assigned SchoolUnit (preserving handover continuity).
     */
    public function scopeForSchoolUnit(Builder $query, ?int $unitId, ?int $fallbackUserId = null): Builder
    {
        if ($unitId !== null) {
            return $query->where(function (Builder $q) use ($unitId, $fallbackUserId): void {
                $q->where('school_unit_id', $unitId);

                if ($fallbackUserId !== null) {
                    $q->orWhere(function (Builder $legacy) use ($fallbackUserId): void {
                        $legacy->whereNull('school_unit_id')->where('user_id', $fallbackUserId);
                    });
                }
            });
        }

        if ($fallbackUserId !== null) {
            return $query->where('user_id', $fallbackUserId);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Verify whether the given operator user currently holds access to this unit-owned record.
     */
    public function isAccessibleBy(User $user): bool
    {
        if (! $user->hasActiveOperatorAccess()) {
            return false;
        }

        $unitId = $user->activeUnitId();

        if ($this->school_unit_id !== null && $unitId !== null) {
            return (int) $this->school_unit_id === (int) $unitId;
        }

        return (int) $this->user_id === (int) $user->id;
    }
}
