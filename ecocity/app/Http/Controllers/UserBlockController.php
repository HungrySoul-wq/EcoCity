<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\BlockUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserBlockController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users
    ) {}

    public function block(BlockUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('block', $user);

        $data = $request->validated();

        $this->users->block(
            target: $user,
            actor: $request->user(),
            reason: $data['reason'],
        );

        return redirect()
            ->route('users.index', $request->query())
            ->with('success', 'Пользователь «'.$user->name.'» заблокирован.');
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('unblock', $user);

        $this->users->unblock(
            target: $user,
            actor: $request->user(),
        );

        return redirect()
            ->route('users.index', $request->query())
            ->with('success', 'Пользователь «'.$user->name.'» разблокирован.');
    }
}
