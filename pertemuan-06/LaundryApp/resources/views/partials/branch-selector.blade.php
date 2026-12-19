@php
    $user = auth()->user();
    $branches = $user->isOwner()
        ? \App\Models\Branch::where('is_active', true)->orderBy('name')->get()
        : $user->branches()->orderBy('name')->get();
    $activeId = session('active_branch_id');
@endphp

@if($branches->count() > 1)
    <form method="POST" action="{{ route('branch.switch') }}" class="d-inline">
        @csrf
        <select name="branch_id" onchange="this.form.submit()" class="form-select form-select-sm w-auto">
            @foreach($branches as $branch)
                <option value="{{ $branch->id }}" @selected($branch->id == $activeId)>{{ $branch->name }}</option>
            @endforeach
        </select>
    </form>
@elseif($branches->count() === 1)
    <span class="fw-semibold">{{ $branches->first()->name }}</span>
@else
    <span class="text-danger">Tidak ada cabang</span>
@endif
