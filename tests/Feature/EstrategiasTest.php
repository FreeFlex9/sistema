<?php

namespace Tests\Feature;

use App\Models\Estrategia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EstrategiasTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->create();
        $this->actingAs($this->usuario);
    }

    public function test_cria_uma_estrategia_ligada_a_um_indicador(): void
    {
        $this->post('/estrategias', [
            'area' => 'marketing', 'titulo' => 'Divulgar vagas no Instagram', 'status' => 'planejada', 'progresso' => 0,
            'indicador' => 'visitas_publicas', 'inicio' => '2026-12-01', 'prazo' => '2027-01-31',
        ])->assertSessionHasNoErrors();

        $estrategia = Estrategia::sole();
        $this->assertSame('marketing', $estrategia->area);
        $this->assertSame('visitas_publicas', $estrategia->indicador);
        $this->assertTrue($estrategia->user->is($this->usuario));
    }

    public function test_valida_area_situacao_progresso_e_prazo(): void
    {
        $this->post('/estrategias', [
            'area' => 'vendas', 'titulo' => '', 'status' => 'talvez', 'progresso' => 120,
            'inicio' => '2026-12-10', 'prazo' => '2026-12-01',
        ])->assertSessionHasErrors(['area', 'titulo', 'status', 'progresso', 'prazo']);

        $this->assertSame(0, Estrategia::count());
    }

    public function test_acompanhamento_registra_o_historico_e_atualiza_situacao_e_progresso(): void
    {
        $estrategia = Estrategia::factory()->create(['status' => 'planejada', 'progresso' => 0]);

        $this->post("/estrategias/{$estrategia->id}/acompanhamento", ['texto' => 'Primeira campanha no ar', 'status' => 'em_andamento', 'progresso' => 30])
            ->assertSessionHasNoErrors();
        $this->post("/estrategias/{$estrategia->id}/acompanhamento", ['texto' => 'Só uma anotação']);

        $estrategia->refresh();
        $this->assertSame(['em_andamento', 30], [$estrategia->status, $estrategia->progresso]);
        $this->assertSame(['Só uma anotação', 'Primeira campanha no ar'], $estrategia->atualizacoes->pluck('texto')->all());

        $this->get('/estrategias')->assertInertia(fn (Assert $page) => $page
            ->component('Gestao/Estrategias')
            ->where('estrategias.0.atualizacoes.1.autor', $this->usuario->name)
            ->etc()
        );
    }

    public function test_edita_filtra_e_exclui(): void
    {
        $comercial = Estrategia::factory()->create(['area' => 'comercial']);
        Estrategia::factory()->create(['area' => 'rh']);

        $this->put("/estrategias/{$comercial->id}", [...$comercial->only('area', 'titulo', 'status'), 'progresso' => 100, 'status' => 'concluida'])
            ->assertSessionHasNoErrors();
        $this->assertSame('concluida', $comercial->fresh()->status);

        $this->get('/estrategias?area=comercial')->assertInertia(fn (Assert $page) => $page
            ->has('estrategias', 1)->where('estrategias.0.id', $comercial->id)->etc());
        $this->get('/estrategias?area=nada')->assertSessionHasErrors('area');

        $this->delete("/estrategias/{$comercial->id}")->assertRedirect();
        $this->assertModelMissing($comercial);
    }

    public function test_mudar_de_area_solta_o_indicador_da_area_antiga(): void
    {
        $estrategia = Estrategia::factory()->create(['area' => 'marketing', 'indicador' => 'visitas_publicas']);

        $this->put("/estrategias/{$estrategia->id}", [...$estrategia->only('titulo', 'status', 'progresso', 'indicador'), 'area' => 'rh'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['rh', null], [$estrategia->fresh()->area, $estrategia->fresh()->indicador]);
    }

    public function test_estrategia_ativa_com_prazo_vencido_aparece_como_atrasada(): void
    {
        Estrategia::factory()->atrasada()->create();
        Estrategia::factory()->create(['status' => 'concluida', 'prazo' => now()->subMonth()->toDateString()]);

        $this->get('/estrategias')->assertInertia(fn (Assert $page) => $page
            ->where('estrategias.0.atrasada', true)
            ->where('estrategias.1.atrasada', false)
            ->etc()
        );
    }
}
