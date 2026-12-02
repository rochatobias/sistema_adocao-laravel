<?php

namespace Database\Seeders;

use App\Models\Adotante;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdotanteSeeder extends Seeder
{
    public function run(): void
    {
        $usuario = User::where('email', 'adotante@example.test')->where('tipo', 'adotante')->first();

        if ($usuario === null) {
            throw new \RuntimeException('Crie a conta fictícia adotante@example.test no UsuarioSeeder antes de rodar AdotanteSeeder.');
        }

        Adotante::firstOrCreate(['usuario_id' => $usuario->id], [
            'cpf' => '12345678909',
            'telefone' => '42999990000',
            'tipo_moradia' => 'Casa',
            'tem_outros_pets' => false,
        ]);
    }
}
