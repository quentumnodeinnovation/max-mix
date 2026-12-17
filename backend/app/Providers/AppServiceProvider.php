<?php

namespace App\Providers;

use App\Models\Agent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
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
        Paginator::defaultView('components.pagination');
        Paginator::defaultSimpleView('components.pagination');

        View::composer('layouts.*', function ($view) {
            $pendingDiscussionsBadge = 0;
            if (Schema::hasTable('agents')) {
                $pendingDiscussionsBadge = Agent::where('approval_status', 'pending_discussion')->count();
            }
            $view->with('pendingDiscussionsBadge', $pendingDiscussionsBadge);
        });
    }
}
