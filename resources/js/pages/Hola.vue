<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { create } from '@/actions/App/Http/Controllers/PostController';
</script>

<template>
    <Head title="Hola" />
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 bg-white dark:bg-neutral-950">
        <h1 class="text-5xl font-bold text-neutral-900 dark:text-white">Hola Laravel</h1>
        <Link :href="create()" class="text-lg text-blue-600 underline hover:text-blue-800 dark:text-blue-400">Posts</Link>
    </div>
</template>
