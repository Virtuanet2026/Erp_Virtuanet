<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import Textarea from 'primevue/textarea';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import AutoComplete from 'primevue/autocomplete';
import axios from 'axios';

const props = defineProps({
    customers: Array,
    promotion: Object,
});

const form = useForm({
    customer_id: null,
    document_type: 'factura',
    sale_date: new Date(),
    due_date: null,
    items: [],
    discount_amount: 0,
    tax_rate: 18,
    notes: '',
    payment_method: null,
    payment_amount: 0,
    payment_reference: '',
});

const productSearch = ref('');
const productSuggestions = ref([]);
const selectedProduct = ref(null);
const quantity = ref(1);
const unitPrice = ref(0);

const getPromotionDiscount = (unitPriceValue, qtyValue) => {
    if (!props.promotion) {
        return 0;
    }

    const unitPriceNumber = Math.round(Number(unitPriceValue) || 0);
    const quantityNumber = Math.round(Number(qtyValue) || 0);
    const promoValue = Math.round(Number(props.promotion.descuento) || 0);

    switch (props.promotion.tipo) {
        case 'porcentaje':
            return Math.round((unitPriceNumber * quantityNumber) * (promoValue / 100));
        case 'monto_fijo':
            return promoValue * quantityNumber;
        case '2x1':
            return Math.floor(quantityNumber / 2) * unitPriceNumber;
        default:
            return 0;
    }
};

const documentTypes = [
    { label: 'Factura', value: 'factura' },
    { label: 'Boleta de Venta', value: 'boleta' },
    { label: 'Nota de Venta', value: 'nota_venta' },
];

const paymentMethods = [
    { label: 'Efectivo', value: 'efectivo' },
    { label: 'Tarjeta', value: 'tarjeta' },
    { label: 'Transferencia', value: 'transferencia' },
    { label: 'Cheque', value: 'cheque' },
    { label: 'Otro', value: 'otro' },
];

// Búsqueda de productos
const searchProducts = async (event) => {
    try {
        const response = await axios.get(route('products.search'), {
            params: { query: event.query }
        });
        productSuggestions.value = response.data;
    } catch (error) {
        console.error('Error al buscar productos:', error);
    }
};

const onProductSelect = (event) => {
    selectedProduct.value = event.value;
    unitPrice.value = Math.round(Number(event.value.sale_price) || 0);
};

