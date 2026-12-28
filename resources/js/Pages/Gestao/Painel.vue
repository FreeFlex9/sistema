<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import SeletorPeriodo from '@/Components/Gestao/SeletorPeriodo.vue';
import LinhaResumo from '@/Components/Gestao/LinhaResumo.vue';
import AtualizarAgora from '@/Components/Gestao/AtualizarAgora.vue';
import ListaEstrategias from '@/Components/Gestao/ListaEstrategias.vue';
import { dataHora } from '@/Components/Gestao/formato';

defineProps({
    areas: Array,
    buscada_em: String,
    estrategias: Object,
    metas: Object,
    periodo: String,
    periodos: Array,
    sincronizacao: Object,
});

function editarEstrategia(e) {
    router.visit(route('estrategias.index', { area: e.area }));
}
</script>

<template>
    <AppLayout title="Gestão (GEROT)">
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Gestão (GEROT)</h2>
                    <p class="text-sm text-gray-500 mt-1">Resultado de cada área com os dados do site, metas do mês e estratégias.</p>
                </div>
                <SeletorPeriodo :periodo="periodo" :periodos="periodos" />
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm px-4 sm:px-0">
                    <span v-if="sincronizacao && !sincronizacao.sucesso" class="text-[#b42324]">
                        ⚠ A última busca no site falhou: {{ sincronizacao.erro }}
                    </span>
                    <span v-else-if="buscada_em" class="text-gray-500">Dados do site de {{ dataHora(buscada_em) }}. Atualiza sozinho a cada hora.</span>
                    <span v-else class="text-gray-500">Ainda não há dados do site. Configure a conexão e clique em "Atualizar agora".</span>
                    <AtualizarAgora />
                </div>

                <!-- Resumão: todas as áreas, para todos os usuários -->
                <section>
                    <h3 class="text-lg font-medium text-gray-900 px-4 sm:px-0">Resumão das áreas</h3>
                    <p class="text-sm text-gray-500 px-4 sm:px-0">
                        Como cada área foi no período escolhido. Lucro, ganhos e gastos vêm dos lançamentos do Financeiro, e as redes sociais, do número informado pelo Marketing no mês.
                    </p>
                    <div class="mt-3 grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div v-for="a in areas" :key="a.chave" class="bg-white rounded-lg shadow p-5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">{{ a.rotulo }}</h3>
                                    <p class="text-xs text-gray-500">{{ a.descricao }}</p>
                                </div>
                                <Link v-if="$page.props.permissoes.areas.includes(a.chave)" :href="route('areas.show', { area: a.chave, periodo })" class="text-sm text-indigo-600 hover:underline whitespace-nowrap">Ver área →</Link>
                            </div>

                            <ul v-if="a.numeros.length || a.destaques.length" class="mt-4 space-y-3">
                                <LinhaResumo v-for="n in a.numeros" :key="n.chave" :item="n" :area="a.chave" />
                                <LinhaResumo v-for="d in a.destaques" :key="d.chave" :item="d" />
                            </ul>
                            <p v-else class="mt-4 text-sm text-gray-400">Sem dados do site.</p>

                            <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600">
                                <span>Metas: {{ a.metas_atingidas }} de {{ a.metas_total }} atingidas</span>
                                <span>Estratégias em curso: {{ a.estrategias_ativas }}</span>
                                <span v-if="a.estrategias_atrasadas" class="text-[#b42324]">⚠ {{ a.estrategias_atrasadas }} atrasada(s)</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Metas e estratégias -->
                <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-lg shadow p-4">
                        <p class="text-sm text-gray-600">Metas do mês atingidas</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1 tabular-nums">{{ metas.atingidas }} de {{ metas.total }}</p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4">
                        <p class="text-sm text-gray-600">Estratégias em curso</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1 tabular-nums">{{ estrategias.ativas }}</p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4">
                        <p class="text-sm text-gray-600">Estratégias atrasadas</p>
                        <p class="text-2xl font-semibold mt-1 tabular-nums" :class="estrategias.atrasadas ? 'text-[#b42324]' : 'text-gray-900'">
                            <span v-if="estrategias.atrasadas" aria-hidden="true">⚠ </span>{{ estrategias.atrasadas }}
                        </p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4">
                        <p class="text-sm text-gray-600">Estratégias concluídas no mês</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1 tabular-nums">{{ estrategias.concluidas_no_mes }}</p>
                    </div>
                </section>

                <!-- Próximos prazos -->
                <section>
                    <div class="flex items-center justify-between px-4 sm:px-0">
                        <h3 class="text-lg font-medium text-gray-900">Próximos prazos das estratégias</h3>
                        <Link :href="route('estrategias.index')" class="text-sm text-indigo-600 hover:underline">Todas as estratégias →</Link>
                    </div>
                    <ListaEstrategias class="mt-3" :estrategias="estrategias.proximas" mostrar-area :areas-editaveis="$page.props.permissoes.areas" @editar="editarEstrategia" />
                </section>
            </div>
        </div>
    </AppLayout>
</template>
