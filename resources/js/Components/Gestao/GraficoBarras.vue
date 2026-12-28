<script setup>
import { computed, ref } from 'vue';
import { diaCurto, formatar, dataBr } from './formato';

/** Colunas diárias de uma série (uma cor, sem legenda), com dica ao passar o mouse e tabela. */
const props = defineProps({
    titulo: String,
    formato: { type: String, default: 'numero' },
    pontos: { type: Array, default: () => [] },
    altura: { type: Number, default: 160 },
});

const largura = 640;
const margem = { topo: 12, base: 22, esquerda: 4, direita: 4 };
const ativo = ref(null);
const verTabela = ref(false);

const maximo = computed(() => Math.max(1, ...props.pontos.map((p) => Number(p.valor) || 0)));
const total = computed(() => props.pontos.reduce((s, p) => s + (Number(p.valor) || 0), 0));
const passo = computed(() => (largura - margem.esquerda - margem.direita) / Math.max(1, props.pontos.length));
const alturaPlot = computed(() => props.altura - margem.topo - margem.base);

const barras = computed(() => props.pontos.map((p, i) => {
    const valor = Number(p.valor) || 0;
    const h = valor > 0 ? Math.max(2, (valor / maximo.value) * alturaPlot.value) : 0;
    const w = Math.max(1, passo.value - 2);

    return {
        ...p,
        x: margem.esquerda + i * passo.value + 1,
        y: margem.topo + alturaPlot.value - h,
        w,
        h,
        raio: Math.min(4, w / 2, h),
    };
}));

const rotulosEixo = computed(() => {
    const n = props.pontos.length;
    if (n === 0) {
        return [];
    }
    const indices = n <= 7 ? [...Array(n).keys()] : [0, Math.floor((n - 1) / 2), n - 1];

    return indices.map((i) => ({ x: margem.esquerda + i * passo.value + passo.value / 2, texto: diaCurto(props.pontos[i].data) }));
});

/** Coluna com topo arredondado e base reta no eixo. */
function caminho(b) {
    const r = b.raio;
    const base = b.y + b.h;

    return `M${b.x},${base} V${b.y + r} Q${b.x},${b.y} ${b.x + r},${b.y} H${b.x + b.w - r} Q${b.x + b.w},${b.y} ${b.x + b.w},${b.y + r} V${base} Z`;
}
</script>

<template>
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex items-baseline justify-between gap-2">
            <h4 class="text-sm font-medium text-gray-800">{{ titulo }}</h4>
            <button type="button" class="text-xs text-indigo-600 hover:underline" @click="verTabela = !verTabela">
                {{ verTabela ? 'Ver gráfico' : 'Ver tabela' }}
            </button>
        </div>
        <p class="text-xs text-apoio">Total no período: {{ formatar(total, formato) }}</p>

        <div v-if="!verTabela" class="relative mt-2" @mouseleave="ativo = null">
            <svg :viewBox="`0 0 ${largura} ${altura}`" class="w-full" :style="{ height: altura + 'px' }" preserveAspectRatio="none" role="img" :aria-label="`${titulo}: total ${formatar(total, formato)}`">
                <line :x1="margem.esquerda" :x2="largura - margem.direita" :y1="margem.topo" :y2="margem.topo" class="stroke-grade" stroke-width="1" vector-effect="non-scaling-stroke" />
                <line :x1="margem.esquerda" :x2="largura - margem.direita" :y1="margem.topo + alturaPlot" :y2="margem.topo + alturaPlot" class="stroke-eixo" stroke-width="1" vector-effect="non-scaling-stroke" />
                <path v-for="(b, i) in barras" :key="b.data" :d="caminho(b)" :class="ativo === null || ativo === i ? 'fill-grafico' : 'fill-grafico-suave'" />
                <rect
                    v-for="(b, i) in barras"
                    :key="'alvo' + b.data"
                    :x="margem.esquerda + i * passo"
                    :y="0"
                    :width="passo"
                    :height="altura"
                    fill="transparent"
                    @mouseenter="ativo = i"
                />
            </svg>
            <div class="flex justify-between text-[11px] text-apoio -mt-4 px-1 pointer-events-none">
                <span v-for="r in rotulosEixo" :key="r.texto">{{ r.texto }}</span>
            </div>
            <p class="absolute top-0 right-0 text-[11px] text-apoio">máx. {{ formatar(maximo, formato) }}</p>
            <div
                v-if="ativo !== null"
                class="absolute -top-2 pointer-events-none bg-white border border-gray-200 shadow rounded px-2 py-1 text-xs text-gray-900 whitespace-nowrap"
                :style="{ left: `min(calc(${((barras[ativo].x + barras[ativo].w / 2) / largura) * 100}% - 40px), calc(100% - 120px))` }"
            >
                <span class="text-apoio">{{ dataBr(barras[ativo].data) }}</span>
                <strong class="ms-1">{{ formatar(barras[ativo].valor, formato) }}</strong>
            </div>
        </div>

        <div v-else class="mt-2 max-h-56 overflow-y-auto">
            <table class="w-full text-xs">
                <thead><tr class="text-left text-apoio"><th class="py-1">Dia</th><th class="py-1 text-right">Valor</th></tr></thead>
                <tbody>
                    <tr v-for="p in pontos" :key="p.data" class="border-t border-gray-100">
                        <td class="py-1">{{ dataBr(p.data) }}</td>
                        <td class="py-1 text-right tabular-nums">{{ formatar(p.valor, formato) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
