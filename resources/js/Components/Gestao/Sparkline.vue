<script setup>
import { computed } from 'vue';
import { dataBr, formatar } from './formato';

/** Evolução diária de um item da situação (uma linha de 2px, sem eixo). */
const props = defineProps({
    pontos: { type: Array, default: () => [] },
    formato: String,
    rotulo: String,
});

const w = 120;
const h = 28;

const linha = computed(() => {
    const valores = props.pontos.map((p) => Number(p.valor) || 0);
    const min = Math.min(...valores);
    const max = Math.max(...valores);
    const faixa = max - min || 1;

    return props.pontos.map((p, i) => {
        const x = props.pontos.length === 1 ? w / 2 : (i / (props.pontos.length - 1)) * (w - 4) + 2;
        const y = h - 3 - ((Number(p.valor) - min) / faixa) * (h - 6);

        return `${x.toFixed(1)},${y.toFixed(1)}`;
    }).join(' ');
});

const descricao = computed(() => {
    if (props.pontos.length < 2) {
        return '';
    }
    const primeiro = props.pontos[0];

    return `${props.rotulo}: ${formatar(primeiro.valor, props.formato)} em ${dataBr(primeiro.data)}`;
});
</script>

<template>
    <svg v-if="pontos.length > 1" :viewBox="`0 0 ${w} ${h}`" class="w-28 h-7" role="img" :aria-label="`${descricao}, hoje ${formatar(pontos[pontos.length - 1].valor, formato)}`">
        <title>{{ descricao }}</title>
        <polyline :points="linha" fill="none" class="stroke-grafico" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
    </svg>
</template>
