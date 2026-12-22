<script setup>
import { router } from '@inertiajs/vue3';

const props = defineProps({
    periodo: String,
    periodos: Array,
});

function escolher(chave) {
    router.get(window.location.pathname, { periodo: chave }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Período">
        <button
            v-for="p in periodos"
            :key="p.chave"
            type="button"
            class="px-3 py-1.5 text-sm rounded-md border transition"
            :class="p.chave === props.periodo ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
            :aria-pressed="p.chave === props.periodo"
            @click="escolher(p.chave)"
        >
            {{ p.rotulo }}
        </button>
    </div>
</template>
