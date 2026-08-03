<script setup>
import { ref, computed, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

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
    stats: Object,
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

const inventoryStats = computed(() => {
    return {
        total: props.stats?.total ?? props.products.total ?? 0,
        active: props.stats?.active ?? 0,
        lowStock: props.stats?.low_stock ?? 0,
        outOfStock: props.stats?.out_of_stock ?? 0,
    }
})
</script>

<template>
    <Head title="Productos" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Catálogo e inventario</p>
                    <h1 class="page-title">Productos</h1>
                    <p class="page-description">Administra precios, categorías, disponibilidad y niveles de stock.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link :href="route('categories.index')">
                        <Button label="Categorías" icon="pi pi-tags" severity="secondary" />
                    </Link>

                    <Link :href="route('products.create')">
                        <Button label="Nuevo Producto" icon="pi pi-plus" />
                    </Link>
                </div>
            </div>
        </template>

        <div class="page-shell">

            <!-- STATS -->
            <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
                <div
                    v-for="item in [
                        { label: 'Total productos', value: inventoryStats.total, icon: 'pi pi-box', accent: 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-300' },
                        { label: 'Activos', value: inventoryStats.active, icon: 'pi pi-check-circle', accent: 'bg-lime-50 text-lime-700 dark:bg-lime-950/50 dark:text-lime-300' },
                        { label: 'Stock bajo', value: inventoryStats.lowStock, icon: 'pi pi-exclamation-triangle', accent: 'bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300' },
                        { label: 'Sin stock', value: inventoryStats.outOfStock, icon: 'pi pi-times-circle', accent: 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300' },
                    ]"
                    :key="item.label"
                    class="surface-card-interactive p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ item.label }}</p>
                            <p class="mt-2 text-2xl font-bold text-slate-950 dark:text-white">{{ item.value }}</p>
                        </div>
                        <span class="grid h-10 w-10 place-items-center rounded-xl" :class="item.accent">
                            <i :class="item.icon"></i>
                        </span>
                    </div>
                </div>
            </div>

            <!-- FILTERS -->
            <div class="surface-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-950 dark:text-white">Buscar y filtrar</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Combina criterios para encontrar productos rápidamente.</p>
                    </div>
                    <Button label="Limpiar" icon="pi pi-filter-slash" severity="secondary" text @click="clearFilters" />
                </div>
                <form class="grid gap-4 md:grid-cols-2 xl:grid-cols-6" @submit.prevent="filterProducts">
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Nombre o código</label>
                        <InputText v-model="search" placeholder="Buscar producto..." class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Categoría</label>
                        <Dropdown
                            v-model="categoryId"
                            :options="categories"
                            optionLabel="name"
                            optionValue="id"
                            showClear
                            placeholder="Todas"
                            class="w-full"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Estado</label>
                        <Dropdown v-model="isActive" :options="statusOptions" optionLabel="label" optionValue="value" class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Precio mínimo</label>
                        <InputNumber v-model="minPrice" mode="currency" currency="CLP" locale="es-CL" class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Precio máximo</label>
                        <InputNumber v-model="maxPrice" mode="currency" currency="CLP" locale="es-CL" class="w-full" />
                    </div>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                        <Checkbox v-model="lowStock" binary />
                        Solo stock bajo
                    </label>
                    <div class="md:col-span-2 xl:col-span-5 xl:text-right">
                        <Button type="submit" label="Aplicar filtros" icon="pi pi-search" />
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <Card class="overflow-hidden">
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
                    >
                        <Column header="Producto">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="data.main_image_url"
                                        :src="data.main_image_url"
                                        :alt="data.name"
                                        loading="lazy"
                                        class="h-12 w-12 rounded-xl border border-slate-200 object-cover dark:border-slate-700"
                                    />
                                    <span
                                        v-else
                                        class="grid h-12 w-12 place-items-center rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-800"
                                    >
                                        <i class="pi pi-image"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">{{ data.name }}</p>
                                        <p class="text-xs text-slate-400">{{ data.sku }}</p>
                                    </div>
                                </div>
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
