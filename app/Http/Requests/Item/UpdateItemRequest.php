<?php

namespace App\Http\Requests\Item;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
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
        $itemId = $this->route('item')?->id;

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'sku' => [
                'required', 'string', 'max:50',
                Rule::unique('items', 'sku')->ignore($itemId)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * Pastikan `current_stock` TIDAK pernah ikut diupdate via endpoint ini.
     * Stok hanya berubah lewat workflow transaksi + approval.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->has('current_stock')) {
                $v->errors()->add(
                    'current_stock',
                    'Stok tidak dapat diubah lewat endpoint ini. Gunakan modul Transaksi.'
                );
            }
        });
    }

    /**
     * Double-guard: strip `current_stock` dari array validated agar controller
     * tidak sengaja mass-assign bila validation future-nya diubah.
     *
     * @param  string|null  $key
     * @param  mixed  $default
     */
    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        if (is_array($data)) {
            unset($data['current_stock']);
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'sku.required' => 'SKU wajib diisi.',
            'sku.unique' => 'SKU sudah digunakan.',
            'name.required' => 'Nama barang wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
        ];
    }
}
