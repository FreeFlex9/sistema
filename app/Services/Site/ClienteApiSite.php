<?php

namespace App\Services\Site;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Cliente da API de gestão do site (/api/gestao/v1/...), autenticado pela chave do sistema. */
class ClienteApiSite
{
    /** @return array<string, mixed> áreas e indicadores do site (sem valores) */
    public function areas(): array
    {
        return $this->get('/areas');
    }

    /** @return array{gerado_em: string, areas: list<array<string, mixed>>} */
    public function resumo(string $de, string $ate): array
    {
        return $this->get('/resumo', ['de' => $de, 'ate' => $ate]);
    }

    /**
     * Mensagens das conversas de Suporte do site e do app com id maior que $apos.
     *
     * @return array{mensagens: list<array<string, mixed>>, ultimo_id: int, tem_mais: bool}
     */
    public function mensagensAtendimento(int $apos, int $limite): array
    {
        return $this->get('/atendimento/mensagens', ['apos' => $apos, 'limite' => $limite]);
    }

    /**
     * Responde como "Suporte FreeFlex" na conversa de Suporte da pessoa (geral ou da demanda).
     *
     * @return array{id: int, texto: string, enviada_em: string}
     */
    public function responderAtendimento(string $tipo, int $id, ?int $demandaId, string $texto): array
    {
        return $this->enviar('post', '/atendimento/mensagens', ['tipo' => $tipo, 'id' => $id, 'demanda_id' => $demandaId, 'texto' => $texto]);
    }

    public function marcarAtendimentoLido(string $tipo, int $id, ?int $demandaId): void
    {
        $this->enviar('post', '/atendimento/lidas', ['tipo' => $tipo, 'id' => $id, 'demanda_id' => $demandaId]);
    }

    /** @param  array<string, mixed>  $consulta */
    private function get(string $caminho, array $consulta = []): array
    {
        return $this->enviar('get', $caminho, $consulta);
    }

    /** @param  array<string, mixed>  $dados */
    private function enviar(string $metodo, string $caminho, array $dados = []): array
    {
        try {
            $resposta = $this->http()->{$metodo}('/api/gestao/v1'.$caminho, $dados);
        } catch (ConnectionException $e) {
            throw new SiteIndisponivelException('Não foi possível conectar ao site: '.$e->getMessage(), previous: $e);
        }

        if (! $resposta->successful()) {
            throw new SiteIndisponivelException(self::mensagemErro($resposta));
        }

        $dados = $resposta->json();

        if (! is_array($dados)) {
            throw new SiteIndisponivelException('O site respondeu algo que não é JSON.');
        }

        return $dados;
    }

    private function http(): PendingRequest
    {
        $url = (string) config('freeflex.url');
        $token = (string) config('freeflex.token');

        if ($url === '' || $token === '') {
            throw new SiteIndisponivelException('Configure FREEFLEX_API_URL e FREEFLEX_API_TOKEN no .env do sistema.');
        }

        return Http::baseUrl($url)->withToken($token)->acceptJson()->timeout((int) config('freeflex.timeout'))->retry(2, 500, fn (\Throwable $e) => $e instanceof ConnectionException, throw: false);
    }

    private static function mensagemErro(Response $resposta): string
    {
        return match ($resposta->status()) {
            401 => 'O site recusou a chave (FREEFLEX_API_TOKEN diferente da GESTAO_API_TOKEN do site).',
            503 => 'A API de gestão está desligada no site (falta GESTAO_API_TOKEN no .env do site).',
            404 => 'O site não achou o que foi pedido (ou ainda não tem esta parte da API de gestão: atualize o site).',
            422 => 'O site recusou os dados: '.($resposta->json('message') ?? 'dados inválidos').'.',
            default => 'O site respondeu com erro '.$resposta->status().'.',
        };
    }
}
