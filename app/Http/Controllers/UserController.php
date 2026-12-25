<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    // Benutzerliste für die Leitung, mit Anzahl der Meldungen.
    public function index(): View
    {
        return view('leitung.users', [
            'users' => User::withCount('reports')->orderBy('name')->paginate(20),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        // Die eigene Rolle kann man nicht ändern, sonst sperrt sich die Leitung selbst aus.
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'Sie können Ihre eigene Rolle nicht ändern.']);
        }

        $user->role = UserRole::from($data['role']);
        $user->save();

        return back()->with('success', "{$user->name} ist jetzt {$user->role->label()}.");
    }
}
