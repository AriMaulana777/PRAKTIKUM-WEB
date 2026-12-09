<?php

namespace App\Livewire\ServiceCategories;

use App\Livewire\Concerns\Notifies;
use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kategori Layanan')]
class Index extends Component
{
    use Notifies, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public function boot(): void
    {
        Gate::authorize('master.manage'); // owner / admin_cabang
    }

    public function delete(int $id): void
    {
        $category = ServiceCategory::findOrFail($id);

        if ($category->services()->exists()) {
            $this->notify('error', 'Kategori masih dipakai oleh layanan. Nonaktifkan saja.');

            return;
        }

        AuditLogger::log('category.deleted', $category, $category->only(['name']), null);
        $category->delete();

        $this->notify('success', 'Kategori layanan dihapus.');
    }

    public function render()
    {
        $categories = ServiceCategory::orderBy('sort_order')->orderBy('name')->paginate(15);

        return view('livewire.service-categories.index', compact('categories'));
    }
}
