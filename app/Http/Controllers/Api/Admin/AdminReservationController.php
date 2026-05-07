<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ResolvesManagerBranch;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReservationController extends Controller
{
    use ResolvesManagerBranch;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $q = Reservation::query()
            ->with(['branch:id,name', 'customer.user:id,name,email,phone', 'table:id,name'])
            ->orderByDesc('reservation_time');

        if ($bid = $this->managerBranchId($request)) {
            $q->where('branch_id', $bid);
        }

        if ($request->filled('branch_id')) {
            $q->where('branch_id', (int) $request->branch_id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->string('status')->toString());
        }
        if ($request->filled('from')) {
            $q->where('reservation_time', '>=', $request->string('from')->toString());
        }
        if ($request->filled('to')) {
            $q->where('reservation_time', '<=', $request->string('to')->toString());
        }

        $paginator = $q->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator,
        ]);
    }
}
