<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    // Map your policy
    protected $policies = [
        User::class => UserPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Your email-based override, BUT let deletes go through the policy
        Gate::before(function (User $user, string $ability) {
            if (in_array($ability, ['delete', 'deleteAny'], true)) {
                return null; // keep policy protections for delete
            }
            return in_array($user->email, config('admin.emails'), true) ? true : null;
        });
    }
}
