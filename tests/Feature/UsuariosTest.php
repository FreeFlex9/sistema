<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_so_o_administrador_acessa_a_tela_e_as_acoes(): void
    {
        $comum = User::factory()->create();
        $this->actingAs($comum);

        $this->get('/usuarios')->assertForbidden();
        $this->post('/usuarios', $this->dados())->assertForbidden();
        $this->put("/usuarios/{$comum->id}", $this->dados())->assertForbidden();
        $this->post("/usuarios/{$this->admin->id}/link-senha")->assertForbidden();
        $this->assertSame(2, User::count());

        $this->actingAs($this->admin)->get('/usuarios')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Usuarios/Lista')->has('usuarios', 2)->where('usuarios.0.admin', true)->has('todas_areas', 8)->etc());
    }

    public function test_usuario_criado_define_a_senha_pelo_link_e_entra_so_nas_suas_areas(): void
    {
        $resposta = $this->actingAs($this->admin)->post('/usuarios', $this->dados(['areas' => ['financeiro', 'comercial']]));
        $resposta->assertSessionHasNoErrors();

        $novo = User::where('email', 'ana@example.com')->sole();
        $this->assertFalse($novo->admin);
        $this->assertSame(['comercial', 'financeiro'], $novo->areasPermitidas());

        $link = session('flash')['link_senha'];
        $token = basename((string) parse_url($link, PHP_URL_PATH));
        $this->post('/logout');
        $this->get($link)->assertOk();
        $this->post('/reset-password', [
            'token' => $token, 'email' => 'ana@example.com', 'password' => 'senha-nova-1', 'password_confirmation' => 'senha-nova-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('senha-nova-1', $novo->fresh()->password));
    }

    public function test_altera_areas_e_desativa(): void
    {
        $usuario = User::factory()->comAreas(['rh'])->create();
        $this->actingAs($this->admin);

        $this->put("/usuarios/{$usuario->id}", $this->dados(['email' => $usuario->email, 'areas' => ['marketing'], 'ativo' => false]))->assertSessionHasNoErrors();

        $usuario->refresh();
        $this->assertSame(['marketing'], $usuario->areasPermitidas());
        $this->assertFalse($usuario->ativo);
        $this->post("/usuarios/{$usuario->id}/link-senha")->assertSessionHasErrors('ativo');
    }

    public function test_o_pedido_nao_consegue_criar_outro_administrador(): void
    {
        $this->actingAs($this->admin)->post('/usuarios', $this->dados(['admin' => true]));

        $this->assertSame(1, User::where('admin', true)->count());
    }

    public function test_administrador_nao_perde_o_proprio_acesso(): void
    {
        $this->actingAs($this->admin);

        $this->put("/usuarios/{$this->admin->id}", $this->dados(['ativo' => false, 'areas' => []]))->assertSessionHasNoErrors();
        $this->delete('/user', ['password' => 'password'])->assertSessionHasErrors('password');

        $this->admin->refresh();
        $this->assertSame('Ana', $this->admin->name);
        $this->assertTrue($this->admin->ativo);
        $this->assertTrue($this->admin->podeVerArea('financeiro'));
    }

    public function test_valida_email_repetido_e_area_inexistente(): void
    {
        $this->actingAs($this->admin)
            ->post('/usuarios', $this->dados(['email' => $this->admin->email, 'areas' => ['vendas']]))
            ->assertSessionHasErrors(['email', 'areas.0']);
    }

    /**
     * @param  array<string, mixed>  $outros
     * @return array<string, mixed>
     */
    private function dados(array $outros = []): array
    {
        return ['nome' => 'Ana', 'email' => 'ana@example.com', 'areas' => ['rh'], 'ativo' => true, ...$outros];
    }
}
