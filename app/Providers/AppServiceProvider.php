<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\SystemSettingsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(SystemSettingsService $systemSettings): void
    {
        $systemSettings->applyToRuntimeConfig();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Gate::define(
            'use-ai',
            static fn (User $user): bool => $user->hasAnyRole(['admin', 'colaborador']),
        );

        Gate::define(
            'manage-system-settings',
            static fn (User $user): bool => $user->hasRole('admin'),
        );
    }
}
