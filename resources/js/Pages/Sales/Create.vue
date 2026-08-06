<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import Textarea from 'primevue/textarea';
import Checkbox from 'primevue/checkbox';
import RadioButton from 'primevue/radiobutton';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import AutoComplete from 'primevue/autocomplete';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import FormField from '@/Components/FormField.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import ProductIdentity from '@/Components/ProductIdentity.vue';
import DeliveryLocationPicker from '@/Components/DeliveryLocationPicker.vue';

const page = usePage();

const props = defineProps({
    customers: Array,
    products: Array,      
    documentTypes: Array,
    paymentMethods: Array
});

const form = useForm({
    customer_id: null,
    document_type: 'factura',
    sale_date: new Date(),
    due_date: null,
    items: [],
    discount_amount: 0,
    apply_tax: true,
    tax_rate: 19,
    payment_type: 'full',
    payment_method: 'efectivo',
    payment_amount: null,
    payment_reference: '',
    requires_delivery: false,
    delivery_address_source: 'registered',
    delivery_address: '',
    delivery_latitude: null,
    delivery_longitude: null,
    delivery_location_confirmed: false,
    delivery_time: '',
});

const productSearch = ref('');
const productSuggestions = ref([]);
const selectedProduct = ref(null);
const selectedCustomer = computed(() => (
    props.customers?.find((customer) => customer.id === form.customer_id) || null
));
const quantity = ref(1);
const unitPrice = ref(0);
const lineDiscountAmount = ref(0);
const submissionMessage = ref('');

const unitDetails = {
    unidad: { singular: 'unidad', plural: 'unidades', abbreviation: 'un.', fractional: false },
    kg: { singular: 'kg', plural: 'kg', abbreviation: 'kg', fractional: true },
    litro: { singular: 'litro', plural: 'litros', abbreviation: 'L', fractional: true },
    metro: { singular: 'metro', plural: 'metros', abbreviation: 'm', fractional: true },
    caja: { singular: 'caja', plural: 'cajas', abbreviation: 'cajas', fractional: false },
    paquete: { singular: 'paquete', plural: 'paquetes', abbreviation: 'paq.', fractional: false },
};

const getUnitDetails = (unit = 'unidad') => unitDetails[unit] ?? {
    singular: unit,
    plural: unit,
    abbreviation: unit,
    fractional: true,
};

const selectedUnitDetails = computed(() => getUnitDetails(selectedProduct.value?.unit));
const quantityLabel = computed(() => `Cantidad (${selectedUnitDetails.value.plural})`);
const quantityStep = computed(() => selectedUnitDetails.value.fractional ? 0.01 : 1);
const quantityMin = computed(() => selectedUnitDetails.value.fractional ? 0.01 : 1);
const quantityMaxFractionDigits = computed(() => selectedUnitDetails.value.fractional ? 2 : 0);

const formatQuantity = (value, unit = 'unidad') => {
    const details = getUnitDetails(unit);
    const formattedValue = new Intl.NumberFormat('es-CL', {
        minimumFractionDigits: 0,
        maximumFractionDigits: details.fractional ? 2 : 0,
    }).format(Number(value) || 0);

    return `${formattedValue} ${details.abbreviation}`;
};

const documentTypes = [
    { label: 'Factura', value: 'factura' },
    { label: 'Boleta de Venta', value: 'boleta' },
    { label: 'Orden de Compra', value: 'nota_venta' },
];

const paymentMethods = [
    { label: 'Efectivo', value: 'efectivo' },
    { label: 'Tarjeta', value: 'tarjeta' },
    { label: 'Transferencia', value: 'transferencia' },
    { label: 'Cheque', value: 'cheque' },
    { label: 'Otro', value: 'otro' },
];

const paymentTypes = [
    { label: 'Pago total', value: 'full' },
    { label: 'Abono parcial + crédito', value: 'partial' },
    { label: 'Todo a crédito', value: 'credit' },
];

