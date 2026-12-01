<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'string', 'max:150'],
            'cedula' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('clientes', 'cedula')->ignore($this->route('cliente'))],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'contacto_nombre' => ['nullable', 'string', 'max:150'],
            'contacto_telefono' => ['nullable', 'string', 'max:30'],
            'via_agencia' => ['nullable', 'boolean'],
            'agencia_nombre' => ['nullable', 'string', 'max:150'],
            'agencia_cedula' => ['nullable', 'string', 'max:30'],
            'agencia_telefono' => ['nullable', 'string', 'max:30'],
            'agencia_correo' => ['nullable', 'email', 'max:150'],
            'agencia_direccion' => ['nullable', 'string', 'max:255'],
            'agencia_contacto_nombre' => ['nullable', 'string', 'max:150'],
            'agencia_contacto_telefono' => ['nullable', 'string', 'max:30'],
            'estado' => ['sometimes', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    public function messages(): array
    {
        return [
            'cedula.unique' => 'Ya existe un cliente registrado con esa cédula.',
        ];
    }
}
