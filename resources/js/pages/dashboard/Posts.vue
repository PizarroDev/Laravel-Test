<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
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
</script>

<template>
    <Head title="Posts" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <h1 class="text-2xl font-bold">Mis posts</h1>

        <MisPosts :posts="posts" />
    </div>
</template>
