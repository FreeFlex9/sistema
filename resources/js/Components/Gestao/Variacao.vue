<script setup>
import { computed } from 'vue';
import { formatar } from './formato';

const props = defineProps({
    variacao: Object,
    anterior: [Number, String, null],
    formato: String,
});

const texto = computed(() => {
    const v = props.variacao;
    if (!v) {
        return null;
    }
    if (v.diferenca === 0) {
        return 'igual ao período anterior';
    }
    const sinal = v.diferenca > 0 ? '+' : '−';
    const quanto = v.percentual !== null && props.formato !== 'percentual'
        ? `${sinal}${Math.abs(v.percentual).toLocaleString('pt-BR')}%`
        : `${sinal}${formatar(Math.abs(v.diferenca), props.formato === 'percentual' ? 'numero' : props.formato)}${props.formato === 'percentual' ? ' p.p.' : ''}`;

    return `${quanto} vs. anterior (${formatar(props.anterior, props.formato)})`;
});

const estilo = computed(() => ({
    bom: 'text-[#006c10]',
    ruim: 'text-[#b42324]',
    neutro: 'text-gray-500',
}[props.variacao?.sentido ?? 'neutro']));

const seta = computed(() => {
    const d = props.variacao?.diferenca ?? 0;

    return d > 0 ? '▲' : d < 0 ? '▼' : '•';
});
</script>

<template>
    <p v-if="texto" class="text-xs mt-1" :class="estilo">
        <span aria-hidden="true">{{ seta }}</span>
        {{ texto }}
        <span v-if="variacao.sentido === 'bom'" class="sr-only">(melhorou)</span>
        <span v-else-if="variacao.sentido === 'ruim'" class="sr-only">(piorou)</span>
    </p>
    <p v-else class="text-xs mt-1 text-gray-400">sem comparação</p>
</template>
