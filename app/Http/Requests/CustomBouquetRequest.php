<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CustomBouquetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_size'               => ['required', 'exists:bouquet_sizes,id_size'],
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.id_product'    => ['required', 'distinct', 'exists:products,id_product'],
            'items.*.jumlah'        => ['required', 'integer', 'min:1', 'max:50'],
            'id_wrapping'           => ['required', 'exists:wrapping_colors,id_wrapping'],
            'id_ribbon'             => ['required', 'exists:ribbon_colors,id_ribbon'],
            'pakai_kartu'           => ['boolean'],
            'isi_kartu'             => ['required_if:pakai_kartu,true', 'nullable', 'string', 'max:200'],
            'pengirim_kartu'        => ['nullable', 'string', 'max:80'],
            'catatan'               => ['nullable', 'string', 'max:500'],
        ];
    }
}
