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
     *
     * @param  int|list<int>|null  $fallbackUserIds
     */
    public function scopeForSchoolUnit(Builder $query, ?int $unitId, int|array|null $fallbackUserIds = null): Builder
    {
        $userIds = is_array($fallbackUserIds)
            ? array_values(array_filter(array_map('intval', $fallbackUserIds), static fn (int $id): bool => $id > 0))
            : ($fallbackUserIds !== null ? [(int) $fallbackUserIds] : []);

        if ($unitId !== null) {
            return $query->where(function (Builder $q) use ($unitId, $userIds): void {
                $q->where('school_unit_id', $unitId);

                if (! empty($userIds)) {
                    $q->orWhere(function (Builder $legacy) use ($userIds): void {
                        $legacy->whereNull('school_unit_id')->whereIn('user_id', $userIds);
                    });
                }
            });
        }

        if (! empty($userIds)) {
            return $query->whereIn('user_id', $userIds);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Determine whether this record belongs strictly to the given SchoolUnit.
     *
     * @param  list<int>  $legacyUserIds
     */
    public function belongsToUnit(SchoolUnit $unit, array $legacyUserIds = []): bool
    {
        if ($this->school_unit_id !== null) {
            return (int) $this->school_unit_id === (int) $unit->id;
        }

        return in_array((int) $this->user_id, $legacyUserIds, true);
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
