<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Traits\ApiResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponder;

    public function index(Request $request): JsonResponse
    {
        $query = Category::query()->withCount('items');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->orderBy('name')->paginate((int) $request->integer('per_page', 15));

        return $this->successResponse([
            'items' => CategoryResource::collection($categories->items()),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
            ],
        ], 'Daftar kategori.');
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return $this->successResponse(
            new CategoryResource($category),
            'Kategori berhasil ditambahkan.',
            201
        );
    }

    public function show(Category $category): JsonResponse
    {
        $category->loadCount('items');

        return $this->successResponse(
            new CategoryResource($category),
            'Detail kategori.'
        );
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return $this->successResponse(
            new CategoryResource($category->fresh()),
            'Kategori berhasil diperbarui.'
        );
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->items()->exists()) {
            return $this->errorResponse(
                'Kategori tidak dapat dihapus karena masih memiliki barang terkait.',
                422
            );
        }

        $category->delete();

        return $this->successResponse(null, 'Kategori berhasil dihapus.');
    }
}
