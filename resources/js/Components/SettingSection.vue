<script setup>
import { computed } from 'vue';
import Card from 'primevue/card';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    icon: {
        type: String,
        default: 'pi-cog',
    },
    iconColor: {
        type: String,
        default: 'text-blue-500',
    },
});

const iconClass = computed(() => `pi ${props.icon} ${props.iconColor}`);
</script>

<template>
    <Card>
        <template #title>
            <div class="flex items-center gap-3">
                <i :class="iconClass" class="text-2xl"></i>
                <div>
                    <h3 class="text-lg font-semibold">{{ title }}</h3>
                    <p v-if="description" class="text-sm text-gray-500 dark:text-gray-400 font-normal mt-1">
                        {{ description }}
                    </p>
                </div>
            </div>
        </template>
        <template #content>
            <slot />
        </template>
    </Card>
</template>
