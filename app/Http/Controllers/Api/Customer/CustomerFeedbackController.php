<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerFeedbackController extends Controller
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

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:8000',
            'would_recommend' => 'nullable|boolean',
            'order_id' => 'nullable|integer|exists:orders,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = $this->customerFor($request);

        if ($request->filled('order_id')) {
            $order = Order::where('id', $request->order_id)
                ->where('customer_id', $customer->id)
                ->first();
            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found for your account.',
                ], 422);
            }
        }

        $feedback = Feedback::create([
            'order_id' => $request->input('order_id'),
            'customer_id' => $customer->id,
            'rating' => (int) $request->rating,
            'comment' => $request->input('comment'),
            'would_recommend' => $request->boolean('would_recommend'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your feedback.',
            'data' => $feedback,
        ], 201);
    }
}
