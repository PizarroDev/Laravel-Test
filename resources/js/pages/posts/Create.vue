<script setup lang="ts">
import { ArrowRight, CircleAlert } from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { index, store } from '@/actions/App/Http/Controllers/PostController';
import InputError from '@/components/InputError.vue';
import { hola } from '@/routes';

const form = useForm({
    nombre: '',
    descripcion: '',
});

function guardar() {
    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Crear post" />
    <div class="min-h-screen bg-white px-4 py-10 text-neutral-900 dark:bg-neutral-950 dark:text-white">
        <div class="mx-auto max-w-2xl">
            <Link :href="hola()" class="mb-4 inline-block text-sm text-blue-600 underline hover:text-blue-800 dark:text-blue-400">Ir a Hola</Link>

            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-3xl font-bold">Crear post</h1>
                <Link
                    :href="index()"
                    aria-label="Ver posts guardados"
                    class="rounded-full transition duration-150 hover:-translate-y-1 hover:shadow-md active:translate-y-0 active:shadow-none border border-neutral-300 p-2 hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-900"
                >
                    <ArrowRight class="size-5" />
                </Link>
            </div>

            <form class="space-y-4 rounded-lg border border-neutral-200 p-6 dark:border-neutral-800" @submit.prevent="guardar">
                <div>
                    <label for="nombre" class="mb-1 inline-block text-sm font-medium">Nombre</label>
                    <div class="relative">
                        <input
                            id="nombre"
                            v-model="form.nombre"
                            name="nombre"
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
                    <label for="descripcion" class="mb-1 inline-block text-sm font-medium">Descripción</label>
                    <div class="relative">
                        <textarea
                            id="descripcion"
                            v-model="form.descripcion"
                            name="descripcion"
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

                <div class="flex items-center gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md transition duration-150 enabled:hover:-translate-y-1 enabled:hover:shadow-md enabled:active:translate-y-0 enabled:active:shadow-none bg-neutral-900 px-4 py-2 text-white disabled:opacity-50 dark:bg-white dark:text-neutral-900"
                    >
                        {{ form.processing ? 'Guardando...' : 'Crear post' }}
                    </button>
                    <span v-if="form.recentlySuccessful" class="text-sm text-green-600">Post guardado</span>
                </div>
            </form>
        </div>
    </div>
</template>
