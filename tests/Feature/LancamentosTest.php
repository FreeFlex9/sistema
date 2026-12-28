<?php

namespace Tests\Feature;

use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LancamentosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-15 12:00:00');
        $this->actingAs(User::factory()->comAreas(['financeiro'])->create(['name' => 'Ana']));
    }

    public function test_lanca_corrige_e_remove(): void
    {
        $this->post('/lancamentos', ['tipo' => 'gasto', 'descricao' => 'Hospedagem', 'valor' => 89.9, 'data' => '2027-01-10'])->assertSessionHasNoErrors();
        $lancamento = Lancamento::sole();

        $this->get('/areas/financeiro')->assertInertia(fn (Assert $page) => $page
            ->where('lancamentos.itens.0', ['id' => $lancamento->id, 'tipo' => 'gasto', 'descricao' => 'Hospedagem', 'valor' => 89.9, 'data' => '2027-01-10', 'autor' => 'Ana'])
            ->where('lancamentos.totais', ['ganhos' => 0, 'gastos' => 89.9, 'lucro' => -89.9])
            ->etc()
        );

        $this->put("/lancamentos/{$lancamento->id}", ['tipo' => 'gasto', 'descricao' => 'Hospedagem', 'valor' => 100, 'data' => '2027-01-10'])->assertSessionHasNoErrors();
        $this->assertSame(100.0, $lancamento->fresh()->valor);

        $this->delete("/lancamentos/{$lancamento->id}")->assertRedirect();
        $this->assertModelMissing($lancamento);
    }

    public function test_lista_so_o_mes_escolhido(): void
    {
        Lancamento::factory()->create(['data' => '2027-01-01', 'descricao' => 'Janeiro']);
        Lancamento::factory()->create(['data' => '2026-12-31', 'descricao' => 'Dezembro']);

        $this->get('/areas/financeiro?mes=2026-12')->assertInertia(fn (Assert $page) => $page
            ->has('lancamentos.itens', 1)->where('lancamentos.itens.0.descricao', 'Dezembro')->etc());
        $this->get('/areas/financeiro?mes=1999-01')->assertInertia(fn (Assert $page) => $page->where('lancamentos.mes', '2027-01')->etc());
    }

    public function test_resumao_soma_o_lucro_do_mes_e_compara_com_o_anterior_para_todos(): void
    {
        Lancamento::factory()->create(['data' => '2026-12-05', 'valor' => 1000]);
        Lancamento::factory()->gasto()->create(['data' => '2026-12-06', 'valor' => 600]);
        Lancamento::factory()->create(['data' => '2027-01-02', 'valor' => 700]);
        Lancamento::factory()->create(['data' => '2027-01-03', 'valor' => 500]);
        Lancamento::factory()->gasto()->create(['data' => '2027-01-04', 'valor' => 700]);

        $this->actingAs(User::factory()->comAreas(['marketing'])->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('areas.5.chave', 'financeiro')
            ->where('areas.5.numeros.0.valor', 500)
            ->where('areas.5.numeros.0.mes', 'janeiro')
            ->where('areas.5.numeros.0.variacao', ['diferenca' => 100, 'percentual' => 25, 'sentido' => 'bom'])
            ->where('areas.5.numeros.1.valor', 1200)
            ->where('areas.5.numeros.2.variacao.sentido', 'ruim')
            ->etc()
        );
    }

    public function test_saida_do_prejuizo_nao_mostra_percentual(): void
    {
        Lancamento::factory()->gasto()->create(['data' => '2026-12-05', 'valor' => 100]);
        Lancamento::factory()->create(['data' => '2027-01-05', 'valor' => 50]);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('areas.5.numeros.0.variacao', ['diferenca' => 150, 'percentual' => null, 'sentido' => 'bom'])->etc());
    }

    public function test_sem_lancamentos_o_lucro_fica_sem_valor(): void
    {
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->has('areas.5.numeros', 1)->where('areas.5.numeros.0.valor', null)->etc());
    }

    public function test_valida_e_recusa_quem_nao_ve_o_financeiro(): void
    {
        $this->post('/lancamentos', ['tipo' => 'outro', 'descricao' => '', 'valor' => 0, 'data' => '2027-01-16'])
            ->assertSessionHasErrors(['tipo', 'descricao', 'valor', 'data']);

        $lancamento = Lancamento::factory()->create();
        $this->actingAs(User::factory()->comAreas(['marketing'])->create());
        $dados = ['tipo' => 'ganho', 'descricao' => 'x', 'valor' => 1, 'data' => '2027-01-10'];
        $this->post('/lancamentos', $dados)->assertForbidden();
        $this->put("/lancamentos/{$lancamento->id}", $dados)->assertForbidden();
        $this->delete("/lancamentos/{$lancamento->id}")->assertForbidden();
        $this->assertSame(1, Lancamento::count());
    }
}
