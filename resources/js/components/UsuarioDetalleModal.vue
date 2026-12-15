<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { show as showUser } from '@/actions/App/Http/Controllers/Admin/UserController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

type PostDetalle = {
    id: number;
    nombre: string;
    descripcion: string;
    image_url: string | null;
    created_at: string;
};

type UsuarioDetalle = {
    id: number;
    name: string;
    email: string | null;
    email_verified_at: string | null;
    roles: string[];
    permisos: string[];
    created_at: string;
    updated_at: string;
    posts_count: number;
    posts: PostDetalle[];
};

const props = defineProps<{
    usuarioId: number | null;
    etiquetaRol: (rol: string) => string;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();

const abierto = computed(() => props.usuarioId !== null);
const detalle = ref<UsuarioDetalle | null>(null);
const cargando = ref(false);
const error = ref<string | null>(null);
let controlador: AbortController | undefined;

watch(
    () => props.usuarioId,
    async (id) => {
        controlador?.abort();

        if (id === null) {
            return;
        }

        controlador = new AbortController();
        detalle.value = null;
        error.value = null;
        cargando.value = true;

        try {
            const respuesta = await fetch(showUser.url(id), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controlador.signal,
            });

            if (!respuesta.ok) {
                throw new Error();
            }

            detalle.value = await respuesta.json();
        } catch (e) {
            if ((e as Error).name !== 'AbortError') {
                error.value = 'No se pudieron cargar los datos del usuario.';
            }
        } finally {
            cargando.value = false;
        }
    },
);

function formatearFecha(fecha: string | null) {
    return fecha ? new Date(fecha).toLocaleString('es') : '—';
}

function alCambiarApertura(valor: boolean) {
    if (!valor) {
        emit('cerrar');
    }
}
</script>

<template>
    <Dialog :open="abierto" @update:open="alCambiarApertura">
        <DialogContent class="flex max-h-[85vh] flex-col sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{
                    detalle?.name ?? 'Detalle del usuario'
                }}</DialogTitle>
                <DialogDescription
                    >Datos de la cuenta, roles, permisos y posts
                    asociados.</DialogDescription
                >
            </DialogHeader>

            <div class="-mx-6 min-h-0 flex-1 overflow-y-auto px-6">
                <div v-if="cargando" class="flex justify-center py-10">
                    <Spinner class="size-6" />
                </div>

                <p
                    v-else-if="error"
                    class="py-6 text-center text-sm text-destructive"
                >
                    {{ error }}
                </p>

                <div v-else-if="detalle" class="flex flex-col gap-6">
                    <dl
                        class="grid gap-3 text-sm sm:grid-cols-[max-content_1fr] sm:gap-x-8"
                    >
                        <dt class="font-medium text-muted-foreground">
                            Nombre
                        </dt>
                        <dd>{{ detalle.name }}</dd>
                        <dt class="font-medium text-muted-foreground">Email</dt>
                        <dd>{{ detalle.email ?? '—' }}</dd>
                        <dt class="font-medium text-muted-foreground">
                            Email verificado
                        </dt>
                        <dd>{{ formatearFecha(detalle.email_verified_at) }}</dd>
                        <dt class="font-medium text-muted-foreground">Roles</dt>
                        <dd>
                            {{
                                detalle.roles.length
                                    ? detalle.roles.map(etiquetaRol).join(', ')
                                    : 'Sin rol'
                            }}
                        </dd>
                        <dt class="font-medium text-muted-foreground">
                            Permisos
                        </dt>
                        <dd>
                            {{
                                detalle.permisos.length
                                    ? detalle.permisos.join(', ')
                                    : 'Sin permisos'
                            }}
                        </dd>
                        <dt class="font-medium text-muted-foreground">
                            Fecha de registro
                        </dt>
                        <dd>{{ formatearFecha(detalle.created_at) }}</dd>
                        <dt class="font-medium text-muted-foreground">
                            Última actualización
                        </dt>
                        <dd>{{ formatearFecha(detalle.updated_at) }}</dd>
                        <dt class="font-medium text-muted-foreground">
                            Cantidad de posts
                        </dt>
                        <dd>{{ detalle.posts_count }}</dd>
                    </dl>

                    <section>
                        <h3 class="mb-3 text-sm font-semibold">Posts</h3>
                        <p
                            v-if="detalle.posts.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Este usuario no tiene posts.
                        </p>
                        <ul v-else class="flex flex-col gap-3">
                            <li
                                v-for="post in detalle.posts"
                                :key="post.id"
                                class="flex gap-3 rounded-lg border border-sidebar-border/70 p-3 dark:border-sidebar-border"
                            >
                                <img
                                    v-if="post.image_url"
                                    :src="post.image_url"
                                    :alt="post.nombre"
                                    class="h-16 w-16 shrink-0 rounded-md object-cover"
                                />
                                <div class="min-w-0">
                                    <p class="font-medium">{{ post.nombre }}</p>
                                    <p
                                        class="text-sm break-words text-muted-foreground"
                                    >
                                        {{ post.descripcion }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ formatearFecha(post.created_at) }}
                                    </p>
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>

            <DialogFooter>
                <DialogClose as-child>
                    <Button type="button" variant="outline">Cerrar</Button>
                </DialogClose>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
