<script setup>
import { ref, onMounted } from 'vue';
//import AppLayout from '@/Layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import Dropdown from 'primevue/dropdown';
import InputNumber from 'primevue/inputnumber';
import Button from 'primevue/button';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

// Recibimos los datos desde el controlador
const props = defineProps({
    suppliers: Array,
    warehouses: Array,
    products: Array,
    selectedProductId: [String, Number] // El ID que enviamos desde el carrito
});

const form = useForm({
    supplier_id: null,
    warehouse_id: null,
    items: [
        {
            product_id: props.selectedProductId || null, // Pre-llenado automático
            quantity: 1,
            price: 0
        }
    ]
});

// Lógica para enviar el formulario
const submit = () => {
    form.post(route('purchase-orders.store'));
};
</script>

<template>
    <AuthenticatedLayout title="Nueva Orden de Compra">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <h2 class="text-2xl font-bold mb-6 text-gray-800 dark:text-white">
                        🛒 Crear Nueva Orden de Compra
                    </h2>

                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-2">
                                <label class="dark:text-gray-300">Proveedor</label>
                                <Dropdown v-model="form.supplier_id" :options="suppliers" optionLabel="name" optionValue="id" placeholder="Seleccione un proveedor" class="w-full" />
                            </div>

                            <div class="flex flex-col gap-2">
                                <label class="dark:text-gray-300">Bodega de Destino</label>
                                <Dropdown v-model="form.warehouse_id" :options="warehouses" optionLabel="name" optionValue="id" placeholder="Seleccione bodega" class="w-full" />
                            </div>
                        </div>

                        <hr class="border-gray-700">

                        <div class="flex flex-wrap gap-4 items-end bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                            <div class="flex flex-col gap-2 flex-1">
                                <label class="dark:text-gray-300">Producto</label>
                                <Dropdown v-model="form.items[0].product_id" :options="products" optionLabel="name" optionValue="id" class="w-full" />
                            </div>
                            <div class="flex flex-col gap-2">
                                <label class="dark:text-gray-300">Cantidad</label>
                                <InputNumber v-model="form.items[0].quantity" showButtons :min="1" />
                            </div>
                            <Button type="submit" label="Guardar Orden" icon="pi pi-check" :loading="form.processing" />
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>