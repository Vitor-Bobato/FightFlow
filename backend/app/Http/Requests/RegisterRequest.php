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
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge(['cpf' => Cpf::apenasDigitos($this->input('cpf'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'tipo_conta' => ['required', Rule::enum(TipoConta::class)],
            'cpf' => ['required', 'string', 'size:11', $this->cpfNaoRegistrado()],
            'telefone' => ['nullable', 'string', 'max:20'],
            'data_nascimento' => ['required', 'date', 'before_or_equal:-18 years'],
            'sexo' => ['required', Rule::enum(Sexo::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'data_nascimento.before_or_equal' => 'É necessário ter no mínimo 18 anos.',
            'cpf.size' => 'O CPF deve ter 11 dígitos.',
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
                $fail(__('validation.unique', ['attribute' => 'CPF']));
            }
        };
    }
}
