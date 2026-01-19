<script setup>
const props = defineProps({
    label: { type: String, required: true },
    description: { type: String, default: '' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
    helpText: { type: String, default: '' }, // Nuevo: para tooltips
});
</script>

<template>
    <div class="space-y-1">
        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
            {{ label }}
            <span v-if="required" class="text-red-500 font-bold">*</span>
            <i v-if="helpText" 
               class="pi pi-question-circle ml-1 text-blue-400 cursor-help text-xs" 
               v-tooltip.top="helpText">
            </i>
        </label>
        
        <div class="relative">
            <slot />
        </div>

        <small v-if="description && !error" class="text-gray-500 dark:text-gray-400 block italic">
            {{ description }}
        </small>

        <transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-1">
            <small v-if="error" class="text-red-600 dark:text-red-400 font-medium flex items-center gap-1 mt-1">
                <i class="pi pi-exclamation-circle text-[10px]"></i>
                {{ error }}
            </small>
        </transition>
    </div>
</template> 