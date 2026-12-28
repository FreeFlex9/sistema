<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Areas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Tela Usuários, só do administrador: quem acessa o sistema e quais áreas cada pessoa vê. */
class UsuarioController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Usuarios/Lista', [
            'usuarios' => User::orderByDesc('admin')->orderByDesc('ativo')->orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id,
                'nome' => $u->name,
                'email' => $u->email,
                'admin' => $u->admin,
                'ativo' => $u->ativo,
                'areas' => $u->areasPermitidas(),
            ])->all(),
            'todas_areas' => Areas::lista(),
        ]);
    }

    /** Cria o usuário sem senha conhecida: a pessoa cria a dela pelo link que o administrador envia. */
    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);

        $usuario = new User;
        $usuario->forceFill([
            ...$dados,
            'password' => Hash::make(Str::random(40)),
            'email_verified_at' => now(),
        ])->save();

        return $this->comLinkDeSenha($usuario, 'Usuário criado.');
    }

    /** O administrador tem sempre acesso total: nele só mudam o nome e o e-mail. */
    public function update(Request $request, User $usuario): RedirectResponse
    {
        $dados = $this->validar($request, $usuario);

        if ($usuario->admin) {
            unset($dados['areas'], $dados['ativo']);
        }

        $usuario->forceFill($dados)->save();

        return back()->with('flash.banner', 'Usuário atualizado.');
    }

    public function linkSenha(User $usuario): RedirectResponse
    {
        if (! $usuario->ativo) {
            throw ValidationException::withMessages(['ativo' => 'Reative o usuário antes de gerar o link.']);
        }

        return $this->comLinkDeSenha($usuario, 'Link gerado.');
    }

    private function comLinkDeSenha(User $usuario, string $mensagem): RedirectResponse
    {
        return back()->with('flash', [
            'banner' => $mensagem,
            'bannerStyle' => 'success',
            'link_senha' => route('password.reset', ['token' => Password::createToken($usuario), 'email' => $usuario->email]),
        ]);
    }

    /** @return array{name: string, email: string, areas: list<string>, ativo: bool} */
    private function validar(Request $request, ?User $usuario = null): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario)],
            'areas' => ['present', 'array'],
            'areas.*' => ['string', Rule::in(Areas::chaves())],
            'ativo' => ['required', 'boolean'],
        ], [
            'required' => 'Preencha este campo.',
            'max' => 'Use no máximo :max caracteres.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe um usuário com este e-mail.',
            'areas.*.in' => 'Área inválida.',
        ]);

        return [
            'name' => $dados['nome'],
            'email' => Str::lower($dados['email']),
            'areas' => array_values(array_intersect(Areas::chaves(), $dados['areas'])),
            'ativo' => (bool) $dados['ativo'],
        ];
    }
}
