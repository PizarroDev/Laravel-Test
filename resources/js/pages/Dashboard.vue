<script setup lang="ts">
import { Form, Head, Link, router, usePage } from "@inertiajs/vue3";
import {
    ChevronLeft,
    ChevronRight,
    Eye,
    LogOut,
    Search,
    Trash2,
} from "@lucide/vue";
import { computed, ref, watch } from "vue";
import {
    destroy as destroyUser,
    updateRole,
} from "@/actions/App/Http/Controllers/Admin/UserController";
import InputError from "@/components/InputError.vue";
import MisPosts from "@/components/MisPosts.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import SelectorAsignacion from "@/components/SelectorAsignacion.vue";
import UsuarioDetalleModal from "@/components/UsuarioDetalleModal.vue";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { dashboard, logout } from "@/routes";
import type { Post } from "@/types";

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: "Panel",
                href: dashboard(),
            },
        ],
    },
});

type Usuario = {
    id: number;
    name: string;
    email: string | null;
    roles: string[];
    created_at: string;
    es_actual: boolean;
    puede_eliminar: boolean;
};

type Paginado<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    posts: Post[];
    esAdmin: boolean;
    buscar: string;
    roles: string[];
    usuarios: Paginado<Usuario> | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

function formatearFecha(fecha: string) {
    return new Date(fecha).toLocaleDateString("es");
}

const nombresRoles: Record<string, string> = {
    admin: "Administrador",
    user: "Usuario",
};

function nombreRol(rol: string) {
    return nombresRoles[rol] ?? rol;
}

const busqueda = ref(props.buscar);
let temporizadorBusqueda: ReturnType<typeof setTimeout> | undefined;

