<?php

use App\Models\User;
use App\Services\Atendimento\SuporteSiteService;
use App\Services\Comunicacao\ComunicacaoService;
use App\Services\Comunicacao\ResultadosService;
use App\Services\Site\SincronizacaoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('site:sincronizar', function (SincronizacaoService $servico) {
    $registro = $servico->sincronizar('comando');

    if ($registro->sucesso) {
        $this->info('Dados do site atualizados.');

        return 0;
    }

    $this->error('Falha ao buscar os dados do site: '.$registro->erro);

    return 1;
})->purpose('Busca na API de gestão do site os indicadores de todas as áreas');

Artisan::command('usuario:criar {email} {nome} {--admin : Acesso total e à tela Usuários}', function (string $email, string $nome) {
    $senha = (string) $this->secret('Senha (mínimo 8 caracteres)');

    $validacao = Validator::make(['email' => $email, 'senha' => $senha], [
        'email' => ['required', 'email', 'unique:users,email'],
        'senha' => ['required', 'string', 'min:8'],
    ]);

    if ($validacao->fails()) {
        $this->error($validacao->errors()->first());

        return 1;
    }

    (new User)->forceFill(['name' => $nome, 'email' => $email, 'password' => Hash::make($senha), 'email_verified_at' => now(), 'admin' => (bool) $this->option('admin')])->save();
    $this->info("Usuário {$email} criado.");

    return 0;
})->purpose('Cria um usuário de acesso ao sistema de gestão (sem --admin, as áreas são liberadas na tela Usuários)');

// Exige o cron do Laravel: * * * * * php artisan schedule:run
Schedule::call(fn (SincronizacaoService $servico) => $servico->sincronizar('agendada'))
    ->name('site:sincronizar')->hourly()->withoutOverlapping();

Artisan::command('atendimento:sincronizar-site', function (SuporteSiteService $suporte) {
    $this->info($suporte->sincronizar().' mensagens novas do Suporte do site e do app.');
})->purpose('Traz para a caixa de atendimento as conversas de Suporte do site e do app');

Schedule::command('atendimento:sincronizar-site')->everyMinute()->withoutOverlapping()->when(fn () => config('freeflex.url') && config('freeflex.token'));

Artisan::command('comunicacao:resumo-semanal', function (ComunicacaoService $comunicacao, ResultadosService $resultados) {
    $destaques = array_values(array_filter($resultados->disponiveis('7d'), fn (array $r) => $r['destaque']));

    if ($destaques === []) {
        $this->warn('Sem dados do site para o resumo da semana.');

        return;
    }

    $comunicacao->enviar($comunicacao->geral(), null, 'Resultados da semana de cada área, comparados com os 7 dias anteriores.', $destaques);
    $this->info('Resumo da semana publicado.');
})->purpose('Publica no mural da Comunicação os destaques da semana de todas as áreas');

Schedule::command('comunicacao:resumo-semanal')->weeklyOn(1, '8:00')->timezone(config('freeflex.fuso'))->withoutOverlapping();
