<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrintPreviewModal from '@/Components/PrintPreviewModal.vue';
import Button from 'primevue/button';
import Card from 'primevue/card';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dropdown from 'primevue/dropdown';
import InputNumber from 'primevue/inputnumber';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';

const props = defineProps({
    summary: Object,
    closure: Object,
    history: Object,
    cashier: Object,
    cashiers: Array,
    filters: Object,
    canManage: Boolean,
    canClose: Boolean,
});

const selectedDate = ref(props.filters.date);
const selectedUserId = ref(props.filters.user_id);
const expandedRows = ref({});
const preview = ref({ visible: false, title: '', url: null, mode: 'pdf' });

const closeForm = useForm({
    closure_date: props.filters.date,
    counted_cash: Number(props.closure?.counted_cash ?? props.summary.expected_cash ?? 0),
    notes: props.closure?.notes ?? '',
});

const paymentLabels = {
    efectivo: 'Efectivo',
    tarjeta: 'Tarjeta',
    transferencia: 'Transferencia',
    cheque: 'Cheque',
    otro: 'Otros',
};

const cashDifference = computed(() => (
    Number(closeForm.counted_cash || 0) - Number(props.summary.expected_cash || 0)
));

const applyFilters = () => {
    router.get(route('cash-closures.index'), {
        date: selectedDate.value,
        user_id: selectedUserId.value,
    }, {
        preserveState: false,
    });
};

const submitClosure = () => {
    if (!window.confirm('¿Confirmas el cierre? Después no se podrán agregar ventas ni pagos a esta fecha.')) {
        return;
    }

    closeForm.post(route('cash-closures.store'), {
        preserveScroll: true,
    });
};

const openPreview = (closure, mode) => {
    preview.value = {
        visible: true,
        title: mode === 'pdf' ? `Cierre ${closure.closure_number} · PDF` : `Cierre ${closure.closure_number} · Voucher`,
        url: mode === 'pdf'
            ? route('cash-closures.pdf', closure.id)
            : route('cash-closures.ticket', closure.id),
        mode,
    };
};

const exportExcel = (closure) => {
    window.open(route('cash-closures.excel', closure.id), '_blank');
};

const formatCurrency = (value) => new Intl.NumberFormat('es-CL', {
    style: 'currency',
    currency: 'CLP',
    maximumFractionDigits: 0,
}).format(Number(value || 0));

const formatDateTime = (value) => value
    ? new Date(value).toLocaleString('es-CL', { dateStyle: 'short', timeStyle: 'short' })
    : '—';

const paymentSeverity = (status) => ({
    paid: 'success',
    partial: 'warn',
    pending: 'secondary',
    overdue: 'danger',
}[status] || 'secondary');
</script>

