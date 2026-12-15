<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const TAMANO_MAXIMO = 1024 * 1024;
const TIPOS_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

const props = defineProps<{
    form: InertiaForm<{
        nombre: string;
        descripcion: string;
        image: File | null;
        remove_image?: boolean;
    }>;
    idPrefix: string;
    imagenActual?: string | null;
}>();

const previewNueva = ref<string | null>(null);

watch(
    () => props.form.image,
    (archivo) => {
        if (previewNueva.value) {
            URL.revokeObjectURL(previewNueva.value);
        }

        previewNueva.value = archivo ? URL.createObjectURL(archivo) : null;
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (previewNueva.value) {
        URL.revokeObjectURL(previewNueva.value);
    }
});

const preview = computed(
    () =>
        previewNueva.value ??
        (props.form.remove_image ? null : (props.imagenActual ?? null)),
);

function seleccionarImagen(evento: Event) {
    const input = evento.target as HTMLInputElement;
    const archivo = input.files?.[0] ?? null;
    input.value = '';

    if (!archivo) {
        return;
    }

    props.form.clearErrors('image');

    if (!TIPOS_PERMITIDOS.includes(archivo.type)) {
        props.form.setError('image', 'El archivo debe ser una imagen válida.');

        return;
    }

    if (archivo.size > TAMANO_MAXIMO) {
        props.form.setError(
            'image',
            'La imagen no debe pesar más de 1024 KB (1 MB).',
        );

        return;
    }

    props.form.image = archivo;
}

function quitarImagen() {
    props.form.clearErrors('image');

    if (props.form.image) {
        props.form.image = null;

        return;
    }

    if (props.imagenActual) {
        props.form.remove_image = true;
    }
}
</script>

<template>
    <div class="grid gap-2">
        <Label :for="`${idPrefix}-nombre`">Nombre</Label>
        <Input
            :id="`${idPrefix}-nombre`"
            v-model="form.nombre"
            name="nombre"
            maxlength="50"
            :aria-invalid="!!form.errors.nombre"
            @input="form.clearErrors('nombre')"
        />
        <div class="flex justify-between gap-2">
            <InputError :message="form.errors.nombre" />
            <span class="ml-auto shrink-0 text-xs text-muted-foreground"
                >{{ form.nombre.length }}/50</span
            >
        </div>
    </div>

    <div class="grid gap-2">
        <Label :for="`${idPrefix}-descripcion`">Descripción</Label>
        <textarea
            :id="`${idPrefix}-descripcion`"
            v-model="form.descripcion"
            name="descripcion"
            maxlength="100"
            rows="3"
            :aria-invalid="!!form.errors.descripcion"
            class="w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30 dark:aria-invalid:ring-destructive/40"
            @input="form.clearErrors('descripcion')"
        ></textarea>
        <div class="flex justify-between gap-2">
            <InputError :message="form.errors.descripcion" />
            <span class="ml-auto shrink-0 text-xs text-muted-foreground"
                >{{ form.descripcion.length }}/100</span
            >
        </div>
    </div>

    <div class="grid gap-2">
        <Label :for="`${idPrefix}-image`"
            >Imagen
            <span class="font-normal text-muted-foreground"
                >(opcional)</span
            ></Label
        >

        <div v-if="preview" class="relative w-fit">
            <img
                :src="preview"
                alt="Vista previa de la imagen"
                class="max-h-48 w-full max-w-xs rounded-lg border border-sidebar-border/70 object-cover dark:border-sidebar-border"
            />
            <Button
                type="button"
                size="icon-sm"
                variant="secondary"
                class="absolute top-2 right-2 shadow-sm"
                aria-label="Quitar imagen"
                @click="quitarImagen"
            >
                <X />
            </Button>
        </div>

        <label
            :for="`${idPrefix}-image`"
            :aria-invalid="!!form.errors.image"
            class="flex cursor-pointer items-center gap-3 rounded-md border border-dashed border-input px-3 py-3 text-sm text-muted-foreground transition-colors focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 hover:bg-accent hover:text-accent-foreground aria-invalid:border-destructive dark:bg-input/30"
        >
            <ImagePlus class="size-5 shrink-0" />
            <span class="min-w-0 flex-1 truncate">
                {{
                    form.image
                        ? form.image.name
                        : preview
                          ? 'Cambiar imagen'
                          : 'Seleccionar imagen'
                }}
            </span>
            <span class="shrink-0 text-xs">Máx. 1024 KB / 1 MB</span>
            <input
                :id="`${idPrefix}-image`"
                type="file"
                name="image"
                accept="image/jpeg,image/png,image/webp,image/gif"
                class="sr-only"
                @change="seleccionarImagen"
            />
        </label>

        <InputError :message="form.errors.image" />
    </div>
</template>
