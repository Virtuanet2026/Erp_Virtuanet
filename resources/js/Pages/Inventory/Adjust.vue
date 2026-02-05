<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Dropdown from 'primevue/dropdown';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';

const props = defineProps({
    products: Array,
    warehouses: Array,
});

// AGREGA ESTO PARA DEBUGGEAR:
console.log('Warehouses recibidos:', props.warehouses);

const form = useForm({
    product_id: null,
    warehouse_id: null,
    quantity: 0,
    type: 'ajuste',
    reason: '',
    reference: '',
});

const adjustTypes = [
    { label: 'Ajuste', value: 'ajuste' },
    { label: 'Entrada', value: 'entrada' },
    { label: 'Salida', value: 'salida' },
    { label: 'Merma', value: 'merma' },
];

const submit = () => {
    form.post(route('inventory.adjust.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Ajustar Stock" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Ajustar Stock
                </h2>
                <Link :href="route('inventory.movements')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información del Ajuste</h3>
                        </template>
                        <template #content>
                            <div class="space-y-6">
                                <!-- Producto -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Producto *
                                    </label>
                                    <Dropdown
                                        v-model="form.product_id"
                                        :options="products"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Seleccionar producto"
                                        filter
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.product_id }"
                                    />
                                    <span v-if="form.errors.product_id" class="text-red-500 text-sm">{{ form.errors.product_id }}</span>
                                </div>

                                <!-- Almacén -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Almacén *
                                    </label>
                                    <Dropdown
                                        v-model="form.warehouse_id"
                                        :options="warehouses"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Seleccionar almacén"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.warehouse_id }"
                                    />
                                    <span v-if="form.errors.warehouse_id" class="text-red-500 text-sm">
                                        {{ form.errors.warehouse_id }}
                                    </span>
                                </div>

                                <!-- Tipo de Ajuste -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Tipo de Movimiento *
                                    </label>
                                    <Dropdown
                                        v-model="form.type"
                                        :options="adjustTypes"
                                        optionLabel="label"
                                        optionValue="value"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.type }"
                                    />
                                </div>

                                <!-- Cantidad -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Cantidad *
                                    </label>
                                    <InputNumber
                                        v-model="form.quantity"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.quantity }"
                                        :min="-10000"
                                        :max="10000"
                                    />
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                        Usa números negativos para reducir stock
                                    </p>
                                    <span v-if="form.errors.quantity" class="text-red-500 text-sm">{{ form.errors.quantity }}</span>
                                </div>

                                <!-- Referencia -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Referencia
                                    </label>
                                    <Textarea
                                        v-model="form.reference"
                                        rows="2"
                                        class="w-full"
                                        placeholder="Número de documento, orden, etc."
                                    />
                                </div>

                                <!-- Motivo -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Motivo *
                                    </label>
                                    <Textarea
                                        v-model="form.reason"
                                        rows="3"
                                        class="w-full"
                                        placeholder="Describe el motivo del ajuste"
                                        :class="{ 'border-red-500': form.errors.reason }"
                                    />
                                    <span v-if="form.errors.reason" class="text-red-500 text-sm">{{ form.errors.reason }}</span>
                                </div>
                            </div>
                        </template>
                        <template #footer>
                            <div class="flex justify-end gap-2">
                                <Link :href="route('inventory.movements')">
                                    <Button label="Cancelar" severity="secondary" />
                                </Link>
                                <Button
                                    label="Guardar Ajuste"
                                    icon="pi pi-save"
                                    type="submit"
                                    :loading="form.processing"
                                />
                            </div>
                        </template>
                    </Card>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
