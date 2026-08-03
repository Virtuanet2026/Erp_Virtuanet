<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import Textarea from 'primevue/textarea';
import InputText from 'primevue/inputtext';
import PrintPreviewModal from '@/Components/PrintPreviewModal.vue';
import ProductIdentity from '@/Components/ProductIdentity.vue';

const props = defineProps({
    sale: Object,
});

const showPaymentDialog = ref(false);

// Vista previa de impresión (PDF / ticket térmico)
const printPreview = ref({ visible: false, mode: 'pdf', url: null, title: '' });

const openPdfPreview = () => {
    printPreview.value = {
        visible: true,
        mode: 'pdf',
        url: route('sales.pdf', props.sale.id),
        title: 'Comprobante en PDF',
    };
};

const openTicketPreview = () => {
    printPreview.value = {
        visible: true,
        mode: 'ticket',
        url: route('sales.ticket', props.sale.id),
        title: 'Ticket térmico',
    };
};

const paymentForm = useForm({
    payment_method: 'efectivo',
    amount: 0,
    payment_date: new Date(),
    reference: '',
    notes: '',
});

const paymentMethods = [
    { label: 'Efectivo', value: 'efectivo' },
    { label: 'Tarjeta', value: 'tarjeta' },
    { label: 'Transferencia', value: 'transferencia' },
    { label: 'Cheque', value: 'cheque' },
    { label: 'Otro', value: 'otro' },
];

const openPaymentDialog = () => {
    paymentForm.amount = props.sale.balance;
    showPaymentDialog.value = true;
};

