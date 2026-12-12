<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Item\StoreItemRequest;
use App\Http\Requests\Item\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Traits\ApiResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    use ApiResponder;

    public function index(Request $request): JsonResponse
    {
        $categoryId = $request->integer('category_id');

        $query = Item::query()
            ->with('category')
            ->search($request->string('search')->trim()->toString())
            ->inCategory($categoryId > 0 ? $categoryId : null);

        $items = $query->orderBy('name')->paginate((int) $request->integer('per_page', 15));

        return $this->successResponse([
            'items' => ItemResource::collection($items->items()),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ], 'Daftar barang.');
    }

    public function store(StoreItemRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['current_stock'] = $data['current_stock'] ?? 0;

        $item = Item::create($data);
        $item->load('category');

        return $this->successResponse(
            new ItemResource($item),
            'Barang berhasil ditambahkan.',
            201
        );
    }

    public function show(Item $item): JsonResponse
    {
        $item->load('category');

        return $this->successResponse(
            new ItemResource($item),
            'Detail barang.'
        );
    }

    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $item->update($request->validated());
        $item->load('category');

        return $this->successResponse(
            new ItemResource($item->fresh('category')),
            'Barang berhasil diperbarui.'
        );
    }

    public function destroy(Item $item): JsonResponse
    {
        if ($item->stockTransactions()->exists()) {
            return $this->errorResponse(
                'Barang tidak dapat dihapus karena memiliki riwayat transaksi.',
                422
            );
        }

        $item->delete();

        return $this->successResponse(null, 'Barang berhasil dihapus.');
    }
}
