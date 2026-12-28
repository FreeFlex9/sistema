<?php

namespace App\Http\Controllers\Atendimento;

use App\Http\Controllers\Controller;
use App\Models\Conversa;
use App\Models\Mensagem;
use App\Models\User;
use App\Services\Atendimento\CanalIndisponivelException;
use App\Services\Atendimento\RespostaService;
use App\Services\Atendimento\SuporteSiteService;
use App\Services\Site\ClienteApiSite;
use App\Services\Site\SiteIndisponivelException;
use App\Support\Canais;
use App\Support\VerComo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Caixa de atendimento: todas as conversas dos canais numa lista só, com resposta pelo canal de origem. */
class AtendimentoController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'canal' => ['nullable', Rule::in(array_keys(Canais::ROTULOS))],
            'status' => ['nullable', Rule::in([...array_keys(Conversa::STATUS), 'todas'])],
            'busca' => ['nullable', 'string', 'max:100'],
            'minhas' => ['nullable', 'boolean'],
            'conversa' => ['nullable', 'integer'],
        ]);

        $status = $filtros['status'] ?? 'abertas';
        $busca = trim((string) ($filtros['busca'] ?? ''));

        $conversas = Conversa::query()
            ->with(['contato:id,nome,telefone,email', 'responsavel:id,name'])
            ->when($filtros['canal'] ?? null, fn ($q, $canal) => $q->where('canal', $canal))
            ->when($status === 'abertas', fn ($q) => $q->whereIn('status', ['aberta', 'pendente']))
            ->when(! in_array($status, ['abertas', 'todas'], true), fn ($q) => $q->where('status', $status))
            ->when($filtros['minhas'] ?? false, fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('contato', fn ($c) => $c->where('nome', 'like', "%{$busca}%")->orWhere('telefone', 'like', '%'.preg_replace('/\D/', '', $busca).'%')->orWhere('email', 'like', "%{$busca}%"))
                ->orWhere('ultima_mensagem_texto', 'like', "%{$busca}%")
                ->orWhere('site_demanda_titulo', 'like', "%{$busca}%")))
            ->orderByDesc('ultima_mensagem_em')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Conversa $c) => $this->resumo($c));

        $aberta = isset($filtros['conversa']) ? Conversa::with(['contato.conversas', 'responsavel:id,name'])->find($filtros['conversa']) : null;

        if ($aberta && $aberta->nao_lidas > 0 && ! VerComo::ativo($request)) {
            $this->marcarLida($aberta);
        }

        return Inertia::render('Atendimento/Caixa', [
            'conversas' => $conversas,
            'conversa' => $aberta ? $this->detalhe($aberta) : null,
            'filtros' => ['canal' => $filtros['canal'] ?? null, 'status' => $status, 'busca' => $busca, 'minhas' => (bool) ($filtros['minhas'] ?? false)],
            'contagem' => $this->contagem(),
            'canais' => Canais::lista(),
            'status_conversa' => Conversa::STATUS,
            'atendentes' => $this->atendentes()->map->only(['id', 'name'])->values(),
        ]);
    }

    public function responder(Request $request, Conversa $conversa, RespostaService $respostas): RedirectResponse
    {
        $dados = $request->validate(['texto' => ['required', 'string', 'max:'.($conversa->canal === Canais::SITE ? 2000 : 4096)]]);

        try {
            $respostas->responder($conversa, $request->user(), trim($dados['texto']));
        } catch (CanalIndisponivelException $e) {
            throw ValidationException::withMessages(['texto' => $e->getMessage()]);
        }

        return back();
    }

    public function atualizar(Request $request, Conversa $conversa): RedirectResponse
    {
        $dados = $request->validate([
            'status' => ['sometimes', Rule::in(array_keys(Conversa::STATUS))],
            'user_id' => ['sometimes', 'nullable', Rule::in($this->atendentes()->modelKeys())],
        ]);

        $conversa->update($dados);

        return back();
    }

    /** Busca agora as mensagens novas do Suporte do site e do app (o agendamento faz a cada minuto). */
    public function sincronizar(SuporteSiteService $suporte): RedirectResponse
    {
        try {
            $novas = $suporte->sincronizar();
        } catch (SiteIndisponivelException $e) {
            return back()->with('flash', ['banner' => $e->getMessage(), 'bannerStyle' => 'danger']);
        }

        return back()->with('flash', ['banner' => $novas ? "{$novas} mensagens novas do site e do app." : 'Nenhuma mensagem nova do site e do app.', 'bannerStyle' => 'success']);
    }

    /** @return Collection<int, User> usuários ativos com acesso ao atendimento */
    private function atendentes(): Collection
    {
        return User::where('ativo', true)->orderBy('name')->get()->filter(fn (User $usuario) => $usuario->can('atender'));
    }

    /** Zera as não lidas e, no Suporte do site, avisa o site (as mensagens ficam lidas também no Admin). */
    private function marcarLida(Conversa $conversa): void
    {
        $conversa->forceFill(['nao_lidas' => 0])->save();

        if ($conversa->canal !== Canais::SITE) {
            return;
        }

        try {
            app(ClienteApiSite::class)->marcarAtendimentoLido($conversa->site_tipo, (int) $conversa->site_id, $conversa->site_demanda_id);
        } catch (SiteIndisponivelException $e) {
            Log::warning('Atendimento: não foi possível marcar a conversa como lida no site.', ['conversa' => $conversa->id, 'erro' => $e->getMessage()]);
        }
    }

    /** @return array<string, mixed> */
    private function resumo(Conversa $c): array
    {
        return [
            'id' => $c->id,
            'canal' => $c->canal,
            'nome' => $c->contato?->nome ?: ($c->contato?->telefone ?? 'Sem nome'),
            'assunto' => $c->site_demanda_titulo,
            'status' => $c->status,
            'responsavel' => $c->responsavel?->name,
            'nao_lidas' => $c->nao_lidas,
            'ultima_mensagem_texto' => $c->ultima_mensagem_texto ? mb_strimwidth($c->ultima_mensagem_texto, 0, 120, '…') : null,
            'ultima_mensagem_em' => $c->ultima_mensagem_em?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function detalhe(Conversa $c): array
    {
        return [
            ...$this->resumo($c),
            'user_id' => $c->user_id,
            'pode_responder' => $c->podeResponder(),
            'janela_fecha_em' => $c->janelaFechaEm()?->toIso8601String(),
            'contato' => [
                'nome' => $c->contato->nome,
                'telefone' => $c->contato->telefone,
                'email' => $c->contato->email,
                'cadastro' => match ($c->contato->site_tipo) {
                    'provider' => 'Prestador no site',
                    'company' => 'Empresa no site',
                    default => null,
                },
            ],
            'outras_conversas' => $c->contato->conversas->where('id', '!=', $c->id)->values()->map(fn (Conversa $o) => [
                'id' => $o->id,
                'canal' => $o->canal,
                'assunto' => $o->site_demanda_titulo,
                'status' => $o->status,
                'ultima_mensagem_em' => $o->ultima_mensagem_em?->toIso8601String(),
            ]),
            'mensagens' => $c->mensagens()->with('autor:id,name')->latest('enviada_em')->latest('id')->limit(200)->get()->reverse()->values()->map(fn (Mensagem $m) => [
                'id' => $m->id,
                'direcao' => $m->direcao,
                'texto' => $m->texto,
                'autor' => $m->direcao === Mensagem::SAIDA ? ($m->autor?->name ?? ($c->canal === Canais::SITE ? 'Suporte (Admin do site)' : 'Equipe (pelo app do canal)')) : null,
                'status_envio' => $m->status_envio,
                'erro' => $m->erro,
                'enviada_em' => $m->enviada_em->toIso8601String(),
            ]),
        ];
    }

    /** @return array<string, int> conversas abertas (aberta ou aguardando) por canal e o total sem resposta */
    private function contagem(): array
    {
        $porCanal = Conversa::whereIn('status', ['aberta', 'pendente'])->selectRaw('canal, count(*) as total')->groupBy('canal')->pluck('total', 'canal');

        return [
            ...collect(Canais::ROTULOS)->map(fn ($r, $canal) => (int) ($porCanal[$canal] ?? 0))->all(),
            'sem_resposta' => Conversa::where('status', 'aberta')->count(),
        ];
    }
}
