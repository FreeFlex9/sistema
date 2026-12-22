<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Metas por indicador e estratégias de cada área, com o histórico de acompanhamento. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metas', function (Blueprint $table) {
            $table->id();
            $table->string('area', 30);
            $table->string('indicador', 60);
            $table->decimal('valor_alvo', 15, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['area', 'indicador']);
        });

        Schema::create('estrategias', function (Blueprint $table) {
            $table->id();
            $table->string('area', 30);
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->string('responsavel')->nullable();
            $table->string('status', 20)->default('planejada');
            $table->unsignedTinyInteger('progresso')->default(0);
            $table->string('indicador', 60)->nullable();
            $table->date('inicio')->nullable();
            $table->date('prazo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['area', 'status']);
        });

        Schema::create('estrategia_atualizacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estrategia_id')->constrained('estrategias')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('texto');
            $table->string('status', 20)->nullable();
            $table->unsignedTinyInteger('progresso')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estrategia_atualizacoes');
        Schema::dropIfExists('estrategias');
        Schema::dropIfExists('metas');
    }
};
