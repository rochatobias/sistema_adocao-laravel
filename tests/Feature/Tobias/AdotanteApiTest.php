<?php

namespace Tests\Feature\Tobias;

use App\Models\User;
use Database\Seeders\AdotanteSeeder;

class AdotanteApiTest extends ApiAdocaoTestCase
{
    public function test_seeder_cria_um_unico_perfil_para_a_conta_de_demonstracao(): void
    {
        $usuario = User::factory()->create(['email' => 'adotante@example.test', 'tipo' => 'adotante']);

        $this->seed(AdotanteSeeder::class);
        $this->seed(AdotanteSeeder::class);

        $this->assertDatabaseCount('adotantes_perfis', 1);
        $this->assertDatabaseHas('adotantes_perfis', ['usuario_id' => $usuario->id, 'cpf' => '12345678909']);
    }

    public function test_rotas_exigem_token_e_retornam_json(): void
    {
        $this->get('/api/adotantes')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->getJson('/api/solicitacoes')->assertUnauthorized();
    }

    public function test_adotante_pode_gerenciar_o_proprio_perfil(): void
    {
        $adotante = $this->conta();
        $this->autenticar($adotante);

        $id = $this->postJson('/api/adotantes', $this->dadosPerfil())
            ->assertCreated()
            ->assertJsonPath('data.usuario_id', $adotante->id)
            ->assertJsonPath('data.cpf', '12345678909')
            ->assertJsonPath('data.telefone', '42999990000')
            ->json('data.id');

        $this->getJson("/api/adotantes/$id")->assertOk();
        $this->getJson('/api/adotantes')->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);

        $this->putJson("/api/adotantes/$id", array_replace($this->dadosPerfil(), ['tipo_moradia' => 'Apartamento']))
            ->assertOk()
            ->assertJsonPath('data.tipo_moradia', 'Apartamento');

        $this->deleteJson("/api/adotantes/$id")->assertNoContent();
        $this->getJson("/api/adotantes/$id")->assertNotFound();
    }

    public function test_validacao_impede_cpf_invalido_cpf_duplicado_e_perfil_duplicado(): void
    {
        $this->autenticar($this->conta());
        $this->postJson('/api/adotantes', $this->dadosPerfil('111.111.111-11'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cpf');
        $this->postJson('/api/adotantes', $this->dadosPerfil())->assertCreated();
        $this->postJson('/api/adotantes', $this->dadosPerfil('98765432100'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('usuario_id');

        $this->autenticar($this->conta());
        $this->postJson('/api/adotantes', $this->dadosPerfil('12345678909'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cpf');
    }

    public function test_outro_adotante_nao_pode_consultar_nem_editar_perfil_alheio(): void
    {
        $dono = $this->conta();
        $this->autenticar($dono);
        $id = $this->postJson('/api/adotantes', $this->dadosPerfil())->assertCreated()->json('data.id');

        $this->autenticar($this->conta());
        $this->getJson('/api/adotantes')->assertJsonCount(0, 'data');
        $this->getJson("/api/adotantes/$id")->assertForbidden();
        $this->putJson("/api/adotantes/$id", $this->dadosPerfil())->assertForbidden();
        $this->deleteJson("/api/adotantes/$id")->assertForbidden();
        $this->postJson('/api/adotantes', $this->dadosPerfil('98765432100') + ['usuario_id' => $dono->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('usuario_id');

        $this->autenticar($this->conta('admin'));
        $this->getJson("/api/adotantes/$id")->assertOk();
        $this->getJson('/api/adotantes')->assertJsonCount(1, 'data');
    }

    public function test_perfil_aceita_cep_cidade_e_uf_opcionais(): void
    {
        $adotante = $this->conta();
        $this->autenticar($adotante);

        $dados = $this->dadosPerfil() + [
            'cep' => '01001-000',
            'cidade' => 'São Paulo',
            'uf' => 'sp',
        ];

        $this->postJson('/api/adotantes', $dados)
            ->assertCreated()
            ->assertJsonPath('data.cep', '01001000')
            ->assertJsonPath('data.cidade', 'São Paulo')
            ->assertJsonPath('data.uf', 'SP');

        $this->autenticar($this->conta());
        $this->postJson('/api/adotantes', $this->dadosPerfil('98765432100') + ['cep' => '123', 'uf' => 'SPP'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cep', 'uf']);
    }
}
