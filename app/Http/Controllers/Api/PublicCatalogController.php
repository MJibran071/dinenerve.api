<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;

/**
 * Unauthenticated read-only endpoints for storefront / marketing site.
 */
class PublicCatalogController extends Controller
{
    public function activeBranches(): JsonResponse
    {
        $branches = Branch::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $branches,
        ]);
    }

    public function menuByBranch(int $branchId): JsonResponse
    {
        $branch = Branch::query()
            ->where('id', $branchId)
            ->where('is_active', true)
            ->first();

        if (! $branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found or inactive.',
            ], 404);
        }

        $categories = MenuCategory::query()
            ->with(['items' => function ($query) {
                $query->where('is_available', true)->with(['variants', 'addons']);
            }])
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'branch' => $branch,
                'categories' => $categories,
            ],
        ]);
    }

    /**
     * Single menu item for storefront detail pages (no auth).
     */
    public function menuItem(int $id): JsonResponse
    {
        $item = MenuItem::query()
            ->with(['category' => fn ($q) => $q->with('branch')])
            ->where('is_available', true)
            ->whereHas('category', function ($q) {
                $q->where('is_active', true)
                    ->whereHas('branch', fn ($b) => $b->where('is_active', true));
            })
            ->find($id);

        if (! $item || ! $item->category) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found.',
            ], 404);
        }

        $branch = $item->category->branch;
        if (! $branch || ! $branch->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not available.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'branch' => $branch,
                'category' => $item->category,
                'item' => $item,
            ],
        ]);
    }
}
