<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Controller;

use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MenuCategoryController extends Controller
{
    /**
     * Display a listing of menu categories
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = MenuCategory::with(['branch'])->withCount('items');

        // Filter by branch if provided
        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $categories = $query->orderBy('sort_order')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    /**
     * Store a newly created category
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'branch_id' => 'nullable|exists:branches,id',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'image_path' => 'nullable|string|max:2048',
            'video_url' => 'nullable|string|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $category = MenuCategory::create($validator->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu category created successfully',
                'data' => $category->load('branch')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to create menu category',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified category
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $category = MenuCategory::with(['branch', 'items' => function ($query) {
            $query->where('is_available', true);
        }])->find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Menu category not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $category
        ]);
    }

    /**
     * Update the specified category
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $category = MenuCategory::find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Menu category not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:500',
            'branch_id' => 'nullable|exists:branches,id',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'image_path' => 'nullable|string|max:2048',
            'video_url' => 'nullable|string|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $category->update($validator->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu category updated successfully',
                'data' => $category->load('branch')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to update menu category',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified category
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $category = MenuCategory::find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Menu category not found'
            ], 404);
        }

        // Soft delete by marking as inactive
        $category->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Menu category deactivated successfully'
        ]);
    }

    /**
     * Activate a category
     *
     * @param int $id
     * @return JsonResponse
     */
    public function activate(int $id): JsonResponse
    {
        $category = MenuCategory::find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Menu category not found'
            ], 404);
        }

        $category->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Menu category activated successfully',
            'data' => $category->load('branch')
        ]);
    }

    /**
     * Get categories by branch
     *
     * @param int $branchId
     * @return JsonResponse
     */
    public function byBranch(int $branchId): JsonResponse
    {
        $categories = MenuCategory::with(['items' => function ($query) {
            $query->where('is_available', true)->with(['variants', 'addons']);
        }])
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }
}
