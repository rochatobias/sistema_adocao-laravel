<?php

namespace Tests\Feature\Tobias;

class SolicitacaoApiTest extends ApiAdocaoTestCase
{
    public function test_fluxo_de_adocao_respeita_permissoes_e_atualiza_animal(): void
    {
        $animal = $this->animal();
        $dono = $this->conta();
        $this->autenticar($dono);
        $perfil = $this->postJson('/api/adotantes', $this->dadosPerfil())->assertCreated()->json('data.id');
        $id = $this->postJson('/api/solicitacoes', ['animal_id' => $animal])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pendente')
            ->assertJsonPath('data.adotante_id', $perfil)
            ->json('data.id');

        $this->postJson('/api/solicitacoes', ['animal_id' => $animal])->assertConflict();
        $this->putJson("/api/solicitacoes/$id", ['status' => 'aprovado'])->assertForbidden();
        $this->deleteJson("/api/adotantes/$perfil")->assertConflict();

        $this->autenticar($this->conta());
        $this->getJson('/api/solicitacoes')->assertJsonCount(0, 'data');
        $this->getJson("/api/solicitacoes/$id")->assertForbidden();

        $this->autenticar($this->conta('admin'));
        $this->putJson("/api/solicitacoes/$id", ['status' => 'em_analise'])->assertOk();
        $this->assertDatabaseHas('animais', ['id' => $animal, 'status' => 'em_processo']);
        $this->putJson("/api/solicitacoes/$id", ['status' => 'aprovado', 'observacoes_admin' => 'Entrevista concluída.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'aprovado');
        $this->assertDatabaseHas('animais', ['id' => $animal, 'status' => 'adotado']);
        $this->putJson("/api/solicitacoes/$id", ['status' => 'pendente'])->assertConflict();
        $this->deleteJson("/api/solicitacoes/$id")->assertConflict();

        $this->autenticar($dono);
        $this->getJson("/api/solicitacoes/$id")->assertJsonMissingPath('data.observacoes_admin');
    }

    public function test_pedidos_concorrentes_nao_liberam_reserva_de_outro_perfil(): void
    {
        $animal = $this->animal();

        $this->autenticar($this->conta());
        $this->postJson('/api/adotantes', $this->dadosPerfil())->assertCreated();
        $primeiro = $this->postJson('/api/solicitacoes', ['animal_id' => $animal])->assertCreated()->json('data.id');

        $this->autenticar($this->conta());
        $this->postJson('/api/adotantes', $this->dadosPerfil('98765432100'))->assertCreated();
        $segundo = $this->postJson('/api/solicitacoes', ['animal_id' => $animal])->assertCreated()->json('data.id');

        $this->autenticar($this->conta('admin'));
        $this->putJson("/api/solicitacoes/$primeiro", ['status' => 'em_analise'])->assertOk();
        $this->putJson("/api/solicitacoes/$segundo", ['status' => 'aprovado'])->assertConflict();
        $this->putJson("/api/solicitacoes/$segundo", ['status' => 'rejeitado'])->assertOk();
        $this->assertDatabaseHas('animais', ['id' => $animal, 'status' => 'em_processo']);
        $this->putJson("/api/solicitacoes/$primeiro", ['status' => 'rejeitado'])->assertOk();
        $this->assertDatabaseHas('animais', ['id' => $animal, 'status' => 'disponivel']);
    }

    public function test_criacao_e_cancelamento_validam_perfil_e_estado_do_animal(): void
    {
        $animal = $this->animal();
        $this->autenticar($this->conta());

        $this->postJson('/api/solicitacoes', ['animal_id' => $animal])->assertConflict();
        $this->postJson('/api/adotantes', $this->dadosPerfil())->assertCreated();
        $this->postJson('/api/solicitacoes', ['animal_id' => $animal, 'status' => 'aprovado'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->postJson('/api/solicitacoes', ['animal_id' => $animal, 'adotante_id' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('adotante_id');
        $this->postJson('/api/solicitacoes', ['animal_id' => $this->animal('adotado')])->assertConflict();

        $id = $this->postJson('/api/solicitacoes', ['animal_id' => $animal])->assertCreated()->json('data.id');
        $this->deleteJson("/api/solicitacoes/$id")->assertNoContent();
        $this->getJson("/api/solicitacoes/$id")->assertNotFound();
    }
}
