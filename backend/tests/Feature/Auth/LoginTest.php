<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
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
    public function test_login_com_sucesso_para_cada_tipo_de_conta(string $tipoConta): void
    {
        $user = User::factory()->state(['tipo_conta' => $tipoConta, 'password' => Hash::make('SenhaForte123!')])->create();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'SenhaForte123!',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'tipo_conta'], 'token'])
            ->assertJsonPath('user.tipo_conta', $tipoConta);

        $token = $response->json('token');
        $this->assertNotEmpty($token);
        $this->assertStringContainsString('|', $token);
    }

    public function test_rejeita_login_com_senha_errada(): void
    {
        $user = User::factory()->create(['password' => Hash::make('SenhaCorreta123!')]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'SenhaErrada123!',
        ]);

        $response->assertUnauthorized()
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    public function test_rejeita_login_com_email_inexistente(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'naoexiste@fightflow.com',
            'password' => 'QualquerSenha123!',
        ]);

        $response->assertUnauthorized()
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    public function test_rejeita_login_sem_campos_obrigatorios(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_rejeita_login_com_email_em_formato_invalido(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nao-e-um-email',
            'password' => 'QualquerSenha123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
