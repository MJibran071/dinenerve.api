<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminRestaurantSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        $row = RestaurantSetting::query()->first();
        $data = RestaurantSetting::mergedPayload();
        if ($row) {
            $data['updated_at'] = $row->updated_at?->toIso8601String();
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'profile' => 'sometimes|array',
            'tax' => 'sometimes|array',
            'billing' => 'sometimes|array',
            'notifications' => 'sometimes|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $defaults = RestaurantSetting::defaultPayload();
        $row = RestaurantSetting::query()->first();

        $incoming = $request->only(['profile', 'tax', 'billing', 'notifications']);
        $merged = [
            'profile' => array_merge($defaults['profile'], $row?->profile ?? [], $incoming['profile'] ?? []),
            'tax' => array_merge($defaults['tax'], $row?->tax ?? [], $incoming['tax'] ?? []),
            'billing' => array_merge($defaults['billing'], $row?->billing ?? [], $incoming['billing'] ?? []),
            'notifications' => array_merge($defaults['notifications'], $row?->notifications ?? [], $incoming['notifications'] ?? []),
        ];

        $record = RestaurantSetting::query()->firstOrNew([]);
        $record->fill($merged);
        $record->save();

        return response()->json([
            'success' => true,
            'message' => 'Settings saved.',
            'data' => RestaurantSetting::mergedPayload(),
        ]);
    }
}
