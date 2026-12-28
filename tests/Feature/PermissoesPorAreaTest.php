<?php

namespace Tests\Feature;

use App\Models\Estrategia;
use App\Models\Meta;
use App\Models\User;
use App\Support\Areas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PermissoesPorAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_pessoa_abre_so_as_areas_liberadas(): void
    {
        $this->actingAs(User::factory()->comAreas(['financeiro'])->create());

        $this->get('/areas/financeiro')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('areas', 1)
            ->where('permissoes', ['areas' => ['financeiro'], 'atendimento' => false, 'usuarios' => false])
            ->etc());
        $this->get('/areas/marketing')->assertForbidden();
        $this->get('/atendimento')->assertForbidden();
    }

    public function test_o_resumo_da_dashboard_mostra_todas_as_areas_a_qualquer_usuario(): void
    {
        $this->actingAs(User::factory()->comAreas([])->create());

        $this->get('/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('areas', count(Areas::doSite()))->where('permissoes.areas', [])->etc());
    }

    public function test_administrador_ve_todas_as_areas_e_o_atendimento(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (Areas::doSite() as $area) {
            $this->get("/areas/{$area}")->assertOk();
        }
        $this->get('/atendimento')->assertOk();
    }

    public function test_estrategias_e_metas_de_area_nao_liberada_ficam_fora_do_alcance(): void
    {
        $this->actingAs(User::factory()->comAreas(['marketing'])->create());
        $minha = Estrategia::factory()->create(['area' => 'marketing']);
        $alheia = Estrategia::factory()->create(['area' => 'financeiro', 'titulo' => 'Reduzir custos']);
        $meta = Meta::create(['area' => 'financeiro', 'indicador' => 'valor_pago', 'valor_alvo' => 10]);
        $dados = ['titulo' => 'Nova', 'status' => 'planejada', 'progresso' => 0];

        $this->get('/estrategias')->assertInertia(fn (Assert $page) => $page
            ->has('areas', 1)->where('areas.0.chave', 'marketing')
            ->has('estrategias', 1)->where('estrategias.0.id', $minha->id)->etc());
        $this->post('/estrategias', [...$dados, 'area' => 'financeiro'])->assertSessionHasErrors('area');
        $this->put("/estrategias/{$minha->id}", [...$dados, 'area' => 'financeiro'])->assertSessionHasErrors('area');
        $this->put("/estrategias/{$alheia->id}", [...$dados, 'area' => 'marketing'])->assertForbidden();
        $this->post("/estrategias/{$alheia->id}/acompanhamento", ['texto' => 'Oi'])->assertForbidden();
        $this->delete("/estrategias/{$alheia->id}")->assertForbidden();
        $this->post('/metas', ['area' => 'financeiro', 'indicador' => 'valor_pago', 'valor_alvo' => 99])->assertForbidden();
        $this->delete("/metas/{$meta->id}")->assertForbidden();

        $this->assertSame('Reduzir custos', $alheia->fresh()->titulo);
        $this->assertEquals(10, $meta->fresh()->valor_alvo);
    }

    public function test_usuario_desativado_nao_entra_e_perde_a_sessao_aberta(): void
    {
        $usuario = User::factory()->desativado()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertSessionHasErrors(['email' => User::MENSAGEM_DESATIVADO]);
        $this->assertGuest();
        $this->post('/login', ['email' => $usuario->email, 'password' => 'errada'])->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->actingAs($usuario)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest('web');
    }
}
