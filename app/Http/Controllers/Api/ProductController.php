<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['stores', 'category', 'gender']);

        // Filter by waterproof
        if ($request->has('waterproof')) {
            $query->where('is_waterproof', $request->boolean('waterproof'));
        }

        // Filter by product type
        if ($request->has('type')) {
            $query->where('product_type', $request->input('type'));
        }

        // Filter by brand
        if ($request->has('brand')) {
            $query->where('brand', $request->input('brand'));
        }

        // Filter by category (by slug or id) - includes child categories
        if ($request->has('category')) {
            $categoryValue = $request->input('category');

            // Find the category
            $category = is_numeric($categoryValue)
                ? \App\Models\Category::with('children')->find($categoryValue)
                : \App\Models\Category::with('children')->where('slug', $categoryValue)->first();

            if ($category) {
                // Get category IDs: the category itself + all its children
                $categoryIds = [$category->id];
                if ($category->children->isNotEmpty()) {
                    $categoryIds = array_merge($categoryIds, $category->children->pluck('id')->toArray());
                }

                // Filter products by these category IDs
                $query->whereIn('category_id', $categoryIds);
            }
        }

        // Filter by gender (by slug or id) - includes unisex for mens/womens
        if ($request->has('gender')) {
            $genderValue = $request->input('gender');

            // Find the gender
            $gender = is_numeric($genderValue)
                ? \App\Models\Gender::find($genderValue)
                : \App\Models\Gender::where('slug', $genderValue)->first();

            if ($gender) {
                // Get unisex gender
                $unisexGender = \App\Models\Gender::where('slug', 'unisex')->first();

                // For mens/womens include unisex products
                $genderIds = [$gender->id];
                if ($unisexGender && in_array($gender->slug, ['mens', 'womens'])) {
                    $genderIds[] = $unisexGender->id;
                }

                // Filter products by these gender IDs
                $query->whereIn('gender_id', $genderIds);
            }
        }

        // Search by name
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        // Filter by availability in stores
        if ($request->has('in_stock') && $request->boolean('in_stock')) {
            $query->whereHas('stores', function ($q) {
                $q->wherePivot('availability', 'in_stock');
            });
        }

        // Sort
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginate
        $perPage = min($request->input('per_page', 20), 100);
        $products = $query->paginate($perPage);

        // Count total stores
        $totalStores = $products->reduce(function ($carry, $product) {
            return $carry + $product->stores->count();
        }, 0);

        return response()->json([
            'products' => $products->map(fn($p) => $this->formatProduct($p))->values(),
            'metadata' => [
                'total_products' => $products->total(),
                'total_stores' => $totalStores,
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'last_page' => $products->lastPage(),
                'currency' => 'EUR (primary)',
                'market' => 'Lithuania and International',
                'last_updated' => now()->toDateString(),
            ],
        ]);
    }

    /**
     * Display the specified product.
     */
    public function show(int $id): JsonResponse
    {
        $product = Product::with(['stores', 'category', 'gender'])->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'product' => $this->formatProduct($product),
        ]);
    }

    /**
     * Get products by type
     */
    public function byType(string $type): JsonResponse
    {
        $products = Product::with(['stores', 'category', 'gender'])
            ->where('product_type', $type)
            ->where('is_waterproof', true)
            ->whereHas('stores', function ($q) {
                $q->wherePivot('availability', 'in_stock');
            })
            ->paginate(20);

        $totalStores = $products->reduce(function ($carry, $product) {
            return $carry + $product->stores->count();
        }, 0);

        return response()->json([
            'products' => $products->map(fn($p) => $this->formatProduct($p))->values(),
            'metadata' => [
                'product_type' => $type,
                'total_products' => $products->total(),
                'total_stores' => $totalStores,
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    /**
     * Get featured waterproof products
     */
    public function featured(): JsonResponse
    {
        $products = Product::with(['stores', 'category', 'gender'])
            ->where('is_waterproof', true)
            ->where('waterproof_rating', '>=', 7)
            ->whereHas('stores', function ($q) {
                $q->wherePivot('availability', 'in_stock');
            })
            ->inRandomOrder()
            ->limit(10)
            ->get();

        return response()->json([
            'products' => $products->map(fn($p) => $this->formatProduct($p))->values(),
        ]);
    }

    /**
     * Format product for API response (matching products.json structure)
     */
    protected function formatProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'gender' => $product->gender ? [
                'id' => $product->gender->id,
                'name' => $product->gender->name,
                'slug' => $product->gender->slug,
            ] : null,
            'name' => $product->name,
            'description' => $product->description,
            'brand' => $product->brand,
            'model' => $product->model,
            'features' => $product->features ?? [],
            'material' => $product->material,
            'weight' => $product->weight,
            'product_type' => $product->product_type,
            'is_waterproof' => $product->is_waterproof,
            'waterproof_rating' => $product->waterproof_rating,
            'stores' => $product->stores->map(function ($store) {
                $pivot = $store->pivot;

                // Calculate discount
                $discount = null;
                if ($pivot->original_price && $pivot->price) {
                    $discountPercent = round((($pivot->original_price - $pivot->price) / $pivot->original_price) * 100);
                    $discount = $discountPercent . '% off';
                }

                return [
                    'store_name' => $store->name,
                    'store_code' => $store->code,
                    'price' => [
                        'current' => $pivot->price ? number_format($pivot->price, 2) . ' ' . $pivot->currency : 'Variable',
                        'original' => $pivot->original_price ? number_format($pivot->original_price, 2) . ' ' . $pivot->currency : null,
                        'discount' => $discount,
                    ],
                    'sizes_available' => $pivot->sizes_available ?? [],
                    'colors_available' => $pivot->colors_available ?? [],
                    'link' => $pivot->url,
                    'image_url' => $pivot->image_url,
                    'availability' => ucfirst(str_replace('_', ' ', $pivot->availability)),
                    'delivery' => $pivot->delivery_info ?? 'Check website for delivery options',
                    'scraped_at' => $pivot->scraped_at,
                ];
            })->values()->toArray(),
            'country' => $product->country,
        ];
    }
}
