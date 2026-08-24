<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtectedRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_rota_protegida_rejeita_requisicao_sem_token(): void
    {
        $response = $this->postJson('/api/logout');

        $response->assertUnauthorized();
    }

    public function test_rota_protegida_rejeita_token_invalido(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer token-que-nao-existe')
            ->postJson('/api/logout');

        $response->assertUnauthorized();
    }

    public function test_rota_protegida_aceita_token_valido(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $response->assertOk();
    }
}
