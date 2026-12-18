<?php

namespace App\Livewire\ServiceCategories;

use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kategori Layanan')]
class Form extends Component
{
    #[Locked]
    public ?int $categoryId = null;

    public string $name = '';

    public string $description = '';

    public $sortOrder = 0;

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function mount(?ServiceCategory $category = null): void
    {
        if ($category?->exists) {
            $this->categoryId = $category->id;
            $this->name = $category->name;
            $this->description = (string) $category->description;
            $this->sortOrder = $category->sort_order;
            $this->isActive = $category->is_active;
        }
    }

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('service_categories', 'name')->ignore($this->categoryId)],
            'description' => ['nullable', 'string'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ], [], ['name' => 'nama', 'description' => 'deskripsi', 'sortOrder' => 'urutan']);

        $data = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'sort_order' => (int) ($this->sortOrder ?: 0),
            'is_active' => $this->isActive,
        ];

        if ($this->categoryId) {
            $category = ServiceCategory::findOrFail($this->categoryId);
            $old = $category->only(['name', 'description', 'sort_order', 'is_active']);
            $category->update($data);
            AuditLogger::log('category.updated', $category, $old, $category->only(['name', 'description', 'sort_order', 'is_active']));
            session()->flash('success', 'Kategori layanan diperbarui.');
        } else {
            $category = ServiceCategory::create($data);
            AuditLogger::log('category.created', $category, null, $category->only(['name', 'is_active']));
            session()->flash('success', 'Kategori layanan berhasil dibuat.');
        }

        return $this->redirectRoute('service-categories.index');
    }

    public function render()
    {
        return view('livewire.service-categories.form');
    }
}
