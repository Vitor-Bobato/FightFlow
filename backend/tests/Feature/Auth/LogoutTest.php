<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revoga_o_token_atual(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $response->assertOk()
            ->assertJson(['message' => 'Logout realizado com sucesso.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_token_revogado_nao_acessa_mais_rotas_protegidas(): void
    {
        // Simula um token já revogado (ex.: logout anterior) apagando o registro
        // diretamente, em vez de encadear duas chamadas HTTP no mesmo teste: o guard
        // do Sanctum guarda em cache o usuário resolvido dentro do mesmo ciclo de
        // teste, então uma segunda chamada nunca re-consultaria o banco de qualquer
        // forma. A revogação em si já é coberta por test_logout_revoga_o_token_atual.
        $user = User::factory()->create();
        $token = $user->createToken('auth_token')->plainTextToken;
        PersonalAccessToken::findToken($token)->delete();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $response->assertUnauthorized();
    }
}
