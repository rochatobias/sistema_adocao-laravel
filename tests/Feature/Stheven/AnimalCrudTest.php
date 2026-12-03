<?php

namespace Tests\Feature\Stheven;

use App\Models\Adotante;
use App\Models\Animal;
use App\Models\SolicitacaoAdocao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnimalCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function dadosGato(array $extra = []): array
    {
        return $extra + [
            'nome' => 'Mingau',
            'especie' => 'Gato',
            'idade_anos' => 2,
            'porte' => 'Pequeno',
            'vacinado' => true,
            'descricao' => 'Gato dócil.',
        ];
    }

    private function comoAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function comoAdotante(): User
    {
        $adotante = User::factory()->create();
        Sanctum::actingAs($adotante);

        return $adotante;
    }

    public function test_sem_token_todas_as_rotas_retornam_401(): void
    {
        $animal = Animal::factory()->create();

        $this->getJson('/api/animais')->assertUnauthorized();
        $this->getJson("/api/animais/{$animal->id}")->assertUnauthorized();
        $this->postJson('/api/animais', $this->dadosGato())->assertUnauthorized();
        $this->putJson("/api/animais/{$animal->id}", $this->dadosGato())->assertUnauthorized();
        $this->deleteJson("/api/animais/{$animal->id}")->assertUnauthorized();
    }

    public function test_listagem_e_paginada_com_data_e_meta(): void
    {
        $this->comoAdotante();
        Animal::factory()->count(20)->create();

        $this->getJson('/api/animais?page=2')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'nome', 'status']], 'meta' => ['current_page', 'per_page', 'total']])
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 20)
            ->assertJsonCount(5, 'data');
    }

    public function test_listagem_filtra_por_status(): void
    {
        $this->comoAdotante();
        Animal::factory()->count(2)->create();
        Animal::factory()->emProcesso()->create();
        Animal::factory()->adotado()->count(3)->create();

        $this->getJson('/api/animais?status=disponivel&page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonMissing(['status' => 'adotado']);

        $this->getJson('/api/animais?status=adotado')->assertJsonPath('meta.total', 3);
    }

    public function test_filtro_de_status_invalido_retorna_422(): void
    {
        $this->comoAdotante();

        $this->getJson('/api/animais?status=inexistente')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_adotante_pode_ver_um_animal(): void
    {
        $this->comoAdotante();
        $animal = Animal::factory()->create(['nome' => 'Luna']);

        $this->getJson("/api/animais/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $animal->id)
            ->assertJsonPath('data.nome', 'Luna');
    }

    public function test_animal_inexistente_retorna_404_em_json(): void
    {
        $this->comoAdmin();

        $this->getJson('/api/animais/999')->assertNotFound()->assertJsonStructure(['message']);
        $this->putJson('/api/animais/999', $this->dadosGato())->assertNotFound();
        $this->deleteJson('/api/animais/999')->assertNotFound();
    }

    public function test_admin_cadastra_animal_que_nasce_disponivel(): void
    {
        $this->comoAdmin();

        // Mesmo tentando enviar "status", o animal é criado como disponível.
        $this->postJson('/api/animais', $this->dadosGato(['status' => 'adotado']))
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Mingau')
            ->assertJsonPath('data.especie', 'Gato')
            ->assertJsonPath('data.vacinado', true)
            ->assertJsonPath('data.status', 'disponivel');

        $this->assertDatabaseHas('animais', ['nome' => 'Mingau', 'status' => 'disponivel']);
    }

    public function test_adotante_nao_pode_criar_editar_nem_remover(): void
    {
        $animal = Animal::factory()->create();
        $this->comoAdotante();

        $this->postJson('/api/animais', $this->dadosGato())->assertForbidden()->assertJsonStructure(['message']);
        $this->putJson("/api/animais/{$animal->id}", $this->dadosGato())->assertForbidden();
        $this->deleteJson("/api/animais/{$animal->id}")->assertForbidden();

        $this->assertDatabaseCount('animais', 1);
        $this->assertDatabaseHas('animais', ['id' => $animal->id, 'nome' => $animal->nome]);
    }

    public function test_adotante_recebe_403_mesmo_com_dados_invalidos(): void
    {
        $this->comoAdotante();

        $this->postJson('/api/animais', ['idade_anos' => -1])->assertForbidden();
    }

    public function test_idade_negativa_retorna_422_no_post_e_no_put(): void
    {
        $this->comoAdmin();
        $animal = Animal::factory()->create();

        $this->postJson('/api/animais', $this->dadosGato(['idade_anos' => -1]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idade_anos'])
            ->assertJsonStructure(['message', 'errors' => ['idade_anos']]);

        $this->putJson("/api/animais/{$animal->id}", $this->dadosGato(['idade_anos' => -1]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idade_anos']);
    }

    public function test_validacao_dos_campos_obrigatorios_e_enums(): void
    {
        $this->comoAdmin();

        $this->postJson('/api/animais', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nome', 'especie', 'porte', 'idade_anos']);

        $this->postJson('/api/animais', $this->dadosGato(['idade_anos' => 'dois', 'vacinado' => 'talvez']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idade_anos', 'vacinado']);

        $this->assertDatabaseCount('animais', 0);
    }

    public function test_admin_edita_animal_sem_alterar_o_status(): void
    {
        $this->comoAdmin();
        $animal = Animal::factory()->emProcesso()->create(['nome' => 'Antigo']);

        $this->putJson("/api/animais/{$animal->id}", $this->dadosGato(['nome' => 'Novo', 'status' => 'disponivel']))
            ->assertOk()
            ->assertJsonPath('data.nome', 'Novo')
            ->assertJsonPath('data.status', 'em_processo');

        $this->assertDatabaseHas('animais', ['id' => $animal->id, 'nome' => 'Novo', 'status' => 'em_processo']);
    }

    public function test_patch_aceita_campos_parciais(): void
    {
        $this->comoAdmin();
        $animal = Animal::factory()->create(['nome' => 'Antigo', 'idade_anos' => 3]);

        $this->patchJson("/api/animais/{$animal->id}", ['idade_anos' => 4])
            ->assertOk()
            ->assertJsonPath('data.idade_anos', 4)
            ->assertJsonPath('data.nome', 'Antigo');

        $this->patchJson("/api/animais/{$animal->id}", ['idade_anos' => -1])->assertUnprocessable();
    }

    public function test_animal_com_solicitacoes_nao_pode_ser_removido(): void
    {
        $this->comoAdmin();
        $animal = Animal::factory()->create();
        $perfil = Adotante::create([
            'usuario_id' => User::factory()->create()->id,
            'cpf' => '12345678909',
            'telefone' => '42999990000',
            'tipo_moradia' => 'Casa',
        ]);
        SolicitacaoAdocao::create(['animal_id' => $animal->id, 'adotante_id' => $perfil->id, 'status' => 'pendente']);

        $this->deleteJson("/api/animais/{$animal->id}")
            ->assertStatus(409)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('animais', ['id' => $animal->id]);
    }

    public function test_admin_remove_animal(): void
    {
        $this->comoAdmin();
        $animal = Animal::factory()->create();

        $this->deleteJson("/api/animais/{$animal->id}")->assertNoContent();

        $this->assertDatabaseMissing('animais', ['id' => $animal->id]);
    }
}
