<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caixa de atendimento omnichannel: contatos (a mesma pessoa em vários canais), conversas por canal
 * (WhatsApp, Instagram, Messenger e Suporte do site/app) e as mensagens de cada conversa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atendimento_contatos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('telefone', 20)->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->string('site_tipo', 20)->nullable();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->timestamps();
            $table->unique(['site_tipo', 'site_id']);
        });

        Schema::create('atendimento_conversas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contato_id')->constrained('atendimento_contatos')->cascadeOnDelete();
            $table->string('canal', 20);
            $table->string('chave_externa', 120);
            $table->string('site_tipo', 20)->nullable();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('site_demanda_id')->nullable();
            $table->string('site_demanda_titulo')->nullable();
            $table->string('status', 20)->default('aberta');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('nao_lidas')->default(0);
            $table->text('ultima_mensagem_texto')->nullable();
            $table->timestamp('ultima_mensagem_em')->nullable();
            $table->timestamp('ultima_entrada_em')->nullable();
            $table->timestamps();
            $table->unique(['canal', 'chave_externa']);
            $table->index(['status', 'ultima_mensagem_em']);
        });

        Schema::create('atendimento_mensagens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversa_id')->constrained('atendimento_conversas')->cascadeOnDelete();
            $table->string('direcao', 10);
            $table->text('texto');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('id_externo', 191)->nullable();
            $table->unsignedBigInteger('site_mensagem_id')->nullable()->unique();
            $table->string('status_envio', 20)->nullable();
            $table->string('erro')->nullable();
            $table->timestamp('enviada_em');
            $table->timestamps();
            $table->index(['conversa_id', 'enviada_em']);
            $table->index('id_externo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atendimento_mensagens');
        Schema::dropIfExists('atendimento_conversas');
        Schema::dropIfExists('atendimento_contatos');
    }
};
