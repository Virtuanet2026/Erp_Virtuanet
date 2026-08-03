<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Calendar from 'primevue/calendar';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Chart from 'primevue/chart';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    productProfitability: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const startDate = ref(props.filters.start_date ? new Date(props.filters.start_date) : new Date());
const endDate = ref(props.filters.end_date ? new Date(props.filters.end_date) : new Date());

const applyFilters = () => {
    router.get(route('reports.profitability'), {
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

const formatPercent = (value) => {
    return value.toFixed(2) + '%';
};

// Datos para el gráfico de utilidades
const chartData = computed(() => ({
    labels: ['Ventas', 'Costo de Ventas', 'Utilidad Bruta', 'Gastos', 'Utilidad Neta'],
    datasets: [{
        label: 'Resumen Financiero',
        data: [
            props.stats?.sales || 0,
            props.stats?.sales_cost || 0,
            props.stats?.gross_profit || 0,
            props.stats?.expenses || 0,
            props.stats?.net_profit || 0,
        ],
        backgroundColor: [
            'rgba(59, 130, 246, 0.5)',
            'rgba(239, 68, 68, 0.5)',
            'rgba(34, 197, 94, 0.5)',
            'rgba(249, 115, 22, 0.5)',
            'rgba(168, 85, 247, 0.5)',
        ],
        borderColor: [
            'rgb(59, 130, 246)',
            'rgb(239, 68, 68)',
            'rgb(34, 197, 94)',
            'rgb(249, 115, 22)',
            'rgb(168, 85, 247)',
        ],
        borderWidth: 2,
    }]
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        }
    }
};

const exportParams = () => new URLSearchParams({
    date_from: startDate.value.toISOString().split('T')[0],
    date_to: endDate.value.toISOString().split('T')[0],
}).toString();

const exportPDF = () => {
    window.open(`/reports/profitability/pdf?${exportParams()}`, '_blank');
};

const exportExcel = () => {
    window.location.href = `/reports/profitability/excel?${exportParams()}`;
};
</script>

<template>
    <Head title="Reporte de Utilidades" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Reporte de Utilidades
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

                <!-- Resumen Financiero -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Estado de Resultados -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-chart-line text-blue-500"></i>
                                Estado de Resultados
                            </div>
                        </template>
                        <template #content>
                            <div class="space-y-4">
                                <div class="flex justify-between items-center pb-2 border-b border-gray-200 dark:border-gray-700">
                                    <span class="font-semibold">Ventas</span>
                                    <span class="text-blue-600 font-bold">{{ formatCurrency(stats.sales) }}</span>
                                </div>
                                <div class="flex justify-between items-center pb-2 border-b border-gray-200 dark:border-gray-700">
                                    <span>(-) Costo de Ventas</span>
                                    <span class="text-red-600">{{ formatCurrency(stats.sales_cost) }}</span>
                                </div>
                                <div class="flex justify-between items-center pb-2 border-b-2 border-gray-300 dark:border-gray-600">
                                    <span class="font-semibold text-lg">Utilidad Bruta</span>
                                    <span class="text-green-600 font-bold text-lg">{{ formatCurrency(stats.gross_profit) }}</span>
                                </div>
                                <div class="flex justify-between items-center pb-2 border-b border-gray-200 dark:border-gray-700">
                                    <span>(-) Gastos Operativos</span>
                                    <span class="text-orange-600">{{ formatCurrency(stats.expenses) }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2 bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg">
                                    <span class="font-bold text-xl">Utilidad Neta</span>
                                    <span :class="stats.net_profit >= 0 ? 'text-green-600' : 'text-red-600'" class="font-bold text-2xl">
                                        {{ formatCurrency(stats.net_profit) }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-2 bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg">
                                    <span class="font-semibold">Margen de Utilidad</span>
                                    <span class="text-blue-600 font-bold text-xl">{{ formatPercent(stats.profit_margin) }}</span>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Gráfico -->
                    <Card>
                        <template #title>
                            <div class="flex items-center gap-2">
                                <i class="pi pi-chart-bar text-purple-500"></i>
                                Visualización
                            </div>
                        </template>
                        <template #content>
                            <div style="height: 400px;">
                                <Chart type="bar" :data="chartData" :options="chartOptions" />
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- KPIs Adicionales -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Ventas Totales</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.sales) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-red-500 to-red-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Costo de Ventas</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.sales_cost) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-orange-500 to-orange-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Gastos</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.expenses) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Margen</div>
                            <div class="text-2xl font-bold mt-2">{{ formatPercent(stats.profit_margin) }}</div>
                        </template>
                    </Card>
                </div>

                <!-- Rentabilidad por Producto -->
                <Card>
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-box text-green-500"></i>
                            Rentabilidad por Producto
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="productProfitability" stripedRows paginator :rows="15" sortField="profit" :sortOrder="-1">
                            <Column header="SKU" field="sku" sortable />
                            <Column header="Producto" field="name" sortable />
                            <Column header="Cantidad Vendida" field="quantity_sold" sortable>
                                <template #body="{ data }">
                                    {{ new Intl.NumberFormat('es-PE').format(data.quantity_sold) }}
                                </template>
                            </Column>
                            <Column header="Ventas Totales" sortable>
                                <template #body="{ data }">
                                    {{ formatCurrency(data.total_sales) }}
                                </template>
                            </Column>
                            <Column header="Costo Total" sortable>
                                <template #body="{ data }">
                                    {{ formatCurrency(data.total_cost) }}
                                </template>
                            </Column>
                            <Column header="Utilidad" sortable>
                                <template #body="{ data }">
                                    <span :class="data.profit >= 0 ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                                        {{ formatCurrency(data.profit) }}
                                    </span>
                                </template>
                            </Column>
                            <Column header="Margen %" sortable>
                                <template #body="{ data }">
                                    <span :class="data.profit >= 0 ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                                        {{ formatPercent((data.profit / data.total_sales) * 100) }}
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
