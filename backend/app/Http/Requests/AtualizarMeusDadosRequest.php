<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaDadosCadastrais;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

/**
 * Edição dos próprios dados (RF01). Tipo de conta e senha ficam de fora: o
 * tipo não muda depois do cadastro, e a senha muda pela recuperação.
 */
class AtualizarMeusDadosRequest extends FormRequest
{
    use ValidaDadosCadastrais;

    private const AVISO_TRAVADO = 'Depois da primeira inscrição, CPF, data de nascimento e sexo não mudam mais.';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $usuario = $this->user();
        $regras = [
            ...$this->regrasNomeEContato($usuario),
            'senha_atual' => $this->emailMudou() ? ['required', 'string', $this->senhaConfere()] : ['exclude'],
        ];

        if ($usuario->identificacaoTravada()) {
            return [
                ...$regras,
                'cpf' => ['prohibited'],
                'data_nascimento' => ['prohibited'],
                'sexo' => ['prohibited'],
            ];
        }

        return [...$regras, ...$this->regrasIdentificacao($usuario)];
    }

    public function messages(): array
    {
        return [
            ...$this->mensagensDadosCadastrais(),
            'email.unique' => 'Este e-mail já está em outra conta.',
            'senha_atual.required' => 'Para trocar o e-mail, digite a sua senha atual.',
            'cpf.prohibited' => self::AVISO_TRAVADO,
            'data_nascimento.prohibited' => self::AVISO_TRAVADO,
            'sexo.prohibited' => self::AVISO_TRAVADO,
        ];
    }

    /**
     * Trocar o e-mail pede a senha atual: o e-mail é o caminho da recuperação
     * de senha, e sem essa checagem quem tivesse só o token tomaria a conta.
     */
    private function emailMudou(): bool
    {
        return $this->input('email') !== $this->user()->email;
    }

    private function senhaConfere(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! Hash::check((string) $value, $this->user()->password)) {
                $fail('A senha atual não confere.');
            }
        };
    }
}
