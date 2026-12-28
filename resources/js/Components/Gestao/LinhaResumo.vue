<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatar } from './formato';

/** Uma linha do resumão: "Instagram cresceu 4,2%". `area` só vem nos números digitados, para levar a quem preenche. */
const props = defineProps({
    item: { type: Object, required: true },
    area: String,
});

const semNumero = computed(() => props.area && props.item.valor === null);

const rotulo = computed(() => {
    const i = props.item;
    const nome = i.chave === 'lucro' && i.valor < 0 ? 'Prejuízo' : i.rotulo;

    return i.mes ? `${nome} em ${i.mes}` : nome;
});

const valor = computed(() => formatar(props.item.chave === 'lucro' ? Math.abs(props.item.valor) : props.item.valor, props.item.formato));

const mudanca = computed(() => {
    const { variacao: v, formato, mes_anterior: mesAnterior } = props.item;
    if (!v) {
        return null;
    }

    if (v.diferenca === 0) {
        return mesAnterior ? `igual a ${mesAnterior}` : 'igual ao período anterior';
    }

    const quanto = v.percentual !== null && formato !== 'percentual'
        ? `${Math.abs(v.percentual).toLocaleString('pt-BR')}%`
        : `${formatar(Math.abs(v.diferenca), formato === 'percentual' ? 'numero' : formato)}${formato === 'percentual' ? ' p.p.' : ''}`;

    return `${v.diferenca > 0 ? '▲ cresceu' : '▼ caiu'} ${quanto}`;
});

const comparacao = computed(() => `${props.item.mes_anterior ? `Em ${props.item.mes_anterior}` : 'Período anterior'}: ${formatar(props.item.anterior, props.item.formato)}`);

const cor = computed(() => ({
    bom: 'text-[#006c10]',
    ruim: 'text-[#b42324]',
    neutro: 'text-gray-500',
}[props.item.variacao?.sentido ?? 'neutro']));
</script>

<template>
    <li class="flex items-start justify-between gap-4">
        <span class="text-sm text-gray-600">{{ rotulo }}</span>
        <span v-if="semNumero" class="text-sm text-gray-500 text-right">
            ainda não informado
            <Link v-if="$page.props.permissoes.areas.includes(area)" :href="route('areas.show', area)" class="text-indigo-600 hover:underline whitespace-nowrap">Informar</Link>
        </span>
        <span v-else class="text-right shrink-0">
            <span class="block text-base font-semibold text-gray-900 tabular-nums">{{ valor }}</span>
            <span v-if="mudanca" class="block text-xs font-medium" :class="cor">{{ mudanca }}</span>
            <span v-if="mudanca" class="block text-xs text-gray-500">{{ comparacao }}</span>
            <span v-else class="block text-xs text-gray-500">sem comparação</span>
        </span>
    </li>
</template>
