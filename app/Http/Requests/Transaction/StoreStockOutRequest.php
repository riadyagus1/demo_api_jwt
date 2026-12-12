<?php

namespace App\Http\Requests\Transaction;

use App\Models\Item;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['required', 'string'],
        ];
    }

    /**
     * Early-check: stok cukup. Final re-check tetap dilakukan di service dalam lockForUpdate.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['item_id', 'quantity'])) {
                return;
            }

            $item = Item::find($this->integer('item_id'));
            if (! $item) {
                return;
            }

            $requested = $this->integer('quantity');
            if ($requested > (int) $item->current_stock) {
                $v->errors()->add(
                    'quantity',
                    "Jumlah barang keluar ({$requested}) melebihi stok tersedia saat ini ({$item->current_stock})."
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'quantity.required' => 'Kuantitas wajib diisi.',
            'quantity.min' => 'Kuantitas minimal 1.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'notes.required' => 'Catatan keterangan wajib diisi untuk barang keluar.',
        ];
    }
}
