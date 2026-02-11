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
import FormField from '@/Components/FormField.vue';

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
    const discPercent = discountPercentage.value || 0;
    
    const discountAmount = price * qty * (discPercent / 100);
    const subtotalValue = (price * qty) - discountAmount;

    // 3. Creamos el nuevo item con los nombres que espera tu <DataTable>
    const newItem = {
        product_id: selectedProduct.value.id,
        product_name: selectedProduct.value.name,
        product_sku: selectedProduct.value.sku,
        quantity: qty,
        unit_price: price,
        discount_percentage: discPercent,
        discount_amount: discountAmount,
        subtotal: subtotalValue,
    };

    // 4. Insertar en la tabla usando el operador spread para asegurar la reactividad
    form.items = [...form.items, newItem];

    // 5. Limpiar campos para la siguiente entrada
    selectedProduct.value = null;
    quantity.value = 1;
    unitPrice.value = 0;
    discountPercentage.value = 0;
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
    if (form.items.length === 0) {
        alert("Debe agregar al menos un producto");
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

        return {
            ...data,
            sale_date: forceExactDate(data.sale_date),
            due_date: forceExactDate(data.due_date),
        };
    }).post(route('sales.store'), {
        preserveScroll: true,
        onSuccess: () => {
            console.log("Venta guardada con éxito el día seleccionado");
        },
        onFinish: () => {
            form.processing = false;
        }
    });
};

</script>



