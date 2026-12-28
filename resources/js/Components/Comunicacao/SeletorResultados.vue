<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { formatar } from '@/Components/Gestao/formato';

/** Escolha dos resultados que vão na mensagem, por área e período. */
const props = defineProps({
    resultados: Array,
    periodo: String,
    periodos: Array,
    maximo: { type: Number, default: 12 },
});

const escolhidos = defineModel({ type: Array, required: true });

const porArea = computed(() => Object.values(props.resultados.reduce((grupos, r) => {
    (grupos[r.area] ??= { area: r.area, rotulo: r.area_rotulo, itens: [] }).itens.push(r);
    return grupos;
}, {})));

function trocarPeriodo(periodo) {
    router.reload({ data: { periodo }, only: ['resultados', 'periodo'], onSuccess: () => { escolhidos.value = []; } });
}
</script>

<template>
    <div class="border border-gray-200 rounded-md bg-gray-50 p-3 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-medium text-gray-700">Escolha os resultados ({{ escolhidos.length }} de {{ maximo }})</p>
            <select :value="periodo" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm" aria-label="Período dos resultados" @change="trocarPeriodo($event.target.value)">
                <option v-for="p in periodos" :key="p.chave" :value="p.chave">{{ p.rotulo }}</option>
            </select>
        </div>
        <div class="max-h-56 overflow-y-auto space-y-3">
            <fieldset v-for="g in porArea" :key="g.area">
                <legend class="text-xs font-semibold text-gray-500 uppercase">{{ g.rotulo }}</legend>
                <label v-for="r in g.itens" :key="r.chave" class="flex items-center gap-2 py-1 text-sm text-gray-700">
                    <input v-model="escolhidos" type="checkbox" :value="`${r.area}.${r.chave}`" class="rounded border-gray-300 text-indigo-600"
                           :disabled="escolhidos.length >= maximo && !escolhidos.includes(`${r.area}.${r.chave}`)">
                    <span class="flex-1">{{ r.rotulo }}</span>
                    <span class="font-medium tabular-nums">{{ formatar(r.valor, r.formato) }}</span>
                </label>
            </fieldset>
            <p v-if="!porArea.length" class="text-sm text-gray-500">Ainda não há dados do site neste período.</p>
        </div>
    </div>
</template>
