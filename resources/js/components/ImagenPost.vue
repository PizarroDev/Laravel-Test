<script setup lang="ts">
import { X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { ref } from 'vue';

defineProps<{
    src: string;
    alt: string;
}>();

const abierto = ref(false);
</script>

<template>
    <button
        type="button"
        class="group block w-full max-w-md cursor-zoom-in overflow-hidden rounded-lg border border-sidebar-border/70 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none dark:border-sidebar-border"
        :aria-label="`Ampliar imagen de ${alt}`"
        @click="abierto = true"
    >
        <img
            :src="src"
            :alt="alt"
            loading="lazy"
            class="h-48 w-full object-cover transition duration-200 group-hover:scale-[1.02] group-hover:opacity-90"
        />
    </button>

    <DialogRoot v-model:open="abierto">
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-black/80 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0"
            />
            <DialogContent
                :aria-describedby="undefined"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
                @click.self="abierto = false"
            >
                <DialogTitle class="sr-only">{{ alt }}</DialogTitle>
                <img
                    :src="src"
                    :alt="alt"
                    class="max-h-[85vh] max-w-[90vw] rounded-lg object-contain shadow-2xl"
                />
                <DialogClose
                    class="absolute top-4 right-4 inline-flex items-center gap-1.5 rounded-md bg-white/10 px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-white/20 focus-visible:ring-[3px] focus-visible:ring-white/50 focus-visible:outline-none"
                >
                    <X class="size-4" />
                    Cerrar
                </DialogClose>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
