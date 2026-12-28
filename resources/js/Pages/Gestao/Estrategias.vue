<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import FormEstrategia from '@/Components/Gestao/FormEstrategia.vue';
import { dataBr, dataHora } from '@/Components/Gestao/formato';

const props = defineProps({
    estrategias: Array,
    filtros: Object,
    status_estrategia: Object,
});

const area = ref(props.filtros.area);
const status = ref(props.filtros.status);

function filtrar() {
    router.get(route('estrategias.index'), { area: area.value || undefined, status: status.value || undefined }, { preserveState: true });
}

const formAberto = ref(false);
const editada = ref(null);

function abrir(e = null) {
    editada.value = e;
    formAberto.value = true;
}

function excluir(e) {
    if (window.confirm(`Excluir a estratégia "${e.titulo}" e o acompanhamento dela?`)) {
        router.delete(route('estrategias.destroy', e.id), { preserveScroll: true });
    }
}

const aberta = ref(null);
const acompanhamento = useForm({ texto: '', status: '', progresso: null });

function alternar(e) {
    aberta.value = aberta.value === e.id ? null : e.id;
    acompanhamento.reset();
    acompanhamento.clearErrors();
    acompanhamento.progresso = e.progresso;
}

function registrar(e) {
    acompanhamento
        .transform((d) => ({ texto: d.texto, status: d.status || null, progresso: d.progresso === e.progresso ? null : d.progresso }))
        .post(route('estrategias.acompanhar', e.id), { preserveScroll: true, onSuccess: () => acompanhamento.reset('texto', 'status') });
}

const campo = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm';
</script>

<template>
    <AppLayout title="Estratégias">
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Estratégias</h2>
                    <p class="text-sm text-gray-500 mt-1">Definição e acompanhamento das estratégias de cada área.</p>
                </div>
                <PrimaryButton v-if="$page.props.areas.length" type="button" @click="abrir()">Nova estratégia</PrimaryButton>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
                <div class="flex flex-wrap gap-3 px-4 sm:px-0">
                    <select v-model="area" :class="campo" aria-label="Área" @change="filtrar">
                        <option value="">Todas as áreas</option>
                        <option v-for="a in $page.props.areas" :key="a.chave" :value="a.chave">{{ a.rotulo }}</option>
                    </select>
                    <select v-model="status" :class="campo" aria-label="Situação" @change="filtrar">
                        <option value="">Todas as situações</option>
                        <option v-for="(rotulo, chave) in status_estrategia" :key="chave" :value="chave">{{ rotulo }}</option>
                    </select>
                </div>

                <p v-if="!estrategias.length" class="bg-white rounded-lg shadow p-6 text-sm text-gray-500">Nenhuma estratégia encontrada.</p>

                <article v-for="e in estrategias" :key="e.id" class="bg-white rounded-lg shadow">
                    <div class="p-5 flex flex-col md:flex-row md:items-start gap-4">
                        <div class="flex-1 min-w-0">
                            <p class="text-xs text-gray-500">{{ e.area_rotulo }} · {{ e.status_rotulo }}<span v-if="e.atrasada" class="ms-1 text-[#b42324] font-medium">· ⚠ Atrasada</span></p>
                            <h3 class="text-base font-semibold text-gray-900 mt-0.5">{{ e.titulo }}</h3>
                            <p v-if="e.descricao" class="text-sm text-gray-700 mt-1 whitespace-pre-line">{{ e.descricao }}</p>
                            <p class="text-xs text-gray-500 mt-2">
                                <span v-if="e.responsavel">Responsável: {{ e.responsavel }} · </span>
                                <span>Início {{ dataBr(e.inicio) }} · Prazo {{ dataBr(e.prazo) }}</span>
                                <span v-if="e.indicador"> · Indicador: {{ e.indicador }}</span>
                            </p>
                        </div>
                        <div class="md:w-56">
                            <div class="flex justify-between text-xs text-gray-600"><span>Progresso</span><span class="tabular-nums">{{ e.progresso }}%</span></div>
                            <div class="mt-1 h-2 bg-gray-100 rounded-full overflow-hidden" role="progressbar" :aria-valuenow="e.progresso" aria-valuemin="0" aria-valuemax="100" :aria-label="`Progresso de ${e.titulo}`">
                                <div class="h-full bg-[#257de0] rounded-full" :style="{ width: `${e.progresso}%` }" />
                            </div>
                            <div class="mt-3 flex flex-wrap gap-3 text-sm">
                                <button type="button" class="text-indigo-600 hover:underline" @click="alternar(e)">
                                    Acompanhamento ({{ e.atualizacoes.length }})
                                </button>
                                <button type="button" class="text-indigo-600 hover:underline" @click="abrir(e)">Editar</button>
                                <button type="button" class="text-red-600 hover:underline" @click="excluir(e)">Excluir</button>
                            </div>
                        </div>
                    </div>

                    <div v-if="aberta === e.id" class="border-t border-gray-100 p-5 bg-gray-50 rounded-b-lg">
                        <form class="space-y-3" @submit.prevent="registrar(e)">
                            <textarea v-model="acompanhamento.texto" rows="2" :class="campo" class="w-full" placeholder="O que foi feito, resultados, próximos passos…" aria-label="Acompanhamento" required />
                            <InputError :message="acompanhamento.errors.texto" />
                            <div class="flex flex-wrap items-center gap-3">
                                <select v-model="acompanhamento.status" :class="campo" aria-label="Nova situação">
                                    <option value="">Manter situação</option>
                                    <option v-for="(rotulo, chave) in status_estrategia" :key="chave" :value="chave">{{ rotulo }}</option>
                                </select>
                                <label class="text-sm text-gray-700 flex items-center gap-2">
                                    Progresso {{ acompanhamento.progresso }}%
                                    <input v-model.number="acompanhamento.progresso" type="range" min="0" max="100" step="5">
                                </label>
                                <PrimaryButton :disabled="acompanhamento.processing">Registrar</PrimaryButton>
                            </div>
                        </form>

                        <ol class="mt-5 space-y-3">
                            <li v-for="a in e.atualizacoes" :key="a.id" class="text-sm">
                                <p class="text-xs text-gray-500">
                                    {{ dataHora(a.em) }}<span v-if="a.autor"> · {{ a.autor }}</span>
                                    <span v-if="a.status"> · situação: {{ status_estrategia[a.status] }}</span>
                                    <span v-if="a.progresso !== null"> · progresso: {{ a.progresso }}%</span>
                                </p>
                                <p class="text-gray-800 whitespace-pre-line">{{ a.texto }}</p>
                            </li>
                            <li v-if="!e.atualizacoes.length" class="text-sm text-gray-500">Nenhum acompanhamento registrado.</li>
                        </ol>
                    </div>
                </article>
            </div>
        </div>

        <FormEstrategia
            :show="formAberto"
            :estrategia="editada"
            :area="filtros.area"
            :status-estrategia="status_estrategia"
            @close="formAberto = false"
        />
    </AppLayout>
</template>
