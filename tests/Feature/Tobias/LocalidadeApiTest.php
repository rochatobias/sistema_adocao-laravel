<?php

namespace Tests\Feature\Tobias;

use Illuminate\Support\Facades\Http;

class LocalidadeApiTest extends ApiAdocaoTestCase
{
    public function test_consulta_valida_cep_e_retornos_do_via_cep(): void
    {
        $this->autenticar($this->conta());
        Http::preventStrayRequests();
        Http::fake([
            'https://viacep.com.br/ws/01001000/json/' => Http::response(['localidade' => 'São Paulo', 'uf' => 'SP']),
            'https://viacep.com.br/ws/99999999/json/' => Http::response(['erro' => true]),
            'https://viacep.com.br/ws/80000000/json/' => Http::failedConnection(),
        ]);

        $this->getJson('/api/localidades/cep/abc')->assertUnprocessable()->assertJsonValidationErrors('cep');
        $this->getJson('/api/localidades/cep/01001000')
            ->assertOk()
            ->assertExactJson(['data' => ['cep' => '01001000', 'cidade' => 'São Paulo', 'uf' => 'SP']]);
        $this->getJson('/api/localidades/cep/99999999')->assertNotFound();
        $this->getJson('/api/localidades/cep/80000000')->assertServiceUnavailable();
    }
}
