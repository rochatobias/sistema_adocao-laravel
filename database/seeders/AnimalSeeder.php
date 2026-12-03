<?php

namespace Database\Seeders;

use App\Models\Animal;
use Illuminate\Database\Seeder;

class AnimalSeeder extends Seeder
{
    public function run(): void
    {
        $animais = [
            ['nome' => 'Mel', 'especie' => 'Cachorro', 'idade_anos' => 3, 'porte' => 'Médio', 'vacinado' => true, 'descricao' => 'Dócil e brincalhona, convive bem com crianças.'],
            ['nome' => 'Thor', 'especie' => 'Cachorro', 'idade_anos' => 5, 'porte' => 'Grande', 'vacinado' => true, 'descricao' => 'Ativo, precisa de espaço para correr.'],
            ['nome' => 'Luna', 'especie' => 'Gato', 'idade_anos' => 2, 'porte' => 'Pequeno', 'vacinado' => true, 'descricao' => 'Calma e carinhosa.'],
            ['nome' => 'Simba', 'especie' => 'Gato', 'idade_anos' => 1, 'porte' => 'Pequeno', 'vacinado' => false, 'descricao' => 'Filhote curioso.'],
            ['nome' => 'Bolinha', 'especie' => 'Cachorro', 'idade_anos' => 7, 'porte' => 'Pequeno', 'vacinado' => true, 'descricao' => 'Idoso e tranquilo.'],
            ['nome' => 'Nina', 'especie' => 'Gato', 'idade_anos' => 4, 'porte' => 'Pequeno', 'vacinado' => true, 'descricao' => 'Independente e silenciosa.', 'status' => Animal::STATUS_EM_PROCESSO],
            ['nome' => 'Rex', 'especie' => 'Cachorro', 'idade_anos' => 6, 'porte' => 'Grande', 'vacinado' => true, 'descricao' => 'Protetor e obediente.', 'status' => Animal::STATUS_ADOTADO],
            ['nome' => 'Pipoca', 'especie' => 'Coelho', 'idade_anos' => 1, 'porte' => 'Pequeno', 'vacinado' => false, 'descricao' => 'Coelha mansa.'],
        ];

        foreach ($animais as $animal) {
            Animal::firstOrCreate(['nome' => $animal['nome']], $animal);
        }
    }
}
