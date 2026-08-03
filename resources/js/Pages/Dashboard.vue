<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import apexcharts from 'vue3-apexcharts';
import Calendar from 'primevue/calendar';
import { useTheme } from '@/composables/useTheme';

const props = defineProps({
    kpis: Object,
    recentActivity: Array,
    charts: Object,
    filters: Object,
    rankings: Object,
});

const { isDark } = useTheme();
const chartMode = computed(() => (isDark.value ? 'dark' : 'light'));
const gridColor = computed(() => (isDark.value ? '#374151' : '#e5e7eb'));

// CLP no usa decimales (formato es-CL: $1.234.567)
const clpFormatter = new Intl.NumberFormat('es-CL', {
    style: 'currency',
    currency: 'CLP',
    maximumFractionDigits: 0,
});
const formatMoney = (value) => clpFormatter.format(Number(value) || 0);

// Filtros de fecha
const selectedDates = ref([
    props.filters?.start_date ? new Date(props.filters.start_date) : new Date(),
    props.filters?.end_date ? new Date(props.filters.end_date) : new Date()
]);

// Formatear como YYYY-MM-DD en hora local (toISOString usa UTC y puede
// desplazar la fecha un día según la zona horaria)
const toDateString = (date) => {
    const offset = date.getTimezoneOffset() * 60000;
    return new Date(date.getTime() - offset).toISOString().split('T')[0];
};

