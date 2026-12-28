<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import ActionSection from '@/Components/ActionSection.vue';
import InputError from '@/Components/InputError.vue';

const temas = [
    { chave: 'claro', rotulo: 'Claro', descricao: 'Fundo claro com texto escuro.' },
    { chave: 'escuro', rotulo: 'Escuro', descricao: 'Fundo escuro com texto claro.' },
];

const page = usePage();
const atual = computed(() => page.props.auth.user.tema ?? 'claro');
const form = useForm({ tema: atual.value });

function escolher(tema) {
    form.tema = tema;
    form.put(route('perfil.tema'), {
        preserveScroll: true,
        onError: () => (form.tema = atual.value),
    });
}
</script>

<template>
    <ActionSection>
        <template #title>
            Aparência
        </template>

        <template #description>
            Escolha entre o modo claro e o escuro. Vale para a sua conta, em qualquer aparelho.
        </template>

        <template #content>
            <fieldset :disabled="form.processing">
                <legend class="sr-only">Tema</legend>
                <div class="grid sm:grid-cols-2 gap-4">
                    <label
                        v-for="t in temas"
                        :key="t.chave"
                        class="flex items-start gap-3 rounded-md border p-4 cursor-pointer transition"
                        :class="form.tema === t.chave ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300 hover:bg-gray-50'"
                    >
                        <input
                            type="radio"
                            name="tema"
                            class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            :value="t.chave"
                            :checked="form.tema === t.chave"
                            @change="escolher(t.chave)"
                        >
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ t.rotulo }}</span>
                            <span class="block text-sm text-gray-600">{{ t.descricao }}</span>
                        </span>
                    </label>
                </div>
            </fieldset>
            <InputError :message="form.errors.tema" class="mt-2" />
        </template>
    </ActionSection>
</template>
