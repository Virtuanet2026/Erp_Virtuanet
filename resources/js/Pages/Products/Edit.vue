<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

import Card from 'primevue/card'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Textarea from 'primevue/textarea'
import InputNumber from 'primevue/inputnumber'
import Checkbox from 'primevue/checkbox'
import Button from 'primevue/button'
import FormField from '@/Components/FormField.vue'
import ProductImageField from '@/Components/ProductImageField.vue'
import { useDeleteProduct } from '@/composables/useDeleteProducts'

const props = defineProps({
    product: Object,
    categories: Array,
    warehouses: Array,
})

const form = useForm({
    _method: 'patch',
    name: props.product.name ?? '',
    category_id: props.product.category_id,
    sku: props.product.sku ?? '',
    barcode: props.product.barcode ?? '',
    description: props.product.description ?? '',
    cost_price: Number(props.product.cost_price ?? 0),
    sale_price: Number(props.product.sale_price ?? 0),
    wholesale_price: Number(props.product.wholesale_price ?? 0),
    min_stock: Number(props.product.min_stock ?? 0),
    max_stock: Number(props.product.max_stock ?? 0),
    unit: props.product.unit ?? 'unidad',
    track_stock: props.product.track_stock == 1,
    is_active: props.product.is_active == 1,
    image: null,
    remove_image: false,
})

const unitOptions = [
    { label: 'Unidad (un.) — sandías, lechugas, etc.', value: 'unidad' },
    { label: 'Kilogramo (kg) — papa, fruta a granel, etc.', value: 'kg' },
    { label: 'Litro (L)', value: 'litro' },
    { label: 'Metro (m)', value: 'metro' },
    { label: 'Caja', value: 'caja' },
    { label: 'Paquete', value: 'paquete' },
]

const submit = () => {
    form.clearErrors()

    form.post(route('products.update', props.product.id), {
        preserveScroll: true,
        forceFormData: true,
    })
}

const { deleteProduct } = useDeleteProduct()
</script>

<template>
    <Head title="Editar Producto" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Editar Producto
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
                        <Card>
                            <template #content>
                                <ProductImageField
                                    :image-url="props.product.main_image_url"
                                    :error="form.errors.image"
                                    @update:file="form.image = $event"
                                    @remove="form.remove_image = true"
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
                                    <FormField
                                        label="Nombre del Producto"
                                        :required="true"
                                        :error="form.errors.name">
                                        <InputText
                                            v-model="form.name"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.name }"
                                        />
                                    </FormField>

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
                                                <Checkbox v-model="form.is_active" binary inputId="is_active" />
                                                <label for="is_active" class="ml-2 dark:text-gray-300 cursor-pointer">Activo</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <FormField
                                            label="SKU (Código Único)"
                                            :required="true"
                                            :error="form.errors.sku">
                                            <InputText
                                                v-model="form.sku"
                                                class="w-full"
                                                :class="{ 'p-invalid': form.errors.sku }"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Código de Barras"
                                            :error="form.errors.barcode">
                                            <InputText
                                                v-model="form.barcode"
                                                class="w-full"
                                                :class="{ 'p-invalid': form.errors.barcode }"
                                            />
                                        </FormField>
                                    </div>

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
                                    <FormField
                                        label="Precio de Costo"
                                        :required="true"
                                        :error="form.errors.cost_price">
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
                                        label="Precio de Venta"
                                        :required="true"
                                        :error="form.errors.sale_price">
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
                                        :error="form.errors.wholesale_price">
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
                                            />
                                        </FormField>
                                        <FormField label="Configuración de Stock">
                                            <div class="flex items-center h-10">
                                                <Checkbox v-model="form.track_stock" binary inputId="track_stock" />
                                                <label for="track_stock" class="ml-2 dark:text-gray-300 cursor-pointer">
                                                    Controlar inventario automáticamente
                                                </label>
                                            </div>
                                        </FormField>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <FormField
                                            label="Stock Mínimo"
                                            :required="true"
                                            :error="form.errors.min_stock">
                                            <InputNumber
                                                v-model="form.min_stock"
                                                class="w-full"
                                                :min="0"
                                                :class="{ 'p-invalid': form.errors.min_stock }"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Stock Máximo"
                                            :error="form.errors.max_stock">
                                            <InputNumber
                                                v-model="form.max_stock"
                                                class="w-full"
                                                :min="0"
                                                :class="{ 'p-invalid': form.errors.max_stock }"
                                            />
                                        </FormField>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Botones -->
                        <Card>
                            <template #content>
                                <div class="flex justify-end gap-2">
                                    <Button
                                        label="Eliminar"
                                        icon="pi pi-trash"
                                        severity="danger"
                                        type="button"
                                        class="mr-auto"
                                        @click="deleteProduct(props.product)"
                                    />

                                    <Link :href="route('products.index')">
                                        <Button label="Cancelar" severity="secondary" />
                                    </Link>

                                    <Button
                                        label="Guardar Cambios"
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
