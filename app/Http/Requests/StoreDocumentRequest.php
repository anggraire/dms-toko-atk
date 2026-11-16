<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documents' => ['nullable', 'array', 'max:50'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $this->hasFile('documents') && ! $this->hasFile('document')) {
                $validator->errors()->add('documents', 'Pilih atau seret minimal satu berkas dokumen untuk diunggah.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'documents.array' => 'Daftar berkas tidak valid.',
            'documents.max' => 'Maksimal 50 berkas sekaligus dalam satu kali unggah.',
            'documents.*.file' => 'Berkas tidak valid.',
            'documents.*.mimes' => 'Format berkas harus berupa JPG, PNG, WEBP, atau PDF.',
            'documents.*.max' => 'Ukuran berkas maksimal 10 MB per file.',
            'document.file' => 'Berkas tidak valid.',
            'document.mimes' => 'Format berkas harus berupa JPG, PNG, WEBP, atau PDF.',
            'document.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
