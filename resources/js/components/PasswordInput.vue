<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { AlertCircle, Eye, EyeOff } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    class?: HTMLAttributes['class'];
    autofocus?: boolean;
    invalid?: boolean;
}>();

const showPassword = ref(false);
const hasValue = ref(false);
const inputRef = useTemplateRef('inputRef');

const inputElement = (): HTMLInputElement | undefined => inputRef.value?.$el;

const syncValue = () => {
    hasValue.value = (inputElement()?.value.length ?? 0) > 0;

    if (!hasValue.value) {
        showPassword.value = false;
    }
};

const syncAfterReset = () => setTimeout(syncValue);

let stopListening: (() => void) | undefined;

onMounted(() => {
    syncValue();
    inputElement()?.form?.addEventListener('reset', syncAfterReset);
    stopListening = router.on('finish', syncAfterReset);
});

onBeforeUnmount(() => {
    inputElement()?.form?.removeEventListener('reset', syncAfterReset);
    stopListening?.();
});

defineExpose({
    $el: inputRef,
    focus: () => inputRef.value?.$el?.focus(),
});
</script>

<template>
    <div class="relative">
        <Input
            v-focus="props.autofocus"
            ref="inputRef"
            :type="showPassword ? 'text' : 'password'"
            :aria-invalid="props.invalid || undefined"
            :class="
                cn(
                    hasValue && 'pr-10',
                    props.invalid && (hasValue ? 'pr-17' : 'pr-10'),
                    props.class,
                )
            "
            v-bind="$attrs"
            @input="syncValue"
        />
        <AlertCircle
            v-if="props.invalid"
            aria-hidden="true"
            :class="
                cn(
                    'pointer-events-none absolute top-1/2 size-5 -translate-y-1/2 text-red-600 dark:text-red-500',
                    hasValue ? 'right-10' : 'right-3',
                )
            "
        />
        <button
            v-show="hasValue"
            type="button"
            @click="showPassword = !showPassword"
            class="absolute inset-y-0 right-0 flex items-center rounded-r-md px-3 text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none"
            :aria-label="
                showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'
            "
            :tabindex="-1"
        >
            <EyeOff v-if="showPassword" class="size-4" />
            <Eye v-else class="size-4" />
        </button>
    </div>
</template>
