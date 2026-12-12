<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockTransactionService
{
    /**
     * Catat transaksi barang masuk / keluar.
     * - Jika pembuat adalah admin, transaksi otomatis approved dan stok langsung berubah.
     * - Jika pembuat adalah staff, transaksi masuk antrean pending; stok belum berubah.
     *
     * @param  array{item_id:int,supplier_id?:int|null,quantity:int,transaction_date:string,notes?:string|null}  $data
     */
    public function createTransaction(User $creator, TransactionType $type, array $data): StockTransaction
    {
        return DB::transaction(function () use ($creator, $type, $data) {
            // Lock item row untuk prevent race saat admin create stock-out.
            $item = Item::lockForUpdate()->findOrFail($data['item_id']);

            $quantity = (int) $data['quantity'];
            $isAdmin = $creator->role === UserRole::Admin;

            // Admin stock-out: validasi ulang stok di dalam lock.
            if ($isAdmin && $type === TransactionType::Out && $item->current_stock < $quantity) {
                throw new InsufficientStockException($quantity, $item->current_stock);
            }

            $referenceCode = $this->generateReferenceCode($type);

            $transaction = StockTransaction::create([
                'reference_code' => $referenceCode,
                'item_id' => $item->id,
                'supplier_id' => $type === TransactionType::In ? ($data['supplier_id'] ?? null) : null,
                'user_id' => $creator->id,
                'approved_by' => $isAdmin ? $creator->id : null,
                'type' => $type,
                'quantity' => $quantity,
                'status' => $isAdmin ? TransactionStatus::Approved : TransactionStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'approved_at' => $isAdmin ? now() : null,
            ]);

            // Admin: stok langsung diperbarui dalam transaction yang sama.
            if ($isAdmin) {
                $this->applyStockChange($item, $type, $quantity);
            }

            return $transaction->load(['item.category', 'supplier', 'creator', 'approver']);
        });
    }

    /**
     * Setujui transaksi pending. Stock-out di-re-validate di dalam lockForUpdate.
     */
    public function approve(StockTransaction $transaction, User $approver): StockTransaction
    {
        if (! $transaction->isPending()) {
            throw new \DomainException('Hanya transaksi berstatus pending yang dapat disetujui.');
        }

        return DB::transaction(function () use ($transaction, $approver) {
            $item = Item::lockForUpdate()->findOrFail($transaction->item_id);

            if ($transaction->isStockOut() && $item->current_stock < $transaction->quantity) {
                throw new InsufficientStockException($transaction->quantity, $item->current_stock);
            }

            $this->applyStockChange($item, $transaction->type, $transaction->quantity);

            $transaction->update([
                'status' => TransactionStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            return $transaction->fresh(['item.category', 'supplier', 'creator', 'approver']);
        });
    }

    public function reject(StockTransaction $transaction, User $approver, string $reason): StockTransaction
    {
        if (! $transaction->isPending()) {
            throw new \DomainException('Hanya transaksi berstatus pending yang dapat ditolak.');
        }

        $transaction->update([
            'status' => TransactionStatus::Rejected,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        return $transaction->fresh(['item.category', 'supplier', 'creator', 'approver']);
    }

    public function delete(StockTransaction $transaction): void
    {
        if ($transaction->isApproved()) {
            throw new \DomainException('Transaksi yang sudah disetujui tidak dapat dihapus.');
        }

        $transaction->delete();
    }

    protected function applyStockChange(Item $item, TransactionType $type, int $quantity): void
    {
        if ($type === TransactionType::In) {
            $item->increment('current_stock', $quantity);

            return;
        }

        $item->decrement('current_stock', $quantity);
    }

    /**
     * Generate `TRX-IN-YYYYMMDD-####` / `TRX-OUT-YYYYMMDD-####`.
     * Dipanggil di dalam DB::transaction; lockForUpdate pada row terakhir mencegah collision.
     */
    protected function generateReferenceCode(TransactionType $type): string
    {
        $prefix = 'TRX-'.strtoupper($type->value).'-'.Carbon::today()->format('Ymd').'-';

        $lastCode = StockTransaction::withTrashed()
            ->where('reference_code', 'like', $prefix.'%')
            ->orderByDesc('reference_code')
            ->lockForUpdate()
            ->value('reference_code');

        $nextSeq = $lastCode ? ((int) substr($lastCode, -4)) + 1 : 1;

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
