<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreListaEsperaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'valla_id' => ['required', 'exists:vallas,id'],
            'cliente_nombre' => ['required', 'string', 'max:150'],
            'cliente_telefono' => ['required', 'string', 'max:30'],
            'cliente_correo' => ['required', 'email', 'max:150'],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }
}
