<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const buscando = ref(false);

function atualizar() {
    router.post(route('sincronizar'), {}, {
        preserveScroll: true,
        onStart: () => { buscando.value = true; },
        onFinish: () => { buscando.value = false; },
    });
}
</script>

<template>
    <button
        type="button"
        class="inline-flex items-center gap-2 px-3 py-1.5 text-sm rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 disabled:opacity-50"
        :disabled="buscando"
        @click="atualizar"
    >
        {{ buscando ? 'Buscando no site…' : 'Atualizar agora' }}
    </button>
</template>
