<script setup>
import { computed } from 'vue';

const props = defineProps({
    imageUrl: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: 'Producto',
    },
    sku: {
        type: String,
        default: null,
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
});

const imageClass = computed(() => ({
    sm: 'h-9 w-9 rounded-lg',
    md: 'h-12 w-12 rounded-xl',
    lg: 'h-16 w-16 rounded-2xl',
}[props.size]));
</script>

<template>
    <div class="flex min-w-0 items-center gap-3">
        <img
            v-if="imageUrl"
            :src="imageUrl"
            :alt="name"
            loading="lazy"
            decoding="async"
            :class="[
                imageClass,
                'shrink-0 border border-slate-200 bg-white object-cover shadow-sm dark:border-slate-700 dark:bg-slate-800',
            ]"
        />
        <span
            v-else
            :class="[
                imageClass,
                'grid shrink-0 place-items-center border border-dashed border-slate-300 bg-slate-100 text-slate-400 dark:border-slate-700 dark:bg-slate-800',
            ]"
            aria-hidden="true"
        >
            <i class="pi pi-image"></i>
        </span>

        <span class="min-w-0">
            <span class="block truncate font-semibold text-slate-800 dark:text-slate-100">
                {{ name }}
            </span>
            <span v-if="sku" class="block truncate text-xs text-slate-500 dark:text-slate-400">
                SKU: {{ sku }}
            </span>
        </span>
    </div>
</template>
