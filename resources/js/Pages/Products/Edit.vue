<script setup>
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

import Card from 'primevue/card'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Textarea from 'primevue/textarea'
import InputNumber from 'primevue/inputnumber'
import Checkbox from 'primevue/checkbox'
import Button from 'primevue/button'
import ConfirmDialog from 'primevue/confirmdialog'
import { useConfirm } from 'primevue/useconfirm'
import { useDeleteProduct } from '@/composables/useDeleteProduct'

const confirm = useConfirm()

const props = defineProps({
    product: Object,
    categories: Array,
    warehouses: Array,
})

const form = useForm({
    name: props.product.name ?? '',
    category_id: props.product.category_id,
    sku: props.product.sku ?? '',
    barcode: props.product.barcode ?? '',
    description: props.product.description ?? '',

    cost_price: props.product.cost_price !== null
        ? Number(props.product.cost_price)
        : 0,

    sale_price: props.product.sale_price !== null
        ? Number(props.product.sale_price)
        : 0,

    wholesale_price: props.product.wholesale_price !== null
        ? Number(props.product.wholesale_price)
        : 0,

    min_stock: Number(props.product.min_stock ?? 0),
    max_stock: Number(props.product.max_stock ?? 0),

    unit: props.product.unit ?? 'unidad',

    track_stock: props.product.track_stock == 1,
    is_active: props.product.is_active == 1,
})

const unitOptions = [
    { label: 'Unidad', value: 'unidad' },
    { label: 'Kilogramo', value: 'kg' },
    { label: 'Litro', value: 'litro' },
    { label: 'Metro', value: 'metro' },
    { label: 'Caja', value: 'caja' },
    { label: 'Paquete', value: 'paquete' },
]

const submit = () => {
    form.clearErrors()

    form.patch(route('products.update', props.product.id), {
        preserveScroll: true,
    })
}

const { deleteProduct } = useDeleteProduct()

</script>

<template>
    <Head title="Editar Producto" />

    <ConfirmDialog />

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

                        <!-- Información General -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Información General</h3>
                            </template>

                            <template #content>
                                <div class="space-y-6">
                                    <div>
                                        <label class="block text-sm font-medium mb-2">Nombre del Producto *</label>
                                        <InputText
                                            v-model="form.name"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.name }"
                                        />
                                        <span v-if="form.errors.name" class="text-red-500 text-sm">
                                            {{ form.errors.name }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium mb-2">Categoría</label>
                                            <Dropdown
                                                v-model="form.category_id"
                                                :options="categories"
                                                optionLabel="name"
                                                optionValue="id"
                                                class="w-full"
                                                showClear
                                            />
                                        </div>

                                        <div class="flex items-center">
                                            <Checkbox v-model="form.is_active" binary inputId="is_active" />
                                            <label for="is_active" class="ml-2">Activo</label>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium mb-2">Descripción</label>
                                        <Textarea
                                            v-model="form.description"
                                            rows="4"
                                            class="w-full"
                                        />
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Códigos de Identificación -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Códigos de Identificación</h3>
                            </template>

                            <template #content>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium mb-2">SKU *</label>
                                        <InputText
                                            v-model="form.sku"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.sku }"
                                        />
                                        <span v-if="form.errors.sku" class="text-red-500 text-sm">
                                            {{ form.errors.sku }}
                                        </span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium mb-2">Código de Barras</label>
                                        <InputText
                                            v-model="form.barcode"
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
                                        <label class="block text-sm font-medium mb-2">Precio de Costo</label>
                                        <InputNumber
                                            v-model="form.cost_price"
                                            mode="currency"
                                            currency="USD"
                                            locale="en-US"
                                            class="w-full"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium mb-2">Precio de Venta *</label>
                                        <InputNumber
                                            v-model="form.sale_price"
                                            mode="currency"
                                            currency="USD"
                                            locale="en-US"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.sale_price }"
                                        />
                                        <span v-if="form.errors.sale_price" class="text-red-500 text-sm">
                                            {{ form.errors.sale_price }}
                                        </span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium mb-2">Precio Mayorista</label>
                                        <InputNumber
                                            v-model="form.wholesale_price"
                                            mode="currency"
                                            currency="USD"
                                            locale="en-US"
                                            class="w-full"
                                        />
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Inventario -->
                        <Card>
                            <template #title>
                                <h3 class="text-lg font-semibold dark:text-white">Inventario</h3>
                            </template>

                            <template #content>
                                <div class="space-y-4">
                                    <div class="flex items-center">
                                        <Checkbox v-model="form.track_stock" binary inputId="track_stock" />
                                        <label for="track_stock" class="ml-2">Controlar Stock</label>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium mb-2">Unidad de Medida</label>
                                            <Dropdown
                                                v-model="form.unit"
                                                :options="unitOptions"
                                                optionLabel="label"
                                                optionValue="value"
                                                class="w-full"
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium mb-2">Stock Mínimo</label>
                                            <InputNumber
                                                v-model="form.min_stock"
                                                class="w-full"
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium mb-2">Stock Máximo</label>
                                            <InputNumber
                                                v-model="form.max_stock"
                                                class="w-full"
                                            />
                                        </div>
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
