<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // simple gates based on user role flags
        \Illuminate\Support\Facades\Gate::define('manage-courses', function ($user) {
            return $user->is_admin || $user->is_instructor;
        });

        \Illuminate\Support\Facades\Gate::define('manage-cms', function ($user) {
            return $user->is_admin;
        });
    }
}
