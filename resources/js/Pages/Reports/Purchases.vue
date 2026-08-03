<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Calendar from 'primevue/calendar';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    purchases: Array,
    stats: Object,
    topSuppliers: Array,
    topProducts: Array,
    filters: Object,
});

const startDate = ref(new Date(props.filters.start_date));
const endDate = ref(new Date(props.filters.end_date));

const applyFilters = () => {
    router.get(route('reports.purchases'), {
        start_date: startDate.value.toISOString().split('T')[0],
        end_date: endDate.value.toISOString().split('T')[0],
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
    }).format(value);
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('es-PE');
};

const exportPDF = () => {
    const params = new URLSearchParams({
        date_from: startDate.value ? new Date(startDate.value).toISOString().split('T')[0] : '',
        date_to: endDate.value ? new Date(endDate.value).toISOString().split('T')[0] : '',
    }).toString();

    window.open(`/reports/purchases/pdf?${params}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams({
        date_from: startDate.value ? new Date(startDate.value).toISOString().split('T')[0] : '',
        date_to: endDate.value ? new Date(endDate.value).toISOString().split('T')[0] : '',
    }).toString();

    window.location.href = `/reports/purchases/excel?${params}`;
};

</script>

<template>
    <Head title="Reporte de Compras" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Reporte de Compras
                </h2>
                <div class="flex gap-2">
                    <Button label="Exportar Excel" icon="pi pi-file-excel" severity="success" size="small" @click="exportExcel" />
                    <Button label="Exportar PDF" icon="pi pi-file-pdf" severity="danger" size="small" @click="exportPDF" />
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Filtros -->
                <Card>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Inicio</label>
                                <Calendar v-model="startDate" dateFormat="dd/mm/yy" class="w-full" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Fin</label>
                                <Calendar v-model="endDate" dateFormat="dd/mm/yy" class="w-full" />
                            </div>
                            <div class="flex items-end">
                                <Button label="Filtrar" icon="pi pi-filter" @click="applyFilters" class="w-full" />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- KPIs -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <Card class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Total Compras</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_purchases) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Órdenes</div>
                            <div class="text-2xl font-bold mt-2">{{ stats.total_orders }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Total Pagado</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_paid) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-orange-500 to-orange-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Por Pagar</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_pending) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-purple-500 to-purple-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Orden Promedio</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.average_order) }}</div>
                        </template>
                    </Card>
                </div>

                <!-- Top Proveedores -->
                <Card>
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-users text-blue-500"></i>
                            Top 10 Proveedores
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="topSuppliers" stripedRows>
                            <Column header="Proveedor">
                                <template #body="{ data }">
                                    {{ data.supplier ? data.supplier.name : 'N/A' }}
                                </template>
                            </Column>
                            <Column header="Total Órdenes" field="total_orders" />
                            <Column header="Monto Total">
                                <template #body="{ data }">
                                    {{ formatCurrency(data.total_amount) }}
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>

                <!-- Top Productos -->
                <Card>
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-box text-green-500"></i>
                            Top 10 Productos Comprados
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="topProducts" stripedRows>
                            <Column header="Producto" field="name" />
                            <Column header="Cantidad" field="total_quantity" />
                            <Column header="Monto Total">
                                <template #body="{ data }">
                                    {{ formatCurrency(data.total_amount) }}
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>

                <!-- Detalle de Compras -->
                <Card>
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-list text-purple-500"></i>
                            Detalle de Compras
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="purchases" stripedRows paginator :rows="10">
                            <Column header="Fecha">
                                <template #body="{ data }">
                                    {{ formatDate(data.purchase_date) }}
                                </template>
                            </Column>
                            <Column header="N° Orden" field="order_number" />
                            <Column header="Proveedor">
                                <template #body="{ data }">
                                    {{ data.supplier ? data.supplier.name : 'N/A' }}
                                </template>
                            </Column>
                            <Column header="Estado">
                                <template #body="{ data }">
                                    <span v-if="data.status === 'draft'" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                        Borrador
                                    </span>
                                    <span v-else-if="data.status === 'confirmed'" class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        Confirmada
                                    </span>
                                    <span v-else-if="data.status === 'received'" class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        Recibida
                                    </span>
                                    <span v-else class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        Cancelada
                                    </span>
                                </template>
                            </Column>
                            <Column header="Total">
                                <template #body="{ data }">
                                    {{ formatCurrency(data.total) }}
                                </template>
                            </Column>
                            <Column header="Pagado">
                                <template #body="{ data }">
                                    {{ formatCurrency(data.paid_amount) }}
                                </template>
                            </Column>
                            <Column header="Saldo">
                                <template #body="{ data }">
                                    <span :class="data.balance > 0 ? 'text-orange-600 font-semibold' : 'text-green-600'">
                                        {{ formatCurrency(data.balance) }}
                                    </span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
