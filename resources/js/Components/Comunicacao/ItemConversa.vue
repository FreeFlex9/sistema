<script setup>
import { dataHora } from '@/Components/Gestao/formato';

defineProps({ conversa: Object, ativa: Boolean });
defineEmits(['abrir']);
</script>

<template>
    <button type="button" class="block w-full text-start px-3 py-3 hover:bg-gray-50" :class="{ 'bg-indigo-50': ativa }" @click="$emit('abrir', conversa.id)">
        <span class="flex items-center justify-between gap-2">
            <span class="font-medium text-gray-900 truncate">{{ conversa.titulo }}</span>
            <span v-if="conversa.nao_lidas" class="shrink-0 bg-indigo-600 text-white text-xs rounded-full px-2" :aria-label="`${conversa.nao_lidas} não lidas`">{{ conversa.nao_lidas }}</span>
        </span>
        <span v-if="conversa.destino" class="block text-xs text-gray-500 mt-0.5">{{ conversa.origem }} → {{ conversa.destino }}</span>
        <span v-if="conversa.ultima" class="flex items-center gap-2 mt-1">
            <span class="text-sm text-gray-600 truncate flex-1">{{ conversa.ultima.autor }}: {{ conversa.ultima.texto }}</span>
            <span class="text-xs text-gray-400 shrink-0">{{ dataHora(conversa.ultima.em) }}</span>
        </span>
    </button>
</template>
