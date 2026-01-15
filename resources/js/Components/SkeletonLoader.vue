<script setup>
import Skeleton from 'primevue/skeleton';

defineProps({
    rows: {
        type: Number,
        default: 5
    },
    columns: {
        type: Number,
        default: 4
    }
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex gap-4 mb-6">
            <Skeleton v-for="col in columns" :key="'h-'+col" height="2rem"></Skeleton>
        </div>
        <div v-for="row in rows" :key="'r-'+row" class="flex gap-4 border-b border-gray-100 dark:border-gray-800 pb-4">
            <Skeleton v-for="col in columns" :key="'c-'+col" height="1.5rem"></Skeleton>
        </div>
    </div>
</template>