<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Card from 'primevue/card';
import Tag from 'primevue/tag';
import SkeletonLoader from '@/Components/SkeletonLoader.vue';
import ProductIdentity from '@/Components/ProductIdentity.vue';

// Estado de carga local
const isLoading = ref(false);

// Listener para el feedback visual
router.on('start', () => (isLoading.value = true));
router.on('finish', () => (isLoading.value = false));

const props = defineProps({
    movements: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const type = ref(props.filters?.type || '');

const typeOptions = [
    { label: 'Todos', value: '' },
    { label: 'Entrada', value: 'entrada' },
    { label: 'Compra', value: 'compra' },
    { label: 'Salida', value: 'salida' },
    { label: 'Venta', value: 'venta' },
    { label: 'Ajuste', value: 'ajuste' },
    { label: 'Transferencia', value: 'transferencia' },
    { label: 'Devolución', value: 'devolucion' },
    { label: 'Merma', value: 'merma' },
];

const filterMovements = () => {
    router.get(route('inventory.movements'), {
        search: search.value,
        type: type.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const getTypeSeverity = (type) => {
    const severities = {
        'entrada': 'success',
        'compra': 'success',
        'salida': 'danger',
        'venta': 'danger',
        'ajuste': 'warning',
        'transferencia': 'info',
        'devolucion': 'secondary',
        'merma': 'danger',
    };
    return severities[type] || 'secondary';
};

const movementQuantity = (movement) => {
    const quantity = Number(movement.quantity || 0);

    if (['entrada', 'compra'].includes(movement.type)) {
        return Math.abs(quantity);
    }

    if (['salida', 'venta', 'merma'].includes(movement.type)) {
        return -Math.abs(quantity);
    }

    return quantity;
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (date) => {
    return new Date(date).toLocaleString('es-CL', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head title="Movimientos de Inventario" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Movimientos de Inventario
                </h2>
                <div class="flex gap-2">
                    <Link :href="route('inventory.adjust')">
                        <Button label="Ajustar Stock" icon="pi pi-wrench" severity="warning" :disabled="isLoading" ></Button>
                    </Link>
                    <Link :href="route('inventory.transfer')">
                        <Button label="Transferir" icon="pi pi-arrow-right-arrow-left" severity="info" :disabled="isLoading" ></Button>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <Card>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Producto, referencia..."
                                    @input="filterMovements"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo</label>
                                <Dropdown
                                    v-model="type"
                                    :options="typeOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    @change="filterMovements"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div class="flex items-end">
                                <Button
                                    label="Limpiar"
                                    icon="pi pi-filter-slash"
                                    severity="secondary"
                                    @click="search = ''; type = ''; filterMovements();"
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
                            <SkeletonLoader :rows="10" :columns="8" />
                        </div>

                        <DataTable
                            v-else
                            :value="movements.data"
                            paginator
                            :rows="20"
                            :rowsPerPageOptions="[10, 20, 50]"
                            stripedRows
                            class="dark:bg-gray-800"
                        >
                            <Column field="created_at" header="Fecha" sortable style="min-width: 180px">
                                <template #body="slotProps">
                                    <span class="text-sm dark:text-gray-300">
                                        {{ formatDate(slotProps.data.created_at) }}
                                    </span>
                                </template>
                            </Column>

                            <Column field="type" header="Tipo" sortable>
                                <template #body="slotProps">
                                    <Tag
                                        :value="slotProps.data.type"
                                        :severity="getTypeSeverity(slotProps.data.type)"
                                    />
                                </template>
                            </Column>

                            <Column field="product.name" header="Producto" sortable>
                                <template #body="slotProps">
                                    <ProductIdentity
                                        :image-url="slotProps.data.product?.main_image_url"
                                        :name="slotProps.data.product?.name"
                                        :sku="slotProps.data.product?.sku"
                                    />
                                </template>
                            </Column>

                            <Column field="warehouse.name" header="Almacén" sortable>
                                <template #body="slotProps">
                                    <span class="dark:text-gray-300">{{ slotProps.data.warehouse?.name }}</span>
                                </template>
                            </Column>

                            <Column field="quantity" header="Cantidad" sortable>
                                <template #body="slotProps">
                                    <span :class="movementQuantity(slotProps.data) > 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold'">
                                        {{ movementQuantity(slotProps.data) > 0 ? '+' : '' }}{{ movementQuantity(slotProps.data) }}
                                    </span>
                                </template>
                            </Column>

                            <Column field="cost" header="Costo Unit." sortable>
                                <template #body="slotProps">
                                    <span class="dark:text-gray-300">{{ formatCurrency(slotProps.data.cost || 0) }}</span>
                                </template>
                            </Column>

                            <Column field="reference" header="Referencia">
                                <template #body="slotProps">
                                    <span class="text-sm dark:text-gray-400">{{ slotProps.data.reference || '-' }}</span>
                                </template>
                            </Column>

                            <Column field="user.name" header="Usuario">
                                <template #body="slotProps">
                                    <span class="text-sm dark:text-gray-300">{{ slotProps.data.user?.name }}</span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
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
