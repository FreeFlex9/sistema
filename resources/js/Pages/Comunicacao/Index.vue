<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import ItemConversa from '@/Components/Comunicacao/ItemConversa.vue';
import ResultadosMensagem from '@/Components/Comunicacao/ResultadosMensagem.vue';
import SeletorResultados from '@/Components/Comunicacao/SeletorResultados.vue';
import { dataHora } from '@/Components/Gestao/formato';

const props = defineProps({
    geral: Object,
    pedidos: Array,
    diretas: Array,
    conversa: Object,
    filtros: Object,
    pessoas: Array,
    todas_areas: Array,
    minhas_areas: Array,
    periodo: String,
    periodos: Array,
    resultados: Array,
});

const vivos = ['geral', 'pedidos', 'diretas', 'conversa', 'comunicacao_nao_lidas'];
const campo = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm';

// Abrir a conversa marca como lida, então só relê com a aba visível: em segundo plano o aviso continua.
let relogio = null;
const reler = () => document.hidden || router.reload({ only: vivos });
onMounted(() => {
    if (!mostrarConversa.value && window.matchMedia('(min-width: 1024px)').matches) {
        ir({});
    }
    relogio = setInterval(reler, 10000);
    document.addEventListener('visibilitychange', reler);
});
onBeforeUnmount(() => {
    clearInterval(relogio);
    document.removeEventListener('visibilitychange', reler);
});

// No celular, a lista e a conversa ocupam a tela uma de cada vez.
const mostrarConversa = ref(!!route().params.conversa);

function ir(parametros) {
    router.get(route('comunicacao.index'), {
        conversa: props.conversa.id,
        area: props.filtros.area || undefined,
        resolvidos: props.filtros.resolvidos ? 1 : undefined,
        ...parametros,
    }, { preserveState: true, preserveScroll: true, replace: true, only: [...vivos, 'filtros'] });
}

function abrir(id) {
    mostrarConversa.value = true;
    ir({ conversa: id });
}

function voltar() {
    mostrarConversa.value = false;
    ir({ conversa: undefined });
}

function filtrar(filtro) {
    ir({ conversa: route().params.conversa, ...filtro });
}

// Resposta
const resposta = useForm({ texto: '', resultados: [], periodo: props.periodo });
const compartilhando = ref(false);
const listaMensagens = ref(null);
const podeEnviar = computed(() => !resposta.processing && (resposta.texto.trim() || resposta.resultados.length));

function descer() {
    nextTick(() => {
        if (listaMensagens.value) {
            listaMensagens.value.scrollTop = listaMensagens.value.scrollHeight;
        }
    });
}

watch(() => props.conversa.id, () => { resposta.reset(); resposta.clearErrors(); compartilhando.value = false; descer(); }, { immediate: true });
watch(() => props.conversa.mensagens.at(-1)?.id, descer);

function enviar() {
    if (!podeEnviar.value) {
        return;
    }
    resposta.transform((d) => ({ ...d, periodo: props.periodo })).post(route('comunicacao.responder', props.conversa.id), {
        preserveScroll: true,
        onSuccess: () => { resposta.reset(); compartilhando.value = false; },
    });
}

function teclas(e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        enviar();
    }
}

function resolver(resolvida) {
    router.patch(route('comunicacao.atualizar', props.conversa.id), { resolvida }, { preserveScroll: true, preserveState: true });
}

// Pedido novo a uma área
const pedidoAberto = ref(false);
const pedido = useForm({ tipo: 'area', area_destino: '', area_origem: '', assunto: '', texto: '', resultados: [] });
const pedidoComResultados = ref(false);
const origens = computed(() => props.todas_areas.filter((a) => props.minhas_areas.includes(a.chave) && a.chave !== pedido.area_destino));

function novoPedido() {
    pedido.reset();
    pedido.clearErrors();
    pedidoComResultados.value = false;
    pedido.area_origem = props.minhas_areas.length === 1 ? props.minhas_areas[0] : '';
    pedidoAberto.value = true;
}

watch(() => pedido.area_destino, (destino) => {
    if (destino && destino === pedido.area_origem) {
        pedido.area_origem = '';
    }
});

function criarPedido() {
    pedido.transform((d) => ({ ...d, area_origem: d.area_origem || null, periodo: props.periodo })).post(route('comunicacao.store'), {
        onSuccess: () => { pedidoAberto.value = false; mostrarConversa.value = true; },
    });
}

