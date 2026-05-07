<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Controller;

use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\MenuItemAddon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MenuItemController extends Controller
{
    /**
     * Display a listing of menu items
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = MenuItem::with(['category', 'variants', 'addons']);

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('menu_category_id', $request->category_id);
        }

        // Filter by availability
        if ($request->has('is_available')) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        // Filter by dietary preference
        if ($request->has('is_veg')) {
            $query->where('is_veg', $request->boolean('is_veg'));
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $items = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    /**
     * Store a newly created menu item with variants and addons
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'menu_category_id' => 'required|exists:menu_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'image_path' => 'nullable|string|max:2048',
            'video_url' => 'nullable|string|max:2048',
            'is_available' => 'boolean',
            'is_veg' => 'boolean',
            'spice_level' => 'nullable|in:mild,medium,hot,extra_hot',
            
            // Variants
            'variants' => 'nullable|array',
            'variants.*.name' => 'required|string|max:100',
            'variants.*.price' => 'required|numeric|min:0',
            'variants.*.is_available' => 'boolean',
            
            // Addons
            'addons' => 'nullable|array',
            'addons.*.name' => 'required|string|max:100',
            'addons.*.price' => 'required|numeric|min:0',
            'addons.*.is_required' => 'boolean',
            'addons.*.is_multiple' => 'boolean',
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

            $slug = Str::slug($request->name);
            while (MenuItem::where('slug', $slug)->exists()) {
                $slug = Str::slug($request->name.' '.Str::lower(Str::random(5)));
            }

            // Create menu item
            $menuItem = MenuItem::create([
                'menu_category_id' => $request->menu_category_id,
                'name' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'base_price' => $request->base_price,
                'image_path' => $request->image_path,
                'video_url' => $request->video_url,
                'is_available' => $request->is_available ?? true,
                'is_veg' => $request->is_veg ?? false,
                'spice_level' => $request->spice_level,
            ]);

            // Create variants if provided
            if ($request->has('variants') && is_array($request->variants)) {
                foreach ($request->variants as $variant) {
                    MenuItemVariant::create([
                        'menu_item_id' => $menuItem->id,
                        'name' => $variant['name'],
                        'price' => $variant['price'],
                        'is_available' => $variant['is_available'] ?? true,
                    ]);
                }
            }

            // Create addons if provided
            if ($request->has('addons') && is_array($request->addons)) {
                foreach ($request->addons as $addon) {
                    MenuItemAddon::create([
                        'menu_item_id' => $menuItem->id,
                        'name' => $addon['name'],
                        'price' => $addon['price'],
                        'is_required' => $addon['is_required'] ?? false,
                        'is_multiple' => $addon['is_multiple'] ?? true,
                    ]);
                }
            }

            DB::commit();

            // Load relationships
            $menuItem->load(['category', 'variants', 'addons']);

            return response()->json([
                'success' => true,
                'message' => 'Menu item created successfully',
                'data' => $menuItem
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create menu item',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified menu item
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $menuItem = MenuItem::with(['category', 'variants', 'addons', 'recipe'])->find($id);

        if (!$menuItem) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $menuItem
        ]);
    }

    /**
     * Update the specified menu item
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $menuItem = MenuItem::find($id);

        if (!$menuItem) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'menu_category_id' => 'sometimes|required|exists:menu_categories,id',
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'sometimes|required|numeric|min:0',
            'image_path' => 'nullable|string|max:2048',
            'video_url' => 'nullable|string|max:2048',
            'is_available' => 'boolean',
            'is_veg' => 'boolean',
            'spice_level' => 'nullable|in:mild,medium,hot,extra_hot',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $updateData = $request->only([
            'menu_category_id',
            'name',
            'description',
            'base_price',
            'image_path',
            'video_url',
            'is_available',
            'is_veg',
            'spice_level'
        ]);

        if (isset($updateData['name'])) {
            $updateData['slug'] = Str::slug($updateData['name']);
        }

        $menuItem->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Menu item updated successfully',
            'data' => $menuItem->load(['category', 'variants', 'addons'])
        ]);
    }

    /**
     * Remove the specified menu item
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $menuItem = MenuItem::find($id);

        if (!$menuItem) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found'
            ], 404);
        }

        // Soft delete by marking as unavailable
        $menuItem->update(['is_available' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Menu item marked as unavailable'
        ]);
    }

    /**
     * Toggle availability of menu item
     *
     * @param int $id
     * @return JsonResponse
     */
    public function toggleAvailability(int $id): JsonResponse
    {
        $menuItem = MenuItem::find($id);

        if (!$menuItem) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found'
            ], 404);
        }

        $menuItem->update(['is_available' => !$menuItem->is_available]);

        return response()->json([
            'success' => true,
            'message' => 'Menu item availability toggled',
            'data' => $menuItem
        ]);
    }

    /**
     * Add variant to menu item
     *
     * @param Request $request
     * @param int $itemId
     * @return JsonResponse
     */
    public function addVariant(Request $request, int $itemId): JsonResponse
    {
        $menuItem = MenuItem::find($itemId);

        if (!$menuItem) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'is_available' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $variant = MenuItemVariant::create([
            'menu_item_id' => $itemId,
            'name' => $request->name,
            'price' => $request->price,
            'is_available' => $request->is_available ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Variant added successfully',
            'data' => $variant
        ], 201);
    }

    /**
     * Add addon to menu item
     *
     * @param Request $request
     * @param int $itemId
     * @return JsonResponse
     */
    public function addAddon(Request $request, int $itemId): JsonResponse
    {
        $menuItem = MenuItem::find($itemId);

        if (!$menuItem) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'is_required' => 'boolean',
            'is_multiple' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $addon = MenuItemAddon::create([
            'menu_item_id' => $itemId,
            'name' => $request->name,
            'price' => $request->price,
            'is_required' => $request->is_required ?? false,
            'is_multiple' => $request->is_multiple ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Addon added successfully',
            'data' => $addon
        ], 201);
    }
}
