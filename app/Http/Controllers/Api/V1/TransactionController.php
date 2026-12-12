<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\RejectTransactionRequest;
use App\Http\Requests\Transaction\StoreStockInRequest;
use App\Http\Requests\Transaction\StoreStockOutRequest;
use App\Http\Resources\StockTransactionResource;
use App\Models\StockTransaction;
use App\Services\StockTransactionService;
use App\Traits\ApiResponder;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    use ApiResponder;

    public function __construct(protected StockTransactionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $query = StockTransaction::query()
            ->with(['item.category', 'supplier', 'creator', 'approver'])
            ->when($request->filled('type'), fn ($q) => $q->ofType($request->string('type')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('item_id'), fn ($q) => $q->where('item_id', $request->integer('item_id')))
            ->betweenDates($request->input('start_date'), $request->input('end_date'));

        $transactions = $query->latest('transaction_date')
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        return $this->successResponse([
            'items' => StockTransactionResource::collection($transactions->items()),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
        ], 'Daftar transaksi stok.');
    }

    public function show(StockTransaction $transaction): JsonResponse
    {
        $transaction->load(['item.category', 'supplier', 'creator', 'approver']);

        return $this->successResponse(
            new StockTransactionResource($transaction),
            'Detail transaksi.'
        );
    }

    public function storeIn(StoreStockInRequest $request): JsonResponse
    {
        try {
            $transaction = $this->service->createTransaction(
                $request->user(),
                TransactionType::In,
                $request->validated()
            );
        } catch (InsufficientStockException $e) {
            return $this->validationErrorResponse(['quantity' => [$e->getMessage()]]);
        }

        $message = $transaction->isApproved()
            ? 'Transaksi barang masuk berhasil dicatat dan stok diperbarui.'
            : 'Transaksi barang masuk berhasil dicatat dan menunggu persetujuan Admin.';

        return $this->successResponse(new StockTransactionResource($transaction), $message, 201);
    }

    public function storeOut(StoreStockOutRequest $request): JsonResponse
    {
        try {
            $transaction = $this->service->createTransaction(
                $request->user(),
                TransactionType::Out,
                $request->validated()
            );
        } catch (InsufficientStockException $e) {
            return $this->validationErrorResponse(['quantity' => [$e->getMessage()]]);
        }

        $message = $transaction->isApproved()
            ? 'Transaksi barang keluar berhasil dicatat dan stok diperbarui.'
            : 'Transaksi barang keluar berhasil dicatat dan menunggu persetujuan Admin.';

        return $this->successResponse(new StockTransactionResource($transaction), $message, 201);
    }

    public function approve(StockTransaction $transaction, Request $request): JsonResponse
    {
        try {
            $transaction = $this->service->approve($transaction, $request->user());
        } catch (InsufficientStockException $e) {
            return $this->validationErrorResponse(['quantity' => [$e->getMessage()]]);
        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse(
            new StockTransactionResource($transaction),
            'Transaksi berhasil disetujui dan stok telah diperbarui.'
        );
    }

    public function reject(RejectTransactionRequest $request, StockTransaction $transaction): JsonResponse
    {
        try {
            $transaction = $this->service->reject(
                $transaction,
                $request->user(),
                $request->string('rejection_reason')->toString()
            );
        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse(
            new StockTransactionResource($transaction),
            'Transaksi berhasil ditolak.'
        );
    }

    public function destroy(StockTransaction $transaction): JsonResponse
    {
        try {
            $this->service->delete($transaction);
        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse(null, 'Transaksi berhasil dihapus.');
    }
}
