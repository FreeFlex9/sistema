<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Números que o site não tem e a equipe digita uma vez por mês (seguidores das redes). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('numeros_mensais', function (Blueprint $table) {
            $table->id();
            $table->string('area', 30);
            $table->string('chave', 60);
            $table->string('mes', 7);
            $table->decimal('valor', 15, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['area', 'chave', 'mes']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('numeros_mensais');
    }
};
