<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatar } from './formato';

/** Números que o site não tem, digitados uma vez por mês, com os meses já preenchidos. */
const props = defineProps({
    area: String,
    numeros: { type: Object, required: true },
});

const doMes = (mes) => {
    const valores = props.numeros.meses.find((m) => m.mes === mes)?.valores ?? {};

    return Object.fromEntries(props.numeros.campos.map((c) => [c.chave, valores[c.chave] ?? '']));
};

const mesAtual = props.numeros.meses[0].mes;
const form = useForm({ area: props.area, mes: mesAtual, valores: doMes(mesAtual) });

watch(() => form.mes, (mes) => {
    form.clearErrors();
    form.valores = doMes(mes);
});

const preenchidos = computed(() => props.numeros.meses.filter((m) => Object.keys(m.valores).length));
const erro = computed(() => Object.values(form.errors)[0]);

function salvar() {
    form.post(route('numeros-mensais.store'), { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <section>
        <h3 class="text-lg font-medium text-gray-900 px-4 sm:px-0">Números do mês</h3>
        <p class="text-sm text-gray-500 px-4 sm:px-0">
            O site não tem estes números. Informe uma vez por mês: eles entram no resumão da dashboard, que todos os usuários veem.
        </p>

        <div class="mt-3 bg-white rounded-lg shadow p-4">
            <form class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end" @submit.prevent="salvar">
                <div>
                    <InputLabel for="numeros_mes" value="Mês" />
                    <select id="numeros_mes" v-model="form.mes" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option v-for="m in numeros.meses" :key="m.mes" :value="m.mes">{{ m.rotulo }}</option>
                    </select>
                </div>
                <div v-for="c in numeros.campos" :key="c.chave">
                    <InputLabel :for="`numero_${c.chave}`" :value="c.formato === 'moeda' ? `${c.rotulo} (R$)` : c.rotulo" />
                    <input
                        :id="`numero_${c.chave}`"
                        v-model="form.valores[c.chave]"
                        type="number"
                        min="0"
                        :step="c.formato === 'moeda' ? '0.01' : '1'"
                        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                    >
                </div>
                <div>
                    <PrimaryButton :disabled="form.processing">Salvar</PrimaryButton>
                </div>
            </form>
            <InputError :message="erro" class="mt-2" />

            <div v-if="preenchidos.length" class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b border-gray-100">
                            <th class="py-2 pe-4 font-medium">Mês</th>
                            <th v-for="c in numeros.campos" :key="c.chave" class="py-2 pe-4 font-medium text-right">{{ c.rotulo }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in preenchidos" :key="m.mes" class="border-b border-gray-100 last:border-0">
                            <td class="py-2 pe-4 text-gray-700">{{ m.rotulo }}</td>
                            <td v-for="c in numeros.campos" :key="c.chave" class="py-2 pe-4 text-right text-gray-900 tabular-nums">{{ formatar(m.valores[c.chave], c.formato) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>
