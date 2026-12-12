<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Database\Factories\StockTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'reference_code',
    'item_id',
    'supplier_id',
    'user_id',
    'approved_by',
    'type',
    'quantity',
    'status',
    'notes',
    'rejection_reason',
    'transaction_date',
    'approved_at',
])]
class StockTransaction extends Model
{
    /** @use HasFactory<StockTransactionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'quantity' => 'integer',
            'transaction_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->status === TransactionStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === TransactionStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === TransactionStatus::Rejected;
    }

    public function isStockIn(): bool
    {
        return $this->type === TransactionType::In;
    }

    public function isStockOut(): bool
    {
        return $this->type === TransactionType::Out;
    }

    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::Pending);
    }

    #[Scope]
    protected function approved(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::Approved);
    }

    #[Scope]
    protected function rejected(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::Rejected);
    }

    #[Scope]
    protected function ofType(Builder $query, TransactionType|string $type): Builder
    {
        return $query->where('type', $type instanceof TransactionType ? $type->value : $type);
    }

    #[Scope]
    protected function betweenDates(Builder $query, ?string $startDate, ?string $endDate): Builder
    {
        return $query
            ->when($startDate, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $endDate));
    }
}
