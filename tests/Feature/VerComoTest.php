<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Conversa;
use App\Models\ConversaInterna;
use App\Models\Estrategia;
use App\Models\ParticipanteInterno;
use App\Models\User;
use App\Services\Comunicacao\ComunicacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VerComoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pessoa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Katy']);
        $this->pessoa = User::factory()->comAreas(['suporte', 'juridico'])->create(['name' => 'Eliatan', 'password' => 'outra-senha']);
    }

    /** Entra com login de verdade: os pedidos seguintes passam pela sessão, como no navegador. */
    private function verComo(): void
    {
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertSessionHasNoErrors();
        $this->pedidoNovo();
        $this->post("/usuarios/{$this->pessoa->id}/ver-como")->assertRedirect('/dashboard');
        $this->pedidoNovo();
    }

    /** Nos testes os guards guardam o usuário entre pedidos; no servidor, não. */
    private function pedidoNovo(): void
    {
        $this->app['auth']->forgetGuards();
    }

    public function test_mostra_os_menus_e_as_areas_da_pessoa_e_volta(): void
    {
        $this->verComo();

        $this->get('/areas/juridico')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('ver_como.nome', 'Eliatan')
            ->where('auth.user.id', $this->pessoa->id)
            ->where('permissoes', ['areas' => ['suporte', 'juridico'], 'atendimento' => true, 'usuarios' => false])
            ->etc());
        $this->pedidoNovo();
        $this->get('/areas/financeiro')->assertForbidden();
        $this->pedidoNovo();
        $this->get('/usuarios')->assertForbidden();
        $this->pedidoNovo();

        $this->delete('/ver-como')->assertRedirect('/usuarios');
        $this->pedidoNovo();
        $this->get('/usuarios')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('ver_como', null)->where('auth.user.id', $this->admin->id)->etc());
    }

    public function test_so_o_administrador_usa_e_so_com_pessoa_ativa_que_nao_seja_administradora(): void
    {
        $inativa = User::factory()->desativado()->create();

        $this->actingAs($this->pessoa)->post("/usuarios/{$inativa->id}/ver-como")->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->admin)->post("/usuarios/{$inativa->id}/ver-como")->assertSessionHasErrors('usuario');
        $this->post("/usuarios/{$this->admin->id}/ver-como")->assertSessionHasErrors('usuario');
        $this->assertFalse(session()->has('ver_como'));
    }

    public function test_sessao_de_quem_nao_e_administrador_nunca_vira_outra_pessoa(): void
    {
        $comum = User::factory()->comAreas(['rh'])->create();

        $this->actingAs($comum)->withSession(['ver_como' => $this->pessoa->id])->get('/areas/juridico')->assertRedirect('/dashboard');
        $this->assertFalse(session()->has('ver_como'));
    }

    public function test_nenhuma_rota_de_alteracao_grava_no_ver_como(): void
    {
        $this->verComo();
        $rotas = collect(Route::getRoutes()->getRoutes())->filter(fn ($rota) => array_diff($rota->methods(), ['GET', 'HEAD', 'OPTIONS'])
            && in_array('web', $rota->gatherMiddleware(), true) && ! in_array($rota->getName(), ['ver-como.encerrar', 'logout'], true));
        $this->assertGreaterThan(20, $rotas->count());

        foreach ($rotas as $rota) {
            $metodo = array_values(array_diff($rota->methods(), ['GET', 'HEAD', 'OPTIONS']))[0];
            $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $rota->uri());
            // Rotas só de visitante mandam quem está logado embora antes de chegar aqui.
            if (collect($rota->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'guest'))) {
                continue;
            }
            // A raiz só redireciona; o webhook da Meta não tem sessão de usuário.
            if ($uri === '//' || str_starts_with($uri, '/webhooks/')) {
                continue;
            }
            $this->pedidoNovo();
            $resposta = $this->call($metodo, $uri);
            $this->assertSame(303, $resposta->getStatusCode(), "{$metodo} {$uri}");
            $resposta->assertSessionHasErrors('ver_como');
        }
    }

    public function test_formulario_da_pessoa_e_paginas_pessoais_ficam_fechados(): void
    {
        $this->verComo();

        $this->post('/estrategias', ['area' => 'juridico', 'titulo' => 'Nova', 'status' => 'planejada', 'progresso' => 0])->assertSessionHasErrors('ver_como');
        $this->assertSame(0, Estrategia::count());
        $this->pedidoNovo();
        $this->get('/user/profile')->assertRedirect('/dashboard')->assertSessionHasErrors('ver_como');
        $this->pedidoNovo();
        $this->getJson('/user/two-factor-recovery-codes')->assertForbidden();
    }

    public function test_conversas_diretas_continuam_privadas_e_nada_e_marcado_como_lido(): void
    {
        $servico = app(ComunicacaoService::class);
        $outra = User::factory()->create();
        $direta = $servico->direta($outra, $this->pessoa);
        $servico->enviar($direta, $outra, 'Segredo');
        $geral = $servico->geral();
        $servico->enviar($geral, $outra, 'Bom dia');
        $this->verComo();

        $this->get("/comunicacao?conversa={$geral->id}")->assertOk()->assertDontSee('Segredo')->assertInertia(fn (Assert $page) => $page
            ->has('diretas', 0)->where('comunicacao_nao_lidas', 1)->where('conversa.id', $geral->id)->etc());
        $this->pedidoNovo();
        $this->get("/comunicacao?conversa={$direta->id}")->assertNotFound();

        $this->assertSame(2, array_sum($servico->naoLidas($this->pessoa)));
        $this->assertFalse(ParticipanteInterno::where('conversa_id', $geral->id)->where('user_id', $this->admin->id)->exists());
        $this->assertSame(2, ConversaInterna::count());
    }

    public function test_abrir_o_atendimento_nao_marca_a_conversa_como_lida(): void
    {
        Http::fake();
        config(['freeflex.url' => 'https://site.test', 'freeflex.token' => 'chave']);
        $contato = Contato::create(['nome' => 'Ana', 'site_tipo' => 'provider', 'site_id' => 7]);
        $conversa = new Conversa;
        $conversa->forceFill(['contato_id' => $contato->id, 'canal' => 'site', 'chave_externa' => 'provider:7', 'site_tipo' => 'provider', 'site_id' => 7, 'status' => 'aberta', 'nao_lidas' => 1, 'ultima_mensagem_em' => now()])->save();
        $this->verComo();

        $this->get("/atendimento?conversa={$conversa->id}")->assertOk()->assertInertia(fn (Assert $page) => $page->where('conversa.id', $conversa->id)->etc());

        $this->assertSame(1, $conversa->refresh()->nao_lidas);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'site.test'));
    }

    public function test_termina_se_a_pessoa_for_desativada(): void
    {
        $this->verComo();
        $this->pessoa->forceFill(['ativo' => false])->save();

        $this->get('/dashboard')->assertRedirect('/usuarios');
        $this->pedidoNovo();
        $this->get('/usuarios')->assertOk();
    }
}
