<script setup lang="ts">
import { ChevronDown, Save } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const props = withDefaults(
    defineProps<{
        titulo: string;
        opciones: string[];
        actuales: string[];
        seleccionados: string[];
        etiqueta?: (valor: string) => string;
        bloqueado?: (valor: string) => boolean;
        hayCambios?: boolean;
        guardando?: boolean;
        error?: string;
        ayuda?: string;
        sinAsignar?: string;
        sinOpciones?: string;
    }>(),
    {
        etiqueta: (valor: string) => valor,
        bloqueado: () => false,
        hayCambios: false,
        guardando: false,
        sinAsignar: 'Ninguno',
        sinOpciones: 'No hay opciones disponibles.',
    },
);

const emit = defineEmits<{
    alternar: [valor: string, marcado: boolean];
    guardar: [];
    descartar: [];
}>();

const abierto = ref(false);
const maxVisibles = 2;

const visibles = computed(() => props.actuales.slice(0, maxVisibles));
const restantes = computed(() => props.actuales.length - visibles.value.length);

watch(abierto, (valor) => {
    if (!valor) {
        emit('descartar');
    }
});

watch(
    () => props.guardando,
    (valor, anterior) => {
        if (anterior && !valor && !props.error) {
            abierto.value = false;
        }
    },
);
</script>

<template>
    <div class="grid gap-1">
        <DropdownMenu v-model:open="abierto">
            <DropdownMenuTrigger as-child>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-auto min-h-8 w-48 justify-between gap-2 py-1 font-normal"
                    :aria-label="`${titulo}: ${actuales.length ? actuales.map(etiqueta).join(', ') : sinAsignar}`"
                >
                    <span class="flex min-w-0 flex-wrap items-center gap-1">
                        <span
                            v-if="actuales.length === 0"
                            class="text-muted-foreground"
                            >{{ sinAsignar }}</span
                        >
                        <span
                            v-for="valor in visibles"
                            :key="valor"
                            class="truncate rounded-md border border-sidebar-border/70 px-1.5 py-0.5 text-xs dark:border-sidebar-border"
                        >
                            {{ etiqueta(valor) }}
                        </span>
                        <span
                            v-if="restantes > 0"
                            class="text-xs text-muted-foreground"
                            >+{{ restantes }}</span
                        >
                    </span>
                    <ChevronDown
                        class="h-4 w-4 shrink-0 text-muted-foreground"
                    />
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="start" class="w-64">
                <DropdownMenuLabel>{{ titulo }}</DropdownMenuLabel>
                <DropdownMenuSeparator />

                <p
                    v-if="opciones.length === 0"
                    class="px-2 py-4 text-center text-sm text-muted-foreground"
                >
                    {{ sinOpciones }}
                </p>

                <template v-else>
                    <DropdownMenuCheckboxItem
                        v-for="valor in opciones"
                        :key="valor"
                        :model-value="seleccionados.includes(valor)"
                        :disabled="bloqueado(valor) || guardando"
                        @select.prevent
                        @update:model-value="
                            (marcado) =>
                                emit('alternar', valor, marcado === true)
                        "
                    >
                        {{ etiqueta(valor) }}
                    </DropdownMenuCheckboxItem>

                    <p
                        v-if="ayuda"
                        class="px-2 pt-1 text-xs text-muted-foreground"
                    >
                        {{ ayuda }}
                    </p>
                    <InputError class="px-2 pt-1" :message="error" />

                    <DropdownMenuSeparator />
                    <div class="flex justify-end p-1">
                        <Button
                            type="button"
                            size="sm"
                            :disabled="!hayCambios || guardando"
                            @click="emit('guardar')"
                        >
                            <Save class="mr-1 h-4 w-4" />
                            {{ guardando ? 'Guardando...' : 'Guardar' }}
                        </Button>
                    </div>
                </template>
            </DropdownMenuContent>
        </DropdownMenu>

        <InputError v-if="!abierto" :message="error" />
    </div>
</template>
