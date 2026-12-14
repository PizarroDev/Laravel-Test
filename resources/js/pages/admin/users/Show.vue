<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Cuenta = {
    id: number;
    name: string;
    email: string | null;
    roles: string[];
    created_at: string;
    posts_count: number;
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Panel',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    cuenta: Cuenta;
}>();

const fechaRegistro = new Date(props.cuenta.created_at).toLocaleString('es');
</script>

<template>
    <Head :title="`Usuario ${cuenta.name}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold">{{ cuenta.name }}</h1>
            <Button as-child variant="outline">
                <Link :href="dashboard()">
                    <ArrowLeft class="mr-2 h-4 w-4" />
                    Volver al panel
                </Link>
            </Button>
        </div>

        <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 class="mb-4 text-lg font-semibold">Datos de la cuenta</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-[max-content_1fr] sm:gap-x-8">
                <dt class="font-medium text-muted-foreground">Nombre</dt>
                <dd>{{ cuenta.name }}</dd>
                <dt class="font-medium text-muted-foreground">Email</dt>
                <dd>{{ cuenta.email ?? '—' }}</dd>
                <dt class="font-medium text-muted-foreground">Rol</dt>
                <dd>{{ cuenta.roles.length ? cuenta.roles.join(', ') : 'Sin rol' }}</dd>
                <dt class="font-medium text-muted-foreground">Fecha de registro</dt>
                <dd>{{ fechaRegistro }}</dd>
                <dt class="font-medium text-muted-foreground">Cantidad de posts</dt>
                <dd>{{ cuenta.posts_count }}</dd>
            </dl>
        </section>
    </div>
</template>
