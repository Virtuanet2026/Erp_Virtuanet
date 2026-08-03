<script setup>
import { computed, onUnmounted, ref } from 'vue';

const props = defineProps({
    imageUrl: {
        type: String,
        default: null,
    },
    error: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['update:file', 'remove']);
const input = ref(null);
const localPreview = ref(null);
const displayUrl = computed(() => localPreview.value || props.imageUrl);

const selectImage = (event) => {
    const [file] = event.target.files;
    if (!file) return;

    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    localPreview.value = URL.createObjectURL(file);
    emit('update:file', file);
};

const removeImage = () => {
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    localPreview.value = null;
    if (input.value) input.value.value = '';
    emit('update:file', null);
    emit('remove');
};

onUnmounted(() => {
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
});
</script>

<template>
    <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
        <div class="grid h-36 w-36 shrink-0 place-items-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-950/50">
            <img v-if="displayUrl" :src="displayUrl" alt="Imagen del producto" class="h-full w-full object-cover" />
            <div v-else class="text-center text-slate-400">
                <i class="pi pi-image text-3xl"></i>
                <p class="mt-2 text-xs font-medium">Sin imagen</p>
            </div>
        </div>

        <div class="min-w-0 flex-1">
            <h3 class="font-bold text-slate-950 dark:text-white">Imagen del producto</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Usa una fotografía cuadrada en JPG, PNG o WebP de hasta 5 MB.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <label class="btn-secondary cursor-pointer">
                    <i class="pi pi-upload"></i>
                    {{ displayUrl ? 'Cambiar imagen' : 'Seleccionar imagen' }}
                    <input
                        ref="input"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="selectImage"
                    />
                </label>
                <button v-if="displayUrl" type="button" class="btn-secondary text-rose-600" @click="removeImage">
                    <i class="pi pi-trash"></i>
                    Quitar
                </button>
            </div>
            <p v-if="error" class="mt-2 text-sm text-rose-600">{{ error }}</p>
        </div>
    </div>
</template>