watch(
    [
        () => form.customer_id,
        () => form.requires_delivery,
        () => form.delivery_address_source,
    ],
    () => {
        if (!form.requires_delivery) {
            form.delivery_address = '';
            form.delivery_latitude = null;
            form.delivery_longitude = null;
            form.delivery_location_confirmed = false;
            form.delivery_time = '';
            return;
        }

        if (form.delivery_address_source === 'registered') {
            if (selectedCustomer.value?.address) {
                form.delivery_address = selectedCustomer.value.address;
            } else {
                form.delivery_address_source = 'manual';
                form.delivery_address = '';
            }
        }
    },
);

// Búsqueda de productos
const searchProducts = (event) => {
    // Si props.products no existe, el buscador morirá siempre
    if (!props.products || props.products.length === 0) {
        console.error("DEBUG: La lista de productos llegó vacía desde Laravel");
        productSuggestions.value = [];
        return;
    }

    const query = event.query.toLowerCase().trim();
    
    productSuggestions.value = props.products.filter((product) => {
        // Buscamos en el nombre y manejamos si el SKU es nulo
        const nameMatch = product.name.toLowerCase().includes(query);
        const skuMatch = product.sku ? product.sku.toLowerCase().includes(query) : false;
        
        return nameMatch || skuMatch;
    });
};

const onProductSelect = (event) => {
    selectedProduct.value = event.value;
    unitPrice.value = event.value.sale_price;
    quantity.value = 1;
};

const addItem = () => {
    // 1. Verificamos que realmente haya un objeto seleccionado
    if (!selectedProduct.value || typeof selectedProduct.value !== 'object') {
        console.error("No hay un objeto de producto válido seleccionado");
        return;
    }

    // 2. Cálculos de precios (Asegúrate de usar los nombres de tu objeto: sale_price)
    const price = unitPrice.value || 0;
    const qty = quantity.value || 0;
    const discountAmount = lineDiscountAmount.value || 0;
    const grossAmount = price * qty;
    
    if (discountAmount > grossAmount) {
        alert('El descuento no puede superar el valor del producto');
        return;
    }

    const subtotalValue = grossAmount - discountAmount;

    // 3. Creamos el nuevo item con los nombres que espera tu <DataTable>
    const newItem = {
        product_id: selectedProduct.value.id,
        product_name: selectedProduct.value.name,
        product_sku: selectedProduct.value.sku,
        main_image_url: selectedProduct.value.main_image_url,
        unit: selectedProduct.value.unit || 'unidad',
        quantity: qty,
        unit_price: price,
        discount_percentage: 0,
        discount_amount: discountAmount,
        subtotal: subtotalValue,
    };

    // 4. Insertar en la tabla usando el operador spread para asegurar la reactividad
    form.items = [...form.items, newItem];

    // 5. Limpiar campos para la siguiente entrada
    selectedProduct.value = null;
    quantity.value = 1;
    unitPrice.value = 0;
    lineDiscountAmount.value = 0;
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
    if (!form.apply_tax) return 0;

    return subtotalAfterDiscount.value * ((Number(form.tax_rate) || 0) / 100);
});

const total = computed(() => {
    return subtotalAfterDiscount.value + taxAmount.value;
});

const effectivePaymentAmount = computed(() => {
    if (form.payment_type === 'full') return Math.max(total.value, 0);
    if (form.payment_type === 'credit') return 0;

    return Math.min(Math.max(Number(form.payment_amount) || 0, 0), Math.max(total.value, 0));
});

const creditAmount = computed(() => Math.max(total.value - effectivePaymentAmount.value, 0));
const availableCredit = computed(() => Math.max(
    Number(selectedCustomer.value?.credit_limit || 0)
        - Number(selectedCustomer.value?.current_balance || 0)
        - Number(selectedCustomer.value?.credit_adjustment_balance || 0),
    0,
));
const formErrorMessages = computed(() => Object.values(form.errors)
    .flatMap((message) => Array.isArray(message) ? message : [message])
    .filter(Boolean));
const flashError = computed(() => page.props.flash?.error || '');

const setSuggestedDueDate = () => {
    if (form.payment_type === 'full' || !form.sale_date) {
        form.due_date = null;
        return;
    }

    const dueDate = new Date(form.sale_date);
    dueDate.setDate(dueDate.getDate() + Number(selectedCustomer.value?.credit_days || 30));
    form.due_date = dueDate;
};

