<?php

namespace Tests\Feature;

use App\Models\NumeroMensal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NumerosMensaisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-15 12:00:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_exige_login(): void
    {
        auth()->logout();

        $this->post('/numeros-mensais', ['area' => 'marketing', 'mes' => '2027-01', 'valores' => ['seguidores_instagram' => 1]])->assertRedirect('/login');
        $this->assertSame(0, NumeroMensal::count());
    }

    public function test_resumao_mostra_crescimento_e_queda_das_redes(): void
    {
        $this->informar('marketing', '2026-12', ['seguidores_instagram' => 1000, 'seguidores_tiktok' => 500]);
        $this->informar('marketing', '2027-01', ['seguidores_instagram' => 1042, 'seguidores_tiktok' => 450]);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('areas.3.chave', 'marketing')
            ->where('areas.3.numeros.0.variacao', ['diferenca' => 42, 'percentual' => 4.2, 'sentido' => 'bom'])
            ->where('areas.3.numeros.0.mes', 'janeiro')
            ->where('areas.3.numeros.0.mes_anterior', 'dezembro')
            ->where('areas.3.numeros.1.variacao', ['diferenca' => -50, 'percentual' => -10, 'sentido' => 'ruim'])
            ->where('areas.0.numeros', [])
            ->etc()
        );
    }

    public function test_resumao_nao_inventa_numero_nao_informado(): void
    {
        $this->informar('marketing', '2026-11', ['seguidores_instagram' => 900]);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('areas.3.numeros.0.valor', 900)
            ->where('areas.3.numeros.0.mes', 'novembro')
            ->where('areas.3.numeros.0.variacao', null)
            ->where('areas.3.numeros.1.valor', null)
            ->etc()
        );
    }

    public function test_informar_de_novo_corrige_o_mes_e_campo_vazio_apaga(): void
    {
        $this->informar('marketing', '2027-01', ['seguidores_instagram' => 10, 'seguidores_tiktok' => 20]);
        $this->informar('marketing', '2027-01', ['seguidores_instagram' => 15, 'seguidores_tiktok' => null]);

        $this->assertSame([['seguidores_instagram', 15.0]], NumeroMensal::all()->map(fn ($n) => [$n->chave, $n->valor])->all());
        $this->get('/areas/marketing')->assertInertia(fn (Assert $page) => $page
            ->has('numeros.meses', 12)
            ->where('numeros.meses.0.valores.seguidores_instagram', 15)
            ->etc()
        );
        $this->get('/areas/rh')->assertInertia(fn (Assert $page) => $page->where('numeros', null)->etc());
    }

    public function test_so_informa_quem_ve_a_area(): void
    {
        $this->actingAs(User::factory()->comAreas(['financeiro'])->create());

        $this->post('/numeros-mensais', ['area' => 'marketing', 'mes' => '2027-01', 'valores' => ['seguidores_instagram' => 1]])->assertForbidden();
        $this->assertSame(0, NumeroMensal::count());
    }

    public function test_recusa_area_sem_numeros_mes_futuro_e_valor_negativo(): void
    {
        $this->post('/numeros-mensais', ['area' => 'rh', 'mes' => '2027-02', 'valores' => ['x' => -1]])
            ->assertSessionHasErrors(['area', 'mes', 'valores.x']);
    }

    /** @param  array<string, int|float|null>  $valores */
    private function informar(string $area, string $mes, array $valores): void
    {
        $this->post('/numeros-mensais', ['area' => $area, 'mes' => $mes, 'valores' => $valores])->assertSessionHasNoErrors();
    }
}
