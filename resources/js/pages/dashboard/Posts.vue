<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MisPosts from '@/components/MisPosts.vue';
import { dashboard } from '@/routes';
import { posts as dashboardPosts } from '@/routes/dashboard';
import type { Post } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Panel',
                href: dashboard(),
            },
            {
                title: 'Posts',
                href: dashboardPosts(),
            },
        ],
    },
});

defineProps<{
    posts: Post[];
}>();

const page = usePage();
const exito = computed(() => page.props.flash.success);
</script>

<template>
    <Head title="Posts" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <h1 class="text-2xl font-bold">Mis posts</h1>

        <p
            v-if="exito"
            class="rounded-lg border border-green-600/30 bg-green-50 px-4 py-3 text-sm text-green-700 dark:bg-green-950 dark:text-green-300"
        >
            {{ exito }}
        </p>

        <MisPosts :posts="posts" />
    </div>
</template>
