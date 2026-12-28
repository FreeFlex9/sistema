<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permissões por área. Antes todo usuário tinha acesso total: o primeiro usuário cadastrado vira o
     * administrador e os demais ficam sem áreas até ele escolher na tela Usuários.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('admin')->default(false);
            $table->json('areas')->nullable();
            $table->boolean('ativo')->default(true);
        });

        $primeiro = DB::table('users')->min('id');

        if ($primeiro !== null) {
            DB::table('users')->where('id', $primeiro)->update(['admin' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['admin', 'areas', 'ativo']);
        });
    }
};
