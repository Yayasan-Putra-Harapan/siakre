<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StandbyController extends Controller
{
    /**
     * Standby page for operator before operator portal is fully opened.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('operator.standby', [
            'operator' => $user,
        ]);
    }
}
