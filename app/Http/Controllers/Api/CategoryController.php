<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Gender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories.
     */
    public function index(Request $request): JsonResponse
    {
        $hierarchical = $request->boolean('hierarchical', true);
        $includeInactive = $request->boolean('include_inactive', false);
        $genderSlug = $request->input('gender');

        // Get gender if specified
        $gender = null;
        $genderIds = null;
        if ($genderSlug) {
            $gender = Gender::where('slug', $genderSlug)->first();
            if (!$gender) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gender not found',
                ], 404);
            }

            // For mens/womens/kids, include unisex products
            $genderIds = [$gender->id];
            if (in_array($gender->slug, ['mens', 'womens', 'kids'])) {
                $unisexGender = Gender::where('slug', 'unisex')->first();
                if ($unisexGender) {
                    $genderIds[] = $unisexGender->id;
                }
            }
        }

        $query = Category::query();

        if (!$includeInactive) {
            $query->where('is_active', true);
        }

        if ($hierarchical) {
            // Get parent categories with their children
            $categories = $query->parents()
                ->with(['children' => function ($q) use ($includeInactive, $genderIds) {
                    if (!$includeInactive) {
                        $q->where('is_active', true);
                    }
                    // Add product count filtered by gender if specified
                    if ($genderIds) {
                        $q->withCount(['products' => function ($pq) use ($genderIds) {
                            $pq->whereIn('gender_id', $genderIds);
                        }]);
                    } else {
                        $q->withCount('products');
                    }
                    $q->orderBy('name');
                }])
                ->orderBy('name');

            // Add product count to parents as well
            if ($genderIds) {
                $query->withCount(['products' => function ($pq) use ($genderIds) {
                    $pq->whereIn('gender_id', $genderIds);
                }]);
            } else {
                $query->withCount('products');
            }

            $categories = $query->get();

            return response()->json([
                'categories' => $categories->map(fn($c) => $this->formatCategoryWithChildren($c, true)),
                'metadata' => [
                    'total_parents' => $categories->count(),
                    'total_children' => $categories->sum(fn($c) => $c->children->count()),
                    'hierarchical' => true,
                    'gender' => $gender ? [
                        'id' => $gender->id,
                        'name' => $gender->name,
                        'slug' => $gender->slug,
                    ] : null,
                ],
            ]);
        } else {
            // Get flat list of all categories
            if ($genderIds) {
                $query->withCount(['products' => function ($pq) use ($genderIds) {
                    $pq->whereIn('gender_id', $genderIds);
                }]);
            } else {
                $query->withCount('products');
            }

            $categories = $query->orderBy('name')->get();

            return response()->json([
                'categories' => $categories->map(fn($c) => $this->formatCategory($c, true)),
                'metadata' => [
                    'total' => $categories->count(),
                    'hierarchical' => false,
                    'gender' => $gender ? [
                        'id' => $gender->id,
                        'name' => $gender->name,
                        'slug' => $gender->slug,
                    ] : null,
                ],
            ]);
        }
    }

    /**
     * Display the specified category.
     */
    public function show(string $slugOrId): JsonResponse
    {
        // Try to find by slug first, then by ID
        $category = is_numeric($slugOrId)
            ? Category::with(['parent', 'children'])->find($slugOrId)
            : Category::with(['parent', 'children'])->where('slug', $slugOrId)->first();

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Category not found',
            ], 404);
        }

        return response()->json([
            'category' => $this->formatCategoryWithChildren($category),
        ]);
    }

    /**
     * Get products count for each category.
     */
    public function withProductCounts(): JsonResponse
    {
        $categories = Category::parents()
            ->with(['children' => function ($q) {
                $q->withCount('products')->orderBy('name');
            }])
            ->withCount('products')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'categories' => $categories->map(function ($category) {
                $data = $this->formatCategoryWithChildren($category);
                $data['products_count'] = $category->products_count;

                if ($category->children->isNotEmpty()) {
                    $data['children'] = $category->children->map(function ($child) {
                        $childData = $this->formatCategory($child);
                        $childData['products_count'] = $child->products_count;
                        return $childData;
                    });
                }

                return $data;
            }),
        ]);
    }

    /**
     * Format category for API response.
     */
    protected function formatCategory(Category $category, bool $includeProductCount = false): array
    {
        $data = [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'is_active' => $category->is_active,
            'parent_id' => $category->parent_id,
        ];

        if ($includeProductCount && isset($category->products_count)) {
            $data['products_count'] = $category->products_count;
        }

        return $data;
    }

    /**
     * Format category with children for API response.
     */
    protected function formatCategoryWithChildren(Category $category, bool $includeProductCount = false): array
    {
        $data = $this->formatCategory($category, $includeProductCount);

        if ($category->relationLoaded('parent') && $category->parent) {
            $data['parent'] = [
                'id' => $category->parent->id,
                'name' => $category->parent->name,
                'slug' => $category->parent->slug,
            ];
        }

        if ($category->relationLoaded('children') && $category->children->isNotEmpty()) {
            $data['children'] = $category->children->map(fn($c) => $this->formatCategory($c, $includeProductCount))->toArray();
        }

        return $data;
    }
}
