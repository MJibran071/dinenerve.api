<?php

namespace App\Http\Concerns;

use App\Models\StaffProfile;
use Illuminate\Http\Request;

trait ResolvesManagerBranch
{
    /**
     * When the user is a manager or inventory manager, returns their staff profile branch id for scoping.
     * Owners and other roles get null (no automatic branch filter).
     */
    protected function managerBranchId(Request $request): ?int
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, ['manager', 'inventory_manager'], true)) {
            return null;
        }

        $id = StaffProfile::query()
            ->where('user_id', $user->id)
            ->value('branch_id');

        return $id ? (int) $id : null;
    }
}
