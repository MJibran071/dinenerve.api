<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerReservationController extends Controller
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
        $customer = $this->customerFor($request);

        $rows = Reservation::query()
            ->where('customer_id', $customer->id)
            ->with(['branch:id,name'])
            ->orderByDesc('reservation_time')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'reservation_time' => 'required|date',
            'guest_count' => 'required|integer|min:1|max:50',
            'reserved_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'special_requests' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (! Branch::where('id', $request->branch_id)->where('is_active', true)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Branch is not available.',
            ], 422);
        }

        $customer = $this->customerFor($request);

        $reservation = Reservation::create([
            'branch_id' => $request->branch_id,
            'table_id' => null,
            'customer_id' => $customer->id,
            'reserved_name' => $request->reserved_name,
            'phone' => $request->phone,
            'reservation_time' => $request->reservation_time,
            'guest_count' => $request->guest_count,
            'status' => 'pending',
            'special_requests' => $request->special_requests,
            'linked_order_id' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reservation request received.',
            'data' => $reservation->load('branch:id,name'),
        ], 201);
    }
}
