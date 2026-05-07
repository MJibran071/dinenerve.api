<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerProfileController extends Controller
{
    private function customerFor(Request $request): Customer
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return Customer::firstOrCreate(
            ['user_id' => $user->id],
            ['loyalty_points' => 0],
        );
    }

    public function show(Request $request): JsonResponse
    {
        $customer = $this->customerFor($request)->load(['addresses', 'user']);

        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date_of_birth' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = $this->customerFor($request);
        $customer->fill($validator->validated());
        $customer->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated.',
            'data' => $customer->fresh()->load(['addresses', 'user']),
        ]);
    }
}
