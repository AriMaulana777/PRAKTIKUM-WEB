<?php

namespace App\Providers;

use App\Http\Middleware\SetActiveBranch;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Permintaan Livewire (update komponen) harus tetap melewati cek akun aktif & cabang aktif.
        Livewire::addPersistentMiddleware([SetActiveBranch::class]);

        // Owner aktif boleh semua; user nonaktif tidak boleh apa pun.
        Gate::before(function (User $user) {
            if (!$user->is_active) {
                return false;
            }

            return $user->isOwner() ? true : null;
        });

        foreach (config('permissions.all', []) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }
    }
}
