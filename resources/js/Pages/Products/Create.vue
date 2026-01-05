<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Textarea from 'primevue/textarea';
import InputNumber from 'primevue/inputnumber';
import Checkbox from 'primevue/checkbox';
import Button from 'primevue/button';

const props = defineProps({
    categories: Array,
    warehouses: Array,
});

const form = useForm({
    name: '',
    category_id: null,
    sku: '',
    barcode: '',
    description: '',
    cost_price: 0,
    sale_price: 0,
    wholesale_price: 0,
    min_stock: 0,
    max_stock: 100,
    unit: 'unidad',
    track_stock: true,
    is_active: true,
    initial_stock: {},
});

const unitOptions = [
    { label: 'Unidad', value: 'unidad' },
    { label: 'Kilogramo', value: 'kg' },
    { label: 'Litro', value: 'litro' },
    { label: 'Metro', value: 'metro' },
    { label: 'Caja', value: 'caja' },
    { label: 'Paquete', value: 'paquete' },
];

// Inicializar stock inicial para cada almacén
props.warehouses.forEach(warehouse => {
    form.initial_stock[warehouse.id] = 0;
});

const submit = () => {
    form.post(route('products.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Nuevo Producto" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Nuevo Producto
                </h2>
                <Link :href="route('products.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <div class="space-y-6">
                        <!-- Información General -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Información General</h3>
                            </template>
                            <template #content>
                                <div class="space-y-6">
                                    <!-- Nombre -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Nombre del Producto *
                                        </label>
                                        <InputText
                                            v-model="form.name"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.name }"
                                        />
                                        <span v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</span>
                                    </div>

                                    <!-- Categoría y Estado -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Categoría
                                            </label>
                                            <Dropdown
                                                v-model="form.category_id"
                                                :options="categories"
                                                optionLabel="name"
                                                optionValue="id"
                                                placeholder="Seleccionar categoría"
                                                class="w-full"
                                                showClear
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Estado
                                            </label>
                                            <div class="flex items-center h-10">
                                                <Checkbox v-model="form.is_active" :binary="true" inputId="is_active" />
                                                <label for="is_active" class="ml-2 dark:text-gray-300">Activo</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SKU y Código de Barras -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                SKU (Código Único) *
                                            </label>
                                            <InputText
                                                v-model="form.sku"
                                                class="w-full"
                                                :class="{ 'border-red-500': form.errors.sku }"
                                            />
                                            <span v-if="form.errors.sku" class="text-red-500 text-sm">{{ form.errors.sku }}</span>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Código de Barras
                                            </label>
                                            <InputText
                                                v-model="form.barcode"
                                                class="w-full"
                                                :class="{ 'border-red-500': form.errors.barcode }"
                                            />
                                            <span v-if="form.errors.barcode" class="text-red-500 text-sm">{{ form.errors.barcode }}</span>
                                        </div>
                                    </div>

                                    <!-- Descripción -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Descripción
                                        </label>
                                        <Textarea
                                            v-model="form.description"
                                            rows="3"
                                            class="w-full"
                                        />
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Precios -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Precios</h3>
                            </template>
                            <template #content>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Precio de Costo *
                                        </label>
                                        <InputNumber
                                            v-model="form.cost_price"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.cost_price }"
                                        />
                                        <span v-if="form.errors.cost_price" class="text-red-500 text-sm">{{ form.errors.cost_price }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Precio de Venta *
                                        </label>
                                        <InputNumber
                                            v-model="form.sale_price"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.sale_price }"
                                        />
                                        <span v-if="form.errors.sale_price" class="text-red-500 text-sm">{{ form.errors.sale_price }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Precio Mayorista
                                        </label>
                                        <InputNumber
                                            v-model="form.wholesale_price"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full"
                                        />
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Inventario -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Control de Inventario</h3>
                            </template>
                            <template #content>
                                <div class="space-y-6">
                                    <!-- Track Stock y Unidad -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Unidad de Medida *
                                            </label>
                                            <Dropdown
                                                v-model="form.unit"
                                                :options="unitOptions"
                                                optionLabel="label"
                                                optionValue="value"
                                                class="w-full"
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Opciones
                                            </label>
                                            <div class="flex items-center h-10">
                                                <Checkbox v-model="form.track_stock" :binary="true" inputId="track_stock" />
                                                <label for="track_stock" class="ml-2 dark:text-gray-300">Controlar inventario</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Stock Mínimo y Máximo -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Stock Mínimo *
                                            </label>
                                            <InputNumber
                                                v-model="form.min_stock"
                                                class="w-full"
                                                :min="0"
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Stock Máximo
                                            </label>
                                            <InputNumber
                                                v-model="form.max_stock"
                                                class="w-full"
                                                :min="0"
                                            />
                                        </div>
                                    </div>

                                    <!-- Stock Inicial por Almacén -->
                                    <div v-if="form.track_stock && warehouses.length > 0">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                            Stock Inicial por Almacén
                                        </label>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div v-for="warehouse in warehouses" :key="warehouse.id">
                                                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">
                                                    {{ warehouse.name }}
                                                </label>
                                                <InputNumber
                                                    v-model="form.initial_stock[warehouse.id]"
                                                    class="w-full"
                                                    :min="0"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Botones -->
                        <Card>
                            <template #content>
                                <div class="flex justify-end gap-2">
                                    <Link :href="route('products.index')">
                                        <Button label="Cancelar" severity="secondary" />
                                    </Link>
                                    <Button
                                        label="Guardar Producto"
                                        icon="pi pi-save"
                                        type="submit"
                                        :loading="form.processing"
                                    />
                                </div>
                            </template>
                        </Card>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
