<?php

namespace Tests\Feature;

use Tests\TestCase;

class StatusApiTest extends TestCase
{
    public function test_status_returns_json(): void
    {
        $this->get('/api/status')
            ->assertOk()
            ->assertExactJson(['data' => ['status' => 'ok']]);
    }

    public function test_unknown_api_route_returns_json_without_accept_header(): void
    {
        $this->get('/api/rota-inexistente')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }
}
