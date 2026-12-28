<script setup>
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Checkbox from '@/Components/Checkbox.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    usuarios: Array,
    todas_areas: Array,
});

const page = usePage();
const formAberto = ref(false);
const editado = ref(null);
const form = useForm({ nome: '', email: '', areas: [], ativo: true });

function abrir(usuario = null) {
    editado.value = usuario;
    form.clearErrors();
    form.defaults({
        nome: usuario?.nome ?? '',
        email: usuario?.email ?? '',
        areas: [...(usuario?.areas ?? [])],
        ativo: usuario?.ativo ?? true,
    });
    form.reset();
    formAberto.value = true;
}

function salvar() {
    if (editado.value) {
        form.put(route('usuarios.update', editado.value.id), { preserveScroll: true, onSuccess: () => { formAberto.value = false; } });
    } else {
        form.post(route('usuarios.store'), {
            preserveScroll: true,
            onSuccess: () => {
                formAberto.value = false;
                mostrarLink(form.nome);
            },
        });
    }
}

function marcarTodas() {
    form.areas = form.areas.length === props.todas_areas.length ? [] : props.todas_areas.map((a) => a.chave);
}

function alternarAtivo(u) {
    if (u.ativo && !window.confirm(`Desativar ${u.nome}? A pessoa sai do sistema e não consegue mais entrar.`)) {
        return;
    }
    router.put(route('usuarios.update', u.id), { nome: u.nome, email: u.email, areas: u.areas, ativo: !u.ativo }, { preserveScroll: true });
}

const link = ref(null);
const copiado = ref(false);

function mostrarLink(nome) {
    copiado.value = false;
    link.value = { nome, url: page.props.jetstream.flash?.link_senha };
}

function gerarLink(u) {
    router.post(route('usuarios.link-senha', u.id), {}, { preserveScroll: true, onSuccess: () => mostrarLink(u.nome) });
}

function verComo(u) {
    router.post(route('usuarios.ver-como', u.id));
}

async function copiar() {
    await navigator.clipboard.writeText(link.value.url);
    copiado.value = true;
}

const rotulo = (chave) => props.todas_areas.find((a) => a.chave === chave)?.rotulo ?? chave;
</script>

<template>
    <AppLayout title="Usuários">
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Usuários</h2>
                    <p class="text-sm text-gray-500 mt-1">Quem acessa o sistema e quais áreas cada pessoa vê. O resumo da página inicial aparece para todos.</p>
                </div>
                <PrimaryButton type="button" @click="abrir()">Novo usuário</PrimaryButton>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <ul class="bg-white rounded-lg shadow divide-y divide-gray-100">
                    <li v-for="u in usuarios" :key="u.id" class="p-5 flex flex-col md:flex-row md:items-center gap-4">
                        <div class="md:w-64 min-w-0" :class="{ 'opacity-60': !u.ativo }">
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ u.nome }}</p>
                            <p class="text-sm text-gray-500 truncate">{{ u.email }}</p>
                        </div>
                        <div class="flex-1 flex flex-wrap gap-1.5">
                            <span v-if="!u.ativo" class="text-xs px-2 py-0.5 rounded-full bg-red-50 text-red-800">Desativado</span>
                            <span v-if="u.admin" class="text-xs px-2 py-0.5 rounded-full bg-blue-50 text-blue-800">Administrador: vê todas as áreas</span>
                            <template v-else>
                                <span v-for="a in u.areas" :key="a" class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">{{ rotulo(a) }}</span>
                                <span v-if="!u.areas.length" class="text-xs text-gray-500">Nenhuma área: vê só o resumo</span>
                            </template>
                        </div>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <button v-if="u.ativo && !u.admin" type="button" class="text-indigo-600 hover:underline" @click="verComo(u)">Ver como</button>
                            <button type="button" class="text-indigo-600 hover:underline" @click="abrir(u)">Editar</button>
                            <button v-if="u.ativo" type="button" class="text-indigo-600 hover:underline" @click="gerarLink(u)">Link de senha</button>
                            <button v-if="!u.admin" type="button" :class="u.ativo ? 'text-red-600' : 'text-indigo-600'" class="hover:underline" @click="alternarAtivo(u)">
                                {{ u.ativo ? 'Desativar' : 'Reativar' }}
                            </button>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <DialogModal :show="formAberto" @close="formAberto = false">
            <template #title>{{ editado ? 'Editar usuário' : 'Novo usuário' }}</template>
            <template #content>
                <form id="form-usuario" class="space-y-4" @submit.prevent="salvar">
                    <div>
                        <InputLabel for="nome" value="Nome" />
                        <TextInput id="nome" v-model="form.nome" type="text" class="mt-1 block w-full" maxlength="255" required />
                        <InputError :message="form.errors.nome" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="email" value="E-mail" />
                        <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" maxlength="255" required autocomplete="off" />
                        <InputError :message="form.errors.email" class="mt-1" />
                    </div>
                    <p v-if="editado?.admin">O administrador vê todas as áreas.</p>
                    <fieldset v-else>
                        <div class="flex items-center justify-between">
                            <legend class="font-medium text-sm text-gray-700">Áreas que a pessoa pode ver</legend>
                            <button type="button" class="text-sm text-indigo-600 hover:underline" @click="marcarTodas">
                                {{ form.areas.length === todas_areas.length ? 'Desmarcar todas' : 'Marcar todas' }}
                            </button>
                        </div>
                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label v-for="a in todas_areas" :key="a.chave" class="flex items-start gap-2">
                                <Checkbox v-model:checked="form.areas" :value="a.chave" class="mt-0.5" />
                                <span>
                                    <span class="block text-sm text-gray-900">{{ a.rotulo }}</span>
                                    <span v-if="a.chave === 'suporte'" class="block text-xs text-gray-500">Inclui a caixa de Atendimento</span>
                                    <span v-if="a.chave === 'gestao'" class="block text-xs text-gray-500">Estratégias gerais da empresa</span>
                                </span>
                            </label>
                        </div>
                        <InputError :message="form.errors.areas" class="mt-1" />
                    </fieldset>
                </form>
            </template>
            <template #footer>
                <SecondaryButton @click="formAberto = false">Cancelar</SecondaryButton>
                <PrimaryButton form="form-usuario" class="ms-3" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">Salvar</PrimaryButton>
            </template>
        </DialogModal>

        <DialogModal :show="link !== null" @close="link = null">
            <template #title>Link para criar a senha</template>
            <template #content>
                <p>Envie este link para {{ link?.nome }}. Com ele a pessoa cria a própria senha. Vale por 24 horas e só pode ser usado uma vez.</p>
                <TextInput :model-value="link?.url" type="text" class="mt-3 block w-full text-sm" readonly aria-label="Link para criar a senha" @focus="$event.target.select()" />
            </template>
            <template #footer>
                <SecondaryButton @click="link = null">Fechar</SecondaryButton>
                <PrimaryButton type="button" class="ms-3" @click="copiar">{{ copiado ? 'Copiado' : 'Copiar link' }}</PrimaryButton>
            </template>
        </DialogModal>
    </AppLayout>
</template>
