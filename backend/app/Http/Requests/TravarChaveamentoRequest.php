<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TravarChaveamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A permissão (só o organizador dono) é checada no controller via Gate.
        return true;
    }

    public function rules(): array
    {
        return [
            'travado' => ['required', 'boolean'],
        ];
    }
}
