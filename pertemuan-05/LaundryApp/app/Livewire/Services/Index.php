<?php

namespace App\Livewire\Services;

use App\Livewire\Concerns\Notifies;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Daftar Layanan')]
class Index extends Component
{
    use Notifies, WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category_id', except: '')]
    public $categoryId = '';

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function updated($name): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $service = Service::findOrFail($id);

        try {
            // Harga cabang ikut terhapus (cascade); order lama aman karena menyimpan snapshot.
            $service->delete();
        } catch (QueryException) {
            $this->notify('error', 'Layanan sudah tercatat pada order. Nonaktifkan saja.');

            return;
        }

        AuditLogger::log('service.deleted', $service, $service->only(['code', 'name', 'base_price']), null);
        $this->notify('success', 'Layanan dihapus.');
    }

    public function render()
    {
        $term = trim($this->search);

        $services = Service::with('category')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q2) use ($term) {
                    $q2->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            })
            ->when($this->categoryId, fn ($q, $id) => $q->where('category_id', $id))
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.services.index', [
            'services' => $services,
            'categories' => ServiceCategory::orderBy('sort_order')->get(),
        ]);
    }
}
