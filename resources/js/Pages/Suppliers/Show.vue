<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Card from 'primevue/card'
import Button from 'primevue/button'
import Tag from 'primevue/tag'

defineProps({
    supplier: Object,
    stats: Object,
})
</script>

<template>
    <Head :title="`Proveedor: ${supplier.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ supplier.name }}
                </h2>
                <div class="flex gap-2">
                    <Link :href="route('suppliers.edit', supplier.id)">
                        <Button label="Editar" icon="pi pi-pencil" />
                    </Link>
                    <Link :href="route('suppliers.index')">
                        <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <Card>
                        <template #content>
                            <div class="text-center">
                                <div class="text-3xl font-bold text-blue-600">
                                    ${{ new Intl.NumberFormat('es-CL', { maximumFractionDigits: 0 }).format(stats.total_purchases) }}
                                </div>
                                <div class="text-gray-600 dark:text-gray-400 text-sm mt-2">Total de Compras</div>
                            </div>
                        </template>
                    </Card>

                    <Card>
                        <template #content>
                            <div class="text-center">
                                <div class="text-3xl font-bold text-yellow-600">
                                    {{ stats.pending_orders }}
                                </div>
                                <div class="text-gray-600 dark:text-gray-400 text-sm mt-2">Órdenes Pendientes</div>
                            </div>
                        </template>
                    </Card>

                    <Card>
                        <template #content>
                            <div class="text-center">
                                <div class="text-3xl font-bold text-red-600">
                                    ${{ new Intl.NumberFormat('es-CL', { maximumFractionDigits: 0 }).format(stats.current_debt) }}
                                </div>
                                <div class="text-gray-600 dark:text-gray-400 text-sm mt-2">Deuda Actual</div>
                            </div>
                        </template>
                    </Card>
                </div>

                <Card>
                    <template #title>Información del Proveedor</template>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nombre</label>
                                <p class="text-gray-900 dark:text-gray-100 font-semibold">{{ supplier.name }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo</label>
                                <Tag
                                    :value="supplier.type === 'empresa' ? 'Empresa' : 'Persona'"
                                    :severity="supplier.type === 'empresa' ? 'info' : 'secondary'"
                                />
                            </div>

                            <div v-if="supplier.document_number">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Documento</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.document_number }}</p>
                            </div>

                            <div v-if="supplier.email">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                                <a :href="`mailto:${supplier.email}`" class="text-blue-600 dark:text-blue-400 hover:underline">
                                    {{ supplier.email }}
                                </a>
                            </div>

                            <div v-if="supplier.phone">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Teléfono</label>
                                <a :href="`tel:${supplier.phone}`" class="text-blue-600 dark:text-blue-400 hover:underline">
                                    {{ supplier.phone }}
                                </a>
                            </div>

                            <div v-if="supplier.mobile">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Celular</label>
                                <a :href="`tel:${supplier.mobile}`" class="text-blue-600 dark:text-blue-400 hover:underline">
                                    {{ supplier.mobile }}
                                </a>
                            </div>

                            <div v-if="supplier.address" class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Dirección</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.address }}</p>
                            </div>

                            <div v-if="supplier.city">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Ciudad</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.city }}</p>
                            </div>

                            <div v-if="supplier.state">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Región</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.state }}</p>
                            </div>

                            <div v-if="supplier.country">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">País</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.country }}</p>
                            </div>

                            <div v-if="supplier.postal_code">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Código Postal</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.postal_code }}</p>
                            </div>

                            <div v-if="supplier.website">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Sitio Web</label>
                                <a :href="supplier.website" target="_blank" class="text-blue-600 dark:text-blue-400 hover:underline">
                                    {{ supplier.website }}
                                </a>
                            </div>

                            <div v-if="supplier.credit_days">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Días de Crédito</label>
                                <p class="text-gray-900 dark:text-gray-100">{{ supplier.credit_days }} días</p>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