function falarCom(evento) {
    const id = evento.target.value;
    evento.target.value = '';
    if (id) {
        router.post(route('comunicacao.store'), { tipo: 'direta', user_id: id }, { onSuccess: () => { mostrarConversa.value = true; } });
    }
}

const quemLe = computed(() => ({
    geral: 'Toda a equipe lê e é avisada.',
    area: 'Toda a equipe pode ler. As áreas envolvidas são avisadas.',
    direta: 'Só vocês dois leem esta conversa.',
}[props.conversa.tipo]));
</script>

<template>
    <AppLayout title="Comunicação">
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Comunicação</h2>
                    <p class="text-sm text-gray-500 mt-1">Conversa interna da equipe: resultados das áreas, pedidos de uma área a outra e mensagens diretas.</p>
                </div>
                <PrimaryButton type="button" class="self-start md:self-auto" @click="novoPedido">Falar com uma área</PrimaryButton>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow sm:rounded-lg grid grid-cols-1 lg:grid-cols-3 min-h-[70vh]">
                    <!-- Lista -->
                    <section class="border-b lg:border-b-0 lg:border-e border-gray-200 lg:max-h-[80vh] lg:overflow-y-auto" :class="{ 'hidden lg:block': mostrarConversa }">
                        <ItemConversa :conversa="geral" :ativa="conversa.id === geral.id" @abrir="abrir" />

                        <div class="px-3 pt-4 pb-2 border-t border-gray-200 space-y-2">
                            <h3 class="text-xs font-semibold text-gray-500 uppercase">Entre áreas</h3>
                            <div class="flex flex-wrap items-center gap-2">
                                <select :value="filtros.area || ''" :class="campo" aria-label="Filtrar por área" @change="filtrar({ area: $event.target.value || undefined })">
                                    <option value="">Todas as áreas</option>
                                    <option v-for="a in todas_areas" :key="a.chave" :value="a.chave">{{ a.rotulo }}</option>
                                </select>
                                <label class="inline-flex items-center gap-1 text-sm text-gray-600">
                                    <input type="checkbox" :checked="filtros.resolvidos" class="rounded border-gray-300 text-indigo-600" @change="filtrar({ resolvidos: $event.target.checked ? 1 : undefined })"> Resolvidos
                                </label>
                            </div>
                        </div>
                        <ItemConversa v-for="c in pedidos" :key="c.id" :conversa="c" :ativa="conversa.id === c.id" @abrir="abrir" />
                        <p v-if="!pedidos.length" class="px-3 pb-3 text-sm text-gray-500">
                            {{ filtros.resolvidos ? 'Nenhum pedido resolvido.' : 'Nenhum pedido em aberto.' }}
                        </p>

                        <div class="px-3 pt-4 pb-2 border-t border-gray-200 space-y-2">
                            <h3 class="text-xs font-semibold text-gray-500 uppercase">Mensagens diretas</h3>
                            <p v-if="$page.props.ver_como" class="text-sm text-gray-500">As mensagens diretas de {{ $page.props.ver_como.nome }} são privadas e não aparecem no "Ver como".</p>
                            <select v-else-if="pessoas.length" :class="campo" class="w-full" aria-label="Falar com uma pessoa" @change="falarCom">
                                <option value="">Falar com uma pessoa…</option>
                                <option v-for="p in pessoas" :key="p.id" :value="p.id">{{ p.nome }}</option>
                            </select>
                            <p v-else class="text-sm text-gray-500">Ainda não há outras pessoas no sistema.</p>
                        </div>
                        <ItemConversa v-for="c in diretas" :key="c.id" :conversa="c" :ativa="conversa.id === c.id" @abrir="abrir" />
                    </section>

                    <!-- Conversa aberta -->
                    <section class="lg:col-span-2 flex-col min-h-[70vh]" :class="mostrarConversa ? 'flex' : 'hidden lg:flex'">
                        <header class="p-4 border-b border-gray-200 flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <button type="button" class="lg:hidden text-sm text-indigo-600 mb-1" @click="voltar">← Conversas</button>
                                <h3 class="font-semibold text-gray-900 break-words">{{ conversa.titulo }}</h3>
                                <p class="text-xs text-gray-500">
                                    <span v-if="conversa.destino" class="font-medium text-gray-700">{{ conversa.origem }} → {{ conversa.destino }} · </span>{{ quemLe }}
                                </p>
                            </div>
                            <SecondaryButton v-if="conversa.pode_resolver" type="button" @click="resolver(!conversa.resolvida)">
                                {{ conversa.resolvida ? 'Reabrir' : 'Marcar como resolvido' }}
                            </SecondaryButton>
                        </header>

                        <div ref="listaMensagens" class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50 max-h-[55vh]">
                            <div v-for="m in conversa.mensagens" :key="m.id" class="flex" :class="m.minha ? 'justify-end' : 'justify-start'">
                                <div class="max-w-[85%] rounded-lg px-3 py-2 text-sm shadow-sm" :class="m.minha ? 'bg-indigo-600 text-white' : 'bg-white text-gray-800'">
                                    <p v-if="!m.minha" class="text-xs font-medium opacity-80 mb-0.5">{{ m.autor }}</p>
                                    <p v-if="m.texto" class="whitespace-pre-line break-words">{{ m.texto }}</p>
                                    <ResultadosMensagem v-if="m.resultados.length" :resultados="m.resultados" class="mt-2" />
                                    <p class="text-[11px] mt-1 opacity-70 text-end">{{ dataHora(m.em) }}</p>
                                </div>
                            </div>
                            <p v-if="!conversa.mensagens.length" class="text-sm text-gray-500 text-center py-8">Nenhuma mensagem ainda. Escreva a primeira.</p>
                        </div>

                        <form class="p-4 border-t border-gray-200 space-y-2" @submit.prevent="enviar">
                            <SeletorResultados v-if="compartilhando" v-model="resposta.resultados" :resultados="resultados" :periodo="periodo" :periodos="periodos" />
                            <textarea v-model="resposta.texto" rows="3" maxlength="5000" :class="campo" class="w-full" aria-label="Mensagem"
                                      placeholder="Escreva uma mensagem (Enter envia, Shift+Enter quebra a linha)" @keydown="teclas" />
                            <InputError :message="resposta.errors.texto || resposta.errors.resultados" />
                            <div class="flex flex-wrap justify-between gap-2">
                                <SecondaryButton type="button" @click="compartilhando = !compartilhando; resposta.resultados = []">
                                    {{ compartilhando ? 'Tirar resultados' : 'Compartilhar resultados' }}
                                </SecondaryButton>
                                <PrimaryButton :disabled="!podeEnviar">Enviar</PrimaryButton>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </div>

        <DialogModal :show="pedidoAberto" @close="pedidoAberto = false">
            <template #title>Falar com uma área</template>
            <template #content>
                <form id="novo-pedido" class="space-y-4" @submit.prevent="criarPedido">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="destino" value="Para qual área" />
                            <select id="destino" v-model="pedido.area_destino" :class="campo" class="w-full mt-1" required>
                                <option value="" disabled>Escolha</option>
                                <option v-for="a in todas_areas" :key="a.chave" :value="a.chave">{{ a.rotulo }}</option>
                            </select>
                            <InputError :message="pedido.errors.area_destino" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="origem" value="Em nome de" />
                            <select id="origem" v-model="pedido.area_origem" :class="campo" class="w-full mt-1">
                                <option value="">Só eu</option>
                                <option v-for="a in origens" :key="a.chave" :value="a.chave">{{ a.rotulo }}</option>
                            </select>
                            <InputError :message="pedido.errors.area_origem" class="mt-1" />
                        </div>
                    </div>
                    <div>
                        <InputLabel for="assunto" value="Assunto" />
                        <TextInput id="assunto" v-model="pedido.assunto" class="w-full mt-1" maxlength="150" required placeholder="Ex.: Verba para a campanha de janeiro" />
                        <InputError :message="pedido.errors.assunto" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="texto" value="Mensagem" />
                        <textarea id="texto" v-model="pedido.texto" rows="4" maxlength="5000" :class="campo" class="w-full mt-1" />
                        <InputError :message="pedido.errors.texto || pedido.errors.resultados" class="mt-1" />
                    </div>
                    <button type="button" class="text-sm text-indigo-600 hover:underline" @click="pedidoComResultados = !pedidoComResultados; pedido.resultados = []">
                        {{ pedidoComResultados ? 'Tirar resultados' : 'Compartilhar resultados' }}
                    </button>
                    <SeletorResultados v-if="pedidoComResultados" v-model="pedido.resultados" :resultados="resultados" :periodo="periodo" :periodos="periodos" />
                </form>
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="pedidoAberto = false">Cancelar</SecondaryButton>
                <PrimaryButton form="novo-pedido" class="ms-3" :disabled="pedido.processing">Enviar</PrimaryButton>
            </template>
        </DialogModal>
    </AppLayout>
</template>
