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
    { label: 'Salida', value: 'salida' },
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
        'salida': 'danger',
        'ajuste': 'warning',
        'transferencia': 'info',
        'devolucion': 'secondary',
        'merma': 'danger',
    };
    return severities[type] || 'secondary';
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
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Movimientos de Inventario
                </h2>
                <div class="flex gap-3">
                    <Link :href="route('inventory.adjust')">
                        <Button 
                            label="Ajustar Stock" 
                            icon="pi pi-wrench" 
                            severity="warning" 
                            raised 
                            :disabled="isLoading" 
                        />
                    </Link>
                    <Link :href="route('inventory.transfer')">
                        <Button 
                            label="Transferir" 
                            icon="pi pi-arrow-right-arrow-left" 
                            severity="info" 
                            raised 
                            :disabled="isLoading" 
                        />
                    </Link>
                </div>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <Card class="border dark:border-gray-700 shadow-sm">
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar Producto</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Nombre de producto, SKU o referencia..."
                                    @input="filterMovements"
                                    class="w-full font-normal"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo de Movimiento</label>
                                <Dropdown
                                    v-model="type"
                                    :options="typeOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Todos los tipos"
                                    @change="filterMovements"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div class="flex items-end">
                                <Button
                                    label="Limpiar Filtros"
                                    icon="pi pi-filter-slash"
                                    severity="secondary"
                                    outlined
                                    @click="search = ''; type = ''; filterMovements();"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                        </div>
                    </template>
                </Card>

                <Card class="border dark:border-gray-700 shadow-sm overflow-hidden">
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
                            responsiveLayout="scroll"
                            class="p-datatable-sm"
                        >
                            <Column field="created_at" header="Fecha" sortable style="min-width: 180px">
                                <template #body="slotProps">
                                    <span class="text-sm dark:text-gray-300 font-medium">
                                        {{ formatDate(slotProps.data.created_at) }}
                                    </span>
                                </template>
                            </Column>

                            <Column field="type" header="Tipo">
                                <template #body="slotProps">
                                    <Tag
                                        :value="slotProps.data.type"
                                        :severity="getTypeSeverity(slotProps.data.type)"
                                        class="uppercase text-[10px]"
                                    />
                                </template>
                            </Column>

                            <Column field="product.name" header="Producto" sortable>
                                <template #body="slotProps">
                                    <div>
                                        <div class="font-semibold dark:text-white">{{ slotProps.data.product?.name }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            SKU: {{ slotProps.data.product?.sku }}
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="warehouse.name" header="Almacén">
                                <template #body="slotProps">
                                    <div class="flex items-center gap-2 dark:text-gray-300">
                                        <i class="pi pi-building text-xs text-gray-400"></i>
                                        {{ slotProps.data.warehouse?.name }}
                                    </div>
                                </template>
                            </Column>

                            <Column field="quantity" header="Cantidad" sortable>
                                <template #body="slotProps">
                                    <span :class="[
                                        'text-lg font-bold',
                                        slotProps.data.quantity > 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'
                                    ]">
                                        {{ slotProps.data.quantity > 0 ? '+' : '' }}{{ slotProps.data.quantity }}
                                    </span>
                                </template>
                            </Column>

                            <Column field="unit_cost" header="Costo Unit.">
                                <template #body="slotProps">
                                    <span class="dark:text-gray-300 font-medium">{{ formatCurrency(slotProps.data.unit_cost || 0) }}</span>
                                </template>
                            </Column>

                            <Column field="reference" header="Referencia">
                                <template #body="slotProps">
                                    <span class="text-xs dark:text-gray-400 italic">{{ slotProps.data.reference || '-' }}</span>
                                </template>
                            </Column>

                            <Column field="user.name" header="Responsable">
                                <template #body="slotProps">
                                    <div class="flex items-center gap-2 text-sm dark:text-gray-300">
                                        <i class="pi pi-user text-[10px] text-blue-500"></i>
                                        {{ slotProps.data.user?.name }}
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
