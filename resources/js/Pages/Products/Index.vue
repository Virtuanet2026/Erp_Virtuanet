<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Card from 'primevue/card';
import Tag from 'primevue/tag';
import ConfirmDialog from 'primevue/confirmdialog';
import { useConfirm } from 'primevue/useconfirm';
import SkeletonLoader from '@/Components/SkeletonLoader.vue';

// Estado de carga local
const isLoading = ref(false);

// El "motor" que activa/desactiva el Skeleton
router.on('start', () => (isLoading.value = true));
router.on('finish', () => (isLoading.value = false));

const confirm = useConfirm();

const props = defineProps({
    products: Object,
    categories: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const categoryId = ref(props.filters?.category_id || '');
const isActive = ref(props.filters?.is_active || '');
const lowStock = ref(props.filters?.low_stock || false);

const statusOptions = [
    { label: 'Todos', value: '' },
    { label: 'Activo', value: '1' },
    { label: 'Inactivo', value: '0' },
];

const filterProducts = () => {
    router.get(route('products.index'), {
        search: search.value,
        category_id: categoryId.value,
        is_active: isActive.value,
        low_stock: lowStock.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const deleteProduct = (product) => {
    confirm.require({
        message: `¿Estás seguro de eliminar el producto ${product.name}?`,
        header: 'Confirmar eliminación',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Sí, eliminar',
        rejectLabel: 'Cancelar',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('products.destroy', product.id), {
                preserveScroll: true,
            });
        },
    });
};

const getStatusSeverity = (isActive) => {
    return isActive ? 'success' : 'danger';
};

const getStockSeverity = (stock, minStock) => {
    if (stock === 0) return 'danger';
    if (stock <= minStock) return 'warning';
    return 'success';
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};

// Stats
const stats = computed(() => {
    const data = props.products.data || [];
    return {
        total: props.products.total || 0,
        active: data.filter(p => p.is_active).length,
        lowStock: data.filter(p => p.total_stock <= p.min_stock && p.track_stock).length,
        outOfStock: data.filter(p => p.total_stock === 0 && p.track_stock).length,
    };
});
</script>

<template>
    <Head title="Productos" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Gestión de Productos
                </h2>
                <div class="flex gap-2">
                    <Link :href="route('categories.index')">
                        <Button label="Categorías" icon="pi pi-tags" severity="secondary" :disabled="isLoading" ></Button>
                    </Link>
                    <Link :href="route('products.create')">
                        <Button label="Nuevo Producto" icon="pi pi-plus" :disabled="isLoading" ></Button>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="flex justify-between items-start">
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
                            <div class="flex justify-between items-start">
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
                            <div class="flex justify-between items-start">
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
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="text-sm opacity-90">Sin Stock</div>
                                    <div class="text-3xl font-bold mt-2">{{ stats.outOfStock }}</div>
                                </div>
                                <i class="pi pi-times-circle text-4xl opacity-30"></i>
                            </div>
                        </template>
                    </Card>
                </div>

                <Card>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Nombre, SKU, código..."
                                    @input="filterProducts"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Categoría</label>
                                <Dropdown
                                    v-model="categoryId"
                                    :options="[{ id: '', name: 'Todas' }, ...categories]"
                                    optionLabel="name"
                                    optionValue="id"
                                    @change="filterProducts"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Estado</label>
                                <Dropdown
                                    v-model="isActive"
                                    :options="statusOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    @change="filterProducts"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Filtros</label>
                                <div class="flex items-center h-10">
                                    <input
                                        type="checkbox"
                                        v-model="lowStock"
                                        @change="filterProducts"
                                        class="mr-2"
                                        :disabled="isLoading"
                                    />
                                    <label class="dark:text-gray-300">Stock bajo</label>
                                </div>
                            </div>
                            <div class="flex items-end">
                                <Button
                                    label="Limpiar"
                                    icon="pi pi-filter-slash"
                                    severity="secondary"
                                    @click="search = ''; categoryId = ''; isActive = ''; lowStock = false; filterProducts();"
                                    class="w-full"
                                    :disabled="isLoading"
                                ></Button>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card>
                    <template #content>
                        <div v-if="isLoading">
                            <SkeletonLoader :rows="10" :columns="6" />
                        </div>

                        <DataTable
                            v-else
                            :value="products.data"
                            paginator
                            :rows="20"
                            :rowsPerPageOptions="[10, 20, 50]"
                            stripedRows
                            class="dark:bg-gray-800"
                        >
                            <Column header="Producto">
                                <template #body="slotProps">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="slotProps.data.main_image"
                                            :src="slotProps.data.main_image"
                                            :alt="slotProps.data.name"
                                            class="w-12 h-12 object-cover rounded"
                                        />
                                        <div v-else class="w-12 h-12 bg-gray-200 dark:bg-gray-700 rounded flex items-center justify-center">
                                            <i class="pi pi-image text-gray-400"></i>
                                        </div>
                                        <div>
                                            <div class="font-semibold dark:text-white">{{ slotProps.data.name }}</div>
                                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                                SKU: {{ slotProps.data.sku }}
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="category.name" header="Categoría" sortable>
                                <template #body="slotProps">
                                    <span class="dark:text-gray-300">{{ slotProps.data.category?.name || 'Sin categoría' }}</span>
                                </template>
                            </Column>

                            <Column field="sale_price" header="Precio" sortable>
                                <template #body="slotProps">
                                    <div class="dark:text-gray-300">
                                        <div class="font-semibold">{{ formatCurrency(slotProps.data.sale_price) }}</div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">
                                            Costo: {{ formatCurrency(slotProps.data.cost_price) }}
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="total_stock" header="Stock" sortable>
                                <template #body="slotProps">
                                    <Tag
                                        v-if="slotProps.data.track_stock"
                                        :value="`${slotProps.data.total_stock} ${slotProps.data.unit}`"
                                        :severity="getStockSeverity(slotProps.data.total_stock, slotProps.data.min_stock)"
                                    />
                                    <span v-else class="text-gray-500 dark:text-gray-400">No tracked</span>
                                </template>
                            </Column>

                            <Column field="is_active" header="Estado" sortable>
                                <template #body="slotProps">
                                    <Tag
                                        :value="slotProps.data.is_active ? 'Activo' : 'Inactivo'"
                                        :severity="getStatusSeverity(slotProps.data.is_active)"
                                    />
                                </template>
                            </Column>

                            <Column header="Acciones">
                                <template #body="slotProps">
                                    <div class="flex gap-2">
                                        <Link :href="route('products.show', slotProps.data.id)">
                                            <Button icon="pi pi-eye" severity="info" size="small" text ></Button>
                                        </Link>
                                        <Link :href="route('products.edit', slotProps.data.id)">
                                            <Button icon="pi pi-pencil" severity="warning" size="small" text ></Button>
                                        </Link>
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            size="small"
                                            text
                                            @click="deleteProduct(slotProps.data)"
                                        ></Button>
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>

        <ConfirmDialog />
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
