<?php

namespace App\Livewire\Complaints;

use App\Models\Complaint;
use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Catat Komplain')]
class Create extends Component
{
    use WithFileUploads;

    #[Locked]
    #[Url(as: 'order')]
    public ?int $orderId = null;

    public $itemId = '';

    public string $description = '';

    public $photo = null;

    public function boot(): void
    {
        Gate::authorize('complaints.manage');
    }

    public function mount(): void
    {
        abort_unless($this->orderId, 404);
        Gate::authorize('view', Order::findOrFail($this->orderId));
    }

    public function save()
    {
        $order = Order::with('items')->findOrFail($this->orderId);
        Gate::authorize('view', $order);

        $this->validate([
            'itemId' => ['nullable', 'integer'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            // Validasi upload: tipe (MIME + ekstensi) dan ukuran maksimal 2 MB.
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ], [], ['description' => 'uraian komplain', 'photo' => 'foto']);

        if ($this->itemId && !$order->items->contains('id', (int) $this->itemId)) {
            $this->addError('itemId', 'Item tidak termasuk dalam order ini.');

            return;
        }

        // Disimpan di disk "local" (privat, di luar public/): hanya bisa dibuka lewat route berotorisasi.
        $path = $this->photo ? $this->photo->store('complaints') : null;

        $complaint = Complaint::create([
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
            'order_item_id' => $this->itemId ?: null,
            'description' => $this->description,
            'photo_path' => $path,
            'status' => 'open',
            'created_by' => auth()->id(),
        ]);

        AuditLogger::log('complaint.created', $complaint, null, ['order' => $order->order_number]);
        session()->flash('success', 'Komplain dicatat.');

        return $this->redirectRoute('complaints.show', $complaint);
    }

    public function render()
    {
        return view('livewire.complaints.create', ['order' => Order::with('items')->findOrFail($this->orderId)]);
    }
}
