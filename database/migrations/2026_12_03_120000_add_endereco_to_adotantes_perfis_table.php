<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adotantes_perfis', function (Blueprint $table): void {
            $table->string('cep', 8)->nullable()->after('tem_outros_pets');
            $table->string('cidade', 100)->nullable()->after('cep');
            $table->string('uf', 2)->nullable()->after('cidade');
        });
    }

    public function down(): void
    {
        Schema::table('adotantes_perfis', function (Blueprint $table): void {
            $table->dropColumn(['cep', 'cidade', 'uf']);
        });
    }
};
