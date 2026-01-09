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
import { usePage } from '@inertiajs/vue3';

const page = usePage();

watch(() => page.props, (newProps) => {
    // Esto nos dirá en consola TODO lo que llega del servidor
    console.log("Datos recibidos del servidor:", newProps);

    if (newProps.flash?.error) {
        alert("🚨 " + newProps.flash.error);
        // Limpiamos para evitar bucles
        newProps.flash.error = null;
    }
}, { deep: true, immediate: true });

const props = defineProps({
    customers: Array,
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
const discountPercentage = ref(0);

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
    unitPrice.value = event.value.sale_price;
};

const addItem = () => {
    // Si no hay producto seleccionado, no hace nada
    if (!selectedProduct.value) return;

    const discountAmount = unitPrice.value * quantity.value * (discountPercentage.value / 100);
    const subtotalValue = (unitPrice.value * quantity.value) - discountAmount;

    // IMPORTANTE: Asegúrate de que los nombres aquí coincidan con los de tu <DataTable>
    const newItem = {
        product_id: selectedProduct.value.id,
        product_name: selectedProduct.value.name, // Verifica que sea .name y no .product_name
        product_sku: selectedProduct.value.sku,   // Verifica que sea .sku y no .product_sku
        quantity: quantity.value,
        unit_price: unitPrice.value,
        discount_percentage: discountPercentage.value,
        discount_amount: discountAmount,
        subtotal: subtotalValue,
    };

    // Usar spread operator para asegurar la reactividad en Vue 3
    form.items = [...form.items, newItem];

    // Limpiamos los campos para el siguiente producto
    selectedProduct.value = null;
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

const subtotalAfterDiscount = computed(() => {
    return subtotal.value - form.discount_amount;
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
    form.post(route('sales.store'), {
        preserveScroll: true,
        onSuccess: () => {
            // ELIMINAMOS EL ALERT DE AQUÍ.
            // Si la venta es exitosa de verdad, Laravel nos enviará a otra página
            // (como el listado de ventas o el detalle), por lo que este alert 
            // ya no es necesario aquí.
            console.log('Respuesta del servidor recibida.');
        },
        onError: (errors) => {
            // Esto solo muestra errores de campos vacíos (ej: falta el cliente)
            console.error('Errores de validación:', errors);
        }
    });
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
                                        v-model="selectedProduct" 
                                        :suggestions="productSuggestions" 
                                        @complete="searchProducts" 
                                        @item-select="onProductSelect"
                                        optionLabel="name" 
                                        placeholder="Escribe para buscar..."
                                        forceSelection
                                    >
                                        <template #option="slotProps">
                                            <div class="flex align-items-center">
                                                <div>{{ slotProps.option.name }} ({{ slotProps.option.sku }})</div>
                                            </div>
                                        </template>
                                    </AutoComplete>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Cantidad</label>
                                    <InputNumber
                                        v-model="quantity"
                                        :min="0.01"
                                        :minFractionDigits="2"
                                        class="w-full"
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Precio Unit.</label>
                                    <InputNumber
                                        v-model="unitPrice"
                                        mode="currency"
                                        currency="CLP"
                                        locale="es-CL"
                                        :min="0"
                                        class="w-full"
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Desc. %</label>
                                    <InputNumber
                                        v-model="discountPercentage"
                                        :min="0"
                                        :max="100"
                                        suffix="%"
                                        class="w-full"
                                    />
                                </div>

                                <div class="md:col-span-2 flex items-end">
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
                                        {{ slotProps.data.quantity.toFixed(2) }}
                                    </template>
                                </Column>
                                <Column field="unit_price" header="Precio Unit.">
                                    <template #body="slotProps">
                                        {{ formatCurrency(slotProps.data.unit_price) }}
                                    </template>
                                </Column>
                                <Column field="discount_percentage" header="Desc. %">
                                    <template #body="slotProps">
                                        {{ slotProps.data.discount_percentage }}%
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
                                        <span>Subtotal:</span>
                                        <span class="font-semibold">{{ formatCurrency(subtotal) }}</span>
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <label class="text-sm text-gray-700">Descuento General:</label>
                                        <InputNumber
                                            v-model="form.discount_amount"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            :min="0"
                                            class="w-40"
                                        />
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
