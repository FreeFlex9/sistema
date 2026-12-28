<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import SeletorPeriodo from '@/Components/Gestao/SeletorPeriodo.vue';
import Variacao from '@/Components/Gestao/Variacao.vue';
import GraficoBarras from '@/Components/Gestao/GraficoBarras.vue';
import Ranking from '@/Components/Gestao/Ranking.vue';
import Sparkline from '@/Components/Gestao/Sparkline.vue';
import FormEstrategia from '@/Components/Gestao/FormEstrategia.vue';
import AtualizarAgora from '@/Components/Gestao/AtualizarAgora.vue';
import Lancamentos from '@/Components/Gestao/Lancamentos.vue';
import NumerosDoMes from '@/Components/Gestao/NumerosDoMes.vue';
import ListaEstrategias from '@/Components/Gestao/ListaEstrategias.vue';
import { dataBr, dataHora, formatar } from '@/Components/Gestao/formato';

const props = defineProps({
    area: Object,
    relatorio: Object,
    buscada_em: String,
    metas: Array,
    numeros: Object,
    lancamentos: Object,
    estrategias: Array,
    periodo: String,
    periodos: Array,
    status_estrategia: Object,
});

const indicadores = computed(() => props.relatorio?.indicadores ?? []);
const metaDe = (chave) => props.metas.find((m) => m.indicador === chave);

const formMeta = useForm({ area: props.area.chave, indicador: '', valor_alvo: '' });
const metaAberta = ref(false);
const rotuloMeta = computed(() => indicadores.value.find((i) => i.chave === formMeta.indicador)?.rotulo ?? '');

function abrirMeta(indicador) {
    formMeta.clearErrors();
    formMeta.indicador = indicador.chave;
    formMeta.valor_alvo = metaDe(indicador.chave)?.valor_alvo ?? '';
    metaAberta.value = true;
}

function salvarMeta() {
    formMeta.post(route('metas.store'), { preserveScroll: true, onSuccess: () => { metaAberta.value = false; } });
}

function removerMeta(meta) {
    router.delete(route('metas.destroy', meta.id), { preserveScroll: true });
}

const estrategiaAberta = ref(false);
const estrategiaEditada = ref(null);

function abrirEstrategia(e = null) {
    estrategiaEditada.value = e;
    estrategiaAberta.value = true;
}
</script>

