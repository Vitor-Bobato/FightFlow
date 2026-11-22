<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Sexo;
use App\Models\User;
use App\Support\Cpf;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Regras dos dados cadastrais (RF01), usadas no cadastro e na edição dos
 * próprios dados. Na edição, `$dono` é a conta editada, para que o e-mail e o
 * CPF dela não contem como já cadastrados.
 */
trait ValidaDadosCadastrais
{
    // Nome: começa com letra, depois letras (com acento), espaço, ponto,
    // apóstrofo (reto ou curvo) ou hífen. Sem dígitos nem outros símbolos.
    private const REGEX_NOME = "/^\\p{L}[\\p{L}\\p{M}\\s.'’-]*$/u";

    // Celular brasileiro: DDD (dois dígitos de 1 a 9) + 9 + oito dígitos.
    private const REGEX_TELEFONE = '/^[1-9]{2}9[0-9]{8}$/';

    protected function regrasNomeEContato(?User $dono = null): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:'.self::REGEX_NOME],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($dono?->id)],
            'telefone' => ['nullable', 'string', 'digits:11', 'regex:'.self::REGEX_TELEFONE],
        ];
    }

    protected function regrasIdentificacao(?User $dono = null): array
    {
        return [
            'cpf' => ['bail', 'required', 'string', 'digits:11', $this->cpfValido(), $this->cpfLivre($dono)],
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

    protected function mensagensDadosCadastrais(): array
    {
        return [
            'name.regex' => 'O nome deve conter apenas letras, espaços, ponto, apóstrofo ou hífen.',
            'email.email' => 'Informe um e-mail válido, como nome@exemplo.com.',
            'cpf.digits' => 'O CPF deve ter 11 dígitos, apenas números (sem ponto ou traço).',
            'telefone.digits' => 'O telefone deve ter 11 dígitos: DDD + número, apenas números.',
            'telefone.regex' => 'Informe um celular válido: DDD + 9 + 8 dígitos.',
            'data_nascimento.before' => 'A data de nascimento não pode estar no futuro.',
            'data_nascimento.before_or_equal' => 'É necessário ter no mínimo 18 anos.',
            'data_nascimento.after_or_equal' => 'Informe uma data de nascimento válida.',
        ];
    }

    private function cpfValido(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! Cpf::valido($value)) {
                $fail('Este CPF não é válido. Confira se os 11 números estão certos.');
            }
        };
    }

    /**
     * A coluna `cpf` é criptografada, então a checagem de unicidade roda contra
     * o blind index `cpf_hash` (RNF04), não com a regra `unique` padrão.
     */
    private function cpfLivre(?User $dono): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($dono) {
            $emUso = User::where('cpf_hash', Cpf::hash($value))
                ->when($dono, fn ($query) => $query->whereKeyNot($dono->id))
                ->exists();

            if ($emUso) {
                $fail($dono
                    ? 'Este CPF já está em outra conta.'
                    : 'Este CPF já tem uma conta. Entre com ela ou recupere a senha.');
            }
        };
    }
}
