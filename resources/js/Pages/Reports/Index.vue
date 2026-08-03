<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const reports = [
    {
        title: 'Reporte de Ventas',
        description: 'Analiza ventas por período, productos destacados y comportamiento de clientes.',
        route: 'reports.sales',
        icon: 'pi pi-chart-line',
        accent: 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
    },
    {
        title: 'Reporte de Compras',
        description: 'Revisa compras realizadas, proveedores principales y productos más adquiridos.',
        route: 'reports.purchases',
        icon: 'pi pi-shopping-cart',
        accent: 'bg-lime-50 text-lime-700 dark:bg-lime-950/50 dark:text-lime-300',
    },
    {
        title: 'Inventario valorizado',
        description: 'Consulta costos, precios de venta y utilidad potencial del inventario disponible.',
        route: 'reports.inventory',
        icon: 'pi pi-box',
        accent: 'bg-violet-50 text-violet-700 dark:bg-violet-950/50 dark:text-violet-300',
    },
    {
        title: 'Kardex de productos',
        description: 'Sigue entradas, salidas y saldos de cada producto con trazabilidad completa.',
        route: 'reports.kardex',
        icon: 'pi pi-list',
        accent: 'bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300',
    },
    {
        title: 'Reporte de utilidades',
        description: 'Compara ventas, costos, gastos y utilidad neta para medir la rentabilidad.',
        route: 'reports.profitability',
        icon: 'pi pi-dollar',
        accent: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
    },
    {
        title: 'Cuentas por cobrar',
        description: 'Controla saldos pendientes, vencimientos y antigüedad de las deudas.',
        route: 'reports.accounts-receivable',
        icon: 'pi pi-wallet',
        accent: 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/50 dark:text-cyan-300',
    },
    {
        title: 'Cuentas por pagar',
        description: 'Visualiza compromisos con proveedores y fechas de vencimiento próximas.',
        route: 'reports.accounts-payable',
        icon: 'pi pi-money-bill',
        accent: 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300',
    },
];
</script>

<template>
    <Head title="Reportes" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="eyebrow">Analítica y control</p>
                <h1 class="page-title">Centro de reportes</h1>
                <p class="page-description">Explora la información clave del negocio y exporta resultados detallados.</p>
            </div>
        </template>

        <div class="page-shell">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <Link
                    v-for="report in reports"
                    :key="report.route"
                    :href="route(report.route)"
                    class="surface-card-interactive group flex min-h-56 flex-col p-6"
                >
                    <div class="flex items-start justify-between gap-4">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl" :class="report.accent">
                            <i :class="[report.icon, 'text-xl']"></i>
                        </span>
                        <span class="grid h-9 w-9 place-items-center rounded-full text-slate-400 transition group-hover:bg-blue-50 group-hover:text-blue-600 dark:group-hover:bg-blue-950/60">
                            <i class="pi pi-arrow-up-right text-sm"></i>
                        </span>
                    </div>
                    <h2 class="mt-6 text-lg font-bold text-slate-950 dark:text-white">{{ report.title }}</h2>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        {{ report.description }}
                    </p>
                    <span class="mt-5 text-sm font-semibold text-blue-600 dark:text-blue-400">Abrir reporte</span>
                </Link>
            </div>

            <div class="surface-card flex flex-col gap-4 p-6 sm:flex-row sm:items-center">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-300">
                    <i class="pi pi-download text-xl"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-950 dark:text-white">Exportación incluida</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Utiliza los filtros de cada reporte y descarga la información disponible en PDF o Excel.
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
