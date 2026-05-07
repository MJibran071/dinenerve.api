<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CustomerAddressController extends Controller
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

    public function index(Request $request): JsonResponse
    {
        $addresses = $this->customerFor($request)
            ->addresses()
            ->orderByDesc('is_default')
            ->orderBy('label')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $addresses,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'label' => 'nullable|string|max:100',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'zipcode' => 'nullable|string|max:30',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_default' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = $this->customerFor($request);
        $payload = $validator->validated();
        $payload['label'] = $payload['label'] ?? 'Home';

        return DB::transaction(function () use ($customer, $payload) {
            if (! empty($payload['is_default'])) {
                $customer->addresses()->update(['is_default' => false]);
            }

            $address = $customer->addresses()->create($payload);

            return response()->json([
                'success' => true,
                'message' => 'Address saved.',
                'data' => $address,
            ], 201);
        });
    }

    public function update(Request $request, CustomerAddress $address): JsonResponse
    {
        $customer = $this->customerFor($request);

        if ($address->customer_id !== $customer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'label' => 'sometimes|string|max:100',
            'address_line1' => 'sometimes|required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:120',
            'zipcode' => 'nullable|string|max:30',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_default' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();

        return DB::transaction(function () use ($address, $customer, $payload) {
            if (! empty($payload['is_default'])) {
                $customer->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->fill($payload);
            $address->save();

            return response()->json([
                'success' => true,
                'message' => 'Address updated.',
                'data' => $address->fresh(),
            ]);
        });
    }

    public function destroy(Request $request, CustomerAddress $address): JsonResponse
    {
        $customer = $this->customerFor($request);

        if ($address->customer_id !== $customer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $address->delete();

        return response()->json([
            'success' => true,
            'message' => 'Address removed.',
        ]);
    }
}