const submitPayment = () => {
    paymentForm.post(route('sales.payments.store', props.sale.id), {
        preserveScroll: true,
        onSuccess: () => {
            showPaymentDialog.value = false;
            paymentForm.reset();
        }
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value || 0);
};

const unitDetails = {
    unidad: { abbreviation: 'un.', fractional: false },
    kg: { abbreviation: 'kg', fractional: true },
    litro: { abbreviation: 'L', fractional: true },
    metro: { abbreviation: 'm', fractional: true },
    caja: { abbreviation: 'cajas', fractional: false },
    paquete: { abbreviation: 'paq.', fractional: false },
};

const formatQuantity = (value, unit = 'unidad') => {
    const details = unitDetails[unit] ?? { abbreviation: unit, fractional: true };
    const formattedValue = new Intl.NumberFormat('es-CL', {
        minimumFractionDigits: 0,
        maximumFractionDigits: details.fractional ? 2 : 0,
    }).format(Number(value) || 0);

    return `${formattedValue} ${details.abbreviation}`;
};

const formatDate = (value) => {
    return new Date(value).toLocaleDateString('es-PE');
};

const formatTime = (value) => value ? `${String(value).slice(0, 5)} hrs` : 'Sin horario específico';

const deliveryMapUrl = (sale) => {
    if (sale.delivery_latitude === null || sale.delivery_longitude === null) {
        return null;
    }

    const lat = Number(sale.delivery_latitude);
    const lng = Number(sale.delivery_longitude);
    return `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=17/${lat}/${lng}`;
};

const getDocumentTypeName = (type) => {
    const types = {
        factura: 'Factura',
        boleta: 'Boleta de Venta',
        nota_venta: 'Orden de Compra',
    };
    return types[type] || type;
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

const getPaymentMethodName = (method) => {
    const methods = {
        efectivo: 'Efectivo',
        tarjeta: 'Tarjeta',
        transferencia: 'Transferencia',
        cheque: 'Cheque',
        otro: 'Otro',
    };
    return methods[method] || method;
};
</script>

<template>
    <Head :title="`Venta ${sale.serie}-${String(sale.correlative).padStart(8, '0')}`" />

    <AuthenticatedLayout>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-6 flex justify-between items-start">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <h2 class="text-3xl font-bold text-gray-800">
                                {{ getDocumentTypeName(sale.document_type) }} {{ sale.serie }}-{{ String(sale.correlative).padStart(8, '0') }}
                            </h2>
                            <Tag
                                :value="sale.status === 'confirmed' ? 'Confirmado' : sale.status === 'draft' ? 'Borrador' : 'Anulado'"
                                :severity="getStatusSeverity(sale.status)"
                            />
                        </div>
                        <p class="text-gray-600">Fecha: {{ formatDate(sale.sale_date) }}</p>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            v-if="sale.balance > 0 && sale.status === 'confirmed'"
                            label="Registrar Pago"
                            icon="pi pi-money-bill"
                            @click="openPaymentDialog"
                        />
                        <Button
                            label="PDF"
                            icon="pi pi-file-pdf"
                            severity="secondary"
                            outlined
                            @click="openPdfPreview"
                        />
                        <Button
                            label="Ticket"
                            icon="pi pi-print"
                            severity="secondary"
                            outlined
                            @click="openTicketPreview"
                        />
                        <Button
                            label="Volver"
                            icon="pi pi-arrow-left"
                            severity="secondary"
                            outlined
                            @click="router.visit(route('sales.index'))"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                    <!-- Información del Cliente -->
                    <Card>
                        <template #title>
                            <div class="text-lg font-semibold">Cliente</div>
                        </template>
                        <template #content>
                            <div class="space-y-2">
                                <div>
                                    <p class="text-sm text-gray-600">Nombre</p>
                                    <p class="font-semibold">{{ sale.customer.name }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Documento</p>
                                    <p>{{ sale.customer.document_type }}: {{ sale.customer.document_number }}</p>
                                </div>
                                <div v-if="sale.customer.email">
                                    <p class="text-sm text-gray-600">Email</p>
                                    <p>{{ sale.customer.email }}</p>
                                </div>
                                <div v-if="sale.customer.phone">
                                    <p class="text-sm text-gray-600">Teléfono</p>
                                    <p>{{ sale.customer.phone }}</p>
                                </div>
                                <div class="pt-3 mt-3 border-t border-gray-200">
                                    <p class="text-sm text-gray-600">Entrega</p>
                                    <p class="font-semibold">
                                        {{ sale.requires_delivery ? 'Despacho a domicilio' : 'Retiro en local' }}
                                    </p>
                                    <p v-if="sale.requires_delivery" class="mt-1 text-sm">
                                        {{ sale.delivery_address }}
                                    </p>
                                    <p v-if="sale.requires_delivery" class="mt-1 text-sm">
                                        Horario: {{ formatTime(sale.delivery_time) }}
                                    </p>
                                    <a
                                        v-if="sale.requires_delivery && deliveryMapUrl(sale)"
                                        :href="deliveryMapUrl(sale)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-emerald-600 hover:text-emerald-700"
                                    >
                                        <i class="pi pi-map-marker"></i>
                                        Ver ubicación en el mapa
                                    </a>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Información de Pago -->
                    <Card>
                        <template #title>
                            <div class="text-lg font-semibold">Estado de Pago</div>
                        </template>
                        <template #content>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">Estado</span>
                                    <Tag
                                        :value="sale.payment_status === 'pending' ? 'Pendiente' : sale.payment_status === 'partial' ? 'Parcial' : sale.payment_status === 'paid' ? 'Pagado' : 'Vencido'"
                                        :severity="getPaymentStatusSeverity(sale.payment_status)"
                                    />
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-sm text-gray-600">Total</span>
                                    <span class="font-semibold">{{ formatCurrency(sale.total) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-sm text-gray-600">Pagado</span>
                                    <span class="text-green-600 font-semibold">{{ formatCurrency(sale.paid_amount) }}</span>
                                </div>
                                <div class="flex justify-between pt-2 border-t">
                                    <span class="font-semibold">Saldo</span>
                                    <span :class="sale.balance > 0 ? 'text-orange-600 font-bold text-lg' : 'text-gray-400'">
                                        {{ formatCurrency(sale.balance) }}
                                    </span>
                                </div>
                                <div v-if="sale.due_date">
                                    <p class="text-sm text-gray-600">Vencimiento</p>
                                    <p>{{ formatDate(sale.due_date) }}</p>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Vendedor -->
                    <Card>
                        <template #title>
                            <div class="text-lg font-semibold">Información Adicional</div>
                        </template>
                        <template #content>
                            <div class="space-y-2">
                                <div>
                                    <p class="text-sm text-gray-600">Vendedor</p>
                                    <p class="font-semibold">{{ sale.user.name }}</p>
                                </div>
                                <div v-if="sale.quotation_id">
                                    <p class="text-sm text-gray-600">Cotización</p>
                                    <p class="text-blue-600">#{{ sale.quotation_id }}</p>
                                </div>
                                <div v-if="sale.notes">
                                    <p class="text-sm text-gray-600">Notas</p>
                                    <p class="text-sm">{{ sale.notes }}</p>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- Items de Venta -->
                <Card class="mb-6">
                    <template #title>
                        <div class="text-lg font-semibold">Detalle de Productos</div>
                    </template>
                    <template #content>
                        <DataTable :value="sale.items" responsiveLayout="scroll">
                            <Column field="product_name" header="Producto">
                                <template #body="{ data }">
                                    <ProductIdentity
                                        :image-url="data.product?.main_image_url"
                                        :name="data.product_name"
                                        :sku="data.product_sku"
                                        size="sm"
                                    />
                                </template>
                            </Column>
                            <Column field="quantity" header="Cantidad">
                                <template #body="slotProps">
                                    {{ formatQuantity(slotProps.data.quantity, slotProps.data.product?.unit) }}
                                </template>
                            </Column>
                            <Column field="unit_price" header="Precio Unit.">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.unit_price) }}
                                </template>
                            </Column>
                            <Column field="discount_amount" header="Descuento">
                                <template #body="slotProps">
                                    <span :class="slotProps.data.discount_amount > 0 ? 'text-red-600' : 'text-gray-400'">
                                        {{ slotProps.data.discount_amount > 0 ? `-${formatCurrency(slotProps.data.discount_amount)}` : '—' }}
                                    </span>
                                </template>
                            </Column>
                            <Column field="subtotal" header="Subtotal">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.subtotal) }}
                                </template>
                            </Column>
                            <Column field="tax_amount" header="IGV">
                                <template #body="slotProps">
                                    {{ formatCurrency(slotProps.data.tax_amount) }}
                                </template>
                            </Column>
                            <Column field="total" header="Total">
                                <template #body="slotProps">
                                    <span class="font-semibold">{{ formatCurrency(slotProps.data.total) }}</span>
                                </template>
                            </Column>
                        </DataTable>

                        <!-- Totales -->
                        <div class="mt-6 flex justify-end">
                            <div class="w-full md:w-1/2 lg:w-1/3 space-y-2">
                                <div class="flex justify-between text-gray-700">
                                    <span>Subtotal:</span>
                                    <span>{{ formatCurrency(sale.subtotal) }}</span>
                                </div>
                                <div v-if="sale.discount_amount > 0" class="flex justify-between text-gray-700">
                                    <span>Descuento:</span>
                                    <span class="text-red-600">-{{ formatCurrency(sale.discount_amount) }}</span>
                                </div>
                                <div class="flex justify-between text-gray-700">
                                    <span>IGV ({{ sale.tax_rate }}%):</span>
                                    <span>{{ formatCurrency(sale.tax_amount) }}</span>
                                </div>
                                <div class="flex justify-between text-xl font-bold pt-2 border-t-2">
                                    <span>Total:</span>
                                    <span class="text-blue-600">{{ formatCurrency(sale.total) }}</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Historial de Pagos -->
                <Card v-if="sale.payments && sale.payments.length > 0">
                    <template #title>
                        <div class="text-lg font-semibold">Historial de Pagos</div>
                    </template>
                    <template #content>
                        <DataTable :value="sale.payments" responsiveLayout="scroll">
                            <Column field="payment_number" header="N° Pago" />
                            <Column field="payment_date" header="Fecha">
                                <template #body="slotProps">
                                    {{ formatDate(slotProps.data.payment_date) }}
                                </template>
                            </Column>
                            <Column field="payment_method" header="Método">
                                <template #body="slotProps">
                                    {{ getPaymentMethodName(slotProps.data.payment_method) }}
                                </template>
                            </Column>
                            <Column field="amount" header="Monto">
                                <template #body="slotProps">
                                    <span class="font-semibold text-green-600">{{ formatCurrency(slotProps.data.amount) }}</span>
                                </template>
                            </Column>
                            <Column field="reference" header="Referencia" />
                            <Column field="user.name" header="Registrado por" />
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>

        <!-- Dialog para Registrar Pago -->
        <Dialog
            v-model:visible="showPaymentDialog"
            modal
            header="Registrar Pago"
            :style="{ width: '500px' }"
        >
            <form @submit.prevent="submitPayment">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Método de Pago *</label>
                        <Dropdown
                            v-model="paymentForm.payment_method"
                            :options="paymentMethods"
                            optionLabel="label"
                            optionValue="value"
                            placeholder="Seleccione método"
                            class="w-full"
                            :class="{ 'border-red-500': paymentForm.errors.payment_method }"
                        />
                        <p v-if="paymentForm.errors.payment_method" class="mt-1 text-sm text-red-600">{{ paymentForm.errors.payment_method }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Monto * (Máx: {{ formatCurrency(sale.balance) }})</label>
                        <InputNumber
                            v-model="paymentForm.amount"
                            mode="currency"
                            currency="CLP"
                            locale="es-CL"
                            :min="0.01"
                            :max="sale.balance"
                            class="w-full"
                            :class="{ 'border-red-500': paymentForm.errors.amount }"
                        />
                        <p v-if="paymentForm.errors.amount" class="mt-1 text-sm text-red-600">{{ paymentForm.errors.amount }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Fecha de Pago *</label>
                        <Calendar
                            v-model="paymentForm.payment_date"
                            dateFormat="dd/mm/yy"
                            class="w-full"
                            showIcon
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Referencia</label>
                        <InputText
                            v-model="paymentForm.reference"
                            placeholder="N° de operación, cheque, etc."
                            class="w-full"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notas</label>
                        <Textarea
                            v-model="paymentForm.notes"
                            rows="3"
                            class="w-full"
                            placeholder="Notas adicionales..."
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <Button
                        label="Cancelar"
                        severity="secondary"
                        outlined
                        @click="showPaymentDialog = false"
                        type="button"
                    />
                    <Button
                        label="Registrar Pago"
                        icon="pi pi-check"
                        :loading="paymentForm.processing"
                        type="submit"
                    />
                </div>
            </form>
        </Dialog>
        <!-- Vista previa de impresión -->
        <PrintPreviewModal
            v-model:visible="printPreview.visible"
            :mode="printPreview.mode"
            :url="printPreview.url"
            :title="printPreview.title"
        />
    </AuthenticatedLayout>
</template>
