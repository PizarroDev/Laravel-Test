<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
    }

    protected function configureGates(): void
    {
        Gate::define('view-post', fn (User $user, Post $post): bool => $user->id === $post->user_id);
        Gate::define('update-post', fn (User $user, Post $post): bool => $user->id === $post->user_id);
        Gate::define('delete-post', fn (User $user, Post $post): bool => $user->id === $post->user_id);
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('delete-user', fn (User $user, User $target): bool => $user->isAdmin() && $user->id !== $target->id);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
