<div class="mx-auto" style="max-width: 860px">
    <x-page-title title="Laporan" />
    <div class="list-group shadow-sm">
        @foreach($types as $key => $label)
            <a href="{{ route('reports.show', $key) }}" class="list-group-item list-group-item-action">{{ $label }}</a>
        @endforeach
    </div>
    <p class="small text-secondary mt-3">Owner melihat konsolidasi semua cabang; role lain hanya cabang yang ditugaskan.</p>
</div>
