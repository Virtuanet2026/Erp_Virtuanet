<script setup>
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Form from './Form.vue'

defineProps({
    supplier: Object,
})
</script>

<template>
    <Head :title="`Editar ${supplier.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Editar Proveedor
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <Form
                    :supplier="supplier"
                    :submit-url="route('suppliers.update', supplier.id)"
                    method="put"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
