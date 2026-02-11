<script setup>
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
})

const page = usePage()

const resourceLabels = {
    dashboard: 'Dashboard',
    customers: 'Clientes',
    products: 'Productos',
    inventory: 'Inventario',
    sales: 'Ventas',
    quotations: 'Cotizaciones',
    suppliers: 'Compras',
    promotions: 'Promociones',
    reports: 'Reportes',
    users: 'Usuarios',
}

const actionLabels = {
    index: 'Listado',
    create: 'Crear',
    edit: 'Editar',
    show: 'Detalle',
    movements: 'Movimientos',
    adjust: 'Ajuste',
    transfer: 'Transferencia',
    inventory: 'Inventario',
    kardex: 'Historial',
    sales: 'Ventas',
    purchases: 'Compras',
    profitability: 'Utilidades',
    'accounts-receivable': 'Cuentas por cobrar',
    'accounts-payable': 'Cuentas por pagar',
    history: 'Historial',
}

const baseRouteMap = {
    inventory: 'inventory.movements',
}

const toTitleCase = (value) => {
    return value
        .replace(/[-_]/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase())
}

const buildFromRoute = (routeName) => {
    if (!routeName) {
        return []
    }

    const parts = routeName.split('.')
    const base = parts[0]
    const action = parts[1]

    const breadcrumbs = []

    if (routeName === 'dashboard') {
        return [{ label: 'Inicio' }]
    }

    breadcrumbs.push({
        label: 'Inicio',
        href: route('dashboard'),
    })

    if (base && base !== 'dashboard') {
        const baseLabel = resourceLabels[base] || toTitleCase(base)
        const baseRoute = baseRouteMap[base] || `${base}.index`

        breadcrumbs.push({
            label: baseLabel,
            href: route(baseRoute),
        })
    }

    if (action && action !== 'index') {
        const actionLabel = actionLabels[action] || toTitleCase(action)

        breadcrumbs.push({
            label: actionLabel,
        })
    }

    return breadcrumbs
}

const breadcrumbs = computed(() => {
    if (props.items?.length) {
        return props.items
    }

    const routeName = page.props?.ziggy?.route?.name || (typeof route === 'function' ? route().current() : null)

    return buildFromRoute(routeName)
})
</script>

<template>
    <nav
        v-if="breadcrumbs.length"
        class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700"
        aria-label="Breadcrumb"
    >
        <ol class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center gap-2 text-sm">
            <li v-for="(item, index) in breadcrumbs" :key="`${item.label}-${index}`" class="flex items-center">
                <template v-if="index !== 0">
                    <span class="text-gray-400 dark:text-gray-500 mx-2">/</span>
                </template>

                <template v-if="item.href && index !== breadcrumbs.length - 1">
                    <Link
                        :href="item.href"
                        class="text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white"
                    >
                        {{ item.label }}
                    </Link>
                </template>
                <template v-else>
                    <span class="text-gray-500 dark:text-gray-400 font-medium">
                        {{ item.label }}
                    </span>
                </template>
            </li>
        </ol>
    </nav>
</template>
