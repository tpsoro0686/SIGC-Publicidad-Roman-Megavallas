<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContratoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reserva_id' => ['nullable', 'exists:reservas,id'],
            'valla_id' => ['required_without:reserva_id', 'exists:vallas,id'],
            'cliente_id' => ['nullable', 'exists:clientes,id', 'required_without_all:reserva_id,cliente_nombre'],
            'cliente_nombre' => ['nullable', 'string', 'max:150'],
            'monto_usd' => ['required', 'numeric', 'min:0.01'],
            'plazo_meses' => ['required', 'integer', 'min:1', 'max:120'],
            'fecha_inicio' => ['required', 'date'],
            'cliente' => ['nullable', 'array'],
            'cliente.cedula' => ['nullable', 'string', 'max:30'],
            'cliente.telefono' => ['nullable', 'string', 'max:30'],
            'cliente.correo' => ['nullable', 'email', 'max:150'],
            'cliente.direccion' => ['nullable', 'string', 'max:255'],
            'cliente.via_agencia' => ['nullable', 'boolean'],
            'cliente.agencia_nombre' => ['nullable', 'string', 'max:150'],
            'cliente.agencia_cedula' => ['nullable', 'string', 'max:30'],
            'cliente.agencia_telefono' => ['nullable', 'string', 'max:30'],
            'cliente.agencia_correo' => ['nullable', 'email', 'max:150'],
            'cliente.agencia_direccion' => ['nullable', 'string', 'max:255'],
            'cliente.agencia_contacto_nombre' => ['nullable', 'string', 'max:150'],
            'cliente.agencia_contacto_telefono' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente.correo.email' => 'El correo del cliente no es válido.',
        ];
    }
}
