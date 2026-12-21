<?php

namespace Tests\Feature;

use App\Models\HistoricoSituacao;
use App\Models\LeituraSite;
use App\Models\Sincronizacao;
use App\Models\User;
use App\Services\Site\SincronizacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\RespostasDoSite;
use Tests\TestCase;

class SincronizacaoSiteTest extends TestCase
{
    use RefreshDatabase;
    use RespostasDoSite;

    protected function setUp(): void
    {
        parent::setUp();
        config(['freeflex.url' => 'https://site.test', 'freeflex.token' => 'chave-do-sistema']);
        // 21/12/2026 01:30 UTC = 20/12 22:30 em São Paulo.
        Carbon::setTestNow(Carbon::parse('2026-12-21 01:30:00', 'UTC'));
    }

    public function test_busca_cada_periodo_com_a_chave_e_guarda_a_leitura_e_o_historico(): void
    {
        Http::fake(['site.test/api/gestao/v1/resumo*' => Http::response($this->resumo())]);

        $this->artisan('site:sincronizar')->assertSuccessful();

        Http::assertSentCount(6);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer chave-do-sistema')
            && $r['de'] === '2026-12-20' && $r['ate'] === '2026-12-20');
        Http::assertSent(fn (Request $r) => $r['de'] === '2026-11-01' && $r['ate'] === '2026-11-30');

        $this->assertSame(['hoje', '7d', '30d', 'mes', 'mes_anterior', '90d'], LeituraSite::orderBy('id')->pluck('periodo')->all());
        $this->assertSame('2026-11-21', LeituraSite::where('periodo', '30d')->first()->de->toDateString());
        $this->assertSame(12, LeituraSite::where('periodo', 'mes')->first()->area('operacional')['indicadores'][0]['valor']);

        $historico = HistoricoSituacao::sole();
        $this->assertSame(['2026-12-20', 'operacional', 'demandas_abertas', 7.0],
            [$historico->data, $historico->area, $historico->chave, $historico->valor]);
        $this->assertTrue(Sincronizacao::sole()->sucesso);
    }

    public function test_nova_busca_no_mesmo_dia_substitui_a_leitura_e_o_historico(): void
    {
        Http::fake(['site.test/*' => Http::sequence(array_fill(0, 6, Http::response($this->resumo())))->whenEmpty(Http::response([
            'areas' => [$this->relatorioArea('operacional', situacao: [['chave' => 'demandas_abertas', 'rotulo' => 'x', 'formato' => 'numero', 'valor' => 9]])],
        ]))]);

        app(SincronizacaoService::class)->sincronizar();
        app(SincronizacaoService::class)->sincronizar();

        $this->assertSame(6, LeituraSite::count());
        $this->assertSame(9.0, HistoricoSituacao::sole()->valor);
    }

    public function test_chave_recusada_pelo_site_fica_registrada_com_a_explicacao(): void
    {
        Http::fake(['site.test/*' => Http::response(['code' => 'chave_invalida'], 401)]);

        $this->artisan('site:sincronizar')->assertFailed();

        $registro = Sincronizacao::sole();
        $this->assertFalse($registro->sucesso);
        $this->assertStringContainsString('recusou a chave', $registro->erro);
        $this->assertSame(0, LeituraSite::count());
    }

    public function test_sem_configuracao_nao_chama_o_site(): void
    {
        config(['freeflex.token' => null]);
        Http::fake();

        app(SincronizacaoService::class)->sincronizar();

        Http::assertNothingSent();
        $this->assertStringContainsString('FREEFLEX_API_TOKEN', Sincronizacao::sole()->erro);
    }

    public function test_botao_atualizar_agora_exige_login_e_avisa_o_resultado(): void
    {
        Http::fake(['site.test/*' => Http::response($this->resumo())]);

        $this->post('/sincronizar')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->from('/dashboard')->post('/sincronizar')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('flash.banner', 'Dados do site atualizados.');
        $this->assertSame('manual', Sincronizacao::sole()->origem);
    }

    public function test_sincronizacao_agendada_de_hora_em_hora(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('site:sincronizar')->assertSuccessful();
    }
}
