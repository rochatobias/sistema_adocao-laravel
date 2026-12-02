<?php

namespace Tests\Feature\Tobias;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

abstract class ApiAdocaoTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Permite rodar os testes do módulo antes de integrar as migrations do catálogo e das contas.
        if (! Schema::hasColumn('users', 'tipo')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('tipo')->default('adotante'));
        }

        if (! Schema::hasTable('animais')) {
            Schema::create('animais', function (Blueprint $table): void {
                $table->id();
                $table->string('nome');
                $table->string('especie');
                $table->unsignedInteger('idade_anos');
                $table->string('porte');
                $table->boolean('vacinado')->default(false);
                $table->string('status');
                $table->timestamps();
            });
        }
    }

    protected function conta(string $tipo = 'adotante'): User
    {
        return User::factory()->create(['tipo' => $tipo]);
    }

    protected function autenticar(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('teste')->plainTextToken);
    }

    protected function animal(string $status = 'disponivel'): int
    {
        return DB::table('animais')->insertGetId([
            'nome' => 'Pipoca',
            'especie' => 'Gato',
            'idade_anos' => 2,
            'porte' => 'Pequeno',
            'vacinado' => true,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function dadosPerfil(string $cpf = '123.456.789-09'): array
    {
        return [
            'cpf' => $cpf,
            'telefone' => '(42) 99999-0000',
            'tipo_moradia' => 'Casa',
            'tem_outros_pets' => false,
        ];
    }
}
