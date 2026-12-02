<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (class_exists(UsuarioSeeder::class)) {
            $this->call([UsuarioSeeder::class, AdotanteSeeder::class]);
        }

        if (class_exists(AnimalSeeder::class)) {
            $this->call(AnimalSeeder::class);
        }
    }
}
