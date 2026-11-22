<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CadastroValidacaoTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Ana Julia',
            'email' => 'ana@fightflow.com',
            'password' => 'SenhaForte123',
            'password_confirmation' => 'SenhaForte123',
            'tipo_conta' => 'competidor',
            'cpf' => '39053344705',
            'telefone' => '42999998888',
            'data_nascimento' => '2000-01-01',
            'sexo' => 'feminino',
        ], $extra);
    }

    public function test_payload_valido_registra(): void
    {
        $this->postJson('/api/register', $this->payload())->assertCreated();
    }

    // Nome

    public static function nomesInvalidos(): array
    {
        return [
            'com dígito' => ['Fulano 2'],
            'com símbolo' => ['Fulano @ Silva'],
            'só emoji' => ['😀😀'],
            'um caractere' => ['A'],
            'longo demais' => [str_repeat('a', 61)],
        ];
    }

    #[DataProvider('nomesInvalidos')]
    public function test_nome_invalido_e_recusado(string $nome): void
    {
        $this->postJson('/api/register', $this->payload(['name' => $nome]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public static function nomesValidos(): array
    {
        return [
            'acento' => ['José Antônio'],
            'hífen e apóstrofo' => ["Ana-Júlia D'Ávila"],
            'ponto' => ['Antônio Jr.'],
        ];
    }

    #[DataProvider('nomesValidos')]
    public function test_nome_valido_e_aceito(string $nome): void
    {
        $this->postJson('/api/register', $this->payload(['name' => $nome]))
            ->assertCreated();
    }

    // CPF

    public static function cpfsInvalidos(): array
    {
        return [
            'dez dígitos' => ['3905334470'],
            'doze dígitos' => ['390533447051'],
            'com pontuação' => ['390.533.447-05'],
            'com letra' => ['3905334470a'],
            'primeiro dígito verificador errado' => ['39053344715'],
            'segundo dígito verificador errado' => ['39053344706'],
            'todos os dígitos iguais' => ['11111111111'],
            'só zeros' => ['00000000000'],
        ];
    }

    #[DataProvider('cpfsInvalidos')]
    public function test_cpf_invalido_e_recusado(string $cpf): void
    {
        $this->postJson('/api/register', $this->payload(['cpf' => $cpf]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cpf']);
    }

    public function test_cpf_com_digito_verificador_errado_diz_o_que_conferir(): void
    {
        $this->postJson('/api/register', $this->payload(['cpf' => '39053344706']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'cpf' => 'Este CPF não é válido. Confira se os 11 números estão certos.',
            ]);
    }

    public function test_cpf_curto_mostra_so_a_mensagem_de_formato(): void
    {
        $resposta = $this->postJson('/api/register', $this->payload(['cpf' => '3905334470']));

        $resposta->assertUnprocessable();
        $this->assertSame(
            ['O CPF deve ter 11 dígitos, apenas números (sem ponto ou traço).'],
            $resposta->json('errors.cpf'),
        );
    }

    // Telefone

    public function test_telefone_e_opcional(): void
    {
        $this->postJson('/api/register', $this->payload(['telefone' => null]))
            ->assertCreated();
    }

    public static function telefonesInvalidos(): array
    {
        return [
            'dez dígitos (fixo)' => ['4233334444'],
            'sem o nono dígito' => ['42888887777'],
            'ddd começando com zero' => ['02999998888'],
            'com letra' => ['4299999888a'],
            'formatado' => ['(42) 99999-8888'],
        ];
    }

    #[DataProvider('telefonesInvalidos')]
    public function test_telefone_invalido_e_recusado(string $telefone): void
    {
        $this->postJson('/api/register', $this->payload(['telefone' => $telefone]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['telefone']);
    }

    // Data de nascimento

    public function test_data_de_nascimento_no_futuro_e_recusada(): void
    {
        $this->postJson('/api/register', $this->payload([
            'data_nascimento' => now()->addYear()->format('Y-m-d'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['data_nascimento']);
    }

    public function test_data_de_nascimento_muito_antiga_e_recusada(): void
    {
        $this->postJson('/api/register', $this->payload([
            'data_nascimento' => now()->subYears(130)->format('Y-m-d'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['data_nascimento']);
    }

    // Senha

    public static function senhasInvalidas(): array
    {
        return [
            'sem maiúscula' => ['senhaforte123'],
            'sem minúscula' => ['SENHAFORTE123'],
            'sem número' => ['SenhaForte'],
            'curta demais' => ['Sf1aaaa'],
            'longa demais' => ['Aa1'.str_repeat('b', 126)],
        ];
    }

    #[DataProvider('senhasInvalidas')]
    public function test_senha_fraca_e_recusada(string $senha): void
    {
        $this->postJson('/api/register', $this->payload([
            'password' => $senha,
            'password_confirmation' => $senha,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    // Rate limiting

    public function test_register_bloqueia_apos_muitas_tentativas(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/register', ['email' => 'x']);
        }

        $this->postJson('/api/register', ['email' => 'x'])->assertStatus(429);
    }

    public function test_login_bloqueia_apos_muitas_tentativas(): void
    {
        User::factory()->create(['email' => 'alvo@fightflow.com']);

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['email' => 'alvo@fightflow.com', 'password' => 'errada']);
        }

        $this->postJson('/api/login', ['email' => 'alvo@fightflow.com', 'password' => 'errada'])
            ->assertStatus(429);
    }
}
