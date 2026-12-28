<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { dataBr, formatar } from './formato';

/** Ganhos e gastos do mês lançados pelo Financeiro; a soma vira o lucro do resumão. */
const props = defineProps({
    lancamentos: { type: Object, required: true },
    periodo: String,
});

const hoje = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Sao_Paulo' }).format(new Date());
const editado = ref(null);
const aRemover = ref(null);
// `data` é nome reservado no useForm: o campo se chama `dia` e vai como `data` para o servidor.
const form = useForm({ tipo: 'gasto', descricao: '', valor: '', dia: hoje })
    .transform(({ dia, ...campos }) => ({ ...campos, data: dia }));

const totais = computed(() => [
    { rotulo: 'Ganhos', valor: props.lancamentos.totais.ganhos },
    { rotulo: 'Gastos', valor: props.lancamentos.totais.gastos },
    { rotulo: props.lancamentos.totais.lucro < 0 ? 'Prejuízo' : 'Lucro', valor: Math.abs(props.lancamentos.totais.lucro) },
]);

function limpar() {
    editado.value = null;
    form.clearErrors();
    form.descricao = '';
    form.valor = '';
}

function editar(l) {
    form.clearErrors();
    Object.assign(form, { tipo: l.tipo, descricao: l.descricao, valor: l.valor, dia: l.data });
    editado.value = l.id;
}

function salvar() {
    const opcoes = { preserveScroll: true, preserveState: true, onSuccess: limpar };
    if (editado.value) {
        form.put(route('lancamentos.update', editado.value), opcoes);
    } else {
        form.post(route('lancamentos.store'), opcoes);
    }
}

function remover() {
    router.delete(route('lancamentos.destroy', aRemover.value.id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            if (editado.value === aRemover.value.id) {
                limpar();
            }
            aRemover.value = null;
        },
    });
}

function escolherMes(evento) {
    router.get(window.location.pathname, { periodo: props.periodo, mes: evento.target.value }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <section>
        <div class="flex flex-wrap items-end justify-between gap-3 px-4 sm:px-0">
            <div>
                <h3 class="text-lg font-medium text-gray-900">Ganhos e gastos da FreeFlex</h3>
                <p class="text-sm text-gray-500">Lance cada ganho ou gasto. A soma do mês vira o lucro no resumão, que todos os usuários veem.</p>
            </div>
            <select aria-label="Mês dos lançamentos" :value="lancamentos.mes" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm" @change="escolherMes">
                <option v-for="m in lancamentos.meses" :key="m.mes" :value="m.mes">{{ m.rotulo }}</option>
            </select>
        </div>

        <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div v-for="t in totais" :key="t.rotulo" class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">{{ t.rotulo }} no mês</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1 tabular-nums">{{ formatar(t.valor, 'moeda') }}</p>
            </div>
        </div>

        <div class="mt-4 bg-white rounded-lg shadow p-4">
            <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-start" @submit.prevent="salvar">
                <div>
                    <InputLabel for="lancamento_tipo" value="Tipo" />
                    <select id="lancamento_tipo" v-model="form.tipo" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="gasto">Gasto</option>
                        <option value="ganho">Ganho</option>
                    </select>
                    <InputError :message="form.errors.tipo" class="mt-1" />
                </div>
                <div class="lg:col-span-2">
                    <InputLabel for="lancamento_descricao" value="Descrição" />
                    <TextInput id="lancamento_descricao" v-model="form.descricao" type="text" maxlength="255" required class="mt-1 block w-full" />
                    <InputError :message="form.errors.descricao" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="lancamento_valor" value="Valor (R$)" />
                    <input id="lancamento_valor" v-model="form.valor" type="number" min="0.01" step="0.01" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    <InputError :message="form.errors.valor" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="lancamento_data" value="Data" />
                    <TextInput id="lancamento_data" v-model="form.dia" type="date" :max="hoje" required class="mt-1 block w-full" />
                    <InputError :message="form.errors.data" class="mt-1" />
                </div>
                <div class="flex flex-wrap gap-2 lg:pt-7">
                    <PrimaryButton :disabled="form.processing">{{ editado ? 'Salvar' : 'Lançar' }}</PrimaryButton>
                    <SecondaryButton v-if="editado" @click="limpar">Cancelar</SecondaryButton>
                </div>
            </form>

            <p v-if="!lancamentos.itens.length" class="mt-4 text-sm text-gray-500">Nenhum lançamento neste mês.</p>
            <ul v-else class="mt-4 divide-y divide-gray-100 border-t border-gray-100">
                <li v-for="l in lancamentos.itens" :key="l.id" class="py-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                    <div class="min-w-0">
                        <p class="text-sm text-gray-900 break-words">{{ l.descricao }}</p>
                        <p class="text-xs text-gray-500">{{ l.tipo === 'ganho' ? 'Ganho' : 'Gasto' }} · {{ dataBr(l.data) }}<span v-if="l.autor"> · {{ l.autor }}</span></p>
                    </div>
                    <div class="flex items-center gap-4 text-xs">
                        <span class="text-sm font-semibold tabular-nums" :class="l.tipo === 'ganho' ? 'text-[#006c10]' : 'text-[#b42324]'">{{ l.tipo === 'ganho' ? '+' : '−' }} {{ formatar(l.valor, 'moeda') }}</span>
                        <button type="button" class="text-indigo-600 hover:underline" @click="editar(l)">Editar</button>
                        <button type="button" class="text-red-600 hover:underline" @click="aRemover = l">Remover</button>
                    </div>
                </li>
            </ul>
        </div>

        <ConfirmationModal :show="aRemover !== null" @close="aRemover = null">
            <template #title>Remover lançamento</template>
            <template #content>Remover "{{ aRemover?.descricao }}"? O lucro do mês é recalculado.</template>
            <template #footer>
                <SecondaryButton @click="aRemover = null">Cancelar</SecondaryButton>
                <DangerButton class="ms-3" @click="remover">Remover</DangerButton>
            </template>
        </ConfirmationModal>
    </section>
</template>
