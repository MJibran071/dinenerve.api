<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Staff',
    description: 'Shared staff profile endpoints available to staff roles.'
)]
class StaffProfileController extends Controller
{
    #[OA\Get(
        path: '/api/staff',
        summary: 'List staff',
        description: 'Returns a list of staff profiles with optional filters.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'branch_id',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer'),
                description: 'Filter staff by branch ID'
            ),
            new OA\Parameter(
                name: 'is_active',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'boolean'),
                description: 'Filter by active staff'
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of staff')
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $query = StaffProfile::with(['user', 'branch']);

        // Filter by branch if provided
        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $staff = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }

    #[OA\Post(
        path: '/api/staff',
        summary: 'Create staff member',
        description: 'Create a new staff user and profile.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'phone', 'password', 'role'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Alice'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'alice@example.com'),
                    new OA\Property(property: 'phone', type: 'string', example: '+123456789'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret1234'),
                    new OA\Property(
                        property: 'role',
                        type: 'string',
                        enum: ['manager', 'cashier', 'waiter', 'chef', 'inventory_manager', 'delivery_rider']
                    ),
                    new OA\Property(property: 'branch_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'employee_code', type: 'string', nullable: true),
                    new OA\Property(property: 'designation', type: 'string', nullable: true),
                    new OA\Property(property: 'salary', type: 'number', format: 'float', nullable: true),
                    new OA\Property(property: 'joined_at', type: 'string', format: 'date-time', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Staff member created successfully'),
            new OA\Response(response: 422, description: 'Validation errors'),
            new OA\Response(response: 500, description: 'Failed to create staff member')
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8',
            'role' => 'required|in:manager,cashier,waiter,chef,inventory_manager,delivery_rider',
            'branch_id' => 'nullable|exists:branches,id',
            'employee_code' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'salary' => 'nullable|numeric|min:0',
            'joined_at' => 'nullable|date',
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

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => $request->role,
            ]);

            // Create staff profile
            $staffProfile = StaffProfile::create([
                'user_id' => $user->id,
                'branch_id' => $request->branch_id,
                'employee_code' => $request->employee_code,
                'designation' => $request->designation,
                'salary' => $request->salary,
                'joined_at' => $request->joined_at ?? now(),
                'is_active' => true,
            ]);

            DB::commit();

            // Load relationships
            $staffProfile->load(['user', 'branch']);

            return response()->json([
                'success' => true,
                'message' => 'Staff member created successfully',
                'data' => $staffProfile
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create staff member',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/staff/{id}',
        summary: 'Get staff member',
        description: 'Returns details for a specific staff profile.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Staff profile ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Staff member details'),
            new OA\Response(response: 404, description: 'Staff member not found')
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $staff = StaffProfile::with(['user', 'branch'])->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }

    #[OA\Put(
        path: '/api/staff/{id}',
        summary: 'Update staff member',
        description: 'Update an existing staff user and profile.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Staff profile ID'
            )
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', nullable: true),
                    new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
                    new OA\Property(property: 'phone', type: 'string', nullable: true),
                    new OA\Property(property: 'password', type: 'string', format: 'password', nullable: true),
                    new OA\Property(
                        property: 'role',
                        type: 'string',
                        nullable: true,
                        enum: ['manager', 'cashier', 'waiter', 'chef', 'inventory_manager', 'delivery_rider']
                    ),
                    new OA\Property(property: 'branch_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'employee_code', type: 'string', nullable: true),
                    new OA\Property(property: 'designation', type: 'string', nullable: true),
                    new OA\Property(property: 'salary', type: 'number', format: 'float', nullable: true),
                    new OA\Property(property: 'joined_at', type: 'string', format: 'date-time', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Staff member updated successfully'),
            new OA\Response(response: 404, description: 'Staff member not found'),
            new OA\Response(response: 422, description: 'Validation errors'),
            new OA\Response(response: 500, description: 'Failed to update staff member')
        ]
    )]
    public function update(Request $request, int $id): JsonResponse
    {
        $staff = StaffProfile::find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $staff->user_id,
            'phone' => 'sometimes|required|string|max:20',
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|required|in:manager,cashier,waiter,chef,inventory_manager,delivery_rider',
            'branch_id' => 'nullable|exists:branches,id',
            'employee_code' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'salary' => 'nullable|numeric|min:0',
            'joined_at' => 'nullable|date',
            'is_active' => 'boolean',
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

            // Update user details if provided
            $userData = [];
            if ($request->has('name')) $userData['name'] = $request->name;
            if ($request->has('email')) $userData['email'] = $request->email;
            if ($request->has('phone')) $userData['phone'] = $request->phone;
            if ($request->has('role')) $userData['role'] = $request->role;
            if ($request->filled('password')) $userData['password'] = Hash::make($request->password);

            if (!empty($userData)) {
                $staff->user->update($userData);
            }

            // Update staff profile
            $staffData = $request->only([
                'branch_id',
                'employee_code',
                'designation',
                'salary',
                'joined_at',
                'is_active'
            ]);

            $staff->update(array_filter($staffData, function ($value) {
                return $value !== null;
            }));

            DB::commit();

            // Reload relationships
            $staff->load(['user', 'branch']);

            return response()->json([
                'success' => true,
                'message' => 'Staff member updated successfully',
                'data' => $staff
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update staff member',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    #[OA\Delete(
        path: '/api/staff/{id}',
        summary: 'Deactivate staff member',
        description: 'Marks a staff profile as inactive instead of deleting it.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Staff profile ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Staff member deactivated successfully'),
            new OA\Response(response: 404, description: 'Staff member not found')
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $staff = StaffProfile::find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found'
            ], 404);
        }

        // Soft delete by marking as inactive
        $staff->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member deactivated successfully'
        ]);
    }

    #[OA\Post(
        path: '/api/admin/staff/{id}/activate',
        summary: 'Activate staff member (admin)',
        description: 'Activates a staff profile. Admin-only in practice.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Staff profile ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Staff member activated successfully'),
            new OA\Response(response: 404, description: 'Staff member not found')
        ]
    )]
    public function activate(int $id): JsonResponse
    {
        $staff = StaffProfile::find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found'
            ], 404);
        }

        $staff->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member activated successfully',
            'data' => $staff->load(['user', 'branch'])
        ]);
    }

    #[OA\Get(
        path: '/api/staff/branch/{branchId}',
        summary: 'Get staff members by branch',
        description: 'Returns active staff for a specific branch.',
        tags: ['Staff'],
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
            new OA\Response(response: 200, description: 'List of staff for the branch')
        ]
    )]
    public function byBranch(int $branchId): JsonResponse
    {
        $staff = StaffProfile::with(['user', 'branch'])
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }

    #[OA\Get(
        path: '/api/staff/me',
        summary: 'Get current staff profile',
        description: 'Returns the staff profile for the currently authenticated user.',
        tags: ['Staff'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Current staff profile'),
            new OA\Response(response: 404, description: 'Staff profile not found')
        ]
    )]
    public function me(Request $request): JsonResponse
    {
        $staff = StaffProfile::with(['user', 'branch'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff profile not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }
}
