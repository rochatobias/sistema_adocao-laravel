<?php

namespace Tests\Feature\Stheven;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_com_credenciais_validas_devolve_token(): void
    {
        $usuario = User::factory()->create(['email' => 'maria@ong.test']);

        $this->postJson('/api/tokens', ['email' => 'maria@ong.test', 'password' => 'password'])
            ->assertCreated()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'usuario' => ['id', 'name', 'email', 'tipo']]])
            ->assertJsonPath('data.usuario.id', $usuario->id)
            ->assertJsonPath('data.usuario.tipo', 'adotante');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_nao_expoe_o_hash_da_senha(): void
    {
        User::factory()->create(['email' => 'maria@ong.test']);

        $resposta = $this->postJson('/api/tokens', ['email' => 'maria@ong.test', 'password' => 'password'])
            ->assertCreated();

        $this->assertStringNotContainsString('password', json_encode($resposta->json()));
        $this->assertArrayNotHasKey('password', User::first()->toArray());
    }

    public function test_senha_incorreta_retorna_401(): void
    {
        User::factory()->create(['email' => 'maria@ong.test']);

        $this->postJson('/api/tokens', ['email' => 'maria@ong.test', 'password' => 'errada'])
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_email_inexistente_retorna_401(): void
    {
        $this->postJson('/api/tokens', ['email' => 'ninguem@ong.test', 'password' => 'password'])
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_campos_ausentes_ou_invalidos_retornam_422(): void
    {
        $this->postJson('/api/tokens', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/tokens', ['email' => 'nao-e-email', 'password' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_rota_protegida_sem_token_retorna_401_em_json(): void
    {
        $this->deleteJson('/api/tokens/atual')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_logout_revoga_o_token_e_ele_passa_a_dar_401(): void
    {
        User::factory()->create(['email' => 'maria@ong.test']);

        $token = $this->postJson('/api/tokens', ['email' => 'maria@ong.test', 'password' => 'password'])
            ->json('data.token');

        $this->withToken($token)->deleteJson('/api/tokens/atual')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // O guard guarda o usuário em memória dentro do mesmo teste.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->deleteJson('/api/tokens/atual')->assertUnauthorized();
    }

    public function test_logout_revoga_somente_o_token_atual(): void
    {
        $usuario = User::factory()->create();
        $tokenA = $usuario->createToken('a')->plainTextToken;
        $usuario->createToken('b');

        $this->withToken($tokenA)->deleteJson('/api/tokens/atual')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'b']);
    }

    public function test_usuario_admin_e_identificado_pelo_perfil(): void
    {
        $this->assertTrue(User::factory()->admin()->make()->isAdmin());
        $this->assertFalse(User::factory()->make()->isAdmin());
    }
}