const addItem = () => {
    if (!selectedProduct.value || quantity.value <= 0) {
        return;
    }

    const quantityValue = Math.round(Number(quantity.value) || 0);
    const unitPriceValue = Math.round(Number(unitPrice.value) || 0);
    const discountAmount = 0;
    const promotionDiscount = getPromotionDiscount(unitPriceValue, quantityValue);
    const totalDiscount = discountAmount + promotionDiscount;
    const subtotal = (unitPriceValue * quantityValue) - totalDiscount;

    const promoValue = Number(props.promotion?.descuento) || 0;
    const promotionDisplay = props.promotion
        ? (props.promotion.tipo === 'porcentaje'
            ? `${promoValue}%`
            : props.promotion.tipo === 'monto_fijo'
                ? formatCurrency(promoValue)
                : '2x1')
        : '';

    const discountDisplay = promotionDisplay || '0%';

    form.items.push({
        product_id: selectedProduct.value.id,
        product_name: selectedProduct.value.name,
        product_sku: selectedProduct.value.sku,
        quantity: quantityValue,
        unit_price: unitPriceValue,
        discount_percentage: 0,
        discount_amount: totalDiscount,
        promotion_discount: promotionDiscount,
        discount_display: discountDisplay,
        subtotal: subtotal,
    });

    // Limpiar
    selectedProduct.value = null;
    productSearch.value = '';
    quantity.value = 1;
    unitPrice.value = 0;
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

// Cálculos
const subtotal = computed(() => {
    return form.items.reduce((sum, item) => sum + item.subtotal, 0);
});

const subtotalGross = computed(() => {
    return form.items.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
});

const promotionDiscountTotal = computed(() => {
    return form.items.reduce((sum, item) => sum + (item.promotion_discount || 0), 0);
});

const effectiveGeneralDiscount = computed(() => {
    const raw = Number(form.discount_amount) || 0;
    return Math.min(raw, subtotal.value);
});

const subtotalAfterDiscount = computed(() => {
    return subtotal.value - effectiveGeneralDiscount.value;
});

const taxAmount = computed(() => {
    return subtotalAfterDiscount.value * (form.tax_rate / 100);
});

const total = computed(() => {
    return subtotalAfterDiscount.value + taxAmount.value;
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value || 0);
};

const submit = () => {
    form.transform(data => ({
        ...data,
        sale_date: data.sale_date
            ? data.sale_date.toISOString().slice(0, 10)
            : null,
        due_date: data.due_date
            ? data.due_date.toISOString().slice(0, 10)
            : null,
    }))
    .post(route('sales.store'))
};

</script>

<template>
    <Head title="Nueva Venta" />

    <AuthenticatedLayout>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="mb-6">
                    <h2 class="text-3xl font-bold text-gray-800">Nueva Venta</h2>
                </div>

                <div
                    v-if="$page.props.flash?.error"
                    class="mb-6 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700"
                >
                    {{ $page.props.flash.error }}
                </div>
                <!-- PROMOCIÓN ACTIVA -->
                <div
                    v-if="props.promotion"
                    class="mb-6 rounded-lg border border-green-300 bg-green-50 p-4"
                >
                    <p class="text-sm font-semibold text-green-700">
                        Promoción activa
                    </p>

                    <p class="text-base text-green-900">
                        {{ props.promotion.nombre }}
                    </p>

                    <p class="text-sm text-green-700">
                        {{ props.promotion.descripcion }}
                    </p>

                    <p class="mt-1 text-sm text-green-800">
                        Tipo:
                        <strong>
                            {{ props.promotion.tipo === 'porcentaje'
                                ? 'Descuento porcentual'
                                : props.promotion.tipo === 'monto_fijo'
                                    ? 'Monto fijo'
                                    : '2x1'
                            }}
                        </strong>
                    </p>
                </div>

                <div
                    v-else
                    class="mb-6 rounded-lg border border-gray-300 bg-gray-50 p-4 text-sm text-gray-600"
                >
                    No hay promociones activas actualmente
                </div>
                <form @submit.prevent="submit">
                    <!-- Información General -->
                    <Card class="mb-6">
                        <template #title>
                            <div class="text-lg font-semibold">Información General</div>
                        </template>
                        <template #content>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Cliente *</label>
                                    <Dropdown
                                        v-model="form.customer_id"
                                        :options="customers"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Seleccione un cliente"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.customer_id }"
                                        filter
                                    />
                                    <p v-if="form.errors.customer_id" class="mt-1 text-sm text-red-600">{{ form.errors.customer_id }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Documento *</label>
                                    <Dropdown
                                        v-model="form.document_type"
                                        :options="documentTypes"
                                        optionLabel="label"
                                        optionValue="value"
                                        placeholder="Tipo"
                                        class="w-full"
                                    />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Fecha de Venta *</label>
                                    <Calendar
                                        v-model="form.sale_date"
                                        dateFormat="dd/mm/yy"
                                        class="w-full"
                                        showIcon
                                    />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Fecha de Vencimiento</label>
                                    <Calendar
                                        v-model="form.due_date"
                                        dateFormat="dd/mm/yy"
                                        class="w-full"
                                        showIcon
                                    />
                                </div>
                            </div>
                        </template>
                    </Card>

                    <!-- Productos -->
                    <Card class="mb-6">
                        <template #title>
                            <div class="text-lg font-semibold">Productos</div>
                        </template>
                        <template #content>
                            <!-- Búsqueda y Agregar Producto -->
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-4 pb-4 border-b">
                                <div class="md:col-span-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Buscar Producto</label>
                                    <AutoComplete
                                        v-model="productSearch"
                                        :suggestions="productSuggestions"
                                        @complete="searchProducts"
                                        @item-select="onProductSelect"
                                        optionLabel="name"
                                        placeholder="Escriba para buscar..."
                                        class="w-full"
                                    >
                                        <template #option="slotProps">
                                            <div>
                                                <div class="font-semibold">{{ slotProps.option.name }}</div>
                                                <div class="text-sm text-gray-600">
                                                    SKU: {{ slotProps.option.sku }} | Stock: {{ slotProps.option.stock }} | {{ formatCurrency(slotProps.option.sale_price) }}
                                                </div>
                                            </div>
                                        </template>
                                    </AutoComplete>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Cantidad</label>
                                    <InputNumber
                                        v-model="quantity"
                                        :min="1"
                                        :useGrouping="false"
                                        :maxFractionDigits="0"
                                        class="w-full"
                                    />
                                </div>

                                <div class="md:col-span-6 flex items-end">
                                    <Button
                                        label="Agregar"
                                        icon="pi pi-plus"
                                        @click="addItem"
                                        type="button"
                                        class="w-full"
                                        :disabled="!selectedProduct"
                                    />
                                </div>
                            </div>

                            <!-- Tabla de Items -->
                            <DataTable :value="form.items" responsiveLayout="scroll">
                                <Column field="product_name" header="Producto" />
                                <Column field="product_sku" header="SKU" />
                                <Column field="quantity" header="Cantidad">
                                    <template #body="slotProps">
                                        {{ slotProps.data.quantity }}
                                    </template>
                                </Column>
                                <Column field="discount_display" header="Desc.">
                                    <template #body="slotProps">
                                        {{ slotProps.data.discount_display }}
                                    </template>
                                </Column>
                                <Column field="subtotal" header="Subtotal">
                                    <template #body="slotProps">
                                        {{ formatCurrency(slotProps.data.subtotal) }}
                                    </template>
                                </Column>
                                <Column header="Acciones">
                                    <template #body="slotProps">
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            @click="removeItem(slotProps.index)"
                                        />
                                    </template>
                                </Column>
                            </DataTable>

                            <p v-if="form.errors.items" class="mt-2 text-sm text-red-600">{{ form.errors.items }}</p>
                        </template>
                    </Card>

                    <!-- Totales y Pago -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <!-- Notas -->
                        <Card>
                            <template #title>
                                <div class="text-lg font-semibold">Información Adicional</div>
                            </template>
                            <template #content>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Notas</label>
                                    <Textarea
                                        v-model="form.notes"
                                        rows="4"
                                        class="w-full"
                                        placeholder="Notas adicionales..."
                                    />
                                </div>

                                <div>
                                    <h3 class="font-semibold mb-3">Pago Inicial (Opcional)</h3>
                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Método de Pago</label>
                                            <Dropdown
                                                v-model="form.payment_method"
                                                :options="paymentMethods"
                                                optionLabel="label"
                                                optionValue="value"
                                                placeholder="Seleccione método"
                                                class="w-full"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Monto</label>
                                            <InputNumber
                                                v-model="form.payment_amount"
                                                mode="currency"
                                                currency="CLP"
                                                locale="es-CL"
                                                :min="0"
                                                :maxFractionDigits="0"
                                                class="w-full"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Referencia</label>
                                            <InputText
                                                v-model="form.payment_reference"
                                                placeholder="N° de operación, etc."
                                                class="w-full"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Card>

                        <!-- Totales -->
                        <Card>
                            <template #title>
                                <div class="text-lg font-semibold">Totales</div>
                            </template>
                            <template #content>
                                <div class="space-y-3">
                                    <div class="flex justify-between text-gray-700">
                                        <span>Subtotal bruto:</span>
                                        <span class="font-semibold">{{ formatCurrency(subtotalGross) }}</span>
                                    </div>

                                    <div class="flex justify-between text-gray-700">
                                        <span>Descuento promoción:</span>
                                        <span class="font-semibold">-{{ formatCurrency(promotionDiscountTotal) }}</span>
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <label class="text-sm text-gray-700">Descuento manual:</label>
                                        <InputNumber
                                            v-model="form.discount_amount"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            :min="0"
                                            :max="subtotal"
                                            :maxFractionDigits="0"
                                            class="w-40"
                                        />
                                    </div>

                                    <div class="flex justify-between text-gray-700">
                                        <span>Subtotal neto:</span>
                                        <span class="font-semibold">{{ formatCurrency(subtotalAfterDiscount) }}</span>
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <label class="text-sm text-gray-700">Tasa de Impuesto (%):</label>
                                        <InputNumber
                                            v-model="form.tax_rate"
                                            :min="0"
                                            :max="100"
                                            suffix="%"
                                            class="w-32"
                                        />
                                    </div>

                                    <div class="flex justify-between text-gray-700">
                                        <span>IGV ({{ form.tax_rate }}%):</span>
                                        <span class="font-semibold">{{ formatCurrency(taxAmount) }}</span>
                                    </div>

                                    <div class="flex justify-between text-xl font-bold text-gray-900 pt-3 border-t-2">
                                        <span>Total:</span>
                                        <span class="text-blue-600">{{ formatCurrency(total) }}</span>
                                    </div>
                                </div>
                            </template>
                        </Card>
                    </div>

                    <!-- Botones -->
                    <div class="flex justify-end gap-3">
                        <Button
                            label="Cancelar"
                            severity="secondary"
                            outlined
                            @click="router.visit(route('sales.index'))"
                            type="button"
                        />
                        <Button
                            label="Guardar Venta"
                            icon="pi pi-check"
                            :loading="form.processing"
                            :disabled="form.items.length === 0"
                            type="submit"
                        />
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
