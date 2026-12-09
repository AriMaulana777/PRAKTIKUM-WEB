<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function view(User $user, Complaint $complaint): bool
    {
        return $user->hasPermission('complaints.view') && $user->hasBranchAccess($complaint->branch_id);
    }

    public function update(User $user, Complaint $complaint): bool
    {
        return $user->hasPermission('complaints.manage') && $user->hasBranchAccess($complaint->branch_id);
    }
}
