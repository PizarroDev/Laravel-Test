<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { AlertCircle } from '@lucide/vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Crear una cuenta',
        description: 'Ingresa tus datos para crear tu cuenta',
    },
});
</script>

<template>
    <Head title="Registro" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        novalidate
        class="flex flex-col gap-6"
    >
        <div
            v-if="Object.keys(errors).length"
            role="alert"
            class="flex items-start gap-2 rounded-md border border-red-600/30 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/40 dark:bg-red-950 dark:text-red-300"
        >
            <svg
                aria-hidden="true"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="mt-0.5 size-4 shrink-0"
            >
                <circle cx="12" cy="12" r="10" />
                <line x1="12" x2="12" y1="8" y2="12" />
                <line x1="12" x2="12.01" y1="16" y2="16" />
            </svg>
            <p v-if="Object.keys(errors).length === 1">
                {{ Object.values(errors)[0] }}
            </p>
            <ul v-else class="flex flex-col gap-1">
                <li v-for="(message, field) in errors" :key="field">
                    {{ message }}
                </li>
            </ul>
        </div>

        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <div class="relative">
                    <Input
                        id="name"
                        type="text"
                        v-focus
                        :tabindex="1"
                        autocomplete="name"
                        name="name"
                        :aria-invalid="!!errors.name"
                        placeholder="Nombre de usuario"
                        :class="{ 'pr-10': errors.name }"
                    />
                    <AlertCircle
                        v-if="errors.name"
                        aria-hidden="true"
                        class="pointer-events-none absolute top-1/2 right-3 size-5 -translate-y-1/2 text-red-600 dark:text-red-500"
                    />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="password">Contraseña</Label>
                <PasswordInput
                    id="password"
                    :tabindex="2"
                    autocomplete="new-password"
                    name="password"
                    :invalid="!!errors.password"
                    placeholder="Contraseña"
                    :passwordrules="passwordRules"
                />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmar contraseña</Label>
                <PasswordInput
                    id="password_confirmation"
                    :tabindex="3"
                    autocomplete="new-password"
                    name="password_confirmation"
                    :invalid="!!errors.password_confirmation"
                    placeholder="Confirmar contraseña"
                    :passwordrules="passwordRules"
                />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="4"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Crear cuenta
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            ¿Ya tienes una cuenta?
            <a
                :href="login().url"
                class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                :tabindex="5"
                >Iniciar sesión</a
            >
        </div>
    </Form>
</template>
