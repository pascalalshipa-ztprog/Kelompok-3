<?php

namespace App\Http\Requests;

use App\Models\Complaint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Complaint::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'min:5', 'max:140'],
            'description' => ['required', 'string', 'min:50', 'max:2000'],
            'location' => ['nullable', 'string', 'max:180'],
            'turnstile_token' => ['nullable', 'string', 'max:2048'],
            'idempotency_key' => ['nullable', 'string', 'uuid'],
            'attachments' => ['nullable', 'array', 'max:2'],
            'attachments.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Silakan pilih kategori pengaduan.',
            'category_id.exists' => 'Kategori yang dipilih tidak tersedia.',
            'title.required' => 'Judul pengaduan wajib diisi.',
            'title.min' => 'Judul pengaduan minimal 5 karakter.',
            'title.max' => 'Judul pengaduan maksimal 140 karakter.',
            'description.required' => 'Deskripsi pengaduan wajib diisi.',
            'description.min' => 'Deskripsi pengaduan minimal 50 karakter agar cukup informatif.',
            'description.max' => 'Deskripsi pengaduan maksimal 2.000 karakter.',
            'attachments.max' => 'Anda hanya dapat melampirkan maksimal 2 file.',
            'attachments.*.file' => 'Lampiran harus berupa file.',
            'attachments.*.mimes' => 'Lampiran hanya boleh PDF, JPG, atau PNG.',
            'attachments.*.mimetypes' => 'Format isi lampiran tidak sesuai. Gunakan PDF, JPG, atau PNG.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 2 MB.',
        ];
    }
}
