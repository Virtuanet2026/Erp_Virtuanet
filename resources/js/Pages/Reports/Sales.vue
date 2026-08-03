<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Calendar from 'primevue/calendar';
import Dropdown from 'primevue/dropdown';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Chart from 'primevue/chart';

const props = defineProps({
    sales: { type: Array, default: () => [] },
    groupedSales: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
    topProducts: { type: Array, default: () => [] },
    topCustomers: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const startDate = ref(props.filters.start_date ? new Date(props.filters.start_date) : new Date());
const endDate = ref(props.filters.end_date ? new Date(props.filters.end_date) : new Date());
const period = ref(props.filters.period || 'monthly');

const periodOptions = [
    { label: 'Diario', value: 'daily' },
    { label: 'Mensual', value: 'monthly' },
    { label: 'Anual', value: 'yearly' },
];

const applyFilters = () => {
    router.get(route('reports.sales'), {
        start_date: startDate.value.toISOString().split('T')[0],
        end_date: endDate.value.toISOString().split('T')[0],
        period: period.value,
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

// Datos para el gráfico
const chartData = {
    labels: Object.keys(props.groupedSales),
    datasets: [{
        label: 'Ventas',
        data: Object.values(props.groupedSales).map(item => item.total),
        backgroundColor: 'rgba(59, 130, 246, 0.5)',
        borderColor: 'rgb(59, 130, 246)',
        borderWidth: 2,
    }]
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: true,
        }
    }
};

const exportParams = () => new URLSearchParams({
    date_from: startDate.value ? new Date(startDate.value).toISOString().split('T')[0] : '',
    date_to: endDate.value ? new Date(endDate.value).toISOString().split('T')[0] : '',
}).toString();

const exportPDF = () => {
    window.open(`/reports/sales/pdf?${exportParams()}`, '_blank');
};

const exportExcel = () => {
    window.location.href = `/reports/sales/excel?${exportParams()}`;
};

</script>

<template>
    <Head title="Reporte de Ventas" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Reporte de Ventas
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
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Inicio</label>
                                <Calendar v-model="startDate" dateFormat="dd/mm/yy" class="w-full" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Fin</label>
                                <Calendar v-model="endDate" dateFormat="dd/mm/yy" class="w-full" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Período</label>
                                <Dropdown v-model="period" :options="periodOptions" optionLabel="label" optionValue="value" class="w-full" />
                            </div>
                            <div class="flex items-end">
                                <Button label="Filtrar" icon="pi pi-filter" @click="applyFilters" class="w-full" />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- KPIs -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Total Ventas</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_sales) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Transacciones</div>
                            <div class="text-2xl font-bold mt-2">{{ stats.total_transactions }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-purple-500 to-purple-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Ticket Promedio</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.average_ticket) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-teal-500 to-teal-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Total Pagado</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_paid) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-orange-500 to-orange-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Por Cobrar</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_pending) }}</div>
                        </template>
                    </Card>
                </div>

                <!-- Gráfico -->
                <Card>
                    <template #title>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-200">
                            Evolución de Ventas
                        </div>
                    </template>
                    <template #content>
                        <div style="height: 300px;">
                            <Chart type="line" :data="chartData" :options="chartOptions" />
                        </div>
                    </template>
                </Card>

                <!-- Top Productos -->
                <Card>
                    <template #title>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-200">
                            Top 10 Productos Más Vendidos
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="topProducts" stripedRows>
                            <Column field="name" header="Producto" />
                            <Column field="total_quantity" header="Cantidad Vendida" />
                            <Column field="total_amount" header="Monto Total">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.total_amount) }}
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>

                <!-- Top Clientes -->
                <Card>
                    <template #title>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-200">
                            Top 10 Clientes
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="topCustomers" stripedRows>
                            <Column field="customer.name" header="Cliente" />
                            <Column field="total_sales" header="N° Ventas" />
                            <Column field="total_amount" header="Monto Total">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.total_amount) }}
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>

                <!-- Detalle de Ventas -->
                <Card>
                    <template #title>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-200">
                            Detalle de Ventas
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="sales" paginator :rows="20" stripedRows>
                            <Column field="sale_number" header="N° Venta" />
                            <Column field="sale_date" header="Fecha">
                                <template #body="slotProps">
                                    {{ formatDate(slotProps.data.sale_date) }}
                                </template>
                            </Column>
                            <Column field="customer.name" header="Cliente" />
                            <Column field="document_type" header="Tipo Doc." />
                            <Column field="total" header="Total">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.total) }}
                                </template>
                            </Column>
                            <Column field="paid_amount" header="Pagado">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.paid_amount) }}
                                </template>
                            </Column>
                            <Column field="balance" header="Saldo">
                                <template #body="slotProps">
                                    <span :class="slotProps.data.balance > 0 ? 'text-red-600 font-semibold' : 'text-gray-500'">
                                        {{ formatCurrency(slotProps.data.balance) }}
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
