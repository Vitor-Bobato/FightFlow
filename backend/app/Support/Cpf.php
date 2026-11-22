<?php

namespace App\Support;

/**
 * Utilitários de CPF: normalização e o hash determinístico (blind index) que
 * sustenta a unicidade e a busca sem descriptografar a coluna `users.cpf`, que
 * fica criptografada em repouso (RNF04).
 */
class Cpf
{
    /** Formato canônico do CPF no sistema: 11 dígitos crus, sem pontuação. */
    public static function apenasDigitos(?string $valor): string
    {
        return preg_replace('/\D/', '', (string) $valor);
    }

    /**
     * Confere os dois dígitos verificadores. Sequências de um dígito repetido
     * (00000000000, 11111111111...) fecham a conta, mas não são CPFs emitidos.
     */
    public static function valido(?string $valor): bool
    {
        $cpf = self::apenasDigitos($valor);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($posicao = 9; $posicao < 11; $posicao++) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cpf[$i] * ($posicao + 1 - $i);
            }

            if ((int) $cpf[$posicao] !== (10 * $soma) % 11 % 10) {
                return false;
            }
        }

        return true;
    }

    /**
     * HMAC-SHA256 do CPF normalizado, com a APP_KEY como segredo. Determinístico
     * de propósito: o mesmo CPF sempre gera o mesmo hash, o que sustenta o índice
     * único de `users.cpf_hash`. Perder a APP_KEY invalida os hashes, do mesmo
     * jeito que invalida a criptografia da coluna `cpf`.
     */
    public static function hash(?string $valor): string
    {
        $chave = (string) config('app.key');

        if (str_starts_with($chave, 'base64:')) {
            $chave = base64_decode(substr($chave, 7));
        }

        return hash_hmac('sha256', self::apenasDigitos($valor), $chave);
    }
}
