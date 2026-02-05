<script setup>
import { Head } from '@inertiajs/vue3'
import Form from './Form.vue'

defineProps({
    promotion: Object,
})
</script>

<template>
    <Head title="Editar promoción" />

    <div class="p-6 max-w-3xl mx-auto">
        <h1 class="text-2xl font-bold mb-6">Editar promoción</h1>

        <Form
            :promotion="promotion"
            :submit-url="`/promotions/${promotion.id}`"
            method="put"
        />
    </div>
</template>
