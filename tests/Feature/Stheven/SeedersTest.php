<?php

namespace Tests\Feature\Stheven;

use App\Models\User;
use Database\Seeders\AnimalSeeder;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_seeder_cria_as_contas_de_avaliacao_e_e_idempotente(): void
    {
        $this->seed(UsuarioSeeder::class);
        $this->seed(UsuarioSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertTrue(User::where('email', 'admin@example.test')->first()->isAdmin());

        $this->postJson('/api/tokens', ['email' => 'admin@example.test', 'password' => 'senha1234'])
            ->assertCreated()
            ->assertJsonPath('data.usuario.tipo', 'admin');
    }

    public function test_animal_seeder_cria_animais_em_todos_os_status_e_e_idempotente(): void
    {
        $this->seed(AnimalSeeder::class);
        $this->seed(AnimalSeeder::class);

        $this->assertDatabaseCount('animais', 8);
        $this->assertDatabaseHas('animais', ['status' => 'disponivel']);
        $this->assertDatabaseHas('animais', ['status' => 'em_processo']);
        $this->assertDatabaseHas('animais', ['status' => 'adotado']);
    }
}
