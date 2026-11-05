<?php

namespace App\Http\Requests;

use App\Enums\Sexo;
use App\Enums\TipoConta;
use App\Models\User;
use App\Support\Cpf;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    // Nome: começa com letra, depois letras (com acento), espaço, ponto,
    // apóstrofo (reto ou curvo) ou hífen. Sem dígitos nem outros símbolos.
    private const REGEX_NOME = "/^\\p{L}[\\p{L}\\p{M}\\s.'’-]*$/u";

    // Celular brasileiro: DDD (dois dígitos de 1 a 9) + 9 + oito dígitos.
    private const REGEX_TELEFONE = '/^[1-9]{2}9[0-9]{8}$/';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:'.self::REGEX_NOME],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'tipo_conta' => ['required', Rule::enum(TipoConta::class)],
            'cpf' => ['required', 'string', 'digits:11', $this->cpfNaoRegistrado()],
            'telefone' => ['nullable', 'string', 'digits:11', 'regex:'.self::REGEX_TELEFONE],
            'data_nascimento' => [
                'required',
                'date',
                'before:today',
                'before_or_equal:-18 years',
                'after_or_equal:-120 years',
            ],
            'sexo' => ['required', Rule::enum(Sexo::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'O nome deve conter apenas letras, espaços, ponto, apóstrofo ou hífen.',
            'email.email' => 'Informe um e-mail válido, como nome@exemplo.com.',
            'email.unique' => 'Este e-mail já tem uma conta. Entre com ele ou recupere a senha.',
            'password.confirmed' => 'As duas senhas estão diferentes. Digite a mesma senha nos dois campos.',
            'cpf.digits' => 'O CPF deve ter 11 dígitos, apenas números (sem ponto ou traço).',
            'telefone.digits' => 'O telefone deve ter 11 dígitos: DDD + número, apenas números.',
            'telefone.regex' => 'Informe um celular válido: DDD + 9 + 8 dígitos.',
            'data_nascimento.before' => 'A data de nascimento não pode estar no futuro.',
            'data_nascimento.before_or_equal' => 'É necessário ter no mínimo 18 anos.',
            'data_nascimento.after_or_equal' => 'Informe uma data de nascimento válida.',
        ];
    }

    /**
     * A coluna `cpf` é criptografada, então a checagem de unicidade roda contra
     * o blind index `cpf_hash` (RNF04), não com a regra `unique` padrão.
     */
    private function cpfNaoRegistrado(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (User::where('cpf_hash', Cpf::hash($value))->exists()) {
                $fail('Este CPF já tem uma conta. Entre com ela ou recupere a senha.');
            }
        };
    }
}