<template>
    <AppLayout :title="area.rotulo">
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ area.rotulo }}</h2>
                    <p class="text-sm text-gray-500 mt-1">{{ area.descricao }}</p>
                </div>
                <SeletorPeriodo :periodo="periodo" :periodos="periodos" />
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-gray-500 px-4 sm:px-0">
                    <span v-if="relatorio">
                        {{ dataBr(relatorio.periodo.de) }} a {{ dataBr(relatorio.periodo.ate) }}, comparado com
                        {{ dataBr(relatorio.periodo_anterior.de) }} a {{ dataBr(relatorio.periodo_anterior.ate) }}.
                        Dados do site de {{ dataHora(buscada_em) }}.
                    </span>
                    <span v-else>Ainda não há dados do site para este período.</span>
                    <AtualizarAgora />
                </div>

                <Lancamentos v-if="lancamentos" :lancamentos="lancamentos" :periodo="periodo" />
                <NumerosDoMes v-if="numeros" :area="area.chave" :numeros="numeros" />

                <template v-if="relatorio">
                    <!-- Indicadores do período -->
                    <section>
                        <h3 class="text-lg font-medium text-gray-900 px-4 sm:px-0">Indicadores do período</h3>
                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div v-for="i in indicadores" :key="i.chave" class="bg-white rounded-lg shadow p-4 flex flex-col">
                                <p class="text-sm text-gray-600">{{ i.rotulo }}</p>
                                <p class="text-2xl font-semibold text-gray-900 mt-1 tabular-nums">{{ formatar(i.valor, i.formato) }}</p>
                                <Variacao :variacao="i.variacao" :anterior="i.anterior" :formato="i.formato" />
                                <div class="mt-auto pt-3 flex items-center justify-between text-xs">
                                    <span v-if="metaDe(i.chave)" class="text-gray-600">
                                        Meta do mês: {{ formatar(metaDe(i.chave).valor_alvo, i.formato) }}
                                    </span>
                                    <span v-else />
                                    <button type="button" class="text-indigo-600 hover:underline" @click="abrirMeta(i)">
                                        {{ metaDe(i.chave) ? 'Mudar meta' : 'Definir meta' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Metas do mês -->
                    <section v-if="metas.length">
                        <h3 class="text-lg font-medium text-gray-900 px-4 sm:px-0">Metas do mês</h3>
                        <p class="text-sm text-gray-500 px-4 sm:px-0">Comparadas com o resultado de "Este mês", qualquer que seja o período escolhido acima.</p>
                        <div class="mt-3 bg-white rounded-lg shadow divide-y divide-gray-100">
                            <div v-for="m in metas" :key="m.id" class="p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="sm:w-1/3">
                                    <p class="text-sm font-medium text-gray-800">{{ m.rotulo }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ formatar(m.valor, m.formato) }} de {{ formatar(m.valor_alvo, m.formato) }}
                                        <span v-if="m.melhor === 'menor'">(quanto menor, melhor)</span>
                                    </p>
                                </div>
                                <div class="flex-1">
                                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden" role="progressbar" :aria-valuenow="m.progresso ?? 0" aria-valuemin="0" aria-valuemax="100" :aria-label="m.rotulo">
                                        <div class="h-full rounded-full" :class="m.atingida ? 'bg-concluido' : 'bg-grafico'" :style="{ width: `${m.progresso ?? 0}%` }" />
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 text-xs">
                                    <span v-if="m.atingida === true" class="text-positivo font-medium">✓ Atingida</span>
                                    <span v-else-if="m.atingida === false" class="text-gray-600">{{ m.progresso }}% da meta</span>
                                    <span v-else class="text-gray-400">sem dado</span>
                                    <button type="button" class="text-red-600 hover:underline" @click="removerMeta(m)">Remover</button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Situação agora -->
                    <section v-if="relatorio.situacao.length">
                        <h3 class="text-lg font-medium text-gray-900 px-4 sm:px-0">Situação agora</h3>
                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div v-for="s in relatorio.situacao" :key="s.chave" class="bg-white rounded-lg shadow p-4 flex items-end justify-between gap-2">
                                <div>
                                    <p class="text-sm text-gray-600">{{ s.rotulo }}</p>
                                    <p class="text-xl font-semibold text-gray-900 mt-1 tabular-nums">{{ formatar(s.valor, s.formato) }}</p>
                                </div>
                                <Sparkline :pontos="s.historico" :formato="s.formato" :rotulo="s.rotulo" />
                            </div>
                        </div>
                    </section>

                    <!-- Evolução e rankings -->
                    <section v-if="relatorio.series.length || relatorio.rankings.length">
                        <h3 class="text-lg font-medium text-gray-900 px-4 sm:px-0">Evolução no período</h3>
                        <div class="mt-3 grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <GraficoBarras v-for="s in relatorio.series" :key="s.chave" :titulo="s.rotulo" :formato="s.formato" :pontos="s.pontos" />
                            <Ranking v-for="r in relatorio.rankings" :key="r.chave" :titulo="r.rotulo" :formato="r.formato" :itens="r.itens" />
                        </div>
                    </section>
                </template>

                <!-- Estratégias da área -->
                <section>
                    <div class="flex items-center justify-between px-4 sm:px-0">
                        <h3 class="text-lg font-medium text-gray-900">Estratégias de {{ area.rotulo }}</h3>
                        <PrimaryButton type="button" @click="abrirEstrategia()">Nova estratégia</PrimaryButton>
                    </div>
                    <ListaEstrategias class="mt-3" :estrategias="estrategias" :indicadores="indicadores" @editar="abrirEstrategia" />
                </section>
            </div>
        </div>

        <DialogModal :show="metaAberta" max-width="md" @close="metaAberta = false">
            <template #title>Meta do mês</template>
            <template #content>
                <form @submit.prevent="salvarMeta">
                    <p class="text-gray-700">{{ rotuloMeta }}</p>
                    <InputLabel for="valor_alvo" value="Valor da meta" class="mt-4" />
                    <input id="valor_alvo" v-model="formMeta.valor_alvo" type="number" min="0" step="any" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    <InputError :message="formMeta.errors.valor_alvo || formMeta.errors.indicador" class="mt-1" />
                </form>
            </template>
            <template #footer>
                <SecondaryButton @click="metaAberta = false">Cancelar</SecondaryButton>
                <PrimaryButton class="ms-3" :disabled="formMeta.processing" @click="salvarMeta">Salvar</PrimaryButton>
            </template>
        </DialogModal>

        <FormEstrategia
            :show="estrategiaAberta"
            :estrategia="estrategiaEditada"
            :area="area.chave"
            area-fixa
            :indicadores="indicadores"
            :status-estrategia="status_estrategia"
            @close="estrategiaAberta = false"
        />
    </AppLayout>
</template>
