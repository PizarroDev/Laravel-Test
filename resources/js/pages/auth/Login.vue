<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, Clock } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { hola, register } from '@/routes';
import { store } from '@/routes/login';

const props = defineProps<{
    lockoutSeconds: number;
}>();

defineOptions({
    layout: {
        title: 'Inicia sesión en tu cuenta',
        description: 'Ingresa tu nombre de usuario y contraseña',
    },
});

const form = useForm({ name: '', password: '' });

const submit = () =>
    form.post(store.url(), { onFinish: () => form.reset('password') });

const restante = ref(0);
let timer: ReturnType<typeof setInterval> | undefined;

// Se observa la página entera: un segundo bloqueo trae el mismo número de segundos.
const page = usePage();
watch(
    () => page.props,
    () => {
        clearInterval(timer);
        const fin = Date.now() + props.lockoutSeconds * 1000;
        const tick = () => {
            restante.value = Math.max(0, Math.ceil((fin - Date.now()) / 1000));

            if (restante.value === 0) {
                clearInterval(timer);
            }
        };
        tick();
        timer = setInterval(tick, 250);
    },
    { immediate: true },
);

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head title="Iniciar sesión" />

    <Link
        :href="hola()"
        class="absolute top-4 left-4 inline-flex items-center gap-2 rounded-md px-4 py-2 text-base text-foreground underline underline-offset-4 transition-colors duration-200 hover:bg-accent hover:text-accent-foreground"
    >
        <ArrowLeft aria-hidden="true" class="size-5" />
        Volver
    </Link>

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <div
            v-if="restante > 0"
            role="alert"
            data-lockout-alert
            class="flex items-start gap-2 rounded-md border border-amber-600/30 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-500/40 dark:bg-amber-950 dark:text-amber-300"
        >
            <Clock aria-hidden="true" class="mt-0.5 size-4 shrink-0" />
            <p>
                Demasiados intentos fallidos. Espera {{ restante }} segundos
                para volver a intentarlo.
            </p>
        </div>

        <div
            v-else-if="page.props.errors.credenciales"
            role="alert"
            class="flex items-start gap-2 rounded-md border border-red-600/30 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/40 dark:bg-red-950 dark:text-red-300"
        >
            <AlertCircle aria-hidden="true" class="mt-0.5 size-4 shrink-0" />
            <p>{{ page.props.errors.credenciales }}</p>
        </div>

        <div class="grid gap-2">
            <Label for="name">Nombre de usuario</Label>
            <div class="relative">
                <Input
                    id="name"
                    v-model="form.name"
                    v-focus
                    type="text"
                    autocomplete="username"
                    placeholder="Nombre de usuario"
                    :aria-invalid="!!form.errors.name || undefined"
                    :class="{ 'pr-10': form.errors.name }"
                    @input="form.clearErrors('name')"
                />
                <AlertCircle
                    v-if="form.errors.name"
                    aria-hidden="true"
                    class="pointer-events-none absolute top-1/2 right-3 size-5 -translate-y-1/2 text-red-600 dark:text-red-500"
                />
            </div>
            <InputError :message="form.errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="password">Contraseña</Label>
            <PasswordInput
                id="password"
                v-model="form.password"
                autocomplete="current-password"
                placeholder="Contraseña"
                :invalid="!!form.errors.password"
                @input="form.clearErrors('password')"
            />
            <InputError :message="form.errors.password" />
            <p
                class="text-right text-sm"
                :class="
                    page.props.errors.credenciales
                        ? 'font-medium text-foreground'
                        : 'text-muted-foreground'
                "
            >
                ¿Olvidaste tu contraseña? Contacta a un administrador.
            </p>
        </div>

        <Button
            type="submit"
            class="mt-4 w-full"
            :disabled="form.processing || restante > 0"
        >
            <Spinner v-if="form.processing" />
            {{ restante > 0 ? `Espera ${restante}s...` : 'Iniciar sesión' }}
        </Button>

        <p class="text-center text-sm text-muted-foreground">
            ¿No tienes una cuenta?
            <Link
                :href="register()"
                class="text-foreground underline underline-offset-4"
                >Regístrate</Link
            >
        </p>
    </form>
</template>
