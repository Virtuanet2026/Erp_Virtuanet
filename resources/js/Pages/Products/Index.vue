<script setup>
import { ref, computed, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

import { useConfirm } from 'primevue/useconfirm'

import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Dropdown from 'primevue/dropdown'
import Card from 'primevue/card'
import Tag from 'primevue/tag'
import Checkbox from 'primevue/checkbox'
import { useDeleteProduct } from '@/composables/useDeleteProducts'  
/* =========================
   PROPS
========================= */

const props = defineProps({
    products: Object,
    categories: Array,
    filters: Object,
})


/* =========================
   FILTROS
========================= */


const search = ref(props.filters?.search ?? '')
const categoryId = ref(props.filters?.category_id ?? null)

const isActive = ref(
    props.filters?.is_active === undefined || props.filters?.is_active === ''
        ? null
        : Boolean(Number(props.filters.is_active))
)

const lowStock = ref(props.filters?.low_stock == 1)
const minPrice = ref(props.filters?.min_price ?? null)
const maxPrice = ref(props.filters?.max_price ?? null)

const statusOptions = [
    { label: 'Todos', value: null },
    { label: 'Activo', value: true },
    { label: 'Inactivo', value: false },
]

/* =========================
   ACCIONES
========================= */

const confirm = useConfirm()

const getFilterParams = () => ({
    ...(search.value && { search: search.value }),
    ...(categoryId.value && { category_id: categoryId.value }),
    ...(isActive.value !== null && { is_active: isActive.value ? 1 : 0 }),
    low_stock: lowStock.value ? 1 : 0,
    ...(minPrice.value !== null && { min_price: minPrice.value }),
    ...(maxPrice.value !== null && { max_price: maxPrice.value }),
})

const filterProducts = () => {
    router.get(route('products.index'), getFilterParams(), {
        preserveState: true,
        replace: true,
    })
}

watch(lowStock, filterProducts)

const clearFilters = () => {
    search.value = ''
    categoryId.value = null
    isActive.value = null
    lowStock.value = false
    minPrice.value = null
    maxPrice.value = null

    filterProducts()
}

const editProduct = (id) => {
    router.get(route('products.edit', id))
}

const onPage = (event) => {
    router.get(
        route('products.index'),
        { ...getFilterParams(), page: event.page + 1 },
        { preserveState: true, preserveScroll: true }
    )
}

/* =========================
   ELIMINAR PRODUCTO
========================= */

const { deleteProduct } = useDeleteProduct()


/* =========================
   HELPERS 
========================= */

const formatCurrency = (value) =>
    new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0,
    }).format(value)

const statusSeverity = (value) => (value ? 'success' : 'danger')

/* =========================
   STATS
========================= */

const stats = computed(() => {
    const data = props.products.data || []

    return {
        total: props.products.total ?? 0,
        active: data.filter(p => p.active === true).length,
        lowStock: data.filter(p => Number(p.stock) <= Number(p.min_stock)).length,
        outOfStock: data.filter(p => Number(p.stock) === 0).length,
    }
})
</script>

<template>
    <Head title="Productos" />

    <AuthenticatedLayout>
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Gestión de Productos
                </h2>
                
                <div class="flex gap-3">
                    <Link :href="route('categories.index')">
                        <Button label="Categorías" icon="pi pi-tags" severity="secondary" outlined class="dark:border-gray-600 dark:text-gray-300" />
                    </Link>

                    <Link :href="route('products.create')">
                        <Button label="Nuevo Producto" icon="pi pi-plus" severity="success" raised />
                    </Link>
                </div>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <Card v-for="(stat, index) in [
                        { label: 'Total Productos', val: stats.total, color: 'text-blue-600 dark:text-blue-400', icon: 'pi-box', bg: 'bg-blue-50 dark:bg-blue-900/20' },
                        { label: 'Activos', val: stats.active, color: 'text-green-600 dark:text-green-400', icon: 'pi-check-circle', bg: 'bg-green-50 dark:bg-green-900/20' },
                        { label: 'Stock Bajo', val: stats.lowStock, color: 'text-orange-600 dark:text-orange-400', icon: 'pi-exclamation-triangle', bg: 'bg-orange-50 dark:bg-orange-900/20' },
                        { label: 'Sin Stock', val: stats.outOfStock, color: 'text-red-600 dark:text-red-400', icon: 'pi-times-circle', bg: 'bg-red-50 dark:bg-red-900/20' }
                    ]" :key="index" class="border dark:border-gray-700 shadow-sm bg-white dark:bg-gray-800/50 transition-all hover:shadow-md">
                        <template #content>
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="text-gray-500 dark:text-gray-400 text-sm font-medium mb-1">{{ stat.label }}</div>
                                    <div :class="['text-3xl font-bold', stat.color]">
                                        {{ stat.val }}
                                    </div>
                                </div>
                                <div :class="['p-3 rounded-xl', stat.bg, stat.color]">
                                    <i :class="['pi text-2xl', stat.icon]"></i>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <Card class="border dark:border-gray-700 shadow-sm overflow-hidden">
                    <template #content>
                        <DataTable
                            :value="products.data"
                            paginator
                            lazy
                            :rows="products.per_page"
                            :totalRecords="products.total"
                            :first="(products.current_page - 1) * products.per_page"
                            @page="onPage"
                            stripedRows
                            responsiveLayout="scroll"
                            class="p-datatable-sm"
                        >
                            <Column header="Producto" sortable field="name">
                                <template #body="{ data }">
                                    <span class="font-medium dark:text-gray-200">{{ data.name }}</span>
                                </template>
                            </Column>

                            <Column field="category.name" header="Categoría" class="dark:text-gray-300" />

                            <Column header="Precio" sortable field="price">
                                <template #body="{ data }">
                                    <span class="font-semibold dark:text-gray-200">{{ formatCurrency(data.price) }}</span>
                                </template>
                            </Column>

                            <Column header="Stock" sortable field="stock">
                                <template #body="{ data }">
                                    <Tag
                                        :value="data.stock"
                                        :severity="data.stock === 0 ? 'danger' : data.stock <= 5 ? 'warning' : 'success'"
                                        class="px-3"
                                    />
                                </template>
                            </Column>

                            <Column header="Estado">
                                <template #body="{ data }">
                                    <Tag
                                        :value="data.active ? 'Activo' : 'Inactivo'"
                                        :severity="statusSeverity(data.active)"
                                    />
                                </template>
                            </Column>

                            <Column header="Acciones">
                                <template #body="{ data }">
                                    <div class="flex gap-1">
                                        <Button icon="pi pi-pencil" text rounded severity="info" @click="editProduct(data.id)" />
                                        <Button icon="pi pi-trash" text rounded severity="danger" @click="deleteProduct(data)" />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>