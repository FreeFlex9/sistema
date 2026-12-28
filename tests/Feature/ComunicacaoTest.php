<?php

namespace Tests\Feature;

use App\Models\ConversaInterna;
use App\Models\MensagemInterna;
use App\Models\User;
use App\Services\Comunicacao\ComunicacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Concerns\RespostasDoSite;
use Tests\TestCase;

class ComunicacaoTest extends TestCase
{
    use RefreshDatabase;
    use RespostasDoSite;

    private User $marketing;

    private User $financeiro;

    private User $rh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marketing = User::factory()->comAreas(['marketing'])->create(['name' => 'Ana']);
        $this->financeiro = User::factory()->comAreas(['financeiro'])->create(['name' => 'Bruno']);
        $this->rh = User::factory()->comAreas(['rh'])->create(['name' => 'Carla']);
    }

    /** @param  array<string, mixed>  $dados */
    private function pedir(array $dados = []): ConversaInterna
    {
        $this->actingAs($this->marketing)->post('/comunicacao', [
            'tipo' => 'area', 'area_destino' => 'financeiro', 'area_origem' => 'marketing', 'assunto' => 'Verba de janeiro', 'texto' => 'Qual é a verba?', ...$dados,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return ConversaInterna::where('tipo', 'area')->latest('id')->firstOrFail();
    }

    private function naoLidas(User $user): int
    {
        return array_sum(app(ComunicacaoService::class)->naoLidas($user->fresh()));
    }

    public function test_exige_login(): void
    {
        $this->get('/comunicacao')->assertRedirect('/login');
    }

    public function test_mensagem_no_mural_avisa_todos_menos_o_autor_ate_a_leitura(): void
    {
        $geral = app(ComunicacaoService::class)->geral();
        $this->actingAs($this->marketing)->post("/comunicacao/{$geral->id}/mensagens", ['texto' => 'Bom dia'])->assertSessionHasNoErrors();

        $this->assertSame([0, 1, 1], [$this->naoLidas($this->marketing), $this->naoLidas($this->financeiro), $this->naoLidas($this->rh)]);

        $this->actingAs($this->financeiro)->get('/comunicacao')->assertInertia(fn (Assert $page) => $page->where('comunicacao_nao_lidas', 1)->etc());
        $this->get("/comunicacao?conversa={$geral->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Comunicacao/Index')
            ->where('conversa.mensagens.0.texto', 'Bom dia')
            ->where('conversa.mensagens.0.autor', 'Ana')
            ->where('comunicacao_nao_lidas', 0)
            ->etc());
        $this->assertSame(1, $this->naoLidas($this->rh));
    }

    public function test_quem_entra_depois_nao_recebe_o_historico_como_novidade(): void
    {
        $servico = app(ComunicacaoService::class);
        $servico->enviar($servico->geral(), $this->marketing, 'Antiga');
        $this->travel(1)->hours();

        $this->assertSame(0, $this->naoLidas(User::factory()->create()));
    }

    public function test_pedido_a_uma_area_avisa_so_as_areas_envolvidas_e_todos_podem_ler(): void
    {
        $pedido = $this->pedir();

        $this->assertSame([0, 1, 0], [$this->naoLidas($this->marketing), $this->naoLidas($this->financeiro), $this->naoLidas($this->rh)]);

        $this->actingAs($this->rh)->get("/comunicacao?conversa={$pedido->id}")->assertInertia(fn (Assert $page) => $page
            ->where('conversa.origem', 'Marketing')
            ->where('conversa.destino', 'Financeiro')
            ->where('conversa.mensagens.0.texto', 'Qual é a verba?')
            ->where('conversa.pode_resolver', false)
            ->etc());

        $this->actingAs($this->financeiro)->post("/comunicacao/{$pedido->id}/mensagens", ['texto' => 'R$ 5 mil']);
        $this->assertSame([1, 0, 0], [$this->naoLidas($this->marketing), $this->naoLidas($this->financeiro), $this->naoLidas($this->rh)]);
    }

    public function test_quem_escreve_num_pedido_de_outras_areas_passa_a_ser_avisado(): void
    {
        $pedido = $this->pedir();
        $this->actingAs($this->rh)->post("/comunicacao/{$pedido->id}/mensagens", ['texto' => 'Posso ajudar']);
        $this->actingAs($this->financeiro)->post("/comunicacao/{$pedido->id}/mensagens", ['texto' => 'Obrigado']);

        $this->assertSame(1, $this->naoLidas($this->rh));
    }

    public function test_so_envolvidos_resolvem_e_mensagem_nova_reabre(): void
    {
        $pedido = $this->pedir();

        $this->actingAs($this->rh)->patch("/comunicacao/{$pedido->id}", ['resolvida' => true])->assertForbidden();
        $this->actingAs($this->financeiro)->patch("/comunicacao/{$pedido->id}", ['resolvida' => true])->assertRedirect();
        $this->assertNotNull($pedido->fresh()->resolvida_em);
        $this->get('/comunicacao')->assertInertia(fn (Assert $page) => $page->has('pedidos', 0)->etc());
        $this->get('/comunicacao?resolvidos=1')->assertInertia(fn (Assert $page) => $page->has('pedidos', 1)->etc());

        $this->actingAs($this->marketing)->post("/comunicacao/{$pedido->id}/mensagens", ['texto' => 'Mais uma dúvida']);
        $this->assertNull($pedido->fresh()->resolvida_em);
    }

    public function test_pedido_so_sai_em_nome_de_uma_area_da_pessoa(): void
    {
        $this->actingAs($this->marketing)->post('/comunicacao', [
            'tipo' => 'area', 'area_destino' => 'financeiro', 'area_origem' => 'rh', 'assunto' => 'X', 'texto' => 'Y',
        ])->assertSessionHasErrors('area_origem');
    }

    public function test_conversa_direta_e_unica_e_so_as_duas_pessoas_acessam(): void
    {
        $this->actingAs($this->marketing)->post('/comunicacao', ['tipo' => 'direta', 'user_id' => $this->financeiro->id]);
        $this->actingAs($this->financeiro)->post('/comunicacao', ['tipo' => 'direta', 'user_id' => $this->marketing->id]);
        $direta = ConversaInterna::where('tipo', 'direta')->sole();
        $this->post("/comunicacao/{$direta->id}/mensagens", ['texto' => 'Oi']);

        $this->assertSame([1, 0], [$this->naoLidas($this->marketing), $this->naoLidas($this->rh)]);
        $this->actingAs($this->marketing)->get('/comunicacao')->assertInertia(fn (Assert $page) => $page
            ->where('diretas.0.titulo', 'Bruno')->where('diretas.0.nao_lidas', 1)->etc());

        $this->actingAs(User::factory()->admin()->create());
        $this->get("/comunicacao?conversa={$direta->id}")->assertNotFound();
        $this->post("/comunicacao/{$direta->id}/mensagens", ['texto' => 'Intruso'])->assertNotFound();
        $this->get('/comunicacao')->assertInertia(fn (Assert $page) => $page->has('diretas', 0)->etc());
    }

    public function test_nao_abre_conversa_direta_com_pessoa_desativada_nem_consigo(): void
    {
        $desativada = User::factory()->desativado()->create();

        foreach ([$desativada->id, $this->marketing->id] as $id) {
            $this->actingAs($this->marketing)->post('/comunicacao', ['tipo' => 'direta', 'user_id' => $id])->assertSessionHasErrors('user_id');
        }
    }

    public function test_resultado_compartilhado_guarda_o_valor_do_envio_lido_no_servidor(): void
    {
        $leitura = $this->guardarLeitura('mes', $this->resumo(['marketing', 'financeiro']));
        $this->pedir(['texto' => null, 'periodo' => 'mes', 'resultados' => ['marketing.faltas', 'financeiro.demandas_criadas']]);
        $leitura->update(['dados' => $this->resumo([])]);

        $resultados = MensagemInterna::sole()->resultados;
        $this->assertSame(['marketing', 'financeiro'], array_column($resultados, 'area'));
        $this->assertSame([4, 12], array_column($resultados, 'valor'));
        $this->assertSame('Este mês', $resultados[0]['periodo_rotulo']);
    }

    public function test_indicador_detalhado_de_area_sem_acesso_nao_pode_ser_compartilhado(): void
    {
        $this->guardarLeitura('mes', $this->resumo(['financeiro']));

        $this->actingAs($this->marketing)->get('/comunicacao?periodo=mes')->assertInertia(fn (Assert $page) => $page
            ->has('resultados', 1)->where('resultados.0.chave', 'demandas_criadas')->etc());
        $this->post('/comunicacao/'.app(ComunicacaoService::class)->geral()->id.'/mensagens', ['periodo' => 'mes', 'resultados' => ['financeiro.faltas']])
            ->assertSessionHasErrors('resultados');
        $this->assertSame(0, MensagemInterna::count());
    }

    public function test_mensagem_vazia_e_recusada(): void
    {
        $this->actingAs($this->marketing)->post('/comunicacao/'.app(ComunicacaoService::class)->geral()->id.'/mensagens', ['texto' => ''])
            ->assertSessionHasErrors('texto');
    }

    public function test_resumo_semanal_publica_so_os_destaques_no_mural_e_nada_sem_dados(): void
    {
        $this->artisan('comunicacao:resumo-semanal')->assertSuccessful();
        $this->assertSame(0, MensagemInterna::count());

        $this->guardarLeitura('7d', $this->resumo(['marketing', 'financeiro']));
        $this->artisan('comunicacao:resumo-semanal')->assertSuccessful();

        $this->assertSame(['demandas_criadas', 'demandas_criadas'], array_column(MensagemInterna::sole()->resultados, 'chave'));
        $this->assertSame(1, $this->naoLidas($this->marketing));
    }
}
