<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    destroyMany,
    store,
    update,
} from '@/actions/App/Http/Controllers/PostController';
import ImagenPost from '@/components/ImagenPost.vue';
import InputError from '@/components/InputError.vue';
import PostFields from '@/components/PostFields.vue';
import { Button } from '@/components/ui/button';
import type { Post } from '@/types';

defineProps<{
    posts: Post[];
}>();

const page = usePage();
const can = computed(() => page.props.auth.can);

const nuevo = useForm({
    nombre: '',
    descripcion: '',
    image: null as File | null,
});

function crear() {
    nuevo.submit(store(), {
        preserveScroll: true,
        onSuccess: () => nuevo.reset(),
    });
}

const editandoId = ref<number | null>(null);

const editandoImagen = ref<string | null>(null);

const edicion = useForm({
    nombre: '',
    descripcion: '',
    image: null as File | null,
    remove_image: false,
}).transform((datos) => ({ ...datos, _method: 'put' }));

function editar(post: Post) {
    editandoId.value = post.id;
    editandoImagen.value = post.image_url;
    edicion.clearErrors();
    edicion.nombre = post.nombre;
    edicion.descripcion = post.descripcion;
    edicion.image = null;
    edicion.remove_image = false;
}

function cancelarEdicion() {
    editandoId.value = null;
    editandoImagen.value = null;
    edicion.reset();
    edicion.clearErrors();
}

function guardarEdicion() {
    if (editandoId.value === null) {
        return;
    }

    edicion.post(update.url(editandoId.value), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: cancelarEdicion,
    });
}

const eliminandoId = ref<number | null>(null);
const errorEliminar = ref('');

function eliminar(post: Post) {
    if (!confirm(`¿Eliminar el post "${post.nombre}"?`)) {
        return;
    }

    errorEliminar.value = '';

    router.delete(destroyMany.url(), {
        data: { ids: [post.id] },
        preserveScroll: true,
        onStart: () => (eliminandoId.value = post.id),
        onFinish: () => (eliminandoId.value = null),
        onSuccess: () => {
            if (editandoId.value === post.id) {
                cancelarEdicion();
            }
        },
        onError: (errores) => {
            errorEliminar.value = Object.values(errores)[0] ?? '';
        },
    });
}
</script>

<template>
    <div
        class="grid gap-6"
        :class="{
            'lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]': can['crear posts'],
        }"
    >
        <section
            v-if="can['crear posts']"
            class="h-fit rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            <h2 class="mb-4 text-lg font-semibold">Crear post</h2>
            <form class="grid gap-4" @submit.prevent="crear">
                <PostFields :form="nuevo" id-prefix="nuevo" />
                <Button
                    type="submit"
                    :disabled="nuevo.processing"
                    class="w-fit"
                >
                    {{ nuevo.processing ? 'Guardando...' : 'Crear post' }}
                </Button>
            </form>
        </section>

        <section
            class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            <h2 class="mb-4 text-lg font-semibold">Mis posts</h2>

            <InputError class="mb-4" :message="errorEliminar" />

            <p v-if="posts.length === 0" class="text-sm text-muted-foreground">
                Todavía no tienes posts.
            </p>

            <ul v-else class="grid gap-3">
                <li
                    v-for="post in posts"
                    :key="post.id"
                    class="rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                >
                    <form
                        v-if="editandoId === post.id"
                        class="grid gap-4"
                        @submit.prevent="guardarEdicion"
                    >
                        <PostFields
                            :form="edicion"
                            :id-prefix="`editar-${post.id}`"
                            :imagen-actual="editandoImagen"
                        />
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="edicion.processing"
                            >
                                {{
                                    edicion.processing
                                        ? 'Guardando...'
                                        : 'Guardar'
                                }}
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="cancelarEdicion"
                            >
                                Cancelar
                            </Button>
                        </div>
                    </form>

                    <div v-else class="grid gap-3">
                        <ImagenPost
                            v-if="post.image_url"
                            :src="post.image_url"
                            :alt="post.nombre"
                        />
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="font-semibold break-words">
                                    {{ post.nombre }}
                                </h3>
                                <p
                                    class="text-sm break-words whitespace-pre-line text-muted-foreground"
                                >
                                    {{ post.descripcion }}
                                </p>
                            </div>
                            <div
                                v-if="
                                    can['editar posts'] || can['eliminar posts']
                                "
                                class="flex shrink-0 gap-2"
                            >
                                <Button
                                    v-if="can['editar posts']"
                                    type="button"
                                    size="icon-sm"
                                    variant="outline"
                                    :aria-label="`Editar ${post.nombre}`"
                                    :disabled="editandoId !== null"
                                    @click="editar(post)"
                                >
                                    <Pencil />
                                </Button>
                                <Button
                                    v-if="can['eliminar posts']"
                                    type="button"
                                    size="icon-sm"
                                    variant="destructive"
                                    :aria-label="`Eliminar ${post.nombre}`"
                                    :disabled="eliminandoId === post.id"
                                    @click="eliminar(post)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
