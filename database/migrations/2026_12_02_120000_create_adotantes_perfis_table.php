<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adotantes_perfis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('cpf', 11)->unique();
            $table->string('telefone', 11);
            $table->string('tipo_moradia', 20);
            $table->boolean('tem_outros_pets')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adotantes_perfis');
    }
};
