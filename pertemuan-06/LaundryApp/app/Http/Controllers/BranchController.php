<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct(private BranchContext $branchContext) {}

    public function switch(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branchId = (int) $data['branch_id'];

        if (!$this->branchContext->userCanAccess($branchId)) {
            abort(403, 'Anda tidak memiliki akses ke cabang tersebut.');
        }

        session(['active_branch_id' => $branchId]);

        return back()->with('success', 'Cabang aktif diperbarui.');
    }
}
