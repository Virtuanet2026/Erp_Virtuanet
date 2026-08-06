<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Textarea from 'primevue/textarea';
import InputNumber from 'primevue/inputnumber';
import Checkbox from 'primevue/checkbox';
import Button from 'primevue/button';
import FormField from '@/Components/FormField.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import ProductImageField from '@/Components/ProductImageField.vue';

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
    image: null,
});

const unitOptions = [
    { label: 'Unidad (un.) — sandías, lechugas, etc.', value: 'unidad' },
    { label: 'Kilogramo (kg) — papa, fruta a granel, etc.', value: 'kg' },
    { label: 'Litro (L)', value: 'litro' },
    { label: 'Metro (m)', value: 'metro' },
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
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Nuevo Producto" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Catálogo e inventario</p>
                    <h1 class="page-title">Nuevo producto</h1>
                    <p class="page-description">
                        Incorpora un producto con su información, precio e inventario inicial.
                    </p>
                </div>
                <Link :href="route('products.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" ></Button>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <div class="space-y-6">
                        <Card>
                            <template #content>
                                <ProductImageField
                                    :error="form.errors.image"
                                    @update:file="form.image = $event"
                                />
                            </template>
                        </Card>

                        <!-- Información General -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Información General</h3>
                            </template>
                            <template #content>
                                <div class="space-y-6">
                                    <!-- Nombre -->
                                    <FormField 
                                        label="Nombre del Producto" 
                                        :required="true" 
                                        :error="form.errors.name"
                                        helpText="Nombre comercial (ej: Manzana, tomate cherry)">   
                                        <InputText
                                            v-model="form.name"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.name }"
                                        />
                                    </FormField>        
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
                                            ></Dropdown>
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
                                        <FormField 
                                            label="SKU (Código Único)" 
                                            :required="true" 
                                            :error="form.errors.sku"
                                            helpText="Identificador interno para control de inventario">
                                            <InputText
                                                v-model="form.sku"
                                                class="w-full"
                                                :class="{ 'p-invalid': form.errors.sku }"
                                            />
                                        </FormField>    
                                        <FormField 
                                            label="Código de Barras" 
                                            :error="form.errors.barcode"
                                            helpText="Escanea el código del producto si tiene uno">
                                            <InputText
                                                v-model="form.barcode"
                                                class="w-full"
                                                :class="{ 'p-invalid': form.errors.barcode }"
                                            />
                                        </FormField>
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
                                        ></Textarea>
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

                                    <FormField 
                                        label="Precio de Costo" 
                                        :required="true" 
                                        :error="form.errors.cost_price"
                                        helpText="Lo que pagaste por el producto">
                                        <InputNumber
                                            v-model="form.cost_price"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.cost_price }"
                                        />
                                    </FormField>

                                    <FormField 
                                        label="Precio de Venta *" 
                                        :required="true" 
                                        :error="form.errors.sale_price"
                                        helpText="Precio al que venderás el producto">
                                        <InputNumber
                                            v-model="form.sale_price"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.sale_price }"
                                        />
                                    </FormField>

                                    <FormField 
                                        label="Precio Mayorista"
                                        :error="form.errors.wholesale_price"
                                        helpText="Precio especial para compras por volumen">
                                        <InputNumber
                                            v-model="form.wholesale_price"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.wholesale_price }"
                                        />
                                    </FormField>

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
                                        <FormField 
                                            label="Unidad de Medida" 
                                            :required="true" 
                                            :error="form.errors.unit"
                                            helpText="Define cómo se venderá y cómo se mostrará la cantidad en las ventas">
                                            <Dropdown
                                                v-model="form.unit"
                                                :options="unitOptions"
                                                optionLabel="label"
                                                optionValue="value"
                                                placeholder="Seleccionar unidad"
                                                class="w-full"
                                                :class="{ 'p-invalid': form.errors.unit }"
                                            ></Dropdown>
                                        </FormField>
                                        <FormField label="Configuración de Stock">
                                            <div class="flex items-center h-10">
                                                <Checkbox v-model="form.track_stock" :binary="true" inputId="track_stock"/>
                                                <label for="track_stock" class="ml-2 dark:text-gray-300 cursor-pointer">
                                                    Controlar inventario automáticamente
                                                </label>
                                            </div>
                                        </FormField>
                                    </div>
                                    <!-- Stock Mínimo y Máximo -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <FormField 
                                            label="Stock Mínimo" 
                                            :required="true" 
                                            :error="form.errors.min_stock"
                                            helpText="Nivel de alerta para reposición">
                                            <InputNumber
                                                v-model="form.min_stock"
                                                class="w-full"
                                                :min="0"
                                                :class="{ 'p-invalid': form.errors.min_stock }"
                                            />
                                        </FormField>
                                        
                                        <FormField 
                                            label="Stock Máximo"  
                                            :error="form.errors.max_stock"
                                            helpText="Nivel máximo de stock">
                                            <InputNumber
                                                v-model="form.max_stock"
                                                class="w-full"
                                                :min="0"
                                                :class="{ 'p-invalid': form.errors.max_stock }"
                                            />
                                        </FormField>               
                                    </div>

                                    <!-- Stock Inicial por Almacén -->
                                    <div v-if="form.track_stock && warehouses.length > 0" class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                        <h4 class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-4 flex items-center gap-2">
                                            <i class="pi pi-building"></i>
                                            Stock Inicial por Almacén
                                        </h4>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div v-for="warehouse in warehouses" :key="warehouse.id">
                                                <FormField :label="warehouse.name">
                                                    <InputNumber
                                                        v-model="form.initial_stock[warehouse.id]"
                                                        class="w-full"
                                                        :min="0"
                                                        placeholder="Cantidad"
                                                    />
                                                </FormField>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Botones -->
                        <Card>
                            <template #content>
                                <div class="flex justify-end gap-3 mt-4">
                                    <Link :href="route('products.index')">
                                        <Button 
                                            label="Cancelar" 
                                            icon="pi pi-times"
                                            severity="danger" 
                                            text 
                                            :disabled="form.processing" 
                                        ></Button>
                                    </Link>

                                    <Button
                                        label="Guardar Producto"
                                        icon="pi pi-check"
                                        severity="success"
                                        type="submit"
                                        :loading="form.processing"
                                        :disabled="form.processing"
                                    ></Button>
                                </div>
                            </template>
                        </Card>
                    </div>
                </form>
            </div>
        </div>
        <LoadingSpinner 
            :show="form.processing" 
            overlay 
            message="Guardando cliente..." 
        />
    </AuthenticatedLayout>
</template>
