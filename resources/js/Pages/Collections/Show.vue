<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Button from 'primevue/button';
import Card from 'primevue/card';
import Tag from 'primevue/tag';

defineProps({
    customer: {
        type: Object,
        required: true,
    },
    purchases: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const canManage = computed(
    () => page.props.auth.permissions?.includes('collections.manage') ?? false,
);

const formatCurrency = (value) =>
    new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const formatDate = (value) => {
    if (!value) return '—';
    const [year, month, day] = value.split('-');
    return `${day}-${month}-${year}`;
};

const paymentStatus = (status) => ({
    pending: { label: 'Pendiente', severity: 'warn' },
    partial: { label: 'Pago parcial', severity: 'info' },
    paid: { label: 'Pagado', severity: 'success' },
    overdue: { label: 'Vencido', severity: 'danger' },
}[status] || { label: status, severity: 'secondary' });
</script>

<template>
    <Head :title="`Cobranza: ${customer.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        Detalle de cobranza
                    </h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Línea de crédito e historial de compras del cliente.
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link v-if="canManage" :href="route('collections.edit', customer.id)">
                        <Button label="Editar crédito" icon="pi pi-pencil" severity="warning" />
                    </Link>
                    <Link :href="route('collections.index')">
                        <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <Card>
                    <template #title>
                        <h1 class="text-xl font-semibold text-gray-700 dark:text-gray-200">
                            {{ customer.name }}
                        </h1>
                    </template>

                    <template #subtitle>
                        {{ customer.document_type || 'Documento' }}:
                        {{ customer.document_number || 'Sin registrar' }}
                    </template>

                    <template #content>
                        <div class="grid gap-5 rounded-xl border border-gray-200 bg-gray-50 p-5 sm:grid-cols-2 lg:grid-cols-4 dark:border-gray-700 dark:bg-gray-800/60">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Línea de crédito
                                </p>
                                <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                    {{ formatCurrency(customer.credit_limit) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Monto usado
                                </p>
                                <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                    {{ formatCurrency(customer.used_amount) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Saldo disponible
                                </p>
                                <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                    {{ formatCurrency(customer.available_amount) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Plazo de cobro
                                </p>
                                <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                    {{ customer.credit_days }} días
                                </p>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card>
                    <template #title>
                        <h2 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
                            Historial de compras
                        </h2>
                    </template>

                    <template #subtitle>
                        Ventas confirmadas, pagos y saldos asociados a este cliente.
                    </template>

                    <template #content>
                        <div v-if="purchases.data.length" class="hidden overflow-x-auto md:block">
                            <table class="w-full min-w-[900px] border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/70">
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Fecha</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Detalle</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Total</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Pagado</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Saldo</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Estado</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="purchase in purchases.data"
                                        :key="purchase.id"
                                        class="border-b border-gray-100 even:bg-gray-50/70 last:border-0 dark:border-gray-800 dark:even:bg-gray-800/30"
                                    >
                                        <td class="px-4 py-4 text-sm font-medium text-gray-600 dark:text-gray-300">
                                            {{ formatDate(purchase.sale_date) }}
                                        </td>
                                        <td class="px-4 py-4">
                                            <p class="font-medium text-gray-700 dark:text-gray-200">
                                                {{ purchase.detail }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-gray-500">
                                                {{ purchase.sale_number }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-4 font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatCurrency(purchase.total) }}
                                        </td>
                                        <td class="px-4 py-4 text-gray-600 dark:text-gray-300">
                                            {{ formatCurrency(purchase.paid_amount) }}
                                        </td>
                                        <td class="px-4 py-4 font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatCurrency(purchase.balance) }}
                                        </td>
                                        <td class="px-4 py-4">
                                            <Tag
                                                :value="paymentStatus(purchase.payment_status).label"
                                                :severity="paymentStatus(purchase.payment_status).severity"
                                            />
                                        </td>
                                        <td class="px-4 py-4">
                                            <Link :href="route('sales.show', purchase.id)">
                                                <Button
                                                    v-tooltip.top="'Ver venta'"
                                                    icon="pi pi-eye"
                                                    severity="info"
                                                    text
                                                    rounded
                                                />
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-if="purchases.data.length" class="divide-y divide-gray-100 md:hidden dark:divide-gray-800">
                            <article v-for="purchase in purchases.data" :key="purchase.id" class="space-y-3 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-700 dark:text-gray-200">
                                            {{ purchase.detail }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ formatDate(purchase.sale_date) }} · {{ purchase.sale_number }}
                                        </p>
                                    </div>
                                    <Tag
                                        :value="paymentStatus(purchase.payment_status).label"
                                        :severity="paymentStatus(purchase.payment_status).severity"
                                    />
                                </div>
                                <dl class="grid grid-cols-3 gap-2 text-sm">
                                    <div>
                                        <dt class="text-gray-500">Total</dt>
                                        <dd class="font-semibold text-gray-700 dark:text-gray-200">{{ formatCurrency(purchase.total) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-500">Pagado</dt>
                                        <dd class="text-gray-600 dark:text-gray-300">{{ formatCurrency(purchase.paid_amount) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-500">Saldo</dt>
                                        <dd class="font-semibold text-gray-700 dark:text-gray-200">{{ formatCurrency(purchase.balance) }}</dd>
                                    </div>
                                </dl>
                                <div class="text-right">
                                    <Link :href="route('sales.show', purchase.id)">
                                        <Button label="Ver venta" icon="pi pi-eye" severity="info" text size="small" />
                                    </Link>
                                </div>
                            </article>
                        </div>

                        <div v-else class="py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="pi pi-shopping-cart mb-3 text-3xl text-gray-300 dark:text-gray-600" />
                            <p>Este cliente todavía no registra compras confirmadas.</p>
                        </div>

                        <div
                            v-if="purchases.last_page > 1"
                            class="mt-4 flex items-center justify-between border-t border-gray-200 pt-4 dark:border-gray-700"
                        >
                            <p class="text-sm text-gray-500">
                                Página {{ purchases.current_page }} de {{ purchases.last_page }}
                            </p>
                            <div class="flex gap-2">
                                <Link
                                    v-if="purchases.prev_page_url"
                                    :href="purchases.prev_page_url"
                                    preserve-state
                                    preserve-scroll
                                >
                                    <Button icon="pi pi-chevron-left" severity="secondary" outlined />
                                </Link>
                                <Link
                                    v-if="purchases.next_page_url"
                                    :href="purchases.next_page_url"
                                    preserve-state
                                    preserve-scroll
                                >
                                    <Button icon="pi pi-chevron-right" severity="secondary" outlined />
                                </Link>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
