<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import apexcharts from 'vue3-apexcharts';
import Calendar from 'primevue/calendar'; //nuevo
import { router } from '@inertiajs/vue3'; //nuevo      
import Tag from 'primevue/tag';
import ProgressBar from 'primevue/progressbar';
//nueva const
const props = defineProps({
    kpis: Object,
    recentActivity: Array,
    charts: Object,
    filters: Object,
    aiStockPredictions: Array,
});
// Filtros de fecha
const selectedDates = ref([
    props.filters?.start_date ? new Date(props.filters.start_date) : new Date(),
    props.filters?.end_date ? new Date(props.filters.end_date) : new Date()
]);

// Función para aplicar filtros
const applyFilters = () => {
    if (selectedDates.value && selectedDates.value.length === 2 && selectedDates.value[0] && selectedDates.value[1]) {
        router.visit('/dashboard', {
            method: 'get',
            data: {
                start_date: selectedDates.value[0].toISOString().split('T')[0],
                end_date: selectedDates.value[1].toISOString().split('T')[0]
            },
            preserveState: true,
            preserveScroll: true
        });
    }
};
const getSeverity = (days) => {
    if (days <= 5) return 'danger';  // Rojo (Crítico)
    if (days <= 12) return 'warn';   // Amarillo (Atención)
    return 'success';                // Verde (Seguro)
};

// Configuración del gráfico de ventas por día
const activityChartOptions = ref({
    chart: {
        type: 'line',
        height: 350,
        toolbar: {
            show: false
        },
        background: 'transparent'
    },
    theme: {
        mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
    },
    stroke: {
        curve: 'smooth',
        width: 3
    },
    xaxis: {
        categories: props.charts.salesByDay?.map(item => item.date) || [],
        labels: {
            style: {
                colors: '#9ca3af'
            }
        }
    },
    yaxis: {
        labels: {
            style: {
                colors: '#9ca3af'
            },
            formatter: function(value) {
                return 'S/ ' + value.toFixed(2);
            }
        }
    },
    colors: ['#3b82f6'],
    grid: {
        borderColor: '#374151'
    },
    tooltip: {
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        y: {
            formatter: function(value) {
                return 'S/ ' + value.toFixed(2);
            }
        }
    }
});

const activityChartSeries = ref([{
    name: 'Ventas',
    data: props.charts.salesByDay?.map(item => parseFloat(item.total)) || []
}]);

// Configuración del gráfico por módulo
const moduleChartOptions = ref({
    chart: {
        type: 'donut',
        height: 350,
        background: 'transparent'
    },
    theme: {
        mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
    },
    labels: props.charts.activityByModule?.map(item => item.module || 'Sin módulo') || [],
    colors: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
    legend: {
        position: 'bottom',
        labels: {
            colors: '#9ca3af'
        }
    },
    dataLabels: {
        enabled: true,
        style: {
            colors: ['#fff']
        }
    },
    tooltip: {
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
    }
});

const moduleChartSeries = ref(
    props.charts.activityByModule?.map(item => item.count) || []   
);
// Configuración del gráfico de comparación mes a mes
const comparisonChartOptions = ref({
    chart: {
        type: 'bar',
        height: 350,
        toolbar: {
            show: false
        },
        background: 'transparent'
    },
    theme: {
        mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
    },
    plotOptions: {
        bar: {
            horizontal: false,
            columnWidth: '55%',
            borderRadius: 8,
        },
    },
    dataLabels: {
        enabled: true,
        formatter: function(value) {
            return 'S/ ' + value.toFixed(2);
        },
        style: {
            colors: ['#fff']
        }
    },
    xaxis: {
        categories: [
            props.charts.monthComparison?.previous?.month || 'Mes Anterior',
            props.charts.monthComparison?.current?.month || 'Mes Actual'
        ],
        labels: {
            style: {
                colors: '#9ca3af'
            }
        }
    },
    yaxis: {
        labels: {
            style: {
                colors: '#9ca3af'
            },
            formatter: function(value) {
                return 'S/ ' + value.toFixed(2);
            }
        }
    },
    colors: ['#6366f1'],
    grid: {
        borderColor: '#374151'
    },
    tooltip: {
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        y: {
            formatter: function(value) {
                return 'S/ ' + value.toFixed(2);
            }
        }
    }
});

const comparisonChartSeries = ref([{
    name: 'Ventas',
    data: [
        props.charts.monthComparison?.previous?.sales || 0,
        props.charts.monthComparison?.current?.sales || 0
    ]
}]);


</script>

