<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';

const props = defineProps({
    payables: Array,
    stats: Object,
    aging: Object,
    filters: Object,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('es-PE');
};

const getStatusSeverity = (dueDate) => {
    const today = new Date();
    const due = new Date(dueDate);
    return due < today ? 'danger' : 'success';
};

const getDaysOverdue = (dueDate) => {
    const today = new Date();
    const due = new Date(dueDate);
    const diff = Math.floor((today - due) / (1000 * 60 * 60 * 24));
    return diff > 0 ? diff : 0;
};

const exportParams = () => new URLSearchParams({
    status: props.filters?.status || 'all',
}).toString();

const exportPDF = () => {
    window.open(`/reports/accounts-payable/pdf?${exportParams()}`, '_blank');
};

const exportExcel = () => {
    window.location.href = `/reports/accounts-payable/excel?${exportParams()}`;
};
</script>

<template>
    <Head title="Cuentas por Pagar" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Cuentas por Pagar
                </h2>
                <div class="flex gap-2">
                    <Button label="Exportar Excel" icon="pi pi-file-excel" severity="success" size="small" @click="exportExcel" />
                    <Button label="Exportar PDF" icon="pi pi-file-pdf" severity="danger" size="small" @click="exportPDF" />
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- KPIs -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Total por Pagar</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_payable) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-red-500 to-red-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Vencidas</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.overdue_amount) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Vigentes</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.current_amount) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-purple-500 to-purple-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Cuentas Pendientes</div>
                            <div class="text-2xl font-bold mt-2">{{ stats.total_accounts }}</div>
                        </template>
                    </Card>
                </div>

                <!-- Análisis de Antigüedad -->
                <Card>
                    <template #title>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-200">
                            Análisis de Antigüedad de Deuda
                        </div>
                    </template>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div class="text-center p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">Vigente</div>
                                <div class="text-xl font-bold text-green-600">{{ formatCurrency(aging.current) }}</div>
                            </div>
                            <div class="text-center p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">1-30 días</div>
                                <div class="text-xl font-bold text-yellow-600">{{ formatCurrency(aging['1_30_days']) }}</div>
                            </div>
                            <div class="text-center p-4 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">31-60 días</div>
                                <div class="text-xl font-bold text-orange-600">{{ formatCurrency(aging['31_60_days']) }}</div>
                            </div>
                            <div class="text-center p-4 bg-red-50 dark:bg-red-900/20 rounded-lg">
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">61-90 días</div>
                                <div class="text-xl font-bold text-red-600">{{ formatCurrency(aging['61_90_days']) }}</div>
                            </div>
                            <div class="text-center p-4 bg-red-100 dark:bg-red-900/30 rounded-lg">
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">+90 días</div>
                                <div class="text-xl font-bold text-red-700">{{ formatCurrency(aging.over_90_days) }}</div>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Detalle de Cuentas -->
                <Card>
                    <template #title>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-200">
                            Detalle de Cuentas por Pagar
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="payables" paginator :rows="20" stripedRows>
                            <Column field="account_number" header="N° Cuenta" sortable />
                            <Column field="supplier.name" header="Proveedor" sortable />
                            <Column field="issue_date" header="Fecha Emisión" sortable>
                                <template #body="slotProps">
                                    {{ formatDate(slotProps.data.issue_date) }}
                                </template>
                            </Column>
                            <Column field="due_date" header="Vencimiento" sortable>
                                <template #body="slotProps">
                                    <div>
                                        <div>{{ formatDate(slotProps.data.due_date) }}</div>
                                        <Tag v-if="getDaysOverdue(slotProps.data.due_date) > 0" 
                                             :value="`${getDaysOverdue(slotProps.data.due_date)} días vencido`" 
                                             severity="danger" 
                                             size="small" />
                                    </div>
                                </template>
                            </Column>
                            <Column field="original_amount" header="Monto Total" sortable>
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.original_amount) }}
                                </template>
                            </Column>
                            <Column field="paid_amount" header="Pagado" sortable>
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.paid_amount) }}
                                </template>
                            </Column>
                            <Column field="balance" header="Saldo" sortable>
                                <template #body="slotProps">
                                    <span class="text-red-600 font-semibold">
                                        {{ formatCurrency(slotProps.data.balance) }}
                                    </span>
                                </template>
                            </Column>
                            <Column header="Estado">
                                <template #body="slotProps">
                                    <Tag :value="getDaysOverdue(slotProps.data.due_date) > 0 ? 'Vencida' : 'Vigente'" 
                                         :severity="getStatusSeverity(slotProps.data.due_date)" />
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