watch(
    [() => form.payment_type, () => form.customer_id, () => form.sale_date],
    ([paymentType]) => {
        submissionMessage.value = '';

        if (paymentType === 'credit') {
            form.payment_method = null;
            form.payment_amount = 0;
        } else {
            form.payment_method ||= 'efectivo';
            if (paymentType === 'full') form.payment_amount = null;
        }

        setSuggestedDueDate();
    },
);

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value || 0);
};

const submit = () => {
    submissionMessage.value = '';

    if (form.items.length === 0) {
        alert("Debe agregar al menos un producto");
        return;
    }

    if (form.requires_delivery && !form.delivery_address.trim()) {
        alert("Debe indicar la dirección de despacho");
        return;
    }

    if (
        form.requires_delivery
        && (
            form.delivery_latitude === null
            || form.delivery_longitude === null
            || !form.delivery_location_confirmed
        )
    ) {
        alert("Debe marcar la ubicación exacta del despacho en el mapa");
        return;
    }

    form.transform((data) => {
        // Esta función extrae los números exactos que el usuario ve en el input
        const forceExactDate = (dateValue) => {
            if (!dateValue) return null;
            const d = new Date(dateValue);
            
            // Usamos los métodos 'getUTC...' para obtener el valor puro
            // o simplemente manipulamos el objeto Date para que no pierda el día
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            
            return `${year}-${month}-${day}`; // Retorna "2026-01-14" exacto
        };

        const { delivery_address_source, delivery_location_confirmed, ...payload } = data;

        return {
            ...payload,
            sale_date: forceExactDate(data.sale_date),
            due_date: forceExactDate(data.due_date),
            apply_tax: Boolean(data.apply_tax),
            tax_rate: data.apply_tax ? Number(data.tax_rate ?? 0) : 0,
            payment_method: data.payment_type === 'credit' ? null : data.payment_method,
            payment_amount: effectivePaymentAmount.value,
            payment_reference: data.payment_reference || null,
            notes: null,
        };
    }).post(route('sales.store'), {
        preserveScroll: true,
        onError: () => {
            submissionMessage.value = 'No se pudo guardar la venta. Revisa los campos indicados.';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};

</script>

<template>
    <Head title="Nueva Venta" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Operación comercial</p>
                    <h1 class="page-title">Nueva venta</h1>
                    <p class="page-description">
                        Registra productos, condiciones de pago y datos de entrega de la operación.
                    </p>
                </div>
                <Link :href="route('sales.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary"></Button>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div
                    v-if="flashError || submissionMessage || formErrorMessages.length"
                    class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200"
                >
                    <p class="font-semibold">{{ flashError || submissionMessage || 'No se pudo guardar la venta.' }}</p>
                    <ul v-if="formErrorMessages.length" class="mt-2 list-disc space-y-1 pl-5 text-sm">
                        <li v-for="message in formErrorMessages" :key="message">{{ message }}</li>
                    </ul>
                </div>

                <form @submit.prevent="submit">
                    <Card class="mb-6">
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información General</h3>
                        </template>
                        <template #content>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <FormField 
                                    label="Cliente" 
                                    :required="true" 
                                    :error="form.errors.customer_id"
                                    class="md:col-span-2">
                                    <Dropdown
                                        v-model="form.customer_id"
                                        :options="customers"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Seleccione un cliente"
                                        filter
                                        class="w-full"
                                        :class="{ 'p-invalid': form.errors.customer_id }"
                                    ></Dropdown>
                                </FormField>

                                <FormField label="Tipo de Documento" :required="true">
                                    <Dropdown
                                        v-model="form.document_type"
                                        :options="documentTypes"
                                        optionLabel="label"
                                        optionValue="value"
                                        class="w-full"
                                    ></Dropdown>
                                </FormField>

                                <FormField label="Fecha de Venta" :required="true">
                                    <Calendar
                                        v-model="form.sale_date"
                                        dateFormat="dd/mm/yy"
                                        class="w-full"
                                        :showIcon="true"
                                        :manualInput="false"
                                    ></Calendar>
                                </FormField>
                            </div>
                        </template>
                    </Card>

                    <Card class="mb-6">
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Productos de la Venta</h3>
                        </template>
                        <template #content>
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6 items-end">
                                <FormField label="Buscar Producto" class="md:col-span-4" helpText="Busque por nombre o SKU">
                                    <AutoComplete 
                                        v-model="selectedProduct" 
                                        :suggestions="productSuggestions" 
                                        @complete="searchProducts" 
                                        @item-select="onProductSelect"
                                        optionLabel="name" 
                                        dataKey="id"
                                        :minLength="1"
                                        placeholder="Escribe para buscar..."
                                        class="w-full"
                                        appendTo="body" 
                                    >
                                        <template #option="slotProps">
                                            <ProductIdentity
                                                :image-url="slotProps.option.main_image_url"
                                                :name="slotProps.option.name"
                                                :sku="slotProps.option.sku"
                                            />
                                        </template>
                                    </AutoComplete>
                                    <div
                                        v-if="selectedProduct"
                                        class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-2 dark:border-slate-700 dark:bg-slate-800/70"
                                    >
                                        <ProductIdentity
                                            :image-url="selectedProduct.main_image_url"
                                            :name="selectedProduct.name"
                                            :sku="selectedProduct.sku"
                                            size="sm"
                                        />
                                        <div class="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                            Venta por {{ selectedUnitDetails.singular }}
                                        </div>
                                    </div>
                                </FormField>

                                <FormField
                                    :label="quantityLabel"
                                    class="md:col-span-2"
                                    :helpText="selectedProduct ? `Ingrese la cantidad en ${selectedUnitDetails.plural}` : 'Seleccione un producto para ver su unidad de venta'"
                                >
                                    <InputNumber
                                        v-model="quantity"
                                        :min="quantityMin"
                                        :step="quantityStep"
                                        :minFractionDigits="0"
                                        :maxFractionDigits="quantityMaxFractionDigits"
                                        class="w-full"
                                    />
                                </FormField>

                                <FormField label="Precio Unit." class="md:col-span-2" helpText="Precio de venta actual">
                                    <InputNumber v-model="unitPrice" mode="currency" currency="CLP" locale="es-CL" class="w-full"></InputNumber>
                                </FormField>

                                <FormField label="Descuento" class="md:col-span-2" helpText="Monto fijo por producto">
                                    <InputNumber
                                        v-model="lineDiscountAmount"
                                        mode="currency"
                                        currency="CLP"
                                        locale="es-CL"
                                        :min="0"
                                        :max="unitPrice * quantity"
                                        class="w-full"
                                    />
                                </FormField>

                                <div class="md:col-span-2">
                                    <Button
                                        label="Añadir"
                                        icon="pi pi-plus"
                                        @click="addItem" 
                                        type="button"
                                        class="w-full"
                                        severity="success"
                                        :disabled="!selectedProduct"
                                    ></Button>
                                </div>
                            </div>

                            <div class="border-t dark:border-gray-700 pt-4">
                                <DataTable :value="form.items" responsiveLayout="scroll" class="p-datatable-sm">
                                    <Column field="product_name" header="Producto">
                                        <template #body="{ data }">
                                            <ProductIdentity
                                                :image-url="data.main_image_url"
                                                :name="data.product_name"
                                                :sku="data.product_sku"
                                                size="sm"
                                            />
                                        </template>
                                    </Column>
                                    <Column field="quantity" header="Cant.">
                                        <template #body="slotProps">
                                            {{ formatQuantity(slotProps.data.quantity, slotProps.data.unit) }}
                                        </template>
                                    </Column>
                                    <Column field="unit_price" header="Precio">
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
                                            <span class="font-bold text-gray-900 dark:text-white">
                                                {{ formatCurrency(slotProps.data.subtotal) }}
                                            </span>
                                        </template>
                                    </Column>
                                    <Column header="Acciones">
                                        <template #body="slotProps">
                                            <Button 
                                                icon="pi pi-trash" 
                                                severity="danger" 
                                                text 
                                                @click="removeItem(slotProps.index)" 
                                            ></Button>
                                        </template>
                                    </Column>
                                </DataTable>
                                
                                <div v-if="form.items.length === 0" class="text-center py-8 text-gray-500 bg-gray-50 dark:bg-gray-800/50 rounded-lg mt-2 border-2 border-dashed dark:border-gray-700">
                                    No hay productos añadidos a la venta
                                </div>
                                <FormField :error="form.errors.items" class="mt-2"></FormField>
                            </div>
                        </template>
                     </Card>

                    <Card class="mb-6 overflow-hidden">
                        <template #title><h3 class="text-md font-semibold dark:text-white">Resumen de Venta</h3></template>
                        <template #content>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                <div class="space-y-4 min-w-0">
                                    <div class="flex justify-between gap-4">
                                        <span>Subtotal</span>
                                        <span class="font-bold">{{ formatCurrency(subtotal) }}</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_12rem] gap-3 items-center">
                                        <span>Descuento General</span>
                                        <InputNumber
                                            v-model="form.discount_amount"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            class="w-full min-w-0"
                                            inputClass="w-full"
                                        />
                                    </div>

                                    <div class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                                        <Checkbox
                                            v-model="form.apply_tax"
                                            inputId="apply_tax"
                                            :binary="true"
                                        />
                                        <label for="apply_tax" class="cursor-pointer font-medium dark:text-white">
                                            Aplicar impuesto / IVA
                                        </label>
                                    </div>

                                    <div
                                        v-if="form.apply_tax"
                                        class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_8rem] gap-3 items-center"
                                    >
                                        <span>Tasa de impuesto (%)</span>
                                        <InputNumber
                                            v-model="form.tax_rate"
                                            suffix="%"
                                            :min="0"
                                            :max="100"
                                            class="w-full min-w-0"
                                            inputClass="w-full"
                                        />
                                    </div>

                                    <p v-else class="text-sm text-slate-500 dark:text-slate-400">
                                        No se agregará impuesto al total. Úsalo si los precios ya incluyen IVA.
                                    </p>

                                    <FormField label="Forma de pago" :required="true" :error="form.errors.payment_type">
                                        <Dropdown
                                            v-model="form.payment_type"
                                            :options="paymentTypes"
                                            optionLabel="label"
                                            optionValue="value"
                                            class="w-full"
                                        />
                                    </FormField>

                                    <FormField
                                        v-if="form.payment_type !== 'credit'"
                                        label="Método de pago"
                                        :required="true"
                                        :error="form.errors.payment_method"
                                    >
                                        <Dropdown
                                            v-model="form.payment_method"
                                            :options="paymentMethods"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="Seleccione el método"
                                            class="w-full"
                                        />
                                    </FormField>

                                    <FormField
                                        v-if="form.payment_type === 'partial'"
                                        label="Monto que paga ahora"
                                        :required="true"
                                        :error="form.errors.payment_amount"
                                    >
                                        <InputNumber
                                            v-model="form.payment_amount"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            :min="1"
                                            :max="Math.max(total - 1, 1)"
                                            class="w-full"
                                            inputClass="w-full"
                                        />
                                    </FormField>

                                    <FormField
                                        v-if="form.payment_type !== 'full'"
                                        label="Fecha de vencimiento"
                                        :required="true"
                                        :error="form.errors.due_date"
                                    >
                                        <Calendar
                                            v-model="form.due_date"
                                            dateFormat="dd/mm/yy"
                                            :showIcon="true"
                                            :manualInput="false"
                                            class="w-full"
                                        />
                                    </FormField>

                                    <FormField
                                        v-if="form.payment_type !== 'credit'"
                                        label="Referencia del pago"
                                        :error="form.errors.payment_reference"
                                    >
                                        <InputText
                                            v-model="form.payment_reference"
                                            class="w-full"
                                            placeholder="Opcional: operación, cheque, etc."
                                        />
                                    </FormField>

                                    <div
                                        v-if="form.payment_type !== 'full'"
                                        class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-900/60 dark:bg-amber-950/30"
                                    >
                                        <div class="flex justify-between gap-4">
                                            <span>Cupo disponible</span>
                                            <strong>{{ formatCurrency(availableCredit) }}</strong>
                                        </div>
                                        <div class="mt-1 flex justify-between gap-4" :class="creditAmount > availableCredit ? 'text-red-600 dark:text-red-300' : ''">
                                            <span>Saldo que quedará a crédito</span>
                                            <strong>{{ formatCurrency(creditAmount) }}</strong>
                                        </div>
                                        <p v-if="creditAmount > availableCredit" class="mt-2 font-semibold text-red-600 dark:text-red-300">
                                            El cliente no tiene cupo suficiente para este saldo.
                                        </p>
                                    </div>

                                    <div class="flex justify-between text-xl font-bold pt-4 border-t dark:border-gray-700">
                                        <span>TOTAL</span>
                                        <span class="text-blue-600 dark:text-blue-400">{{ formatCurrency(total) }}</span>
                                    </div>
                                    <div v-if="form.payment_type !== 'credit'" class="flex justify-between text-sm">
                                        <span>Pago inicial</span>
                                        <span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ formatCurrency(effectivePaymentAmount) }}</span>
                                    </div>
                                    <div v-if="creditAmount > 0" class="flex justify-between text-sm">
                                        <span>Saldo pendiente</span>
                                        <span class="font-semibold text-amber-700 dark:text-amber-300">{{ formatCurrency(creditAmount) }}</span>
                                    </div>
                                </div>

                                <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-700 dark:bg-slate-800/50">
                                    <div class="flex items-center gap-3">
                                        <Checkbox
                                            v-model="form.requires_delivery"
                                            inputId="requires_delivery"
                                            :binary="true"
                                        />
                                        <label for="requires_delivery" class="font-semibold cursor-pointer dark:text-white">
                                            Despacho a domicilio
                                        </label>
                                    </div>

                                    <p v-if="!form.requires_delivery" class="mt-4 text-sm text-slate-500 dark:text-slate-400">
                                        Entrega directa en el local.
                                    </p>

                                    <div v-else class="mt-5 space-y-4">
                                        <div class="space-y-3">
                                            <div class="flex items-start gap-2">
                                                <RadioButton
                                                    v-model="form.delivery_address_source"
                                                    inputId="registered_address"
                                                    value="registered"
                                                    :disabled="!selectedCustomer?.address"
                                                />
                                                <label for="registered_address" class="cursor-pointer">
                                                    <span class="block font-medium dark:text-white">Usar dirección registrada</span>
                                                    <span class="block text-sm text-slate-500 dark:text-slate-400">
                                                        {{ selectedCustomer?.address || 'El cliente no tiene dirección registrada' }}
                                                    </span>
                                                </label>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <RadioButton
                                                    v-model="form.delivery_address_source"
                                                    inputId="manual_address"
                                                    value="manual"
                                                />
                                                <label for="manual_address" class="font-medium cursor-pointer dark:text-white">
                                                    Ingresar otra dirección
                                                </label>
                                            </div>
                                        </div>

                                        <FormField label="Dirección de despacho" :required="true" :error="form.errors.delivery_address">
                                            <Textarea
                                                v-model="form.delivery_address"
                                                rows="3"
                                                class="w-full"
                                                :readonly="form.delivery_address_source === 'registered'"
                                                placeholder="Calle, número, comuna y referencias"
                                                :class="{ 'p-invalid': form.errors.delivery_address }"
                                            />
                                        </FormField>

                                        <DeliveryLocationPicker
                                            :address="form.delivery_address"
                                            v-model:latitude="form.delivery_latitude"
                                            v-model:longitude="form.delivery_longitude"
                                            v-model:confirmed="form.delivery_location_confirmed"
                                        />
                                        <p
                                            v-if="form.errors.delivery_latitude || form.errors.delivery_longitude"
                                            class="text-sm text-red-600"
                                        >
                                            {{ form.errors.delivery_latitude || form.errors.delivery_longitude }}
                                        </p>

                                        <FormField
                                            label="Horario preferido de entrega"
                                            :error="form.errors.delivery_time"
                                            helpText="Opcional. Indique una hora concreta si el cliente la solicita"
                                        >
                                            <InputText
                                                v-model="form.delivery_time"
                                                type="time"
                                                class="w-full"
                                                :class="{ 'p-invalid': form.errors.delivery_time }"
                                            />
                                        </FormField>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <div class="flex justify-end gap-3">
                        <Button label="Guardar Venta" icon="pi pi-check" severity="success" size="large" :loading="form.processing" :disabled="form.items.length === 0 || form.processing" type="submit"></Button>
                    </div>
                </form>
            </div>
        </div>
        <LoadingSpinner 
            :show="form.processing" 
            overlay 
            message="Guardando información, por favor espere..." 
        />
    </AuthenticatedLayout>
</template>
