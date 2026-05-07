<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Controller;

use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class StaffProfileController extends Controller
{
    /**
     * Display a listing of staff
     *
     * @return JsonResponse
     */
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

    /**
     * Store a newly created staff member
     *
     * @param Request $request
     * @return JsonResponse
     */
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

    /**
     * Display the specified staff member
     *
     * @param int $id
     * @return JsonResponse
     */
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

    /**
     * Update the specified staff member
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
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

    /**
     * Remove the specified staff member (soft delete)
     *
     * @param int $id
     * @return JsonResponse
     */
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

    /**
     * Activate a staff member
     *
     * @param int $id
     * @return JsonResponse
     */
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

    /**
     * Get staff by branch
     *
     * @param int $branchId
     * @return JsonResponse
     */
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

    /**
     * Get current user's staff profile
     *
     * @param Request $request
     * @return JsonResponse
     */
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
