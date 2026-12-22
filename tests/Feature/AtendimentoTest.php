<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Conversa;
use App\Models\Mensagem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Caixa de atendimento omnichannel: webhook da Meta, Suporte do site e respostas pelo canal de origem. */
class AtendimentoTest extends TestCase
{
    use RefreshDatabase;

    private const SEGREDO = 'segredo-do-app';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'atendimento.meta.app_secret' => self::SEGREDO,
            'atendimento.meta.verify_token' => 'verificar-123',
            'atendimento.meta.whatsapp_phone_number_id' => '555000',
            'atendimento.meta.whatsapp_token' => 'token-wa',
            'atendimento.meta.page_token' => 'token-pagina',
            'freeflex.url' => 'https://site.test',
            'freeflex.token' => 'chave',
        ]);
        Carbon::setTestNow(Carbon::parse('2026-12-21 15:00:00', 'UTC'));
    }

    private function webhook(array $evento, ?string $assinatura = null)
    {
        $corpo = json_encode($evento);
        $assinatura ??= 'sha256='.hash_hmac('sha256', $corpo, self::SEGREDO);

        return $this->call('POST', '/webhooks/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $assinatura], $corpo);
    }

    private static function whatsapp(string $numero, string $texto, string $id = 'wamid.1', string $nome = 'Ana Souza'): array
    {
        return ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
            'contacts' => [['wa_id' => $numero, 'profile' => ['name' => $nome]]],
            'messages' => [['from' => $numero, 'id' => $id, 'timestamp' => (string) now()->subMinutes(5)->timestamp, 'type' => 'text', 'text' => ['body' => $texto]]],
        ]]]]]];
    }

    private static function mensagemSite(int $id, string $autor = 'pessoa', ?int $demanda = null, string $telefone = '(11) 98765-4321'): array
    {
        return [
            'id' => $id,
            'conversa' => ['tipo' => 'provider', 'id' => 7, 'demanda_id' => $demanda, 'demanda_titulo' => $demanda ? 'Garçom sábado' : null],
            'pessoa' => ['nome' => 'Ana Souza', 'email' => 'Ana@x.test', 'telefone' => $telefone],
            'autor' => $autor,
            'texto' => "Mensagem {$id}",
            'lida' => false,
            'enviada_em' => now()->subMinutes(10)->toISOString(),
        ];
    }

    public function test_verificacao_do_webhook_devolve_o_desafio_so_com_o_token_certo(): void
    {
        $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=verificar-123&hub.challenge=abc')->assertOk()->assertSee('abc');
        $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=errado&hub.challenge=abc')->assertForbidden();
    }

    public function test_webhook_sem_assinatura_valida_e_recusado(): void
    {
        $this->webhook(self::whatsapp('5511987654321', 'Oi'), 'sha256=falsa')->assertForbidden();

        $this->assertSame(0, Mensagem::count());
    }

    public function test_mensagem_do_whatsapp_abre_conversa_e_reentrega_nao_duplica(): void
    {
        $this->webhook(self::whatsapp('5511987654321', 'Quero me cadastrar'))->assertOk();
        $this->webhook(self::whatsapp('5511987654321', 'Quero me cadastrar'))->assertOk();

        $conversa = Conversa::sole();
        $this->assertSame('whatsapp', $conversa->canal);
        $this->assertSame('aberta', $conversa->status);
        $this->assertSame(1, $conversa->nao_lidas);
        $this->assertSame('Ana Souza', $conversa->contato->nome);
        $this->assertSame('5511987654321', $conversa->contato->telefone);
        $this->assertSame(1, Mensagem::count());
    }

    public function test_whatsapp_sem_o_nono_digito_junta_com_o_cadastro_do_site(): void
    {
        Http::fake(['site.test/api/gestao/v1/atendimento/mensagens*' => Http::response(['mensagens' => [self::mensagemSite(10)], 'ultimo_id' => 10, 'tem_mais' => false])]);
        $this->artisan('atendimento:sincronizar-site')->assertSuccessful();

        $this->webhook(self::whatsapp('551187654321', 'Oi, sou eu pelo WhatsApp'))->assertOk();

        $contato = Contato::sole();
        $this->assertSame('provider', $contato->site_tipo);
        $this->assertSame(['site', 'whatsapp'], $contato->conversas->pluck('canal')->sort()->values()->all());
    }

    public function test_instagram_busca_o_nome_e_eco_da_equipe_entra_como_resposta(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['name' => 'Bruno Lima'])]);
        $evento = fn (array $mensagem, string $de, string $para) => ['object' => 'instagram', 'entry' => [['messaging' => [[
            'sender' => ['id' => $de], 'recipient' => ['id' => $para], 'timestamp' => now()->getTimestampMs(), 'message' => $mensagem,
        ]]]]];

        $this->webhook($evento(['mid' => 'm1', 'text' => 'Vocês têm vaga?'], 'igsid-9', 'conta-freeflex'))->assertOk();
        $this->webhook($evento(['mid' => 'm2', 'text' => 'Temos sim!', 'is_echo' => true], 'conta-freeflex', 'igsid-9'))->assertOk();

        $conversa = Conversa::sole();
        $this->assertSame('instagram', $conversa->canal);
        $this->assertSame('Bruno Lima', $conversa->contato->nome);
        $this->assertSame(['entrada', 'saida'], $conversa->mensagens->pluck('direcao')->all());
    }

    public function test_status_do_whatsapp_atualiza_a_mensagem_enviada(): void
    {
        $this->webhook(self::whatsapp('5511987654321', 'Oi'));
        Conversa::sole()->mensagens()->create(['direcao' => 'saida', 'texto' => 'Olá!', 'id_externo' => 'wamid.saida', 'status_envio' => 'enviada', 'enviada_em' => now()]);

        $this->webhook(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['value' => [
            'statuses' => [['id' => 'wamid.saida', 'status' => 'read']],
        ]]]]]])->assertOk();

        $this->assertSame('lida', Mensagem::where('id_externo', 'wamid.saida')->value('status_envio'));
    }

    public function test_sincronizacao_do_site_continua_do_ultimo_id_e_separa_conversa_geral_e_da_demanda(): void
    {
        Http::fakeSequence('site.test/*')
            ->push(['mensagens' => [self::mensagemSite(10), self::mensagemSite(11, 'suporte')], 'ultimo_id' => 11, 'tem_mais' => true])
            ->push(['mensagens' => [self::mensagemSite(12, demanda: 3)], 'ultimo_id' => 12, 'tem_mais' => false])
            ->push(['mensagens' => [], 'ultimo_id' => 12, 'tem_mais' => false]);

        $this->artisan('atendimento:sincronizar-site')->assertSuccessful();
        $this->artisan('atendimento:sincronizar-site')->assertSuccessful();

        $this->assertSame(3, Mensagem::count());
        $this->assertSame(2, Conversa::count());
        $this->assertSame(1, Contato::count());
        $this->assertSame('Garçom sábado', Conversa::where('chave_externa', 'provider:7:demanda:3')->value('site_demanda_titulo'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'apos=12'));
    }

    public function test_resposta_pelo_whatsapp_sai_pela_cloud_api(): void
    {
        $this->webhook(self::whatsapp('5511987654321', 'Oi'));
        $conversa = Conversa::sole();
        $atendente = User::factory()->create();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.resposta']]])]);

        $this->actingAs($atendente)->post("/atendimento/{$conversa->id}/mensagens", ['texto' => 'Olá, Ana!'])->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://graph.facebook.com/v25.0/555000/messages'
            && $r['to'] === '5511987654321' && $r['text']['body'] === 'Olá, Ana!' && $r->hasHeader('Authorization', 'Bearer token-wa'));
        $resposta = $conversa->mensagens()->where('direcao', 'saida')->sole();
        $this->assertSame('wamid.resposta', $resposta->id_externo);
        $this->assertTrue($resposta->autor->is($atendente));
        $conversa->refresh();
        $this->assertSame('pendente', $conversa->status);
        $this->assertSame(0, $conversa->nao_lidas);
        $this->assertSame($atendente->id, $conversa->user_id);
    }

    public function test_fora_da_janela_de_24h_nao_envia(): void
    {
        $this->webhook(self::whatsapp('5511987654321', 'Oi'));
        $conversa = Conversa::sole();
        Carbon::setTestNow(now()->addHours(25));
        Http::fake();

        $this->actingAs(User::factory()->create())->post("/atendimento/{$conversa->id}/mensagens", ['texto' => 'Ainda precisa?'])->assertSessionHasErrors('texto');

        Http::assertNothingSent();
    }

    public function test_resposta_no_suporte_do_site_vai_pela_api_sem_duplicar_na_sincronizacao(): void
    {
        Http::fakeSequence('site.test/*')
            ->push(['mensagens' => [self::mensagemSite(10, demanda: 3)], 'ultimo_id' => 10, 'tem_mais' => false])
            ->push(['id' => 11, 'texto' => 'Pode deixar', 'enviada_em' => now()->toISOString()], 201)
            ->push(['mensagens' => [self::mensagemSite(11, 'suporte', 3)], 'ultimo_id' => 11, 'tem_mais' => false]);
        $this->artisan('atendimento:sincronizar-site');
        $conversa = Conversa::sole();

        $this->actingAs(User::factory()->create())->post("/atendimento/{$conversa->id}/mensagens", ['texto' => 'Pode deixar'])->assertSessionHasNoErrors();
        $this->artisan('atendimento:sincronizar-site');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/atendimento/mensagens')
            && $r['tipo'] === 'provider' && $r['id'] === 7 && $r['demanda_id'] === 3);
        $this->assertSame(2, Mensagem::count());
        $this->assertNotNull(Mensagem::where('site_mensagem_id', 11)->value('user_id'));
    }

    public function test_caixa_lista_por_canal_e_abrir_a_conversa_marca_como_lida(): void
    {
        Http::fake([
            'site.test/api/gestao/v1/atendimento/mensagens*' => Http::response(['mensagens' => [self::mensagemSite(10)], 'ultimo_id' => 10, 'tem_mais' => false]),
            'site.test/api/gestao/v1/atendimento/lidas' => Http::response(['marcadas' => 1]),
        ]);
        $this->artisan('atendimento:sincronizar-site');
        $this->webhook(self::whatsapp('5521999990000', 'Outro assunto', 'wamid.9', 'Carlos'));
        $site = Conversa::where('canal', 'site')->sole();

        $this->actingAs(User::factory()->create())
            ->get('/atendimento?canal=site&conversa='.$site->id)
            ->assertInertia(fn (Assert $page) => $page->component('Atendimento/Caixa')
                ->has('conversas.data', 1)
                ->where('conversas.data.0.canal', 'site')
                ->where('conversa.contato.cadastro', 'Prestador no site')
                ->where('contagem.whatsapp', 1)
                ->where('contagem.site', 1));

        $this->assertSame(0, $site->refresh()->nao_lidas);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/atendimento/lidas') && $r['tipo'] === 'provider');
    }

    public function test_resolver_e_mensagem_nova_reabre(): void
    {
        $this->webhook(self::whatsapp('5511987654321', 'Oi'));
        $conversa = Conversa::sole();

        $this->actingAs(User::factory()->create())->patch("/atendimento/{$conversa->id}", ['status' => 'resolvida'])->assertSessionHasNoErrors();
        $this->assertSame('resolvida', $conversa->refresh()->status);

        $this->webhook(self::whatsapp('5511987654321', 'Mais uma dúvida', 'wamid.2'));
        $this->assertSame('aberta', $conversa->refresh()->status);
    }

    public function test_caixa_exige_login(): void
    {
        $this->get('/atendimento')->assertRedirect('/login');
    }
}
