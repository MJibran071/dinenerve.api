<?php

namespace App\Http\Controllers\Api\Common;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Authenticated endpoints shared by every role (single bootstrap payload for SPA).
 */
class CommonController extends Controller
{
    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing([
            'staffProfile.branch',
            'customer.addresses',
        ]);

        $branchesActive = Branch::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'branches_active' => $branchesActive,
            ],
        ]);
    }
}
