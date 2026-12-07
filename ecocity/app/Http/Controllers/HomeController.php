<?php

namespace App\Http\Controllers;

use App\Models\EcoEvent;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $events = EcoEvent::with('organizer')
            ->withCount('activeRegistrations')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%' . $request->search . '%'))
            ->whereIn('status', ['published', 'completed'])
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        $stats = [
            'events_count' => EcoEvent::whereIn('status', ['published', 'completed'])->count(),
            'volunteers_count' => User::where('role', 'volunteer')->count(),
            'total_points' => User::sum('eco_points'),
        ];

        $topTeams = Team::orderByDesc('total_eco_points')->take(5)->get();

        return view('home', compact('events', 'stats', 'topTeams'));
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user()->load([
            'registrations.event',
            'teams',
            'notificationsList' => fn ($q) => $q->latest()->take(10),
        ]);

        return view('dashboard', compact('user'));
    }
}
