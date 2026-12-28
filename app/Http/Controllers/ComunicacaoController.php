<?php

namespace App\Http\Controllers;

use App\Models\ConversaInterna;
use App\Models\MensagemInterna;
use App\Models\User;
use App\Services\Comunicacao\ComunicacaoService;
use App\Services\Comunicacao\ResultadosService;
use App\Support\Areas;
use App\Support\Periodos;
use App\Support\VerComo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Comunicação interna da equipe: mural geral, pedidos entre áreas e conversas diretas. */
class ComunicacaoController extends Controller
{
    private const MAX_RESULTADOS = 12;

    public function __construct(private ComunicacaoService $comunicacao, private ResultadosService $resultados) {}

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'conversa' => ['nullable', 'integer'],
            'area' => ['nullable', Rule::in(Areas::chaves())],
            'resolvidos' => ['nullable', 'boolean'],
            'periodo' => ['nullable', Rule::in(array_keys(Periodos::ROTULOS))],
        ]);

        $user = $request->user();
        // No "Ver como", as conversas diretas da pessoa continuam privadas e nada é marcado como lido.
        $verComo = VerComo::ativo($request);
        $visiveis = fn () => ConversaInterna::visivelPara($user)->when($verComo, fn ($q) => $q->where('tipo', '!=', ConversaInterna::DIRETA));
        $geral = $this->comunicacao->geral();
        $aberta = isset($filtros['conversa'])
            ? $visiveis()->findOrFail($filtros['conversa'])
            : $geral;

        // Sem conversa escolhida, o mural vem na resposta mas pode não estar à vista (celular): só conta como lido ao ser aberto.
        if (isset($filtros['conversa']) && ! $verComo) {
            $this->comunicacao->marcarLida($aberta, $user);
        }

        $area = $filtros['area'] ?? null;
        $resolvidos = (bool) ($filtros['resolvidos'] ?? false);
        $naoLidas = $this->comunicacao->naoLidas($user, semDiretas: $verComo);
        $relacoes = ['ultimaMensagem.autor:id,name', 'participantes.user:id,name', 'criador:id,name'];

        $pedidos = ConversaInterna::with($relacoes)->where('tipo', ConversaInterna::AREA)
            ->when($area, fn ($q) => $q->where(fn ($q) => $q->where('area_destino', $area)->orWhere('area_origem', $area)))
            ->when($resolvidos, fn ($q) => $q->whereNotNull('resolvida_em'), fn ($q) => $q->whereNull('resolvida_em'))
            ->orderByDesc('ultima_mensagem_em')->limit(100)->get();

        $diretas = $visiveis()->with($relacoes)->where('tipo', ConversaInterna::DIRETA)
            ->where(fn ($q) => $q->whereHas('mensagens')->orWhere('id', $aberta->id))
            ->orderByDesc('ultima_mensagem_em')->limit(100)->get();

        $periodo = $filtros['periodo'] ?? Periodos::PADRAO;

        return Inertia::render('Comunicacao/Index', [
            'geral' => $this->resumo($geral->load($relacoes), $user, $naoLidas),
            'pedidos' => $pedidos->map(fn (ConversaInterna $c) => $this->resumo($c, $user, $naoLidas))->all(),
            'diretas' => $diretas->map(fn (ConversaInterna $c) => $this->resumo($c, $user, $naoLidas))->all(),
            'conversa' => $this->detalhe($aberta->load($relacoes), $user, $naoLidas),
            'filtros' => ['area' => $area, 'resolvidos' => $resolvidos],
            'pessoas' => fn () => $this->pessoas($user),
            'todas_areas' => fn () => Areas::lista(),
            'minhas_areas' => fn () => $this->comunicacao->areasDe($user),
            'periodo' => $periodo,
            'periodos' => fn () => Periodos::lista(),
            'resultados' => fn () => $this->resultados->disponiveis($periodo, $this->comunicacao->areasDe($user)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['tipo' => ['required', Rule::in([ConversaInterna::AREA, ConversaInterna::DIRETA])]]);

        if ($request->input('tipo') === ConversaInterna::DIRETA) {
            $dados = $request->validate(['user_id' => ['required', 'integer', Rule::in($this->pessoas($user, idsApenas: true))]]);
            $conversa = $this->comunicacao->direta($user, User::findOrFail($dados['user_id']));
        } else {
            $dados = $request->validate([
                'area_destino' => ['required', Rule::in(Areas::chaves())],
                'area_origem' => ['nullable', 'different:area_destino', Rule::in($this->comunicacao->areasDe($user))],
                'assunto' => ['required', 'string', 'max:150'],
                ...$this->regrasMensagem(),
            ]);
            $conversa = $this->comunicacao->pedirParaArea(
                $user, $dados['area_destino'], $dados['area_origem'] ?? null, $dados['assunto'],
                $dados['texto'] ?? null, $this->escolhidos($dados, $user),
            );
        }

        return redirect()->route('comunicacao.index', ['conversa' => $conversa->id]);
    }

    public function responder(Request $request, ConversaInterna $conversa): RedirectResponse
    {
        abort_unless($conversa->podeSerLidaPor($request->user()), 404);
        $dados = $request->validate($this->regrasMensagem());

        $this->comunicacao->enviar($conversa, $request->user(), $dados['texto'] ?? null, $this->escolhidos($dados, $request->user()));

        return back();
    }

    /** Marca o pedido como resolvido ou o reabre. */
    public function atualizar(Request $request, ConversaInterna $conversa): RedirectResponse
    {
        abort_unless($conversa->podeSerLidaPor($request->user()), 404);
        abort_unless($this->comunicacao->podeResolver($conversa, $request->user()), 403);
        $dados = $request->validate(['resolvida' => ['required', 'boolean']]);

        $conversa->update(['resolvida_em' => $dados['resolvida'] ? now() : null]);

        return back();
    }

    /** @return array<string, mixed> */
    private function regrasMensagem(): array
    {
        return [
            'texto' => ['nullable', 'required_without:resultados', 'string', 'max:5000'],
            'resultados' => ['nullable', 'array', 'max:'.self::MAX_RESULTADOS],
            'resultados.*' => ['string', 'max:100'],
            'periodo' => ['nullable', 'required_with:resultados', Rule::in(array_keys(Periodos::ROTULOS))],
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return list<array<string, mixed>>
     */
    private function escolhidos(array $dados, User $user): array
    {
        if (empty($dados['resultados'])) {
            return [];
        }

        $resultados = $this->resultados->escolher($dados['resultados'], $dados['periodo'], $this->comunicacao->areasDe($user));

        if (count($resultados) !== count(array_unique($dados['resultados']))) {
            throw ValidationException::withMessages(['resultados' => 'Um dos resultados não está mais disponível. Escolha de novo.']);
        }

        return $resultados;
    }

    /** @return list<mixed> as outras pessoas da equipe */
    private function pessoas(User $user, bool $idsApenas = false): array
    {
        $pessoas = User::where('ativo', true)->where('id', '!=', $user->id)->orderBy('name')->get();

        return $idsApenas ? $pessoas->modelKeys() : $pessoas->map(fn (User $p) => ['id' => $p->id, 'nome' => $p->name])->all();
    }

    /**
     * @param  array<int, int>  $naoLidas
     * @return array<string, mixed>
     */
    private function resumo(ConversaInterna $c, User $user, array $naoLidas): array
    {
        $ultima = $c->ultimaMensagem;
        $outra = $c->tipo === ConversaInterna::DIRETA ? $c->participantes->firstWhere('user_id', '!=', $user->id) : null;

        return [
            'id' => $c->id,
            'tipo' => $c->tipo,
            'titulo' => $c->tipo === ConversaInterna::DIRETA ? ($outra?->user?->name ?? 'Pessoa removida') : $c->assunto,
            'origem' => $c->area_origem ? Areas::rotulo($c->area_origem) : ($c->tipo === ConversaInterna::AREA ? $c->criador?->name : null),
            'destino' => $c->area_destino ? Areas::rotulo($c->area_destino) : null,
            'resolvida' => $c->resolvida_em !== null,
            'nao_lidas' => $naoLidas[$c->id] ?? 0,
            'ultima' => $ultima ? [
                'autor' => $ultima->user_id === $user->id ? 'Você' : $this->autor($ultima),
                'texto' => $ultima->texto ? mb_strimwidth($ultima->texto, 0, 100, '…') : 'Compartilhou resultados',
                'em' => $ultima->created_at->toIso8601String(),
            ] : null,
        ];
    }

    /**
     * @param  array<int, int>  $naoLidas
     * @return array<string, mixed>
     */
    private function detalhe(ConversaInterna $c, User $user, array $naoLidas): array
    {
        return [
            ...$this->resumo($c, $user, $naoLidas),
            'pode_resolver' => $this->comunicacao->podeResolver($c, $user),
            'mensagens' => $c->mensagens()->with('autor:id,name')->latest('id')->limit(200)->get()->reverse()->values()->map(fn (MensagemInterna $m) => [
                'id' => $m->id,
                'minha' => $m->user_id === $user->id,
                'autor' => $this->autor($m),
                'texto' => $m->texto,
                'resultados' => $m->resultados ?? [],
                'em' => $m->created_at->toIso8601String(),
            ])->all(),
        ];
    }

    private function autor(MensagemInterna $mensagem): string
    {
        return $mensagem->automatica ? 'Sistema' : ($mensagem->autor?->name ?? 'Pessoa removida');
    }
}
