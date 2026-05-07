<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminSupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = Supplier::query()->orderBy('name');

        if ($request->has('is_active')) {
            $q->where('is_active', $request->boolean('is_active'));
        }

        return response()->json([
            'success' => true,
            'data' => $q->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::create(array_merge(
            $request->only(['name', 'contact_person', 'phone', 'email', 'address']),
            ['is_active' => $request->boolean('is_active', true)],
        ));

        return response()->json([
            'success' => true,
            'message' => 'Supplier created.',
            'data' => $supplier,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $supplier = Supplier::query()->find($id);

        if (! $supplier) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier->fill($request->only([
            'name', 'contact_person', 'phone', 'email', 'address',
        ]));
        if ($request->has('is_active')) {
            $supplier->is_active = $request->boolean('is_active');
        }
        $supplier->save();

        return response()->json([
            'success' => true,
            'message' => 'Supplier updated.',
            'data' => $supplier->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $supplier = Supplier::query()->find($id);

        if (! $supplier) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        $supplier->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deleted.',
        ]);
    }
}
