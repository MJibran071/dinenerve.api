<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ResolvesManagerBranch;
use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFeedbackController extends Controller
{
    use ResolvesManagerBranch;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $q = Feedback::query()
            ->with(['customer.user:id,name,email', 'order:id,order_number,branch_id'])
            ->orderByDesc('created_at');

        if ($bid = $this->managerBranchId($request)) {
            $q->whereHas('order', fn ($o) => $o->where('branch_id', $bid));
        }

        if ($request->filled('min_rating')) {
            $q->where('rating', '>=', (int) $request->min_rating);
        }

        $paginator = $q->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator,
        ]);
    }
}
