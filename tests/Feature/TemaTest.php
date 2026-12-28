<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_comeca_no_claro_e_a_pessoa_troca_para_o_escuro(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $outro = User::factory()->create();

        $this->actingAs($user->fresh())->get('/user/profile')->assertOk()->assertDontSee('class="dark"', false);

        $this->put('/perfil/tema', ['tema' => 'escuro'])->assertRedirect();

        $this->assertSame('escuro', $user->fresh()->tema);
        $this->assertSame('claro', $outro->fresh()->tema);
        $this->get('/user/profile')
            ->assertSee('class="dark"', false)
            ->assertInertia(fn ($page) => $page->where('auth.user.tema', 'escuro'));
    }

    public function test_recusa_tema_desconhecido_e_quem_nao_entrou(): void
    {
        $this->put('/perfil/tema', ['tema' => 'escuro'])->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->put('/perfil/tema', ['tema' => 'azul'])->assertSessionHasErrors('tema');
        $this->assertSame('claro', $user->fresh()->tema);
    }
}
