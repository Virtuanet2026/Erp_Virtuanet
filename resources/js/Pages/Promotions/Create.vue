<script setup>
import { Head } from '@inertiajs/vue3'
import Form from './Form.vue'
</script>

<template>
    <Head title="Nueva promoción" />

    <div class="p-6 max-w-3xl mx-auto">
        <h1 class="text-2xl font-bold mb-6">Nueva promoción</h1>

        <Form submit-url="/promotions" />
    </div>
</template>
