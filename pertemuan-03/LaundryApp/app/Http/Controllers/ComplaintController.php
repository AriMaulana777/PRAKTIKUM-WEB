<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Halaman komplain adalah komponen Livewire (app/Livewire/Complaints). Controller ini hanya menyajikan foto privat. */
class ComplaintController extends Controller
{
    public function photo(Complaint $complaint)
    {
        Gate::authorize('view', $complaint);
        abort_unless($complaint->photo_path && Storage::exists($complaint->photo_path), 404);

        return Storage::response($complaint->photo_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
