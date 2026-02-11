<script setup>
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Form from './Form.vue'

defineProps({
    promotion: Object,
})
</script>

<template>
    <Head title="Editar promoción" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Editar promoción
            </h2>
        </template>

        <div class="p-6 max-w-3xl mx-auto">
            <Form
                :promotion="promotion"
                :submit-url="`/promotions/${promotion.id}`"
                method="put"
            />
        </div>
    </AuthenticatedLayout>
</template>
