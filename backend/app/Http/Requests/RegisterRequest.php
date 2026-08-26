<?php

namespace App\Http\Requests;

use App\Enums\Sexo;
use App\Enums\TipoConta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'tipo_conta' => ['required', Rule::enum(TipoConta::class)],
            'cpf' => ['required', 'string', 'max:14', 'unique:users,cpf'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'data_nascimento' => ['required', 'date', 'before_or_equal:-18 years'],
            'sexo' => ['required', Rule::enum(Sexo::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'data_nascimento.before_or_equal' => 'É necessário ter no mínimo 18 anos.',
        ];
    }
}
