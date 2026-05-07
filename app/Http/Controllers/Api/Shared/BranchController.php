<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Branches',
    description: 'Shared branch listing and status endpoints available to authenticated users.'
)]
class BranchController extends Controller
{
    #[OA\Get(
        path: '/api/branches',
        summary: 'List branches',
        description: 'Returns a list of all branches with related counts.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'List of branches')
        ]
    )]
    public function index(): JsonResponse
    {
        $branches = Branch::withCount(['areas', 'tables', 'orders'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $branches
        ]);
    }

    #[OA\Post(
        path: '/api/branches',
        summary: 'Create branch',
        description: 'Create a new branch. In practice this is usually restricted to owner/manager roles.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Downtown Branch'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+123456789'),
                    new OA\Property(property: 'address', type: 'string', nullable: true),
                    new OA\Property(property: 'city', type: 'string', nullable: true, example: 'New York'),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true, example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Branch created successfully'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $branch = Branch::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Branch created successfully',
            'data' => $branch
        ], 201);
    }

    #[OA\Get(
        path: '/api/branches/{id}',
        summary: 'Get branch details',
        description: 'Returns details for a specific branch by ID.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Branch ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Branch details'),
            new OA\Response(response: 404, description: 'Branch not found')
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $branch = Branch::with(['areas', 'tables', 'menuCategories'])
            ->withCount(['orders', 'inventoryItems'])
            ->find($id);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $branch
        ]);
    }

    #[OA\Put(
        path: '/api/branches/{id}',
        summary: 'Update branch',
        description: 'Update an existing branch.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Branch ID'
            )
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', nullable: true),
                    new OA\Property(property: 'phone', type: 'string', nullable: true),
                    new OA\Property(property: 'address', type: 'string', nullable: true),
                    new OA\Property(property: 'city', type: 'string', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Branch updated successfully'),
            new OA\Response(response: 404, description: 'Branch not found'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
    public function update(Request $request, int $id): JsonResponse
    {
        $branch = Branch::find($id);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $branch->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Branch updated successfully',
            'data' => $branch
        ]);
    }

    #[OA\Delete(
        path: '/api/branches/{id}',
        summary: 'Deactivate branch',
        description: 'Soft-deactivates a branch instead of hard-deleting it.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Branch ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Branch deactivated successfully'),
            new OA\Response(response: 404, description: 'Branch not found')
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $branch = Branch::find($id);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found'
            ], 404);
        }

        // Soft delete by marking as inactive instead of actual deletion
        $branch->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Branch deactivated successfully'
        ]);
    }

    #[OA\Get(
        path: '/api/branches/active',
        summary: 'List active branches',
        description: 'Returns only active branches.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'List of active branches')
        ]
    )]
    public function active(): JsonResponse
    {
        $branches = Branch::where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $branches
        ]);
    }

    #[OA\Post(
        path: '/api/admin/branches/{id}/activate',
        summary: 'Activate branch (admin)',
        description: 'Marks a branch as active. Intended for owner/admin usage.',
        tags: ['Branches'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Branch ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Branch activated successfully'),
            new OA\Response(response: 404, description: 'Branch not found')
        ]
    )]
    public function activate(int $id): JsonResponse
    {
        $branch = Branch::find($id);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found'
            ], 404);
        }

        $branch->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Branch activated successfully',
            'data' => $branch
        ]);
    }
}
