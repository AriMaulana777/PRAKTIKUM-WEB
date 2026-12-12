<div class="mx-auto" style="max-width: 860px">
    <x-page-title :title="'Komplain #'.$complaint->id">
        <x-btn variant="secondary" :href="route('orders.show', $complaint->order)">Lihat Order</x-btn>
    </x-page-title>

    @include('partials.component-flash')

    <div class="card shadow-sm card-body small mb-3">
        <div><span class="text-secondary">Nota:</span> {{ $complaint->order->order_number }} · {{ $complaint->order->customer->name }}</div>
        @if($complaint->item)<div><span class="text-secondary">Item:</span> {{ $complaint->item->service_name_snapshot }}</div>@endif
        <div><span class="text-secondary">Dicatat:</span> {{ $complaint->created_at->format('d/m/Y H:i') }} oleh {{ $complaint->creator->name }}</div>
        <div><span class="text-secondary">Status:</span> {{ \App\Models\Complaint::STATUSES[$complaint->status] ?? $complaint->status }}</div>
        <div class="text-break mt-2" style="white-space: pre-line">{{ $complaint->description }}</div>
        @if($complaint->photo_path)
            <img src="{{ route('complaints.photo', $complaint) }}" alt="Foto komplain" class="img-fluid rounded border mt-2" style="max-width: 360px">
        @endif
        @if($complaint->resolution)
            <div class="border-top pt-2 mt-2"><span class="text-secondary">Resolusi:</span><div class="text-break" style="white-space: pre-line">{{ $complaint->resolution }}</div></div>
        @endif
    </div>

    @can('update', $complaint)
        <form wire:submit="update" class="card shadow-sm card-body">
            <h2 class="h6">Tindak Lanjut</h2>
            <x-select-field label="Status" name="status" :options="\App\Models\Complaint::STATUSES" wire:model="status" />
            <x-textarea-field label="Resolusi (wajib bila Diselesaikan/Ditutup)" name="resolution" wire:model="resolution" />
            <div><button class="btn btn-dark" wire:loading.attr="disabled">Simpan</button></div>
        </form>
    @endcan
</div>