<template>
    <Head title="Cierre de caja" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Cierre diario de caja</h1>
                    <p class="mt-1 text-sm text-slate-500">Ventas, recaudación, efectivo y comisión de la jornada.</p>
                </div>
                <div v-if="closure" class="flex flex-wrap gap-2">
                    <Button label="PDF" icon="pi pi-file-pdf" severity="danger" outlined @click="openPreview(closure, 'pdf')" />
                    <Button label="Excel" icon="pi pi-file-excel" severity="success" outlined @click="exportExcel(closure)" />
                    <Button label="Voucher" icon="pi pi-print" @click="openPreview(closure, 'ticket')" />
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-[1500px] space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <Card>
                <template #content>
                    <div class="grid gap-4 md:grid-cols-[1fr_1fr_auto]">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Fecha de jornada</label>
                            <input
                                v-model="selectedDate"
                                type="date"
                                :max="new Date().toISOString().slice(0, 10)"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900"
                            />
                        </div>
                        <div v-if="canManage">
                            <label class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Cajera/o</label>
                            <Dropdown
                                v-model="selectedUserId"
                                :options="cashiers"
                                optionLabel="name"
                                optionValue="id"
                                placeholder="Seleccione una cajera"
                                :disabled="cashiers.length === 0"
                                filter
                                class="w-full"
                            >
                                <template #option="{ option }">
                                    <div>
                                        <p class="font-semibold">{{ option.name }}</p>
                                        <p class="text-xs text-slate-500">{{ option.role_label }}</p>
                                    </div>
                                </template>
                            </Dropdown>
                        </div>
                        <div class="flex items-end">
                            <Button label="Consultar jornada" icon="pi pi-search" class="w-full" @click="applyFilters" />
                        </div>
                    </div>
                </template>
            </Card>

            <Card v-if="!cashier">
                <template #content>
                    <div class="py-8 text-center">
                        <i class="pi pi-users text-4xl text-amber-500"></i>
                        <h2 class="mt-4 text-lg font-bold text-slate-900 dark:text-white">No hay cajeras activas</h2>
                        <p class="mt-2 text-sm text-slate-500">
                            Crea un usuario y asígnale el rol Cajera para consultar y cerrar sus jornadas.
                        </p>
                    </div>
                </template>
            </Card>

            <template v-else>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <img
                    v-if="cashier.avatar_url"
                    :src="cashier.avatar_url"
                    :alt="cashier.name"
                    class="h-12 w-12 rounded-xl object-cover"
                />
                <span v-else class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-100 font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    {{ cashier.name?.charAt(0) }}
                </span>
                <div>
                    <div class="flex items-center gap-2">
                        <p class="font-bold text-slate-900 dark:text-white">{{ cashier.name }}</p>
                        <Tag :value="cashier.role_label" severity="info" />
                    </div>
                    <p class="text-sm text-slate-500">{{ cashier.email }} · {{ filters.date }}</p>
                </div>
                <Tag
                    class="ml-auto"
                    :value="closure ? `Cerrado · ${closure.closure_number}` : 'Jornada abierta'"
                    :severity="closure ? 'success' : 'warn'"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <Card class="border-l-4 border-l-blue-500">
                    <template #content>
                        <p class="text-sm font-medium text-slate-500">Ventas</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white">{{ summary.sales_count }}</p>
                    </template>
                </Card>
                <Card class="border-l-4 border-l-emerald-500">
                    <template #content>
                        <p class="text-sm font-medium text-slate-500">Total vendido</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-600">{{ formatCurrency(summary.total_sales) }}</p>
                    </template>
                </Card>
                <Card class="border-l-4 border-l-cyan-500">
                    <template #content>
                        <p class="text-sm font-medium text-slate-500">Total cobrado</p>
                        <p class="mt-2 text-2xl font-bold text-cyan-600">{{ formatCurrency(summary.collected_amount) }}</p>
                    </template>
                </Card>
                <Card class="border-l-4 border-l-amber-500">
                    <template #content>
                        <p class="text-sm font-medium text-slate-500">Pendiente</p>
                        <p class="mt-2 text-2xl font-bold text-amber-600">{{ formatCurrency(summary.pending_amount) }}</p>
                    </template>
                </Card>
                <Card class="border-l-4 border-l-violet-500">
                    <template #content>
                        <p class="text-sm font-medium text-slate-500">Mi comisión ({{ Number(summary.commission_rate).toFixed(2) }}%)</p>
                        <p class="mt-2 text-2xl font-bold text-violet-600">{{ formatCurrency(summary.commission_amount) }}</p>
                        <p class="mt-1 text-xs text-slate-400">Sobre lo efectivamente cobrado</p>
                    </template>
                </Card>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1fr_1.15fr]">
                <Card>
                    <template #title>Recaudación por método</template>
                    <template #content>
                        <div class="space-y-3">
                            <div
                                v-for="(amount, method) in summary.payment_breakdown"
                                :key="method"
                                class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/70"
                            >
                                <span class="font-medium text-slate-600 dark:text-slate-300">{{ paymentLabels[method] || method }}</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ formatCurrency(amount) }}</span>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card>
                    <template #title>Cuadre de efectivo</template>
                    <template #content>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/70">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Esperado</p>
                                <p class="mt-2 text-xl font-bold">{{ formatCurrency(summary.expected_cash) }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/70">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Declarado</p>
                                <p class="mt-2 text-xl font-bold">{{ formatCurrency(closure?.counted_cash ?? closeForm.counted_cash) }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/70">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Diferencia</p>
                                <p
                                    class="mt-2 text-xl font-bold"
                                    :class="Number(closure?.cash_difference ?? cashDifference) === 0 ? 'text-emerald-600' : 'text-red-600'"
                                >
                                    {{ formatCurrency(closure?.cash_difference ?? cashDifference) }}
                                </p>
                            </div>
                        </div>

                        <form v-if="canClose" class="mt-5 space-y-4 border-t border-slate-200 pt-5 dark:border-slate-700" @submit.prevent="submitClosure">
                            <div>
                                <label class="mb-2 block text-sm font-semibold">Efectivo contado físicamente</label>
                                <InputNumber
                                    v-model="closeForm.counted_cash"
                                    mode="currency"
                                    currency="CLP"
                                    locale="es-CL"
                                    :min="0"
                                    class="w-full"
                                />
                                <small v-if="closeForm.errors.counted_cash" class="text-red-500">{{ closeForm.errors.counted_cash }}</small>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-semibold">Observaciones</label>
                                <Textarea v-model="closeForm.notes" rows="3" class="w-full" placeholder="Diferencias, incidencias o comentarios de la jornada" />
                            </div>
                            <Button
                                type="submit"
                                label="Cerrar caja definitivamente"
                                icon="pi pi-lock"
                                severity="success"
                                class="w-full"
                                :loading="closeForm.processing"
                            />
                        </form>

                        <div v-else-if="!closure" class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                            {{ summary.sales_count === 0 ? 'No existen ventas confirmadas para cerrar esta jornada.' : 'Sólo la cajera o cajero propietario de la jornada puede cerrarla.' }}
                        </div>
                    </template>
                </Card>
            </div>

            <Card>
                <template #title>Detalle de ventas incluidas</template>
                <template #content>
                    <DataTable
                        v-model:expandedRows="expandedRows"
                        :value="summary.sales_snapshot"
                        dataKey="id"
                        stripedRows
                        paginator
                        :rows="10"
                        responsiveLayout="scroll"
                    >
                        <Column expander style="width: 3rem" />
                        <Column field="sale_number" header="Venta" />
                        <Column header="Hora">
                            <template #body="{ data }">{{ formatDateTime(data.created_at) }}</template>
                        </Column>
                        <Column field="customer" header="Cliente" />
                        <Column header="Total">
                            <template #body="{ data }"><strong>{{ formatCurrency(data.total) }}</strong></template>
                        </Column>
                        <Column header="Cobrado">
                            <template #body="{ data }">{{ formatCurrency(data.paid_amount) }}</template>
                        </Column>
                        <Column header="Pendiente">
                            <template #body="{ data }">{{ formatCurrency(data.balance) }}</template>
                        </Column>
                        <Column header="Estado">
                            <template #body="{ data }">
                                <Tag :value="data.payment_status" :severity="paymentSeverity(data.payment_status)" />
                            </template>
                        </Column>
                        <template #expansion="{ data }">
                            <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60">
                                <h4 class="mb-3 font-bold">Productos</h4>
                                <DataTable :value="data.items" size="small">
                                    <Column field="sku" header="SKU" />
                                    <Column field="name" header="Producto" />
                                    <Column field="quantity" header="Cantidad" />
                                    <Column header="Precio unitario">
                                        <template #body="{ data: item }">{{ formatCurrency(item.unit_price) }}</template>
                                    </Column>
                                    <Column header="Total">
                                        <template #body="{ data: item }">{{ formatCurrency(item.total) }}</template>
                                    </Column>
                                </DataTable>
                            </div>
                        </template>
                        <template #empty>
                            <div class="py-10 text-center text-slate-500">No hay ventas para la fecha seleccionada.</div>
                        </template>
                    </DataTable>
                </template>
            </Card>
            </template>

            <Card>
                <template #title>Registro histórico de cierres</template>
                <template #content>
                    <DataTable :value="history.data" stripedRows responsiveLayout="scroll">
                        <Column field="closure_number" header="N.º cierre" />
                        <Column header="Fecha">
                            <template #body="{ data }">{{ new Date(data.closure_date).toLocaleDateString('es-CL') }}</template>
                        </Column>
                        <Column v-if="canManage" field="cashier.name" header="Cajera/o" />
                        <Column field="sales_count" header="Ventas" />
                        <Column header="Cobrado">
                            <template #body="{ data }">{{ formatCurrency(data.collected_amount) }}</template>
                        </Column>
                        <Column header="Comisión">
                            <template #body="{ data }">{{ formatCurrency(data.commission_amount) }}</template>
                        </Column>
                        <Column header="Diferencia">
                            <template #body="{ data }">
                                <span :class="Number(data.cash_difference) === 0 ? 'text-emerald-600' : 'text-red-600'">
                                    {{ formatCurrency(data.cash_difference) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Documentos">
                            <template #body="{ data }">
                                <div class="flex gap-1">
                                    <Button icon="pi pi-file-pdf" text severity="danger" title="PDF" @click="openPreview(data, 'pdf')" />
                                    <Button icon="pi pi-file-excel" text severity="success" title="Excel" @click="exportExcel(data)" />
                                    <Button icon="pi pi-print" text title="Voucher térmico" @click="openPreview(data, 'ticket')" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>

                    <div v-if="history.links?.length > 3" class="mt-5 flex flex-wrap justify-center gap-2">
                        <Link
                            v-for="link in history.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            preserve-scroll
                            class="rounded-lg border px-3 py-2 text-sm"
                            :class="[
                                link.active ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 dark:border-slate-700',
                                !link.url ? 'pointer-events-none opacity-40' : '',
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </template>
            </Card>
        </div>

        <PrintPreviewModal
            v-model:visible="preview.visible"
            :title="preview.title"
            :url="preview.url"
            :mode="preview.mode"
        />
    </AuthenticatedLayout>
</template>
