<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Precisa rodar antes de 2026_12_03_000000_create_solicitacoes_adocao_table.php.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animais', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->string('especie', 50);
            $table->unsignedTinyInteger('idade_anos');
            $table->string('porte', 20);
            $table->boolean('vacinado')->default(false);
            $table->text('descricao')->nullable();
            $table->string('status', 20)->default('disponivel')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animais');
    }
};
