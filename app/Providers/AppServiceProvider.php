<?php

namespace App\Providers;

use App\Models\Recipient;
use App\Models\RecipientGroup;
use App\Models\User;
use App\Policies\OwnerOnlyPolicy;
use App\Policies\RecipientManagePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Prod sau Tailscale Funnel (TLS kết thúc ở container tailscale): luôn sinh URL https
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceRootUrl((string) config('app.url'));
            URL::forceScheme('https');
        }

        // Chủ: toàn quyền (kể cả phần chỉ Chủ). Tài khoản khoá: không quyền gì.
        Gate::before(function (User $user) {
            if (! $user->is_active) {
                return false;
            }

            return $user->isOwner() ? true : null;
        });

        Gate::policy(User::class, OwnerOnlyPolicy::class);
        Gate::policy(Role::class, OwnerOnlyPolicy::class);
        Gate::policy(Recipient::class, RecipientManagePolicy::class);
        Gate::policy(RecipientGroup::class, RecipientManagePolicy::class);
    }
}
