<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Menu Categories',
    description: 'Shared menu category endpoints available to authenticated users.'
)]
class MenuCategoryController extends Controller
{
    #[OA\Get(
        path: '/api/menu/categories',
        summary: 'List menu categories',
        description: 'Returns menu categories with optional filters.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'branch_id',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer'),
                description: 'Filter categories by branch ID'
            ),
            new OA\Parameter(
                name: 'is_active',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'boolean'),
                description: 'Filter categories by active status'
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of menu categories')
        ]
    )]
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

    #[OA\Post(
        path: '/api/menu/categories',
        summary: 'Create menu category',
        description: 'Create a new menu category. Typically restricted to staff roles.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Starters'),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'branch_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'sort_order', type: 'integer', nullable: true, example: 1),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true, example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Menu category created successfully'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'branch_id' => 'nullable|exists:branches,id',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $category = MenuCategory::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Menu category created successfully',
            'data' => $category->load('branch')
        ], 201);
    }

    #[OA\Get(
        path: '/api/menu/categories/{id}',
        summary: 'Get menu category details',
        description: 'Returns a single menu category with its active items.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu category ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Menu category details'),
            new OA\Response(response: 404, description: 'Menu category not found')
        ]
    )]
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

    #[OA\Put(
        path: '/api/menu/categories/{id}',
        summary: 'Update menu category',
        description: 'Update an existing menu category.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu category ID'
            )
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', nullable: true),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'branch_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'sort_order', type: 'integer', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Menu category updated successfully'),
            new OA\Response(response: 404, description: 'Menu category not found'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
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
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $category->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Menu category updated successfully',
            'data' => $category->load('branch')
        ]);
    }

    #[OA\Delete(
        path: '/api/menu/categories/{id}',
        summary: 'Deactivate menu category',
        description: 'Soft-deactivates a menu category.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu category ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Menu category deactivated successfully'),
            new OA\Response(response: 404, description: 'Menu category not found')
        ]
    )]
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

    #[OA\Post(
        path: '/api/admin/menu/categories/{id}/activate',
        summary: 'Activate menu category (admin)',
        description: 'Activates a menu category. Admin-only in practice.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu category ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Menu category activated successfully'),
            new OA\Response(response: 404, description: 'Menu category not found')
        ]
    )]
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

    #[OA\Get(
        path: '/api/menu/categories/branch/{branchId}',
        summary: 'Get menu categories by branch',
        description: 'Returns active categories and their available items for a given branch.',
        tags: ['Menu Categories'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'branchId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Branch ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of categories for the branch')
        ]
    )]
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
