<?php

namespace App\Services\Site;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Cliente da API de gestão do site (GET /api/gestao/v1/...), autenticado pela chave do sistema. */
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

    /** @param  array<string, string>  $consulta */
    private function get(string $caminho, array $consulta = []): array
    {
        try {
            $resposta = $this->http()->get('/api/gestao/v1'.$caminho, $consulta);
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
            404 => 'O site ainda não tem a API de gestão (atualize o site).',
            default => 'O site respondeu com erro '.$resposta->status().'.',
        };
    }
}
