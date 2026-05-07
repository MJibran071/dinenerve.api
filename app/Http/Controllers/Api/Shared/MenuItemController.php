<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\MenuItemAddon;
use App\Models\MenuItemVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Menu Items',
    description: 'Shared menu item endpoints available to authenticated users.'
)]
class MenuItemController extends Controller
{
    #[OA\Get(
        path: '/api/menu/items',
        summary: 'List menu items',
        description: 'Returns menu items with optional filters.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'category_id',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer'),
                description: 'Filter items by menu category ID'
            ),
            new OA\Parameter(
                name: 'is_available',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'boolean'),
                description: 'Filter by availability'
            ),
            new OA\Parameter(
                name: 'is_veg',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'boolean'),
                description: 'Filter by vegetarian items'
            ),
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string'),
                description: 'Search by item name'
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of menu items')
        ]
    )]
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

        if ($request->has('branch_id')) {
            $branchId = (int) $request->branch_id;
            $query->whereHas('category', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        $items = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    #[OA\Post(
        path: '/api/menu/items',
        summary: 'Create menu item',
        description: 'Create a new menu item with optional variants and addons.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['menu_category_id', 'name', 'base_price'],
                properties: [
                    new OA\Property(property: 'menu_category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'name', type: 'string', example: 'Margherita Pizza'),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'base_price', type: 'number', format: 'float', example: 9.99),
                    new OA\Property(property: 'image_path', type: 'string', nullable: true),
                    new OA\Property(property: 'is_available', type: 'boolean', nullable: true, example: true),
                    new OA\Property(property: 'is_veg', type: 'boolean', nullable: true, example: true),
                    new OA\Property(
                        property: 'spice_level',
                        type: 'string',
                        nullable: true,
                        enum: ['mild', 'medium', 'hot', 'extra_hot']
                    ),
                    new OA\Property(
                        property: 'variants',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'name', type: 'string', example: 'Large'),
                                new OA\Property(property: 'price', type: 'number', format: 'float', example: 12.99),
                                new OA\Property(property: 'is_available', type: 'boolean', nullable: true),
                            ]
                        )
                    ),
                    new OA\Property(
                        property: 'addons',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'name', type: 'string', example: 'Extra cheese'),
                                new OA\Property(property: 'price', type: 'number', format: 'float', example: 1.5),
                                new OA\Property(property: 'is_required', type: 'boolean', nullable: true),
                                new OA\Property(property: 'is_multiple', type: 'boolean', nullable: true),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Menu item created successfully'),
            new OA\Response(response: 422, description: 'Validation errors'),
            new OA\Response(response: 500, description: 'Failed to create menu item')
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'menu_category_id' => 'required|exists:menu_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'image_path' => 'nullable|string|max:500',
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

            // Create menu item
            $menuItem = MenuItem::create([
                'menu_category_id' => $request->menu_category_id,
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'description' => $request->description,
                'base_price' => $request->base_price,
                'image_path' => $request->image_path,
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

    #[OA\Get(
        path: '/api/menu/items/{id}',
        summary: 'Get menu item details',
        description: 'Returns full details for a single menu item.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu item ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Menu item details'),
            new OA\Response(response: 404, description: 'Menu item not found')
        ]
    )]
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

    #[OA\Put(
        path: '/api/menu/items/{id}',
        summary: 'Update menu item',
        description: 'Update an existing menu item.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu item ID'
            )
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'menu_category_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'name', type: 'string', nullable: true),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'base_price', type: 'number', format: 'float', nullable: true),
                    new OA\Property(property: 'image_path', type: 'string', nullable: true),
                    new OA\Property(property: 'is_available', type: 'boolean', nullable: true),
                    new OA\Property(property: 'is_veg', type: 'boolean', nullable: true),
                    new OA\Property(
                        property: 'spice_level',
                        type: 'string',
                        nullable: true,
                        enum: ['mild', 'medium', 'hot', 'extra_hot']
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Menu item updated successfully'),
            new OA\Response(response: 404, description: 'Menu item not found'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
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
            'image_path' => 'nullable|string|max:500',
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

    #[OA\Delete(
        path: '/api/menu/items/{id}',
        summary: 'Deactivate menu item',
        description: 'Marks a menu item as unavailable instead of deleting it.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu item ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Menu item marked as unavailable'),
            new OA\Response(response: 404, description: 'Menu item not found')
        ]
    )]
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

    #[OA\Post(
        path: '/api/admin/menu/items/{id}/toggle-availability',
        summary: 'Toggle menu item availability (admin)',
        description: 'Toggles the availability flag for a menu item.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu item ID'
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Menu item availability toggled'),
            new OA\Response(response: 404, description: 'Menu item not found')
        ]
    )]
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

    #[OA\Post(
        path: '/api/admin/menu/items/{itemId}/variants',
        summary: 'Add variant to menu item (admin)',
        description: 'Adds a new variant to a specific menu item.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'itemId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu item ID'
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'price'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Large'),
                    new OA\Property(property: 'price', type: 'number', format: 'float', example: 12.99),
                    new OA\Property(property: 'is_available', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Variant added successfully'),
            new OA\Response(response: 404, description: 'Menu item not found'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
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

    #[OA\Post(
        path: '/api/admin/menu/items/{itemId}/addons',
        summary: 'Add addon to menu item (admin)',
        description: 'Adds a new addon to a specific menu item.',
        tags: ['Menu Items'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'itemId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'Menu item ID'
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'price'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Extra cheese'),
                    new OA\Property(property: 'price', type: 'number', format: 'float', example: 1.5),
                    new OA\Property(property: 'is_required', type: 'boolean', nullable: true),
                    new OA\Property(property: 'is_multiple', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Addon added successfully'),
            new OA\Response(response: 404, description: 'Menu item not found'),
            new OA\Response(response: 422, description: 'Validation errors')
        ]
    )]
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