watch(busqueda, (valor) => {
    clearTimeout(temporizadorBusqueda);
    temporizadorBusqueda = setTimeout(() => {
        router.get(
            dashboard.url(),
            valor.trim() ? { buscar: valor.trim() } : {},
            {
                only: ["usuarios", "buscar"],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 300);
});

const borradores = ref<Record<number, string[]>>({});
const actualizandoRolesId = ref<number | null>(null);
const erroresRoles = ref<Record<number, string>>({});

function rolesSeleccionados(u: Usuario) {
    return borradores.value[u.id] ?? u.roles;
}

function rolBloqueado(u: Usuario, rol: string) {
    const seleccionados = rolesSeleccionados(u);

    if (!seleccionados.includes(rol)) {
        return false;
    }

    return seleccionados.length === 1 || (u.es_actual && rol === "admin");
}

function alternarRol(u: Usuario, rol: string, marcado: boolean) {
    const actuales = rolesSeleccionados(u).filter((r) => r !== rol);

    borradores.value[u.id] = marcado ? [...actuales, rol] : actuales;
    delete erroresRoles.value[u.id];
}

function descartarRoles(u: Usuario) {
    if (actualizandoRolesId.value === u.id) {
        return;
    }

    delete borradores.value[u.id];
}

function hayCambios(u: Usuario) {
    const seleccionados = rolesSeleccionados(u);

    return (
        seleccionados.length !== u.roles.length ||
        seleccionados.some((r) => !u.roles.includes(r))
    );
}

function guardarRoles(u: Usuario) {
    delete erroresRoles.value[u.id];

    router.patch(
        updateRole.url(u.id),
        { roles: rolesSeleccionados(u) },
        {
            preserveScroll: true,
            onStart: () => (actualizandoRolesId.value = u.id),
            onFinish: () => (actualizandoRolesId.value = null),
            onSuccess: () => delete borradores.value[u.id],
            onError: (errores) => {
                erroresRoles.value[u.id] =
                    errores.roles ??
                    Object.values(errores)[0] ??
                    "No se pudieron actualizar los roles.";
            },
        },
    );
}

const usuarioDetalleId = ref<number | null>(null);

const usuarioAEliminar = ref<Usuario | null>(null);
</script>

<template>
    <Head title="Panel" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold">Hola, {{ user.name }}</h1>
            <Button as-child variant="outline">
                <Link
                    :href="logout()"
                    as="button"
                    @click="router.flushAll()"
                    data-test="dashboard-logout-button"
                >
                    <LogOut class="mr-2 h-4 w-4" />
                    Cerrar sesión
                </Link>
            </Button>
        </div>

        <section
            v-if="esAdmin && usuarios"
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <div class="flex flex-wrap items-center justify-between gap-4 p-4">
                <h2 class="text-lg font-semibold">Usuarios</h2>
                <div class="relative w-full sm:w-72">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="busqueda"
                        type="search"
                        placeholder="Buscar por nombre o email"
                        class="pl-9"
                        aria-label="Buscar usuarios"
                    />
                </div>
            </div>
            <table class="w-full text-left text-sm">
                <thead
                    class="border-y border-sidebar-border/70 text-muted-foreground dark:border-sidebar-border"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Nombre</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Roles</th>
                        <th class="px-4 py-3 font-medium">Registro</th>
                        <th class="px-4 py-3 font-medium">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="usuarios.data.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No se encontraron usuarios.
                        </td>
                    </tr>
                    <tr
                        v-for="u in usuarios.data"
                        :key="u.id"
                        class="border-b border-sidebar-border/70 last:border-0 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-3 font-medium">
                            {{ u.name }}
                            <span
                                v-if="u.es_actual"
                                class="ml-1 text-xs font-normal text-muted-foreground"
                                >(tú)</span
                            >
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ u.email ?? "—" }}
                        </td>
                        <td class="px-4 py-3">
                            <SelectorAsignacion
                                titulo="Roles"
                                :opciones="roles"
                                :actuales="u.roles"
                                :seleccionados="rolesSeleccionados(u)"
                                :etiqueta="nombreRol"
                                :bloqueado="(rol) => rolBloqueado(u, rol)"
                                :hay-cambios="hayCambios(u)"
                                :guardando="actualizandoRolesId === u.id"
                                :error="erroresRoles[u.id]"
                                :ayuda="
                                    u.es_actual
                                        ? 'No puedes quitarte el rol de administrador.'
                                        : undefined
                                "
                                sin-asignar="Sin rol"
                                sin-opciones="No hay roles configurados."
                                @alternar="
                                    (rol, marcado) =>
                                        alternarRol(u, rol, marcado)
                                "
                                @guardar="guardarRoles(u)"
                                @descartar="descartarRoles(u)"
                            />
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ formatearFecha(u.created_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    @click="usuarioDetalleId = u.id"
                                >
                                    <Eye class="mr-1 h-4 w-4" />
                                    Ver
                                </Button>
                                <Button
                                    v-if="u.puede_eliminar"
                                    type="button"
                                    size="sm"
                                    variant="destructive"
                                    @click="usuarioAEliminar = u"
                                >
                                    <Trash2 class="mr-1 h-4 w-4" />
                                    Eliminar
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div
                v-if="usuarios.last_page > 1"
                class="flex items-center justify-between gap-4 border-t border-sidebar-border/70 p-4 text-sm text-muted-foreground dark:border-sidebar-border"
            >
                <span
                    >Página {{ usuarios.current_page }} de
                    {{ usuarios.last_page }} ·
                    {{ usuarios.total }} usuarios</span
                >
                <div class="flex gap-2">
                    <Button
                        v-if="usuarios.prev_page_url"
                        as-child
                        size="sm"
                        variant="outline"
                    >
                        <Link :href="usuarios.prev_page_url" preserve-scroll>
                            <ChevronLeft class="h-4 w-4" />
                            Anterior
                        </Link>
                    </Button>
                    <Button
                        v-if="usuarios.next_page_url"
                        as-child
                        size="sm"
                        variant="outline"
                    >
                        <Link :href="usuarios.next_page_url" preserve-scroll>
                            Siguiente
                            <ChevronRight class="h-4 w-4" />
                        </Link>
                    </Button>
                </div>
            </div>
        </section>

        <UsuarioDetalleModal
            v-if="esAdmin"
            :usuario-id="usuarioDetalleId"
            :etiqueta-rol="nombreRol"
            @cerrar="usuarioDetalleId = null"
        />

        <Dialog
            :open="usuarioAEliminar !== null"
            @update:open="(abierto) => !abierto && (usuarioAEliminar = null)"
        >
            <DialogContent v-if="usuarioAEliminar">
                <Form
                    v-bind="destroyUser.form(usuarioAEliminar.id)"
                    :options="{ preserveScroll: true }"
                    @success="usuarioAEliminar = null"
                    class="space-y-6"
                    v-slot="{ errors, processing }"
                >
                    <DialogHeader class="space-y-3">
                        <DialogTitle
                            >¿Eliminar a
                            {{ usuarioAEliminar.name }}?</DialogTitle
                        >
                        <DialogDescription>
                            Se eliminarán el usuario y todos sus posts. Esta
                            acción no se puede deshacer. Ingresa tu contraseña
                            de administrador para confirmar.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="admin-password" class="sr-only"
                            >Contraseña</Label
                        >
                        <PasswordInput
                            id="admin-password"
                            name="password"
                            placeholder="Contraseña"
                            autocomplete="current-password"
                            autofocus
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="secondary"
                                >Cancelar</Button
                            >
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="processing"
                        >
                            Eliminar usuario
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>

        <MisPosts v-if="!esAdmin" :posts="posts" />
    </div>
</template>
