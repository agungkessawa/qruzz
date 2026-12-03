<?php

namespace App\Providers;

use App\Models\LiveGame;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::define('manage-rosters', fn (User $user): bool => $user->is_admin === true);
        Gate::define('manage-quizzes', fn (User $user): bool => $user->is_admin === true);
        Gate::define('manage-live-games', fn (User $user): bool => $user->is_admin === true);
        Gate::define('host-live-game', fn (User $user, LiveGame $game): bool => $user->is_admin === true && $game->host_id === $user->id);

        RateLimiter::for('live-game-join', fn (Request $request): Limit => Limit::perMinute(150)->by($request->ip() ?? 'unknown'));

        RateLimiter::for('staff-login', function (Request $request): array {
            $submittedEmail = $request->input('email');
            $email = is_string($submittedEmail) ? Str::lower($submittedEmail) : '';

            return [
                Limit::perMinute(30)->by($request->ip() ?? 'unknown'),
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
            ];
        });
    }
}
