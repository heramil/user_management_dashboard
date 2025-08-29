<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        return inertia('Dashboard', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
                'avatar_url' => $user->avatar_url ?? null, 
            ],
            #'stats' => ['postCount' => $user->posts()->count()],
        ]);
    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/users', function () {
        $authUser = auth()->user();

        $users = User::select('id', 'name', 'email', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($u) => [
                'id'            => $u->id,
                'name'          => $u->name,
                'email'         => $u->email,
                'created_at'    => $u->created_at,
                'canDelete'     => $authUser->can('delete', $u),
            ]);
        return inertia('Users/Index', ['users' => $users]);
    });
});


Route::middleware('guest')->group(function () {
    Route::inertia('/register', 'Auth/Register')->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::inertia('/login', 'Auth/Login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::delete('/users/{user}', function (Request $request, User $user) {
    Gate::authorize('delete', $user);

    if ($request->user()->is($user)) {
        return back()->withErrors(['You cannot delete your own account.']);
    }
    
    $user->delete();
    return back()->with('success', 'User deleted.');
})->middleware(['auth'])->name('users.destroy');