<template>
    <Head title="Dashboard" />
    
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Dashboard
                </h2>
                
                <!-- 📅 Selector de fechas con botón filtrar -->
                <div class="flex items-center gap-3">
                    <Calendar 
                        v-model="selectedDates" 
                        selectionMode="range" 
                        dateFormat="dd/mm/yy"
                        :manualInput="false"
                        showButtonBar
                        placeholder="Seleccionar rango de fechas"
                        class="w-80"
                    />
                    <button 
                        @click="applyFilters"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                    >
                        <i class="pi pi-filter mr-2"></i>
                        Filtrar
                    </button>
                </div>
            </div>
        </template>
        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                <!-- KPIs -->
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <!-- Total Clientes -->
                    <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Total Clientes</p>
                                    <h3 class="text-4xl font-bold">{{ kpis.totalCustomers }}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-users"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Total Productos -->
                    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Total Productos</p>
                                    <h3 class="text-4xl font-bold">{{ kpis.totalProducts }}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-box"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ventas del Mes -->
                    <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Ventas del Mes</p>
                                    <h3 class="text-3xl font-bold">S/ {{ (Number(kpis.monthlySales) || 0).toFixed(2)}}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-shopping-cart"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Por Cobrar -->
                    <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Por Cobrar</p>
                                    <h3 class="text-3xl font-bold">S/ {{ (Number(kpis.pendingBalance) || 0).toFixed(2) }}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-money-bill"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ingresos Totales -->
                    <div class="bg-gradient-to-br from-cyan-500 to-cyan-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Ingresos Totales</p>
                                    <h3 class="text-3xl font-bold">S/ {{ Number(kpis.totalRevenue || 0).toFixed(2) }}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-dollar"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Costos Totales -->
                    <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Costos Totales</p>
                                    <h3 class="text-3xl font-bold">S/ {{ Number(kpis.totalCost || 0).toFixed(2) }}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-minus-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ganancia Bruta -->
                    <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Ganancia Bruta</p>
                                    <h3 class="text-3xl font-bold">S/ {{ Number(kpis.grossProfit || 0).toFixed(2) }}</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Margen de Ganancia -->
                    <div class="bg-gradient-to-br from-teal-500 to-teal-600 rounded-xl shadow-lg overflow-hidden transform transition hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-center justify-between text-white">
                                <div class="flex-1">
                                    <p class="text-sm font-medium opacity-90 mb-1">Margen de Ganancia</p>
                                    <h3 class="text-4xl font-bold">{{ Number(kpis.profitMargin || 0).toFixed(1) }}%</h3>
                                </div>
                                <div class="text-5xl opacity-30">
                                    <i class="pi pi-percentage"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!--Predicciones de Inventario con IA -->
                <div v-if="true" class="mt-6 mb-6">
                <!--<div v-if="aiStockPredictions && aiStockPredictions.length > 0" class="mt-6 mb-6">-->
                    <div class="bg-white dark:bg-gray-800 shadow-md rounded-lg p-5 border-l-4 border-yellow-500">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center">
                                <i class="pi pi-sparkles text-yellow-500 mr-2"></i>
                                Predicciones de Inventario (Inteligencia Artificial)
                            </h3>
                            <span class="text-xs text-gray-500 italic">Actualizado cada 24h</span>
                        </div>

                        <DataTable :value="aiStockPredictions" class="p-datatable-sm text-sm" responsiveLayout="scroll">
                            <Column field="name" header="Producto" font-bold></Column>
            
                            <Column header="Estado de Stock">
                                <template #body="slotProps">
                                    <Tag 
                                        :value="slotProps.data.analysis.dias_hasta_agotamiento <= 0 ? 'Agotado' : 'Quedan ' + slotProps.data.analysis.dias_hasta_agotamiento + ' días'" 
                                        :severity="getSeverity(slotProps.data.analysis.dias_hasta_agotamiento)" 
                                    />
                                </template>
                            </Column>

                            <Column header="Sugerencia de Reposición">
                                <template #body="slotProps">
                                    <span class="text-green-600 font-bold">
                                        Comprar +{{ slotProps.data.analysis.cantidad_sugerida }} un.
                                    </span>
                                </template>
                            </Column>

                            <Column header="Confianza del Análisis">
                                <template #body="slotProps">
                                    <div class="flex items-center gap-2">
                                        <ProgressBar :value="slotProps.data.analysis.confianza * 100" :showValue="false" style="height: 6px; width: 80px" />
                                        <span class="text-xs font-medium">{{ (slotProps.data.analysis.confianza * 100).toFixed(0) }}%</span>
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </div>
                
                <!-- Gráficos -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Ventas por Día -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors duration-200">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                                <i class="pi pi-chart-line mr-2 text-blue-500"></i>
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
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors duration-200">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                                <i class="pi pi-chart-pie mr-2 text-purple-500"></i>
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
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors duration-200">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                    <i class="pi pi-chart-bar mr-2 text-indigo-500"></i>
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
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors duration-200">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                                <i class="pi pi-users mr-2 text-blue-500"></i>
                                Top 5 Clientes
                            </h3>
                            <DataTable 
                                :value="kpis.rankings?.topCustomers || []" 
                                stripedRows
                            >
                                <Column field="name" header="Cliente" style="min-width: 200px"></Column>
                                <Column field="total_sales" header="Total Ventas" style="min-width: 150px">
                                    <template #body="slotProps">
                                        <span class="font-semibold text-green-600">
                                            S/ {{ Number(slotProps.data.total_sales).toFixed(2) }}
                                        </span>
                                    </template>
                                </Column>
                            </DataTable>
                        </div>
                    </div>

                    <!-- Top 5 Productos -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors duration-200">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                                <i class="pi pi-box mr-2 text-purple-500"></i>
                                Top 5 Productos
                            </h3>
                            <DataTable 
                                :value="kpis.rankings?.topProducts || []" 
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
                                            S/ {{ Number(slotProps.data.total_sales).toFixed(2) }}
                                        </span>
                                    </template>
                                </Column>
                            </DataTable>
                        </div>
                    </div>
                </div>

                <!-- Actividad Reciente -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden transition-colors duration-200">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                            <i class="pi pi-history mr-2 text-green-500"></i>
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
