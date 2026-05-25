<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePluggyBridgeTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->has('bridge_user');
    }

    public function rules(): array
    {
        return [
            'bearer'      => ['required', 'string', 'min:50', 'max:8000'],
            'captured_at' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'bearer.required'      => 'Bearer token obrigatório.',
            'bearer.min'           => 'Bearer token muito curto para ser válido.',
            'captured_at.required' => 'Timestamp de captura obrigatório.',
            'captured_at.date'     => 'Timestamp de captura inválido.',
        ];
    }
}