const applyFilters = () => {
    if (selectedDates.value?.length === 2 && selectedDates.value[0] && selectedDates.value[1]) {
        router.get('/dashboard', {
            start_date: toDateString(selectedDates.value[0]),
            end_date: toDateString(selectedDates.value[1]),
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    }
};

// Los gráficos se definen como computed para que reaccionen tanto al cambio
// de tema como a los nuevos datos al aplicar filtros (preserveState mantiene
// el componente montado, por lo que un ref estático nunca se actualizaría).

// Ventas por día
const activityChartOptions = computed(() => ({
    chart: {
        type: 'line',
        height: 350,
        toolbar: { show: false },
        background: 'transparent'
    },
    theme: { mode: chartMode.value },
    stroke: {
        curve: 'smooth',
        width: 3
    },
    xaxis: {
        categories: props.charts.salesByDay?.map(item => item.date) || [],
        labels: { style: { colors: '#9ca3af' } }
    },
    yaxis: {
        labels: {
            style: { colors: '#9ca3af' },
            formatter: formatMoney
        }
    },
    colors: ['#3b82f6'],
    grid: { borderColor: gridColor.value },
    tooltip: {
        theme: chartMode.value,
        y: { formatter: formatMoney }
    }
}));

const activityChartSeries = computed(() => [{
    name: 'Ventas',
    data: props.charts.salesByDay?.map(item => Number(item.total)) || []
}]);

// Actividad por módulo
const moduleChartOptions = computed(() => ({
    chart: {
        type: 'donut',
        height: 350,
        background: 'transparent'
    },
    theme: { mode: chartMode.value },
    labels: props.charts.activityByModule?.map(item => item.module || 'Sin módulo') || [],
    colors: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
    legend: {
        position: 'bottom',
        labels: { colors: '#9ca3af' }
    },
    dataLabels: {
        enabled: true,
        style: { colors: ['#fff'] }
    },
    tooltip: { theme: chartMode.value }
}));

const moduleChartSeries = computed(() =>
    props.charts.activityByModule?.map(item => Number(item.count)) || []
);

// Comparación mes a mes
const comparisonChartOptions = computed(() => ({
    chart: {
        type: 'bar',
        height: 350,
        toolbar: { show: false },
        background: 'transparent'
    },
    theme: { mode: chartMode.value },
    plotOptions: {
        bar: {
            horizontal: false,
            columnWidth: '55%',
            borderRadius: 8,
        },
    },
    dataLabels: {
        enabled: true,
        formatter: formatMoney,
        style: { colors: ['#fff'] }
    },
    xaxis: {
        categories: [
            props.charts.monthComparison?.previous?.month || 'Mes Anterior',
            props.charts.monthComparison?.current?.month || 'Mes Actual'
        ],
        labels: { style: { colors: '#9ca3af' } }
    },
    yaxis: {
        labels: {
            style: { colors: '#9ca3af' },
            formatter: formatMoney
        }
    },
    colors: ['#6366f1'],
    grid: { borderColor: gridColor.value },
    tooltip: {
        theme: chartMode.value,
        y: { formatter: formatMoney }
    }
}));

const comparisonChartSeries = computed(() => [{
    name: 'Ventas',
    data: [
        Number(props.charts.monthComparison?.previous?.sales) || 0,
        Number(props.charts.monthComparison?.current?.sales) || 0
    ]
}]);

const kpiCards = computed(() => [
    {
        label: 'Clientes',
        value: Number(props.kpis.totalCustomers || 0).toLocaleString('es-CL'),
        detail: `${Number(props.kpis.activeCustomers || 0).toLocaleString('es-CL')} activos`,
        icon: 'pi pi-users',
        accent: 'text-blue-600 bg-blue-50 dark:bg-blue-950/60 dark:text-blue-300',
    },
    {
        label: 'Productos',
        value: Number(props.kpis.totalProducts || 0).toLocaleString('es-CL'),
        detail: `${Number(props.kpis.activeProducts || 0).toLocaleString('es-CL')} activos`,
        icon: 'pi pi-box',
        accent: 'text-lime-700 bg-lime-50 dark:bg-lime-950/50 dark:text-lime-300',
    },
    {
        label: 'Ventas del período',
        value: formatMoney(props.kpis.monthlySales),
        detail: 'Ventas confirmadas',
        icon: 'pi pi-shopping-cart',
        accent: 'text-orange-700 bg-orange-50 dark:bg-orange-950/50 dark:text-orange-300',
    },
    {
        label: 'Por cobrar',
        value: formatMoney(props.kpis.pendingBalance),
        detail: 'Saldo pendiente',
        icon: 'pi pi-wallet',
        accent: 'text-violet-700 bg-violet-50 dark:bg-violet-950/50 dark:text-violet-300',
    },
    {
        label: 'Ingresos',
        value: formatMoney(props.kpis.totalRevenue),
        detail: 'En el período',
        icon: 'pi pi-arrow-up-right',
        accent: 'text-cyan-700 bg-cyan-50 dark:bg-cyan-950/50 dark:text-cyan-300',
    },
    {
        label: 'Costos',
        value: formatMoney(props.kpis.totalCost),
        detail: 'Costo de productos',
        icon: 'pi pi-arrow-down-right',
        accent: 'text-rose-700 bg-rose-50 dark:bg-rose-950/50 dark:text-rose-300',
    },
    {
        label: 'Ganancia bruta',
        value: formatMoney(props.kpis.grossProfit),
        detail: 'Ingresos menos costos',
        icon: 'pi pi-chart-line',
        accent: 'text-emerald-700 bg-emerald-50 dark:bg-emerald-950/50 dark:text-emerald-300',
    },
    {
        label: 'Margen',
        value: `${Number(props.kpis.profitMargin || 0).toFixed(1)}%`,
        detail: 'Rentabilidad bruta',
        icon: 'pi pi-percentage',
        accent: 'text-amber-700 bg-amber-50 dark:bg-amber-950/50 dark:text-amber-300',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="eyebrow">Resumen operativo</p>
                    <h1 class="page-title">Dashboard</h1>
                    <p class="page-description">Una vista clara del rendimiento comercial y la actividad reciente.</p>
                </div>
                
                <!-- 📅 Selector de fechas con botón filtrar -->
                <div class="flex w-full flex-col gap-2 sm:flex-row lg:w-auto">
                    <Calendar 
                        v-model="selectedDates" 
                        selectionMode="range" 
                        dateFormat="dd/mm/yy"
                        :manualInput="false"
                        showButtonBar
                        placeholder="Seleccionar rango de fechas"
                        class="w-full sm:w-80"
                    />
                    <button 
                        @click="applyFilters"
                        class="btn-primary whitespace-nowrap"
                    >
                        <i class="pi pi-filter mr-2"></i>
                        Filtrar
                    </button>
                </div>
            </div>
        </template>

        <div class="page-shell">
            <div class="space-y-6">
                <!-- KPIs -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div
                        v-for="card in kpiCards"
                        :key="card.label"
                        class="surface-card-interactive overflow-hidden p-5"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ card.label }}</p>
                                <p class="mt-2 truncate text-2xl font-bold tracking-tight text-slate-950 dark:text-white">
                                    {{ card.value }}
                                </p>
                                <p class="mt-2 text-xs text-slate-400 dark:text-slate-500">{{ card.detail }}</p>
                            </div>
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl" :class="card.accent">
                                <i :class="card.icon"></i>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Ventas por Día -->
                    <div class="surface-card overflow-hidden">
                        <div class="p-6">
                            <h3 class="mb-4 text-lg font-bold text-slate-900 dark:text-white">
                                <i class="pi pi-chart-line mr-2 text-blue-600"></i>
                                Ventas de los últimos 30 días
                            </h3>
                            <apexcharts 
                                type="line" 
                                height="350" 
                                :options="activityChartOptions" 
                                :series="activityChartSeries"
                            ></apexcharts>
                        </div>
                    </div>

                    <!-- Actividad por Módulo -->
                    <div class="surface-card overflow-hidden">
                        <div class="p-6">
                            <h3 class="mb-4 text-lg font-bold text-slate-900 dark:text-white">
                                <i class="pi pi-chart-pie mr-2 text-lime-600"></i>
                                Actividad por Módulo
                            </h3>
                            <apexcharts 
                                type="donut" 
                                height="350" 
                                :options="moduleChartOptions" 
                                :series="moduleChartSeries"
                            ></apexcharts>
                        </div>
                    </div>
                                        <!-- Comparación Mes a Mes -->
                    <div class="surface-card overflow-hidden lg:col-span-2">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                                    <i class="pi pi-chart-bar mr-2 text-orange-600"></i>
                                    Comparación Mes a Mes
                                </h3>
                                <span 
                                    v-if="charts.monthComparison" 
                                    class="px-3 py-1 rounded-full text-sm font-semibold"
                                    :class="charts.monthComparison.growth >= 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                                >
                                    {{ charts.monthComparison.growth >= 0 ? '+' : '' }}{{ Number(charts.monthComparison.growth).toFixed(1) }}%
                                </span>
                            </div>
                            <apexcharts 
                                type="bar" 
                                height="350" 
                                :options="comparisonChartOptions" 
                                :series="comparisonChartSeries"
                            ></apexcharts>
                        </div>
                    </div>
                </div>

                <!-- Top Clientes y Productos -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Top 5 Clientes -->
                    <div class="surface-card overflow-hidden">
                        <div class="p-6">
                            <h3 class="mb-4 text-lg font-bold text-slate-900 dark:text-white">
                                <i class="pi pi-users mr-2 text-blue-600"></i>
                                Top 5 Clientes
                            </h3>
                            <DataTable 
                                :value="rankings?.topCustomers || []"
                                stripedRows
                            >
                                <Column field="name" header="Cliente" style="min-width: 200px"></Column>
                                <Column field="total_sales" header="Total Ventas" style="min-width: 150px">
                                    <template #body="slotProps">
                                        <span class="font-semibold text-green-600">
                                            {{ formatMoney(slotProps.data.total_sales) }}
                                        </span>
                                    </template>
                                </Column>
                            </DataTable>
                        </div>
                    </div>

                    <!-- Top 5 Productos -->
                    <div class="surface-card overflow-hidden">
                        <div class="p-6">
                            <h3 class="mb-4 text-lg font-bold text-slate-900 dark:text-white">
                                <i class="pi pi-box mr-2 text-lime-600"></i>
                                Top 5 Productos
                            </h3>
                            <DataTable 
                                :value="rankings?.topProducts || []"
                                stripedRows
                            >
                                <Column field="name" header="Producto" style="min-width: 200px"></Column>
                                <Column field="total_quantity" header="Cantidad" style="min-width: 100px">
                                    <template #body="slotProps">
                                        <span class="font-semibold text-blue-600">
                                            {{ slotProps.data.total_quantity }}
                                        </span>
                                    </template>
                                </Column>
                                <Column field="total_sales" header="Total Ventas" style="min-width: 150px">
                                    <template #body="slotProps">
                                        <span class="font-semibold text-green-600">
                                            {{ formatMoney(slotProps.data.total_sales) }}
                                        </span>
                                    </template>
                                </Column>
                            </DataTable>
                        </div>
                    </div>
                </div>

                <!-- Actividad Reciente -->
                <div class="surface-card overflow-hidden">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-bold text-slate-900 dark:text-white">
                            <i class="pi pi-history mr-2 text-emerald-600"></i>
                            Actividad Reciente
                        </h3>
                        <DataTable 
                            :value="recentActivity" 
                            stripedRows
                        >
                            <Column field="user.name" header="Usuario" style="min-width: 200px">
                                <template #body="slotProps">
                                    <div class="flex items-center gap-3">
                                        <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900">
                                            <i class="pi pi-user text-blue-600 dark:text-blue-300"></i>
                                        </div>
                                        <span class="font-medium text-gray-900 dark:text-gray-100">
                                            {{ slotProps.data.user?.name || 'N/A' }}
                                        </span>
                                    </div>
                                </template>
                            </Column>
                            <Column field="action" header="Acción" style="min-width: 120px">
                                <template #body="slotProps">
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full"
                                          :class="{
                                              'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': slotProps.data.action === 'create',
                                              'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200': slotProps.data.action === 'update',
                                              'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200': slotProps.data.action === 'delete',
                                              'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200': !['create', 'update', 'delete'].includes(slotProps.data.action)
                                          }">
                                        {{ slotProps.data.action }}
                                    </span>
                                </template>
                            </Column>
                            <Column field="module" header="Módulo" style="min-width: 120px">
                                <template #body="slotProps">
                                    <span class="capitalize text-gray-700 dark:text-gray-300">
                                        {{ slotProps.data.module || 'N/A' }}
                                    </span>
                                </template>
                            </Column>
                            <Column field="description" header="Descripción" style="min-width: 250px">
                                <template #body="slotProps">
                                    <span class="text-gray-700 dark:text-gray-300">
                                        {{ slotProps.data.description }}
                                    </span>
                                </template>
                            </Column>
                            <Column field="created_at" header="Fecha" style="min-width: 180px">
                                <template #body="slotProps">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ new Date(slotProps.data.created_at).toLocaleString('es-ES') }}
                                    </span>
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
