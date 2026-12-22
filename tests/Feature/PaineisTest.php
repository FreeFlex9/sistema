<?php

namespace Tests\Feature;

use App\Models\Estrategia;
use App\Models\Meta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\RespostasDoSite;
use Tests\TestCase;

class PaineisTest extends TestCase
{
    use RefreshDatabase;
    use RespostasDoSite;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->create();
    }

    public function test_paineis_exigem_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/areas/operacional')->assertRedirect('/login');
        $this->get('/estrategias')->assertRedirect('/login');
    }

    public function test_cadastro_aberto_esta_desligado(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_painel_geral_mostra_os_destaques_de_cada_area_com_a_comparacao(): void
    {
        $this->guardarLeitura('30d', $this->resumo(['operacional', 'financeiro']));
        Estrategia::factory()->create(['area' => 'operacional']);
        Estrategia::factory()->atrasada()->create(['area' => 'operacional']);
        Estrategia::factory()->create(['area' => 'operacional', 'status' => 'concluida']);

        $this->actingAs($this->usuario)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Gestao/Painel')
            ->where('periodo', '30d')
            ->has('areas', 7)
            ->where('areas.6.chave', 'operacional')
            ->has('areas.6.destaques', 1)
            ->where('areas.6.destaques.0.variacao', ['diferenca' => 2, 'percentual' => 20, 'sentido' => 'bom'])
            ->where('areas.6.estrategias_ativas', 2)
            ->where('areas.6.estrategias_atrasadas', 1)
            ->where('areas.0.destaques', [])
            ->where('estrategias.ativas', 2)
            ->where('estrategias.atrasadas', 1)
            ->has('areas', 7, fn (Assert $a) => $a->etc())
        );
    }

    public function test_periodo_desconhecido_usa_o_padrao(): void
    {
        $this->actingAs($this->usuario)->get('/dashboard?periodo=1ano')
            ->assertInertia(fn (Assert $page) => $page->where('periodo', '30d'));
    }

    public function test_pagina_da_area_compara_o_periodo_e_marca_piora_quando_menor_e_melhor(): void
    {
        $this->guardarLeitura('7d', $this->resumo());

        $this->actingAs($this->usuario)->get('/areas/operacional?periodo=7d')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Gestao/Area')
            ->where('area.rotulo', 'Operacional')
            ->where('relatorio.indicadores.1.chave', 'faltas')
            ->where('relatorio.indicadores.1.variacao.sentido', 'ruim')
            ->where('relatorio.situacao.0.valor', 7)
            ->etc()
        );
    }

    public function test_area_sem_leitura_mostra_vazio_e_area_inexistente_404(): void
    {
        $this->actingAs($this->usuario)->get('/areas/rh')
            ->assertInertia(fn (Assert $page) => $page->where('relatorio', null)->etc());
        $this->get('/areas/inexistente')->assertNotFound();
        $this->get('/areas/gestao?periodo=mes')->assertRedirect('/dashboard?periodo=mes');
    }

    public function test_meta_e_comparada_com_este_mes_conforme_o_sentido_do_indicador(): void
    {
        $this->guardarLeitura('mes', $this->resumo());
        $this->guardarLeitura('30d', $this->resumo());

        $this->actingAs($this->usuario)->post('/metas', ['area' => 'operacional', 'indicador' => 'demandas_criadas', 'valor_alvo' => 20])->assertSessionHasNoErrors();
        $this->post('/metas', ['area' => 'operacional', 'indicador' => 'faltas', 'valor_alvo' => 5]);
        $this->post('/metas', ['area' => 'operacional', 'indicador' => 'demandas_criadas', 'valor_alvo' => 10]);

        $this->assertSame(2, Meta::count());

        $this->get('/areas/operacional')->assertInertia(fn (Assert $page) => $page
            ->where('metas.0.indicador', 'demandas_criadas')
            ->where('metas.0.atingida', true)
            ->where('metas.0.progresso', 100)
            ->where('metas.1.indicador', 'faltas')
            ->where('metas.1.atingida', true)
            ->etc()
        );

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('metas', ['total' => 2, 'atingidas' => 2])->etc());
    }

    public function test_meta_valida_a_area_e_o_valor_e_pode_ser_removida(): void
    {
        $this->actingAs($this->usuario)
            ->post('/metas', ['area' => 'gestao', 'indicador' => 'x', 'valor_alvo' => -1])
            ->assertSessionHasErrors(['area', 'valor_alvo']);

        $meta = Meta::factory()->create();
        $this->delete("/metas/{$meta->id}")->assertRedirect();
        $this->assertModelMissing($meta);
    }
}
