<?php

namespace App\Livewire\Users;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengguna dan Role')]
class Form extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public $roleId = '';

    public array $branchIds = [];

    public bool $isActive = true;

    public function boot(): void
    {
        Gate::authorize('users.manage');
    }

    public function mount(?User $user = null): void
    {
        if ($user?->exists) {
            $this->userId = $user->id;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->roleId = $user->role_id;
            $this->isActive = $user->is_active;
            $this->branchIds = $user->branches()->orderBy('branches.id')->pluck('branches.id')->map(fn ($i) => (int) $i)->all();
        }
    }

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => [$this->userId ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'roleId' => ['required', 'integer', 'exists:roles,id'],
            'branchIds' => ['required', 'array', 'min:1'],
            'branchIds.*' => ['integer', 'exists:branches,id'],
        ], [], ['name' => 'nama', 'roleId' => 'role', 'branchIds' => 'cabang']);

        // Cabang yang pertama dipilih menjadi cabang default.
        $sync = [];
        foreach (array_values($this->branchIds) as $i => $id) {
            $sync[(int) $id] = ['is_default' => $i === 0];
        }

        if ($this->userId) {
            $user = User::findOrFail($this->userId);

            if ($user->id === auth()->id() && !$this->isActive) {
                $this->addError('isActive', 'Anda tidak dapat menonaktifkan akun sendiri.');

                return;
            }

            $old = ['role_id' => $user->role_id, 'is_active' => $user->is_active, 'branches' => $user->branches()->pluck('branches.id')->all()];

            $user->fill(['name' => $this->name, 'email' => $this->email, 'role_id' => (int) $this->roleId, 'is_active' => $this->isActive]);
            if ($this->password !== '') {
                $user->password = $this->password;
            }
            $user->save();
            $user->branches()->sync($sync);

            AuditLogger::log('user.updated', $user, $old, ['role_id' => $user->role_id, 'is_active' => $this->isActive, 'branches' => array_keys($sync)], null);
            session()->flash('success', 'Pengguna diperbarui.');
        } else {
            $user = User::create([
                'name' => $this->name, 'email' => $this->email, 'password' => $this->password,
                'role_id' => (int) $this->roleId, 'is_active' => $this->isActive,
            ]);
            $user->branches()->sync($sync);

            AuditLogger::log('user.created', $user, null, ['email' => $user->email, 'role_id' => $user->role_id, 'branches' => array_keys($sync)], null);
            session()->flash('success', 'Pengguna ditambahkan.');
        }

        return $this->redirectRoute('users.index');
    }

    public function render()
    {
        return view('livewire.users.form', [
            'roles' => Role::orderBy('id')->get(),
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }
}
