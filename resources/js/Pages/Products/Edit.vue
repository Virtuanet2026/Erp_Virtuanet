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
import { useDeleteProduct } from '@/composables/useDeleteProducts'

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
