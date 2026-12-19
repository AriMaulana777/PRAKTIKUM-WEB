<?php

namespace App\Livewire\Branches;

use App\Models\Branch;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cabang')]
class Index extends Component
{
    public function boot(): void
    {
        Gate::authorize('branches.manage');
    }

    public function render()
    {
        return view('livewire.branches.index', ['branches' => Branch::withCount('users')->orderBy('name')->get()]);
    }
}
