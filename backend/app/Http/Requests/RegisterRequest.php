<?php

namespace App\Http\Requests;

use App\Enums\TipoConta;
use App\Http\Requests\Concerns\ValidaDadosCadastrais;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use ValidaDadosCadastrais;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->regrasNomeEContato(),
            ...$this->regrasIdentificacao(),
            'password' => ['required', 'confirmed', Password::defaults()],
            'tipo_conta' => ['required', Rule::enum(TipoConta::class)],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->mensagensDadosCadastrais(),
            'email.unique' => 'Este e-mail já tem uma conta. Entre com ele ou recupere a senha.',
            'password.confirmed' => 'As duas senhas estão diferentes. Digite a mesma senha nos dois campos.',
        ];
    }
}
