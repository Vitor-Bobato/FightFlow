<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public static function tiposContaProvider(): array
    {
        return [
            'competidor' => ['competidor'],
            'competidor_responsavel' => ['competidor_responsavel'],
            'responsavel' => ['responsavel'],
            'organizador' => ['organizador'],
        ];
    }

    #[DataProvider('tiposContaProvider')]
    public function test_registra_com_sucesso_para_cada_tipo_de_conta(string $tipoConta): void
    {
        $payload = [
            'name' => 'Usuario Teste',
            'email' => "{$tipoConta}@fightflow.com",
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'tipo_conta' => $tipoConta,
            'cpf' => fake()->numerify('###########'),
            'telefone' => '45999999999',
            'data_nascimento' => '2000-01-01',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'tipo_conta'], 'token'])
            ->assertJsonPath('user.tipo_conta', $tipoConta)
            ->assertJsonPath('user.email', $payload['email']);

        $this->assertDatabaseHas('users', [
            'email' => $payload['email'],
            'tipo_conta' => $tipoConta,
        ]);

        $token = $response->json('token');
        $this->assertNotEmpty($token);
        $this->assertStringContainsString('|', $token);
    }

    public function test_nao_registra_com_email_ja_usado(): void
    {
        $existente = User::factory()->create();

        $response = $this->postJson('/api/register', [
            'name' => 'Outro Usuario',
            'email' => $existente->email,
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'tipo_conta' => 'competidor',
            'cpf' => fake()->numerify('###########'),
            'data_nascimento' => '2000-01-01',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_nao_registra_com_cpf_ja_usado(): void
    {
        $existente = User::factory()->create();

        $response = $this->postJson('/api/register', [
            'name' => 'Outro Usuario',
            'email' => 'novo@fightflow.com',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'tipo_conta' => 'competidor',
            'cpf' => $existente->cpf,
            'data_nascimento' => '2000-01-01',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['cpf']);
    }

    public function test_nao_registra_com_tipo_de_conta_invalido(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Usuario Teste',
            'email' => 'invalido@fightflow.com',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'tipo_conta' => 'admin',
            'cpf' => fake()->numerify('###########'),
            'data_nascimento' => '2000-01-01',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo_conta']);
    }

    public function test_nao_registra_sem_campos_obrigatorios(): void
    {
        $response = $this->postJson('/api/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'tipo_conta', 'cpf', 'data_nascimento']);
    }
}
