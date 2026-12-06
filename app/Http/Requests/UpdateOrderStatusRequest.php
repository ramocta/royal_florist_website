<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // sesuaikan dengan pengecekan admin Anda
    }

    public function rules(): array
    {
        return [
            'status_pesanan' => ['required', Rule::in(array_keys(Order::STATUS))],
            'catatan'        => ['nullable', 'string', 'max:255'],
        ];
    }
}
