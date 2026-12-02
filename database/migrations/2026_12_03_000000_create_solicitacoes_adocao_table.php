<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitacoes_adocao', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('animal_id')->constrained('animais')->restrictOnDelete();
            $table->foreignId('adotante_id')->constrained('adotantes_perfis')->restrictOnDelete();
            $table->string('status', 20)->default('pendente');
            $table->text('observacoes_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitacoes_adocao');
    }
};
