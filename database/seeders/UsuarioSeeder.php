<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Contas de avaliação. A senha de todas é "senha1234".
     */
    public function run(): void
    {
        $contas = [
            ['name' => 'Administrador da ONG', 'email' => 'admin@example.test', 'tipo' => User::TIPO_ADMIN],
            ['name' => 'Maria Adotante', 'email' => 'adotante@example.test', 'tipo' => User::TIPO_ADOTANTE],
            ['name' => 'João Adotante', 'email' => 'adotante2@example.test', 'tipo' => User::TIPO_ADOTANTE],
        ];

        foreach ($contas as $conta) {
            User::updateOrCreate(
                ['email' => $conta['email']],
                $conta + ['password' => 'senha1234', 'email_verified_at' => now()],
            );
        }
    }
}
