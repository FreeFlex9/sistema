<script setup>
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

/**
 * Criar ou editar uma estratégia. `estrategia` nulo = nova; `area` preenche a área da nova.
 * `areaFixa` = aberta na tela de uma área: a estratégia é sempre dela.
 */
const props = defineProps({
    show: Boolean,
    estrategia: { type: Object, default: null },
    area: { type: String, default: '' },
    areaFixa: { type: Boolean, default: false },
    indicadores: { type: Array, default: () => [] },
    statusEstrategia: { type: Object, required: true },
});

const emit = defineEmits(['close']);
const page = usePage();

const areas = computed(() => page.props.areas.filter((a) => !props.areaFixa || a.chave === props.area));

const form = useForm({
    area: '', titulo: '', descricao: '', responsavel: '', status: 'planejada', progresso: 0, indicador: '', inicio: '', prazo: '',
});

watch(() => props.show, (aberto) => {
    if (!aberto) {
        return;
    }
    const e = props.estrategia;
    form.clearErrors();
    form.defaults({
        area: e?.area ?? (props.area || (areas.value.length === 1 ? areas.value[0].chave : '')),
        titulo: e?.titulo ?? '',
        descricao: e?.descricao ?? '',
        responsavel: e?.responsavel ?? '',
        status: e?.status ?? 'planejada',
        progresso: e?.progresso ?? 0,
        indicador: e?.indicador ?? '',
        inicio: e?.inicio ?? '',
        prazo: e?.prazo ?? '',
    });
    form.reset();
});

function salvar() {
    const opcoes = { preserveScroll: true, onSuccess: () => emit('close') };
    const dados = form.transform((d) => ({ ...d, indicador: d.indicador || null, inicio: d.inicio || null, prazo: d.prazo || null }));

    if (props.estrategia) {
        dados.put(route('estrategias.update', props.estrategia.id), opcoes);
    } else {
        dados.post(route('estrategias.store'), opcoes);
    }
}

const campo = 'mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm';
</script>

<template>
    <DialogModal :show="show" max-width="2xl" @close="emit('close')">
        <template #title>{{ estrategia ? 'Editar estratégia' : 'Nova estratégia' }}</template>

        <template #content>
            <form class="grid grid-cols-1 sm:grid-cols-2 gap-4" @submit.prevent="salvar">
                <div class="sm:col-span-2">
                    <InputLabel for="titulo" value="Título" />
                    <input id="titulo" v-model="form.titulo" type="text" :class="campo" maxlength="255" required>
                    <InputError :message="form.errors.titulo" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="area" value="Área" />
                    <select id="area" v-model="form.area" :class="campo" :disabled="areaFixa" required>
                        <option value="" disabled>Escolha</option>
                        <option v-for="a in areas" :key="a.chave" :value="a.chave">{{ a.rotulo }}</option>
                    </select>
                    <InputError :message="form.errors.area" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="responsavel" value="Responsável" />
                    <input id="responsavel" v-model="form.responsavel" type="text" :class="campo" maxlength="255">
                    <InputError :message="form.errors.responsavel" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <InputLabel for="descricao" value="O que será feito" />
                    <textarea id="descricao" v-model="form.descricao" rows="3" :class="campo" maxlength="5000" />
                    <InputError :message="form.errors.descricao" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="status" value="Situação" />
                    <select id="status" v-model="form.status" :class="campo">
                        <option v-for="(rotulo, chave) in statusEstrategia" :key="chave" :value="chave">{{ rotulo }}</option>
                    </select>
                    <InputError :message="form.errors.status" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="progresso" :value="`Progresso (${form.progresso}%)`" />
                    <input id="progresso" v-model.number="form.progresso" type="range" min="0" max="100" step="5" class="mt-3 w-full">
                    <InputError :message="form.errors.progresso" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="inicio" value="Início" />
                    <input id="inicio" v-model="form.inicio" type="date" :class="campo">
                    <InputError :message="form.errors.inicio" class="mt-1" />
                </div>
                <div>
                    <InputLabel for="prazo" value="Prazo" />
                    <input id="prazo" v-model="form.prazo" type="date" :class="campo">
                    <InputError :message="form.errors.prazo" class="mt-1" />
                </div>
                <div v-if="indicadores.length" class="sm:col-span-2">
                    <InputLabel for="indicador" value="Indicador acompanhado (opcional)" />
                    <select id="indicador" v-model="form.indicador" :class="campo">
                        <option value="">Nenhum</option>
                        <option v-for="i in indicadores" :key="i.chave" :value="i.chave">{{ i.rotulo }}</option>
                    </select>
                    <InputError :message="form.errors.indicador" class="mt-1" />
                </div>
            </form>
        </template>

        <template #footer>
            <SecondaryButton @click="emit('close')">Cancelar</SecondaryButton>
            <PrimaryButton class="ms-3" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="salvar">
                Salvar
            </PrimaryButton>
        </template>
    </DialogModal>
</template>
