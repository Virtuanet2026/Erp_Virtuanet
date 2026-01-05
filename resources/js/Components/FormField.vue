<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
});

const labelClass = computed(() => 
    'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2'
);
</script>

<template>
    <div class="space-y-2">
        <label :class="labelClass">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>
        <slot />
        <small v-if="description" class="text-gray-500 dark:text-gray-400 block">
            {{ description }}
        </small>
        <small v-if="error" class="text-red-500 block">
            {{ error }}
        </small>
    </div>
</template>
