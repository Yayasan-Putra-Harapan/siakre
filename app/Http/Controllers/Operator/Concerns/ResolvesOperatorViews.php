<?php

namespace App\Http\Controllers\Operator\Concerns;

use App\Models\User;

trait ResolvesOperatorViews
{
    /**
     * Resolve a jenjang-specific operator view when dedicated folder views exist,
     * falling back cleanly to the shared `operator.*` template otherwise.
     */
    protected function resolveOperatorView(User $operator, string $view): string
    {
        $jenjang = $operator->resolvedSchoolUnit()?->jenjang ?? $operator->jenjang;

        if ($jenjang !== null) {
            $jenjangView = 'operator.'.$jenjang->value.'.'.$view;

            if (view()->exists($jenjangView)) {
                return $jenjangView;
            }
        }

        return 'operator.'.$view;
    }
}
