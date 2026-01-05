<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
</script>

<template>
    <Head title="Reportes" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Módulo de Reportes
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Reporte de Ventas -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-blue-500 to-blue-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-chart-line text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Reporte de Ventas</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Análisis completo de ventas por período (diario, mensual, anual). Incluye top productos y clientes.
                            </p>
                            <Link :href="route('reports.sales')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" />
                            </Link>
                        </template>
                    </Card>

                    <!-- Reporte de Compras -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-green-500 to-green-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-shopping-cart text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Reporte de Compras</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Análisis de compras realizadas, top proveedores y productos más comprados.
                            </p>
                            <Link :href="route('reports.purchases')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" severity="success" />
                            </Link>
                        </template>
                    </Card>

                    <!-- Inventario Valorizado -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-purple-500 to-purple-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-box text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Inventario Valorizado</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Valorización del inventario actual con costos, precios de venta y utilidades potenciales.
                            </p>
                            <Link :href="route('reports.inventory')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" severity="help" />
                            </Link>
                        </template>
                    </Card>

                    <!-- Kardex de Productos -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-orange-500 to-orange-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-list text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Kardex de Productos</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Movimientos detallados de entradas y salidas de productos con saldos actualizados.
                            </p>
                            <Link :href="route('reports.kardex')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" severity="warning" />
                            </Link>
                        </template>
                    </Card>

                    <!-- Reporte de Utilidades -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-teal-500 to-teal-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-dollar text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Reporte de Utilidades</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Análisis de rentabilidad: ventas, costos, gastos y utilidades netas por período.
                            </p>
                            <Link :href="route('reports.profitability')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" severity="info" />
                            </Link>
                        </template>
                    </Card>

                    <!-- Cuentas por Cobrar -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-cyan-500 to-cyan-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-wallet text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Cuentas por Cobrar</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Estado de cuentas por cobrar, análisis de vencimientos y antigüedad de deudas.
                            </p>
                            <Link :href="route('reports.accounts-receivable')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" severity="secondary" />
                            </Link>
                        </template>
                    </Card>

                    <!-- Cuentas por Pagar -->
                    <Card class="hover:shadow-lg transition-shadow">
                        <template #header>
                            <div class="bg-gradient-to-br from-red-500 to-red-600 p-6 text-white rounded-t-lg">
                                <i class="pi pi-money-bill text-5xl mb-4"></i>
                                <h3 class="text-xl font-bold">Cuentas por Pagar</h3>
                            </div>
                        </template>
                        <template #content>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">
                                Estado de cuentas por pagar a proveedores con análisis de vencimientos.
                            </p>
                            <Link :href="route('reports.accounts-payable')">
                                <Button label="Ver Reporte" icon="pi pi-arrow-right" class="w-full" severity="danger" />
                            </Link>
                        </template>
                    </Card>
                </div>

                <!-- Información adicional -->
                <Card class="mt-6">
                    <template #content>
                        <div class="text-center">
                            <i class="pi pi-info-circle text-4xl text-blue-500 mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">
                                Exportación de Reportes
                            </h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Todos los reportes pueden ser exportados a Excel o PDF desde cada vista individual.
                                Utiliza los filtros disponibles para personalizar la información que deseas exportar.
                            </p>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.hover\:shadow-lg:hover {
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}
</style>
