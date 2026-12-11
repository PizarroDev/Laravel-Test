<script setup lang="ts">
import { ArrowLeft, CircleAlert } from '@lucide/vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { create, destroyMany, update } from '@/actions/App/Http/Controllers/PostController';
import InputError from '@/components/InputError.vue';

type Post = {
    id: number;
    nombre: string;
    descripcion: string;
    created_at: string;
};

const props = defineProps<{
    posts: Post[];
}>();

const seleccionados = ref<number[]>([]);

const todosSeleccionados = computed(
    () => props.posts.length > 0 && seleccionados.value.length === props.posts.length,
);

function alternarTodos() {
    seleccionados.value = todosSeleccionados.value ? [] : props.posts.map((p) => p.id);
}

const eliminando = ref(false);
const errorEliminar = ref('');

function eliminarSeleccionados() {
    const cantidad = seleccionados.value.length;

    if (!confirm(`¿Eliminar ${cantidad} post${cantidad === 1 ? '' : 's'}?`)) {
        return;
    }

    errorEliminar.value = '';

    router.delete(destroyMany.url(), {
        data: { ids: seleccionados.value },
        preserveScroll: true,
        onStart: () => (eliminando.value = true),
        onFinish: () => (eliminando.value = false),
        onSuccess: () => {
            seleccionados.value = [];
            cancelarEdicion();
        },
        onError: (errores) => {
            errorEliminar.value = Object.values(errores)[0] ?? '';
        },
    });
}

const editandoId = ref<number | null>(null);

const form = useForm({
    nombre: '',
    descripcion: '',
});

function editarSeleccionado() {
    const post = props.posts.find((p) => p.id === seleccionados.value[0]);

    if (!post) {
        return;
    }

    editandoId.value = post.id;
    form.clearErrors();
    form.nombre = post.nombre;
    form.descripcion = post.descripcion;
}

function cancelarEdicion() {
    editandoId.value = null;
    form.reset();
    form.clearErrors();
}

function guardarEdicion() {
    if (editandoId.value === null) {
        return;
    }

    form.submit(update(editandoId.value), {
        preserveScroll: true,
        onSuccess: () => {
            cancelarEdicion();
            seleccionados.value = [];
        },
    });
}
</script>

