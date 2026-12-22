<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dados trazidos da API de gestão do site: a última leitura de cada período, o histórico diário da
 * situação de cada área (para ver a evolução) e o registro de cada sincronização.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leituras_site', function (Blueprint $table) {
            $table->id();
            $table->string('periodo', 20)->unique();
            $table->date('de');
            $table->date('ate');
            $table->json('dados');
            $table->timestamp('buscada_em');
            $table->timestamps();
        });

        Schema::create('historico_situacao', function (Blueprint $table) {
            $table->id();
            $table->date('data');
            $table->string('area', 30);
            $table->string('chave', 60);
            $table->decimal('valor', 15, 2)->nullable();
            $table->timestamps();
            $table->unique(['data', 'area', 'chave']);
            $table->index(['area', 'chave', 'data']);
        });

        Schema::create('sincronizacoes', function (Blueprint $table) {
            $table->id();
            $table->string('origem', 20);
            $table->timestamp('iniciada_em');
            $table->timestamp('concluida_em')->nullable();
            $table->boolean('sucesso')->default(false);
            $table->text('erro')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sincronizacoes');
        Schema::dropIfExists('historico_situacao');
        Schema::dropIfExists('leituras_site');
    }
};
