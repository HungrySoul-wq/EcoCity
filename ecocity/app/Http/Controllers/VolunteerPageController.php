<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VolunteerPageController extends Controller
{
    public function index(): View
    {
        return view('volunteer.index', [
            'showApplicationForm' => Auth::guest(),
            'directions' => Direction::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function thanks(Request $request): View
    {
        return view('volunteer.thanks', [
            'applicationId' => $request->session()->get('volunteer_application_id'),
        ]);
    }
}
