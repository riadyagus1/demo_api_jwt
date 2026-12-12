<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Traits\ApiResponder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    use ApiResponder;

    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->orderBy('name')->paginate((int) $request->integer('per_page', 15));

        return $this->successResponse([
            'items' => SupplierResource::collection($suppliers->items()),
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'per_page' => $suppliers->perPage(),
                'total' => $suppliers->total(),
            ],
        ], 'Daftar supplier.');
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::create($request->validated());

        return $this->successResponse(
            new SupplierResource($supplier),
            'Supplier berhasil ditambahkan.',
            201
        );
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return $this->successResponse(
            new SupplierResource($supplier),
            'Detail supplier.'
        );
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $supplier->update($request->validated());

        return $this->successResponse(
            new SupplierResource($supplier->fresh()),
            'Supplier berhasil diperbarui.'
        );
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->stockTransactions()->exists()) {
            return $this->errorResponse(
                'Supplier tidak dapat dihapus karena sudah digunakan pada transaksi stok.',
                422
            );
        }

        $supplier->delete();

        return $this->successResponse(null, 'Supplier berhasil dihapus.');
    }
}
