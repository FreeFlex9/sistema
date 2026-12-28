<script setup>
import { dataBr } from './formato';

defineProps({
    estrategias: { type: Array, default: () => [] },
    indicadores: { type: Array, default: () => [] },
    mostrarArea: { type: Boolean, default: false },
    /** Áreas em que a pessoa pode editar; sem isso, todas. */
    areasEditaveis: { type: Array, default: null },
});

defineEmits(['editar']);

const corStatus = {
    planejada: 'bg-gray-100 text-gray-700',
    em_andamento: 'bg-blue-50 text-blue-800',
    pausada: 'bg-yellow-50 text-yellow-800',
    concluida: 'bg-green-50 text-green-800',
    cancelada: 'bg-gray-100 text-gray-500',
};
</script>

<template>
    <div>
        <p v-if="!estrategias.length" class="bg-white rounded-lg shadow p-4 text-sm text-gray-500">Nenhuma estratégia cadastrada.</p>
        <ul v-else class="bg-white rounded-lg shadow divide-y divide-gray-100">
            <li v-for="e in estrategias" :key="e.id" class="p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900">
                        <span v-if="mostrarArea" class="text-gray-500 font-normal">{{ e.area_rotulo }} · </span>{{ e.titulo }}
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        <span v-if="e.responsavel">{{ e.responsavel }} · </span>
                        <span v-if="e.prazo">Prazo {{ dataBr(e.prazo) }}</span>
                        <span v-if="e.atrasada" class="ms-1 text-[#b42324] font-medium">⚠ Atrasada</span>
                        <span v-if="e.indicador"> · Indicador: {{ indicadores.find((i) => i.chave === e.indicador)?.rotulo ?? e.indicador }}</span>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs px-2 py-0.5 rounded-full" :class="corStatus[e.status]">{{ e.status_rotulo }}</span>
                    <div class="w-24 h-1.5 bg-gray-100 rounded-full overflow-hidden" role="progressbar" :aria-valuenow="e.progresso" aria-valuemin="0" aria-valuemax="100" :aria-label="`Progresso de ${e.titulo}`">
                        <div class="h-full bg-[#257de0] rounded-full" :style="{ width: `${e.progresso}%` }" />
                    </div>
                    <span class="text-xs tabular-nums text-gray-600 w-9 text-right">{{ e.progresso }}%</span>
                    <button v-if="!areasEditaveis || areasEditaveis.includes(e.area)" type="button" class="text-xs text-indigo-600 hover:underline" @click="$emit('editar', e)">Editar</button>
                </div>
            </li>
        </ul>
    </div>
</template>
