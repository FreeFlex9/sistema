<script setup>
import { computed } from 'vue';
import { formatar } from './formato';

const props = defineProps({
    titulo: String,
    formato: String,
    itens: { type: Array, default: () => [] },
});

const maximo = computed(() => Math.max(1, ...props.itens.map((i) => Number(i.valor) || 0)));
</script>

<template>
    <div class="bg-white rounded-lg shadow p-4">
        <h4 class="text-sm font-medium text-gray-800">{{ titulo }}</h4>
        <p v-if="!itens.length" class="text-sm text-gray-400 mt-2">Sem dados no período.</p>
        <ol v-else class="mt-3 space-y-2">
            <li v-for="item in itens" :key="item.nome" class="text-sm">
                <div class="flex justify-between gap-2">
                    <span class="truncate text-gray-700">{{ item.nome }}</span>
                    <span class="tabular-nums text-gray-900">{{ formatar(item.valor, formato) }}</span>
                </div>
                <div class="mt-1 h-1.5 bg-gray-100 rounded-full overflow-hidden" aria-hidden="true">
                    <div class="h-full bg-[#257de0] rounded-full" :style="{ width: `${(Number(item.valor) / maximo) * 100}%` }" />
                </div>
            </li>
        </ol>
    </div>
</template>