<template>
    <Head title="Nueva Venta" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        Nueva Venta
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Registre una nueva transacción de salida</p>
                </div>
                <Link :href="route('sales.index')">
                    <Button 
                        label="Volver" 
                        icon="pi pi-arrow-left" 
                        severity="secondary" 
                        text 
                        class="font-bold dark:text-gray-300"
                    ></Button>
                </Link>
            </div>
        </template>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <form @submit.prevent="submit">
                    <Card class="mb-6 shadow-sm border dark:border-gray-700">
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white flex items-center gap-2">
                                <i class="pi pi-info-circle text-blue-500"></i> Información General
                            </h3>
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

                    <Card class="mb-6 shadow-sm border dark:border-gray-700">
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white flex items-center gap-2">
                                <i class="pi pi-shopping-cart text-green-500"></i> Productos de la Venta
                            </h3>
                        </template>
                        <template #content>
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6 items-end bg-gray-50 dark:bg-gray-800/40 p-4 rounded-xl border dark:border-gray-700">
                                <FormField label="Buscar Producto" class="md:col-span-4" helpText="Nombre o SKU">
                                    <AutoComplete 
                                        v-model="selectedProduct" 
                                        :suggestions="productSuggestions" 
                                        @complete="searchProducts" 
                                        @item-select="onProductSelect"
                                        optionLabel="name" 
                                        dataKey="id"
                                        placeholder="Escribe para buscar..."
                                        class="w-full"
                                        appendTo="body" 
                                    >
                                        <template #option="slotProps">
                                            <div class="flex flex-col">
                                                <span class="font-bold">{{ slotProps.option.name }}</span>
                                                <span class="text-xs opacity-60">SKU: {{ slotProps.option.sku }}</span>
                                            </div>
                                        </template>
                                    </AutoComplete>
                                </FormField>

                                <FormField label="Cantidad" class="md:col-span-2">
                                    <InputNumber v-model="quantity" :min="0.01" :minFractionDigits="2" class="w-full" />
                                </FormField>

                                <FormField label="Precio Unit." class="md:col-span-2">
                                    <InputNumber v-model="unitPrice" mode="currency" currency="CLP" locale="es-CL" class="w-full" />
                                </FormField>

                                <FormField label="Desc. %" class="md:col-span-2">
                                    <InputNumber v-model="discountPercentage" suffix="%" :min="0" :max="100" class="w-full" />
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
                                    />
                                </div>
                            </div>

                            <div class="border-t dark:border-gray-700 pt-4">
                                <DataTable :value="form.items" responsiveLayout="scroll" class="p-datatable-sm overflow-hidden rounded-lg">
                                    <Column field="product_name" header="Producto"></Column>
                                    <Column field="product_sku" header="SKU"></Column>
                                    <Column field="quantity" header="Cant."></Column>
                                    <Column field="unit_price" header="Precio">
                                        <template #body="slotProps">
                                            {{ formatCurrency(slotProps.data.unit_price) }}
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
                                            <Button icon="pi pi-trash" severity="danger" text @click="removeItem(slotProps.index)" />
                                        </template>
                                    </Column>
                                </DataTable>
                                
                                <div v-if="form.items.length === 0" class="text-center py-12 text-gray-500 bg-gray-50 dark:bg-gray-800/20 rounded-lg mt-2 border-2 border-dashed dark:border-gray-700">
                                    <i class="pi pi-box text-3xl mb-2 block opacity-20"></i>
                                    No hay productos añadidos
                                </div>
                                <FormField :error="form.errors.items" class="mt-2"></FormField>
                            </div>
                        </template>
                    </Card>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <Card class="shadow-sm border dark:border-gray-700">
                            <template #title><h3 class="text-md font-semibold dark:text-white">Pago y Notas</h3></template>
                            <template #content>
                                <div class="space-y-4">
                                    <FormField label="Método de Pago">
                                        <Dropdown v-model="form.payment_method" :options="paymentMethods" optionLabel="label" optionValue="value" class="w-full"></Dropdown>
                                    </FormField>
                                    <div class="grid grid-cols-2 gap-4">
                                        <FormField label="Monto inicial">
                                            <InputNumber v-model="form.payment_amount" mode="currency" currency="CLP" locale="es-CL" class="w-full"></InputNumber>
                                        </FormField>
                                        <FormField label="Referencia Pago">
                                            <InputText v-model="form.payment_reference" placeholder="N° Op." class="w-full"></InputText>
                                        </FormField>
                                    </div>
                                    <FormField label="Notas adicionales">
                                        <Textarea v-model="form.notes" rows="3" class="w-full" placeholder="Información extra de la venta..."></Textarea>
                                    </FormField>
                                </div>
                            </template>
                        </Card>

                        <Card class="shadow-sm border dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30">
                            <template #title><h3 class="text-md font-semibold dark:text-white">Resumen Final</h3></template>
                            <template #content>
                                <div class="flex flex-col gap-4">
                                    <div class="flex justify-between items-center px-2">
                                        <span class="text-gray-600 dark:text-gray-400 font-medium">Subtotal</span>
                                        <span class="text-xl font-bold dark:text-white">{{ formatCurrency(subtotal) }}</span>
                                    </div>

                                    <div class="flex justify-between items-center px-2">
                                        <span class="text-gray-600 dark:text-gray-400 font-medium">Descuento General</span>
                                        <div class="w-48">
                                            <InputNumber 
                                                v-model="form.discount_amount" 
                                                mode="currency" 
                                                currency="CLP" 
                                                locale="es-CL" 
                                                inputClass="text-right w-full" 
                                                class="w-full"
                                            />
                                        </div>
                                    </div>

                                    <div class="flex justify-between items-center px-2">
                                        <span class="text-gray-600 dark:text-gray-400 font-medium">Impuesto (%)</span>
                                        <div class="w-48">
                                            <InputNumber 
                                                v-model="form.tax_rate" 
                                                suffix="%" 
                                                inputClass="text-right w-full" 
                                                class="w-full"
                                            />
                                        </div>
                                    </div>

                                    <div class="border-t-2 border-dashed dark:border-gray-700 my-2"></div>

                                    <div class="flex justify-between items-end px-2 py-2 bg-blue-50/50 dark:bg-blue-900/20 rounded-lg">
                                        <span class="text-xl font-black dark:text-white mb-1">TOTAL</span>
                                        <span class="text-4xl font-black text-blue-600 dark:text-blue-400 tracking-tighter">
                                            {{ formatCurrency(total) }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Card>
                    </div>

                    <div class="flex justify-end">
                        <Button 
                            label="Confirmar y Guardar Venta" 
                            icon="pi pi-check" 
                            severity="success" 
                            size="large" 
                            class="px-8 py-4 shadow-lg"
                            :loading="form.processing" 
                            :disabled="form.items.length === 0" 
                            type="submit"
                        />
                    </div>
                </form>
            </div>
        </div>
        <LoadingSpinner 
            :show="form.processing" 
            overlay 
            message="Procesando venta..." 
        />
    </AuthenticatedLayout>
</template>