<template>
    <Head title="Posts guardados" />
    <div class="min-h-screen bg-white px-4 py-10 text-neutral-900 dark:bg-neutral-950 dark:text-white">
        <div class="mx-auto max-w-2xl">
            <div class="mb-6 flex items-center justify-between">
                <Link
                    :href="create()"
                    aria-label="Volver a crear post"
                    class="rounded-full transition duration-150 hover:-translate-y-1 hover:shadow-md active:translate-y-0 active:shadow-none border border-neutral-300 p-2 hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-900"
                >
                    <ArrowLeft class="size-5" />
                </Link>
                <h1 class="text-3xl font-bold">Posts guardados</h1>
            </div>

            <p v-if="posts.length === 0" class="text-neutral-500">Todavía no hay posts.</p>

            <div
                v-else
                class="mb-4 flex items-center justify-between rounded-lg border border-neutral-200 px-4 py-3 dark:border-neutral-800"
            >
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" class="size-4" :checked="todosSeleccionados" @change="alternarTodos" />
                    {{ seleccionados.length > 0 ? `${seleccionados.length} seleccionado(s)` : 'Seleccionar todos' }}
                </label>

                <div v-if="seleccionados.length > 0" class="flex gap-2">
                    <button
                        type="button"
                        :disabled="seleccionados.length !== 1 || editandoId !== null"
                        :title="seleccionados.length !== 1 ? 'Selecciona un solo post para editar' : ''"
                        class="rounded-md transition duration-150 enabled:hover:-translate-y-1 enabled:hover:shadow-md enabled:active:translate-y-0 enabled:active:shadow-none border border-neutral-300 px-3 py-1.5 text-sm hover:bg-neutral-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-neutral-700 dark:hover:bg-neutral-900"
                        @click="editarSeleccionado"
                    >
                        Editar
                    </button>
                    <button
                        type="button"
                        :disabled="eliminando"
                        class="rounded-md transition duration-150 enabled:hover:-translate-y-1 enabled:hover:shadow-md enabled:active:translate-y-0 enabled:active:shadow-none bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700 disabled:opacity-50"
                        @click="eliminarSeleccionados"
                    >
                        {{ eliminando ? 'Eliminando...' : 'Eliminar' }}
                    </button>
                </div>
            </div>

            <InputError class="mb-4" :message="errorEliminar" />

            <ul class="space-y-4">
                <li
                    v-for="post in posts"
                    :key="post.id"
                    class="rounded-lg border p-4"
                    :class="
                        seleccionados.includes(post.id)
                            ? 'border-blue-500 bg-blue-50 dark:bg-blue-950/30'
                            : 'border-neutral-200 dark:border-neutral-800'
                    "
                >
                    <form v-if="editandoId === post.id" class="space-y-3" @submit.prevent="guardarEdicion">
                        <div class="text-xs text-neutral-500">Editando #{{ post.id }}</div>
                        <div>
                            <div class="relative">
                                <input
                                    v-model="form.nombre"
                                    name="nombre"
                                    aria-label="Nombre"
                                    maxlength="50"
                                    type="text"
                                    :aria-invalid="!!form.errors.nombre"
                                    class="w-full rounded-md border border-neutral-300 bg-transparent px-3 py-2 aria-invalid:border-red-600 aria-invalid:pr-10 aria-invalid:outline-red-600 dark:border-neutral-700 dark:aria-invalid:border-red-500 dark:aria-invalid:outline-red-500"
                                    @input="form.clearErrors('nombre')"
                                />
                                <CircleAlert
                                    v-if="form.errors.nombre"
                                    aria-hidden="true"
                                    class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 size-5 text-red-600 dark:text-red-500"
                                />
                            </div>
                            <div class="mt-1 flex justify-between gap-2">
                                <InputError :message="form.errors.nombre" />
                                <span class="ml-auto shrink-0 text-sm text-neutral-500">{{ form.nombre.length }}/50</span>
                            </div>
                        </div>
                        <div>
                            <div class="relative">
                                <textarea
                                    v-model="form.descripcion"
                                    name="descripcion"
                                    aria-label="Descripción"
                                    maxlength="100"
                                    rows="4"
                                    :aria-invalid="!!form.errors.descripcion"
                                    class="w-full rounded-md border border-neutral-300 bg-transparent px-3 py-2 aria-invalid:border-red-600 aria-invalid:pr-10 aria-invalid:outline-red-600 dark:border-neutral-700 dark:aria-invalid:border-red-500 dark:aria-invalid:outline-red-500"
                                    @input="form.clearErrors('descripcion')"
                                ></textarea>
                                <CircleAlert
                                    v-if="form.errors.descripcion"
                                    aria-hidden="true"
                                    class="pointer-events-none absolute right-3 top-2.5 size-5 text-red-600 dark:text-red-500"
                                />
                            </div>
                            <div class="mt-1 flex justify-between gap-2">
                                <InputError :message="form.errors.descripcion" />
                                <span class="ml-auto shrink-0 text-sm text-neutral-500">{{ form.descripcion.length }}/100</span>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-md transition duration-150 enabled:hover:-translate-y-1 enabled:hover:shadow-md enabled:active:translate-y-0 enabled:active:shadow-none bg-neutral-900 px-3 py-1.5 text-sm text-white disabled:opacity-50 dark:bg-white dark:text-neutral-900"
                            >
                                {{ form.processing ? 'Guardando...' : 'Guardar' }}
                            </button>
                            <button
                                type="button"
                                class="rounded-md transition duration-150 enabled:hover:-translate-y-1 enabled:hover:shadow-md enabled:active:translate-y-0 enabled:active:shadow-none border border-neutral-300 px-3 py-1.5 text-sm dark:border-neutral-700"
                                @click="cancelarEdicion"
                            >
                                Cancelar
                            </button>
                        </div>
                    </form>

                    <label v-else class="flex cursor-pointer gap-3">
                        <input v-model="seleccionados" type="checkbox" :value="post.id" class="mt-1 size-4 shrink-0" />
                        <div>
                            <div class="mb-1 text-xs text-neutral-500">#{{ post.id }}</div>
                            <h2 class="text-lg font-semibold">{{ post.nombre }}</h2>
                            <p class="whitespace-pre-line text-neutral-700 dark:text-neutral-300">{{ post.descripcion }}</p>
                        </div>
                    </label>
                </li>
            </ul>
        </div>
    </div>
</template>
