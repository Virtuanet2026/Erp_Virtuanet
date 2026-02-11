<script setup>
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Form from './Form.vue'
</script>

<template>
    <Head title="Nueva promoción" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Nueva promoción
            </h2>
        </template>

        <div class="p-6 max-w-3xl mx-auto">
            <Form submit-url="/promotions" />
        </div>
    </AuthenticatedLayout>
</template>
