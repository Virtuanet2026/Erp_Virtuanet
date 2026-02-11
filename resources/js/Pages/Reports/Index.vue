<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
</script>

<template>
    <Head title="Reportes" />

    <AuthenticatedLayout>
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Módulo de Reportes
                </h2>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    
                    <Card class="border dark:border-gray-700 shadow-sm hover:shadow-md transition-all overflow-hidden bg-white dark:bg-gray-800/50">
                        <template #header>
                            <div class="bg-blue-600 dark:bg-blue-900/40 p-6 flex justify-between items-center border-b dark:border-gray-700">
                                <h3 class="text-xl font-bold text-white dark:text-blue-200">Reporte de Ventas</h3>
                                <i class="pi pi-chart-line text-3xl text-white opacity-80"></i>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-6 min-h-[60px]">
                                Análisis completo de ventas por período (diario, mensual, anual). Incluye top productos y clientes.
                            </p>
                            <Link :href="route('reports.sales')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full font-bold" raised />
                            </Link>
                        </template>
                    </Card>

                    <Card class="border dark:border-gray-700 shadow-sm hover:shadow-md transition-all overflow-hidden bg-white dark:bg-gray-800/50">
                        <template #header>
                            <div class="bg-green-600 dark:bg-green-900/40 p-6 flex justify-between items-center border-b dark:border-gray-700">
                                <h3 class="text-xl font-bold text-white dark:text-green-200">Reporte de Compras</h3>
                                <i class="pi pi-shopping-cart text-3xl text-white opacity-80"></i>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-6 min-h-[60px]">
                                Análisis de compras realizadas, top proveedores y productos más comprados en el periodo.
                            </p>
                            <Link :href="route('reports.purchases')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" severity="success" class="w-full font-bold" raised />
                            </Link>
                        </template>
                    </Card>

                    <Card class="border dark:border-gray-700 shadow-sm hover:shadow-md transition-all overflow-hidden bg-white dark:bg-gray-800/50">
                        <template #header>
                            <div class="bg-purple-600 dark:bg-purple-900/40 p-6 flex justify-between items-center border-b dark:border-gray-700">
                                <h3 class="text-xl font-bold text-white dark:text-purple-200">Inventario Valorizado</h3>
                                <i class="pi pi-box text-3xl text-white opacity-80"></i>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-6 min-h-[60px]">
                                Valorización del stock actual con costos, precios de venta y utilidades potenciales del almacén.
                            </p>
                            <Link :href="route('reports.inventory')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" severity="help" class="w-full font-bold" raised />
                            </Link>
                        </template>
                    </Card>

                    <Card class="border dark:border-gray-700 shadow-sm hover:shadow-md transition-all overflow-hidden bg-white dark:bg-gray-800/50">
                        <template #header>
                            <div class="bg-orange-600 dark:bg-orange-900/40 p-6 flex justify-between items-center border-b dark:border-gray-700">
                                <h3 class="text-xl font-bold text-white dark:text-orange-200">Kardex de Productos</h3>
                                <i class="pi pi-list text-3xl text-white opacity-80"></i>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-6 min-h-[60px]">
                                Movimientos detallados de entradas y salidas de productos con saldos actualizados por fecha.
                            </p>
                            <Link :href="route('reports.kardex')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" severity="warning" class="w-full font-bold" raised />
                            </Link>
                        </template>
                    </Card>

                    <Card class="border dark:border-gray-700 shadow-sm hover:shadow-md transition-all overflow-hidden bg-white dark:bg-gray-800/50">
                        <template #header>
                            <div class="bg-teal-600 dark:bg-teal-900/40 p-6 flex justify-between items-center border-b dark:border-gray-700">
                                <h3 class="text-xl font-bold text-white dark:text-teal-200">Reporte de Utilidades</h3>
                                <i class="pi pi-dollar text-3xl text-white opacity-80"></i>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-6 min-h-[60px]">
                                Análisis de rentabilidad neta: balance entre ventas, costos y gastos operativos.
                            </p>
                            <Link :href="route('reports.profitability')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" severity="info" class="w-full font-bold" raised />
                            </Link>
                        </template>
                    </Card>

                    <Card class="border dark:border-gray-700 shadow-sm hover:shadow-md transition-all overflow-hidden bg-white dark:bg-gray-800/50">
                        <template #header>
                            <div class="bg-cyan-600 dark:bg-cyan-900/40 p-6 flex justify-between items-center border-b dark:border-gray-700">
                                <h3 class="text-xl font-bold text-white dark:text-cyan-200">Cuentas por Cobrar</h3>
                                <i class="pi pi-wallet text-3xl text-white opacity-80"></i>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-6 min-h-[60px]">
                                Estado de cobranzas a clientes, análisis de vencimientos y antigüedad de deudas pendientes.
                            </p>
                            <Link :href="route('reports.accounts-receivable')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" severity="secondary" class="w-full font-bold" raised />
                            </Link>
                        </template>
                    </Card>
                </div>

                <Card class="mt-8 border dark:border-gray-700 shadow-sm bg-blue-50 dark:bg-blue-900/10">
                    <template #content>
                        <div class="flex flex-col md:flex-row items-center gap-6 p-4 text-center md:text-left">
                            <i class="pi pi-info-circle text-5xl text-blue-500"></i>
                            <div>
                                <h3 class="text-lg font-bold text-gray-800 dark:text-blue-200 mb-1">
                                    Exportación de Reportes
                                </h3>
                                <p class="text-gray-600 dark:text-gray-400">
                                    Todos los reportes pueden ser exportados a **Excel o PDF** desde cada vista individual. 
                                    Utiliza los filtros avanzados para personalizar la información antes de descargar.
                                </p>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>