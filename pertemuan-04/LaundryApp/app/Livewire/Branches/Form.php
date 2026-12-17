<?php

namespace App\Livewire\Branches;

use App\Models\Branch;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cabang')]
class Form extends Component
{
    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB (Asia/Jakarta)',
        'Asia/Makassar' => 'WITA (Asia/Makassar)',
        'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
    ];

    #[Locked]
    public ?int $branchId = null;

    public string $code = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $timezone = 'Asia/Makassar';

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('branches.manage');
    }

    public function mount(?Branch $branch = null): void
    {
        if ($branch?->exists) {
            $this->branchId = $branch->id;
            $this->code = $branch->code;
            $this->name = $branch->name;
            $this->phone = (string) $branch->phone;
            $this->email = (string) $branch->email;
            $this->address = (string) $branch->address;
            $this->timezone = $branch->timezone;
            $this->isActive = $branch->is_active;
        }
    }

    public function save()
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', Rule::in(array_keys(self::TIMEZONES))],
        ];

        // Kode dipakai pada nomor nota sehingga tidak boleh diubah setelah dibuat.
        if (!$this->branchId) {
            $this->code = strtoupper($this->code);
            $rules['code'] = ['required', 'alpha_dash', 'max:30', Rule::unique('branches', 'code')];
        }

        $this->validate($rules, [], ['code' => 'kode', 'name' => 'nama', 'phone' => 'telepon', 'address' => 'alamat']);

        $data = [
            'name' => $this->name, 'phone' => $this->phone ?: null, 'email' => $this->email ?: null,
            'address' => $this->address ?: null, 'timezone' => $this->timezone, 'is_active' => $this->isActive,
        ];

        if ($this->branchId) {
            $branch = Branch::findOrFail($this->branchId);
            $old = $branch->only(['name', 'phone', 'email', 'address', 'timezone', 'is_active']);
            $branch->update($data);
            AuditLogger::log('branch.updated', $branch, $old, $branch->only(['name', 'phone', 'email', 'address', 'timezone', 'is_active']), $branch->id);
            session()->flash('success', 'Cabang diperbarui.');
        } else {
            $branch = Branch::create($data + ['code' => $this->code]);
            AuditLogger::log('branch.created', $branch, null, $branch->only(['code', 'name', 'is_active']), $branch->id);
            session()->flash('success', 'Cabang ditambahkan. Tugaskan pengguna ke cabang ini lewat menu Pengguna dan Role.');
        }

        return $this->redirectRoute('branches.index');
    }

    public function render()
    {
        return view('livewire.branches.form', ['timezones' => self::TIMEZONES]);
    }
}
