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
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-semibold">Gestión de Productos</h2>

                <div class="flex gap-2">
                    <Link :href="route('categories.index')">
                        <Button label="Categorías" icon="pi pi-tags" severity="secondary" />
                    </Link>

                    <Link :href="route('products.create')">
                        <Button label="Nuevo Producto" icon="pi pi-plus" />
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-10 space-y-6 max-w-7xl mx-auto">

            <!-- STATS -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                    <template #content>
                        <div class="flex justify-between">
                            <div>
                                <div class="text-sm opacity-90">Total Productos</div>
                                <div class="text-3xl font-bold mt-2">{{ stats.total }}</div>
                            </div>
                            <i class="pi pi-box text-4xl opacity-30"></i>
                        </div>
                    </template>
                </Card>

                <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                    <template #content>
                        <div class="flex justify-between">
                            <div>
                                <div class="text-sm opacity-90">Activos</div>
                                <div class="text-3xl font-bold mt-2">{{ stats.active }}</div>
                            </div>
                            <i class="pi pi-check-circle text-4xl opacity-30"></i>
                        </div>
                    </template>
                </Card>

                <Card class="bg-gradient-to-br from-orange-500 to-orange-600 text-white">
                    <template #content>
                        <div class="flex justify-between">
                            <div>
                                <div class="text-sm opacity-90">Stock Bajo</div>
                                <div class="text-3xl font-bold mt-2">{{ stats.lowStock }}</div>
                            </div>
                            <i class="pi pi-exclamation-triangle text-4xl opacity-30"></i>
                        </div>
                    </template>
                </Card>

                <Card class="bg-gradient-to-br from-red-500 to-red-600 text-white">
                    <template #content>
                        <div class="flex justify-between">
                            <div>
                                <div class="text-sm opacity-90">Sin Stock</div>
                                <div class="text-3xl font-bold mt-2">{{ stats.outOfStock }}</div>
                            </div>
                            <i class="pi pi-times-circle text-4xl opacity-30"></i>
                        </div>
                    </template>
                </Card>
            </div>

            <!-- TABLE -->
            <Card>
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
                    >
                        <Column header="Producto">
                            <template #body="{ data }">
                                {{ data.name }}
                            </template>
                        </Column>

                        <Column field="category.name" header="Categoría" />

                        <Column header="Precio">
                            <template #body="{ data }">
                                {{ formatCurrency(data.price) }}
                            </template>
                        </Column>

                        <Column header="Stock">
                            <template #body="{ data }">
                                <Tag
                                    :value="data.stock"
                                    :severity="data.stock === 0 ? 'danger' : data.stock <= 5 ? 'warning' : 'success'"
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
                                <div class="flex gap-2">
                                    <Button icon="pi pi-pencil" text severity="info" @click="editProduct(data.id)" />
                                    <Button icon="pi pi-trash" text severity="danger" @click="deleteProduct(data)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.p-datatable .p-datatable-tbody > tr:nth-child(even)) {
    background-color: rgba(0, 0, 0, 0.02);
}

:deep(.dark .p-datatable .p-datatable-tbody > tr:nth-child(even)) {
    background-color: rgba(255, 255, 255, 0.02);
}

:deep(.p-datatable .p-datatable-thead > tr > th) {
    background-color: #f3f4f6;
    color: #374151;
    font-weight: 600;
}

:deep(.dark .p-datatable .p-datatable-thead > tr > th) {
    background-color: #1f2937;
    color: #e5e7eb;
}
</style>