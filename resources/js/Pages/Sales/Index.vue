<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import Tag from 'primevue/tag';
import Card from 'primevue/card';
import SkeletonLoader from '@/Components/SkeletonLoader.vue';

// Estado de carga local
const isLoading = ref(false);

router.on('start', () => (isLoading.value = true));
router.on('finish', () => (isLoading.value = false));

const props = defineProps({
    sales: Object,
    stats: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const documentType = ref(props.filters.document_type || '');
const paymentStatus = ref(props.filters.payment_status || '');
const status = ref(props.filters.status || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const documentTypes = [
    { label: 'Todos', value: '' },
    { label: 'Factura', value: 'factura' },
    { label: 'Boleta', value: 'boleta' },
    { label: 'Nota de Venta', value: 'nota_venta' },
];

const paymentStatuses = [
    { label: 'Todos', value: '' },
    { label: 'Pendiente', value: 'pending' },
    { label: 'Pago Parcial', value: 'partial' },
    { label: 'Pagado', value: 'paid' },
    { label: 'Vencido', value: 'overdue' },
];

const statuses = [
    { label: 'Todos', value: '' },
    { label: 'Borrador', value: 'draft' },
    { label: 'Confirmado', value: 'confirmed' },
    { label: 'Anulado', value: 'cancelled' },
];

const applyFilters = () => {
    router.get(route('sales.index'), {
        search: search.value,
        document_type: documentType.value,
        payment_status: paymentStatus.value,
        status: status.value,
        date_from: dateFrom.value,
        date_to: dateTo.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    search.value = '';
    documentType.value = '';
    paymentStatus.value = '';
    status.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    applyFilters();
};

const getDocumentTypeSeverity = (type) => {
    const severities = {
        factura: 'info',
        boleta: 'success',
        nota_venta: 'warning',
    };
    return severities[type] || 'secondary';
};

const getPaymentStatusSeverity = (status) => {
    const severities = {
        pending: 'warning',
        partial: 'info',
        paid: 'success',
        overdue: 'danger',
    };
    return severities[status] || 'secondary';
};

const getStatusSeverity = (status) => {
    const severities = {
        draft: 'secondary',
        confirmed: 'success',
        cancelled: 'danger',
    };
    return severities[status] || 'secondary';
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDateLiteral = (dateString) => {
    if (!dateString) return '';
    
    // Si la fecha viene como "2026-01-14 00:00:00" o solo "2026-01-14"
    // la dividimos para tomar solo los componentes numéricos
    const [year, month, day] = dateString.split('T')[0].split('-');
    
    // Retornamos el formato chileno DD/MM/YYYY sin pasar por el objeto Date de JS
    return `${day}/${month}/${year}`;
};

const confirmDeleteSale = (sale) => {
    // Generamos una alerta de confirmación con el número de factura/boleta
    const saleNumber = `${sale.serie}-${String(sale.correlative).padStart(8, '0')}`;
    
    if (confirm(`¿Estás seguro de anular la venta ${saleNumber}? El stock regresará automáticamente al inventario.`)) {
        router.delete(route('sales.destroy', sale.id), {
            onBefore: () => { isLoading.value = true },
            onFinish: () => { isLoading.value = false },
            onSuccess: () => {
                // El stock ya habrá subido gracias a la transacción en el backend
            },
            onError: () => {
                alert("Ocurrió un error al intentar anular la venta.");
            }
        });
    }
};
</script>

<template>
    <Head title="Ventas" ></Head>

    <AuthenticatedLayout>
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Gestión de Ventas
                </h2>
                <Link :href="route('sales.create')">
                    <Button label="Nueva Venta" icon="pi pi-plus" severity="success" raised />
                </Link>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <Card v-for="(stat, index) in [
                        { label: 'Total Ventas', val: formatCurrency(stats.total_sales), color: 'text-blue-600 dark:text-blue-400', icon: 'pi-shopping-cart', bg: 'bg-blue-50 dark:bg-blue-900/20' },
                        { label: 'Por Cobrar', val: formatCurrency(stats.pending_amount), color: 'text-orange-600 dark:text-orange-400', icon: 'pi-wallet', bg: 'bg-orange-50 dark:bg-orange-900/20' },
                        { label: 'N° Ventas', val: stats.sales_count, color: 'text-green-600 dark:text-green-400', icon: 'pi-chart-line', bg: 'bg-green-50 dark:bg-green-900/20' },
                        { label: 'Ventas Hoy', val: formatCurrency(stats.today_sales), color: 'text-purple-600 dark:text-purple-400', icon: 'pi-calendar', bg: 'bg-purple-50 dark:bg-purple-900/20' }
                    ]" :key="index" class="border dark:border-gray-700 shadow-sm bg-white dark:bg-gray-800/50 transition-all hover:shadow-md">
                        <template #content>
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="text-gray-500 dark:text-gray-400 text-sm font-medium mb-1">{{ stat.label }}</div>
                                    <div :class="['text-2xl font-bold', stat.color]">
                                        {{ stat.val }}
                                    </div>
                                </div>
                                <div :class="['p-3 rounded-xl', stat.bg, stat.color]">
                                    <i :class="['pi text-2xl', stat.icon]"></i>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <Card class="mb-6 border dark:border-gray-700 shadow-sm">
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
                            <div class="col-span-1 md:col-span-3 lg:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Número, cliente..."
                                    class="w-full font-normal"
                                    @keyup.enter="applyFilters"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo</label>
                                <Dropdown
                                    v-model="documentType"
                                    :options="documentTypes"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Tipo documento"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pago</label>
                                <Dropdown
                                    v-model="paymentStatus"
                                    :options="paymentStatuses"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Estado pago"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Estado</label>
                                <Dropdown
                                    v-model="status"
                                    :options="statuses"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Estado"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div class="flex items-end gap-2">
                                <Button label="Filtrar" icon="pi pi-search" @click="applyFilters" class="flex-1" :loading="isLoading" />
                                <Button label="Limpiar" icon="pi pi-times" @click="clearFilters" severity="secondary" outlined :disabled="isLoading" />
                            </div>
                        </div>
                    </template>
                </Card>

                <Card class="border dark:border-gray-700 shadow-sm overflow-hidden">
                    <template #content>
                        <div v-if="isLoading" class="p-4">
                            <SkeletonLoader :rows="10" :columns="9" />
                        </div>

                        <div v-else>
                            <DataTable
                                :value="sales.data"
                                :rows="15"
                                stripedRows
                                :paginator="false"
                                responsiveLayout="scroll"
                                class="p-datatable-sm"
                            >
                                <Column field="sale_number" header="Número" sortable>
                                    <template #body="slotProps">
                                        <Link
                                            :href="route('sales.show', slotProps.data.id)"
                                            class="text-blue-600 dark:text-blue-400 hover:underline font-medium"
                                        >
                                            {{ slotProps.data.serie }}-{{ String(slotProps.data.correlative).padStart(8, '0') }}
                                        </Link>
                                    </template>
                                </Column>
                                <Column field="document_type" header="Tipo" sortable>
                                    <template #body="slotProps">
                                        <Tag
                                            :value="slotProps.data.document_type === 'factura' ? 'Factura' : slotProps.data.document_type === 'boleta' ? 'Boleta' : 'Nota Venta'"
                                            :severity="getDocumentTypeSeverity(slotProps.data.document_type)"
                                        />
                                    </template>
                                </Column>
                                <Column field="customer.name" header="Cliente" sortable class="dark:text-gray-300" />
                                <Column field="sale_date" header="Fecha" sortable>
                                    <template #body="slotProps">
                                        <span class="dark:text-gray-300">{{ formatDateLiteral(slotProps.data.sale_date) }}</span>
                                    </template>
                                </Column>
                                <Column field="total" header="Total" sortable>
                                    <template #body="slotProps">
                                        <span class="font-semibold dark:text-white">{{ formatCurrency(slotProps.data.total) }}</span>
                                    </template>
                                </Column>
                                <Column field="balance" header="Saldo" sortable>
                                    <template #body="slotProps">
                                        <span :class="slotProps.data.balance > 0 ? 'text-orange-600 dark:text-orange-400 font-semibold' : 'text-gray-400 dark:text-gray-500'">
                                            {{ formatCurrency(slotProps.data.balance) }}
                                        </span>
                                    </template>
                                </Column>
                                <Column field="payment_status" header="Estado Pago" sortable>
                                    <template #body="slotProps">
                                        <Tag
                                            :value="slotProps.data.payment_status === 'pending' ? 'Pendiente' : slotProps.data.payment_status === 'partial' ? 'Parcial' : slotProps.data.payment_status === 'paid' ? 'Pagado' : 'Vencido'"
                                            :severity="getPaymentStatusSeverity(slotProps.data.payment_status)"
                                        />
                                    </template>
                                </Column>
                                <Column field="status" header="Estado" sortable>
                                    <template #body="slotProps">
                                        <Tag
                                            :value="slotProps.data.status === 'draft' ? 'Borrador' : slotProps.data.status === 'confirmed' ? 'Confirmado' : 'Anulado'"
                                            :severity="getStatusSeverity(slotProps.data.status)"
                                        />
                                    </template>
                                </Column>
                                <Column header="Acciones">
                                    <template #body="slotProps">
                                        <div class="flex gap-2">
                                            <Link :href="route('sales.show', slotProps.data.id)">
                                                <Button icon="pi pi-eye" severity="info" text rounded />
                                            </Link>
                                            <Button 
                                                icon="pi pi-trash" 
                                                severity="danger" 
                                                text 
                                                rounded 
                                                @click="confirmDeleteSale(slotProps.data)"
                                                :disabled="isLoading"
                                            />
                                        </div>
                                    </template>
                                </Column>
                            </DataTable>

                            <div class="flex justify-between items-center mt-4 p-4 border-t dark:border-gray-700" v-if="sales.links.length > 3">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    Mostrando {{ sales.from }} - {{ sales.to }} de {{ sales.total }} resultados
                                </div>
                                <div class="flex gap-1">
                                    <template v-for="(link, index) in sales.links" :key="index">
                                        <Link
                                            v-if="link.url"
                                            :href="link.url"
                                            :class="[
                                                'px-3 py-2 text-sm rounded transition-colors',
                                                link.active
                                                    ? 'bg-blue-600 text-white shadow-sm'
                                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 border dark:border-gray-600'
                                            ]"
                                            v-html="link.label"
                                        />
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>