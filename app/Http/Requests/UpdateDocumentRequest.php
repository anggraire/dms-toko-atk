<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Bersihkan kolom yang tidak relevan dengan jenis dokumen agar input tersembunyi
     * tidak memicu error validasi yang membuat dokumen tertahan di status draft.
     */
    protected function prepareForValidation(): void
    {
        $categoryId = $this->input('category_id');
        if (! $categoryId) {
            return;
        }

        $slug = Category::where('id', $categoryId)->value('slug');
        if ($slug === 'cv-karyawan') {
            $this->merge([
                'due_date' => null,
                'total_amount' => 0,
                'items' => [],
            ]);
        } elseif ($slug === 'faktur') {
            $this->merge([
                'phone_number' => null,
                'email' => null,
                'address' => null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'entity_name' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'document_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'total_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'category_id' => ['required', 'exists:categories,id'],
            'importance_level' => ['required', 'in:penting,biasa,rahasia'],
            'payment_status' => ['nullable', 'string'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'document_number' => 'nomor dokumen',
            'entity_name' => 'nama supplier/instansi',
            'phone_number' => 'nomor hp / telepon',
            'email' => 'alamat email',
            'address' => 'alamat',
            'document_date' => 'tanggal dokumen',
            'due_date' => 'tanggal jatuh tempo',
            'total_amount' => 'total nominal',
            'category_id' => 'kategori',
            'importance_level' => 'tingkat kepentingan',
            'payment_status' => 'status pembayaran',
            'items.*.item_name' => 'nama item',
            'items.*.quantity' => 'jumlah',
            'items.*.unit_price' => 'harga satuan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'category_id.required' => 'Pilih kategori dokumen.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'date' => ':attribute bukan tanggal yang valid.',
            'email' => ':attribute bukan format email yang valid.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute terlalu besar/panjang.',
        ];
    }
}
