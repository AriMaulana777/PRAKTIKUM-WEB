<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengguna dan Role')]
class Index extends Component
{
    public function boot(): void
    {
        Gate::authorize('users.manage');
    }

    public function render()
    {
        return view('livewire.users.index', ['users' => User::with(['role', 'branches'])->orderBy('name')->get()]);
    }
}
