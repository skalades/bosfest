<?php

namespace App\Providers;

use App\Models\GameMatch;
use App\Models\Tournament;
use App\Policies\GameMatchPolicy;
use App\Support\AdminNavigation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(GameMatch::class, GameMatchPolicy::class);

        View::composer(
            ['components.layouts.*', 'partials.*', 'public.*', 'admin.*', 'auth.*'],
            function ($view): void {
                if (! $view->offsetExists('activeTournament')) {
                    $view->with('activeTournament', Tournament::current());
                }
            }
        );

        View::composer(
            ['components.layouts.admin', 'components.admin.*'],
            function ($view): void {
                $user = auth()->user();
                $tournament = $view->getData()['activeTournament'] ?? Tournament::current();

                if (! $view->offsetExists('adminBadges')) {
                    $badges = AdminNavigation::badges($tournament, $user);
                    $view->with('adminBadges', $badges);
                } else {
                    $badges = $view->getData()['adminBadges'];
                }

                if ($user) {
                    if (! $view->offsetExists('adminNavGroups')) {
                        $view->with('adminNavGroups', AdminNavigation::groups($user, $badges));
                    }
                    if (! $view->offsetExists('adminBottomNav')) {
                        $view->with('adminBottomNav', AdminNavigation::bottomNavItems($user, $badges));
                    }
                    if (! $view->offsetExists('adminNavFlat')) {
                        $view->with('adminNavFlat', AdminNavigation::flatItems($user, $badges));
                    }
                }
            }
        );
    }
}
