<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'cedula' => ['required_unless:via_agencia,1,true', 'nullable', 'string', 'max:30', 'unique:clientes,cedula'],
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
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($this->boolean('via_agencia') && blank($this->input('agencia_nombre'))) {
                $v->errors()->add('agencia_nombre', 'Escribí el nombre de la agencia.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'cedula.unique' => 'Ya existe un cliente registrado con esa cédula.',
        ];
    }
}
