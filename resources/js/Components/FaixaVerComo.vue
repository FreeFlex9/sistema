<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const saindo = ref(false);

function voltar() {
    router.delete(route('ver-como.encerrar'), {
        onStart: () => { saindo.value = true; },
        onFinish: () => { saindo.value = false; },
    });
}
</script>

<template>
    <div v-if="$page.props.ver_como" class="sticky top-0 z-40 bg-amber-100 text-amber-900 border-b border-amber-300" role="status">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm">
            <div class="min-w-0">
                <p>Você está vendo o sistema como <strong class="font-semibold">{{ $page.props.ver_como.nome }}</strong>. É só para olhar: nada é alterado, enviado nem marcado como lido.</p>
                <p v-if="$page.props.errors.ver_como" class="font-semibold text-negativo" role="alert">{{ $page.props.errors.ver_como }}</p>
            </div>
            <button type="button" class="font-semibold underline hover:no-underline disabled:opacity-50" :disabled="saindo" @click="voltar">Voltar para a minha conta</button>
        </div>
    </div>
</template>
