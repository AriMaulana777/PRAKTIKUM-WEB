<div class="mx-auto" style="max-width: 1100px">
    <x-page-title title="Komplain (cabang aktif)" />
    <div class="mb-3">
        <select wire:model.live="status" class="form-select w-auto">
            <option value="">Semua status</option>
            @foreach(\App\Models\Complaint::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
    </div>
    <div class="card shadow-sm table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>#</th><th>Nota</th><th>Uraian</th><th>Status</th><th>Dicatat oleh</th><th>Tanggal</th></tr></thead>
            <tbody>
            @forelse($complaints as $c)
                <tr wire:key="cm-{{ $c->id }}">
                    <td><a class="text-decoration-none" href="{{ route('complaints.show', $c) }}">#{{ $c->id }}</a></td>
                    <td>{{ $c->order->order_number }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($c->description, 60) }}</td>
                    <td>{{ \App\Models\Complaint::STATUSES[$c->status] ?? $c->status }}</td>
                    <td>{{ $c->creator->name }}</td>
                    <td>{{ $c->created_at->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada komplain.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $complaints->links() }}</div>
</div>
