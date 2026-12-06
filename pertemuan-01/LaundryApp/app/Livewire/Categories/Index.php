<?php

namespace App\Livewire\Categories;

use App\Models\ServiceCategory;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kategori Layanan')]
class Index extends Component
{
    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function render()
    {
        return view('livewire.categories.index', ['categories' => ServiceCategory::withCount('services')->orderBy('name')->get()]);
    }
}
