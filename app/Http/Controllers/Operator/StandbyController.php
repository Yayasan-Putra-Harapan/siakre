<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\Concerns\ResolvesOperatorViews;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StandbyController extends Controller
{
    use ResolvesOperatorViews;

    /**
     * Standby page for operator before operator portal is fully opened.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view($this->resolveOperatorView($user, 'standby'), [
            'operator' => $user,
        ]);
    }
}
