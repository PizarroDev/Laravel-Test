<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Hola" />
    <div
        class="flex min-h-screen flex-col items-center justify-center gap-6 bg-white dark:bg-neutral-950"
    >
        <h1 class="text-5xl font-bold text-neutral-900 dark:text-white">
            Hola Laravel
        </h1>
        <a
            href="/login"
            class="text-lg text-blue-600 underline hover:text-blue-800 dark:text-blue-400"
            >Iniciar sesión</a
        >
    </div>
</template>
