<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Comunicação interna da equipe: mural geral, pedidos entre áreas e conversas diretas entre duas pessoas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicacao_conversas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10);
            $table->string('chave', 60)->nullable()->unique();
            $table->string('area_origem', 30)->nullable();
            $table->string('area_destino', 30)->nullable();
            $table->string('assunto', 150)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('resolvida_em')->nullable();
            $table->timestamp('ultima_mensagem_em')->nullable();
            $table->timestamps();
            $table->index(['tipo', 'resolvida_em', 'ultima_mensagem_em'], 'comunicacao_conversas_lista_index');
        });

        Schema::create('comunicacao_mensagens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversa_id')->constrained('comunicacao_conversas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('automatica')->default(false);
            $table->text('texto')->nullable();
            $table->json('resultados')->nullable();
            $table->timestamps();
        });

        Schema::create('comunicacao_participantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversa_id')->constrained('comunicacao_conversas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('acompanha')->default(false);
            $table->unsignedBigInteger('ultima_lida_id')->default(0);
            $table->timestamps();
            $table->unique(['conversa_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicacao_participantes');
        Schema::dropIfExists('comunicacao_mensagens');
        Schema::dropIfExists('comunicacao_conversas');
    }
};
