<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, router, useForm, usePoll } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import { dataHora } from '@/Components/Gestao/formato';

const props = defineProps({
    conversas: Object,
    conversa: Object,
    filtros: Object,
    contagem: Object,
    canais: Array,
    status_conversa: Object,
    atendentes: Array,
});

// Mensagens novas chegam pelo webhook e pela busca do site a cada minuto: a tela relê a cada 15 s.
usePoll(15000, { only: ['conversas', 'conversa', 'contagem'] });

const rotuloCanal = computed(() => Object.fromEntries(props.canais.map((c) => [c.chave, c.rotulo])));
const corCanal = {
    whatsapp: 'bg-green-100 text-green-800',
    instagram: 'bg-pink-100 text-pink-800',
    messenger: 'bg-blue-100 text-blue-800',
    site: 'bg-indigo-100 text-indigo-800',
};
const corStatus = { aberta: 'bg-amber-100 text-amber-800', pendente: 'bg-gray-100 text-gray-700', resolvida: 'bg-emerald-100 text-emerald-800' };

const filtro = ref({ ...props.filtros });
let espera = null;

function filtrar(imediato = true) {
    clearTimeout(espera);
    const ir = () => router.get(route('atendimento.index'), {
        canal: filtro.value.canal || undefined,
        status: filtro.value.status !== 'abertas' ? filtro.value.status : undefined,
        busca: filtro.value.busca || undefined,
        minhas: filtro.value.minhas ? 1 : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
    imediato ? ir() : (espera = setTimeout(ir, 400));
}

function abrir(id) {
    router.get(route('atendimento.index'), { ...route().params, conversa: id }, { preserveState: true, preserveScroll: true, only: ['conversa', 'conversas', 'contagem'] });
}

const resposta = useForm({ texto: '' });
const listaMensagens = ref(null);

function descer() {
    nextTick(() => {
        if (listaMensagens.value) {
            listaMensagens.value.scrollTop = listaMensagens.value.scrollHeight;
        }
    });
}

watch(() => props.conversa?.id, () => { resposta.reset(); resposta.clearErrors(); descer(); }, { immediate: true });
watch(() => props.conversa?.mensagens?.length, descer);

function enviar() {
    if (!resposta.texto.trim()) {
        return;
    }
    resposta.post(route('atendimento.responder', props.conversa.id), { preserveScroll: true, onSuccess: () => resposta.reset() });
}

function teclas(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        enviar();
    }
}

function atualizar(dados) {
    router.patch(route('atendimento.atualizar', props.conversa.id), dados, { preserveScroll: true, preserveState: true });
}

const sincronizando = ref(false);
function sincronizar() {
    router.post(route('atendimento.sincronizar'), {}, { preserveScroll: true, onStart: () => (sincronizando.value = true), onFinish: () => (sincronizando.value = false) });
}

const situacaoEnvio = { enviada: '✓', entregue: '✓✓', lida: '✓✓ lida', falhou: 'não entregue' };
const campo = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm';
</script>

<template>
    <AppLayout title="Atendimento">
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Atendimento</h2>
                    <p class="text-sm text-gray-500 mt-1">WhatsApp, Instagram, Messenger e o Suporte do site e do app numa caixa só.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span v-for="c in canais" :key="c.chave" class="px-2 py-1 rounded-full" :class="corCanal[c.chave]">
                        {{ c.rotulo }}: {{ contagem[c.chave] }}
                    </span>
                    <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-800">Sem resposta: {{ contagem.sem_resposta }}</span>
                    <SecondaryButton type="button" :disabled="sincronizando" @click="sincronizar">
                        {{ sincronizando ? 'Buscando…' : 'Buscar do site' }}
                    </SecondaryButton>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow sm:rounded-lg grid grid-cols-1 lg:grid-cols-3 min-h-[70vh]">
                    <!-- Lista de conversas -->
                    <section class="border-b lg:border-b-0 lg:border-e border-gray-200 flex flex-col" :class="{ 'hidden lg:flex': conversa }">
                        <div class="p-3 space-y-2 border-b border-gray-200">
                            <input v-model="filtro.busca" type="search" placeholder="Buscar nome, telefone, e-mail ou texto" :class="campo" class="w-full" aria-label="Buscar" @input="filtrar(false)">
                            <div class="flex flex-wrap gap-2">
                                <select v-model="filtro.canal" :class="campo" aria-label="Canal" @change="filtrar()">
                                    <option :value="null">Todos os canais</option>
                                    <option v-for="c in canais" :key="c.chave" :value="c.chave">{{ c.rotulo }}</option>
                                </select>
                                <select v-model="filtro.status" :class="campo" aria-label="Situação" @change="filtrar()">
                                    <option value="abertas">Em aberto</option>
                                    <option v-for="(rotulo, chave) in status_conversa" :key="chave" :value="chave">{{ rotulo }}</option>
                                    <option value="todas">Todas</option>
                                </select>
                                <label class="inline-flex items-center gap-1 text-sm text-gray-600">
                                    <input v-model="filtro.minhas" type="checkbox" class="rounded border-gray-300 text-indigo-600" @change="filtrar()"> Minhas
                                </label>
                            </div>
                        </div>

                        <ul class="divide-y divide-gray-100 overflow-y-auto flex-1">
                            <li v-for="c in conversas.data" :key="c.id">
                                <button type="button" class="w-full text-start px-3 py-3 hover:bg-gray-50" :class="{ 'bg-indigo-50': conversa?.id === c.id }" @click="abrir(c.id)">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-medium text-gray-900 truncate">{{ c.nome }}</span>
                                        <span v-if="c.nao_lidas" class="shrink-0 bg-indigo-600 text-white text-xs rounded-full px-2">{{ c.nao_lidas }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 mt-1 text-xs">
                                        <span class="px-1.5 rounded" :class="corCanal[c.canal]">{{ rotuloCanal[c.canal] }}</span>
                                        <span class="px-1.5 rounded" :class="corStatus[c.status]">{{ status_conversa[c.status] }}</span>
                                        <span class="text-gray-400 ms-auto">{{ dataHora(c.ultima_mensagem_em) }}</span>
                                    </div>
                                    <p v-if="c.assunto" class="text-xs text-gray-500 mt-1 truncate">Demanda: {{ c.assunto }}</p>
                                    <p class="text-sm text-gray-600 mt-1 truncate">{{ c.ultima_mensagem_texto }}</p>
                                </button>
                            </li>
                            <li v-if="!conversas.data.length" class="p-6 text-sm text-gray-500 text-center">Nenhuma conversa com esses filtros.</li>
                        </ul>

                        <div v-if="conversas.last_page > 1" class="flex justify-between p-3 border-t border-gray-200 text-sm">
                            <Link v-if="conversas.prev_page_url" :href="conversas.prev_page_url" preserve-state class="text-indigo-600">Anteriores</Link>
                            <span v-else />
                            <Link v-if="conversas.next_page_url" :href="conversas.next_page_url" preserve-state class="text-indigo-600">Mais conversas</Link>
                        </div>
                    </section>

                    <!-- Conversa aberta -->
                    <section v-if="conversa" class="lg:col-span-2 flex flex-col min-h-[70vh]">
                        <header class="p-4 border-b border-gray-200 space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <button type="button" class="lg:hidden text-sm text-indigo-600 mb-1" @click="router.get(route('atendimento.index'), { ...route().params, conversa: undefined }, { preserveState: true })">← Conversas</button>
                                    <h3 class="font-semibold text-gray-900">{{ conversa.nome }}</h3>
                                    <p class="text-xs text-gray-500">
                                        <span class="px-1.5 rounded me-1" :class="corCanal[conversa.canal]">{{ rotuloCanal[conversa.canal] }}</span>
                                        <span v-if="conversa.contato.cadastro">{{ conversa.contato.cadastro }} · </span>
                                        <span v-if="conversa.contato.telefone">{{ conversa.contato.telefone }} · </span>
                                        <span v-if="conversa.contato.email">{{ conversa.contato.email }}</span>
                                    </p>
                                    <p v-if="conversa.assunto" class="text-xs text-gray-500 mt-1">Sobre a demanda: {{ conversa.assunto }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <select :value="conversa.user_id" :class="campo" aria-label="Responsável" @change="atualizar({ user_id: $event.target.value || null })">
                                        <option :value="null">Sem responsável</option>
                                        <option v-for="a in atendentes" :key="a.id" :value="a.id">{{ a.name }}</option>
                                    </select>
                                    <select :value="conversa.status" :class="campo" aria-label="Situação da conversa" @change="atualizar({ status: $event.target.value })">
                                        <option v-for="(rotulo, chave) in status_conversa" :key="chave" :value="chave">{{ rotulo }}</option>
                                    </select>
                                </div>
                            </div>
                            <div v-if="conversa.outras_conversas.length" class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="text-gray-500">Mesma pessoa em:</span>
                                <button v-for="o in conversa.outras_conversas" :key="o.id" type="button" class="px-2 py-0.5 rounded-full hover:ring-1 hover:ring-gray-300" :class="corCanal[o.canal]" @click="abrir(o.id)">
                                    {{ rotuloCanal[o.canal] }}<template v-if="o.assunto"> · {{ o.assunto }}</template> · {{ status_conversa[o.status] }}
                                </button>
                            </div>
                        </header>

                        <div ref="listaMensagens" class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50 max-h-[55vh]">
                            <div v-for="m in conversa.mensagens" :key="m.id" class="flex" :class="m.direcao === 'saida' ? 'justify-end' : 'justify-start'">
                                <div class="max-w-[80%] rounded-lg px-3 py-2 text-sm shadow-sm" :class="m.direcao === 'saida' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-800'">
                                    <p v-if="m.autor" class="text-xs opacity-80 mb-0.5">{{ m.autor }}</p>
                                    <p class="whitespace-pre-line break-words">{{ m.texto }}</p>
                                    <p class="text-[11px] mt-1 opacity-70 text-end">
                                        {{ dataHora(m.enviada_em) }}
                                        <span v-if="m.status_envio && m.direcao === 'saida'" :title="m.erro || ''"> · {{ situacaoEnvio[m.status_envio] || m.status_envio }}</span>
                                    </p>
                                    <p v-if="m.erro" class="text-[11px] mt-1 text-red-100">{{ m.erro }}</p>
                                </div>
                            </div>
                        </div>

                        <form class="p-4 border-t border-gray-200 space-y-2" @submit.prevent="enviar">
                            <p v-if="!conversa.pode_responder" class="text-sm text-amber-700 bg-amber-50 rounded p-2">
                                Passaram 24 h desde a última mensagem da pessoa: o {{ rotuloCanal[conversa.canal] }} só aceita resposta quando ela escrever de novo.
                            </p>
                            <p v-else-if="conversa.janela_fecha_em" class="text-xs text-gray-500">Dá para responder até {{ dataHora(conversa.janela_fecha_em) }}.</p>
                            <textarea v-model="resposta.texto" rows="3" :class="campo" class="w-full" :disabled="!conversa.pode_responder"
                                      :placeholder="`Responder pelo ${rotuloCanal[conversa.canal]} (Enter envia, Shift+Enter quebra a linha)`" @keydown="teclas" />
                            <InputError :message="resposta.errors.texto" />
                            <div class="flex justify-end">
                                <PrimaryButton :disabled="resposta.processing || !conversa.pode_responder || !resposta.texto.trim()">Enviar</PrimaryButton>
                            </div>
                        </form>
                    </section>

                    <section v-else class="hidden lg:flex lg:col-span-2 items-center justify-center text-gray-500 text-sm p-8">
                        Escolha uma conversa para ler e responder.
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
