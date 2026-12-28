<script setup>
import { computed } from 'vue';
import Variacao from '@/Components/Gestao/Variacao.vue';
import { dataHora, formatar } from '@/Components/Gestao/formato';

/** Resultados enviados numa mensagem, com os valores da hora do envio. */
const props = defineProps({ resultados: Array });

const porArea = computed(() => Object.values(props.resultados.reduce((grupos, r) => {
    (grupos[r.area] ??= { area: r.area, rotulo: r.area_rotulo, itens: [] }).itens.push(r);
    return grupos;
}, {})));
</script>

<template>
    <div class="bg-white text-gray-900 border border-gray-200 rounded-md p-3 space-y-3">
        <div v-for="g in porArea" :key="g.area">
            <p class="text-xs font-semibold text-gray-500 uppercase">{{ g.rotulo }}</p>
            <div class="mt-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div v-for="r in g.itens" :key="r.chave">
                    <p class="text-xs text-gray-600">{{ r.rotulo }}</p>
                    <p class="text-lg font-semibold tabular-nums">{{ formatar(r.valor, r.formato) }}</p>
                    <Variacao :variacao="r.variacao" :anterior="r.anterior" :formato="r.formato" />
                </div>
            </div>
        </div>
        <p class="text-[11px] text-gray-500">{{ resultados[0].periodo_rotulo }} · dados de {{ dataHora(resultados[0].buscada_em) }}</p>
    </div>
</template>
