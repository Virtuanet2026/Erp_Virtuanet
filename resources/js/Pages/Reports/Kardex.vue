<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Calendar from 'primevue/calendar';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Dropdown from 'primevue/dropdown';
import ProductIdentity from '@/Components/ProductIdentity.vue';

const props = defineProps({
    product: Object,
    products: Array,
    movements: Array,
    warehouses: Array,
    filters: Object,
});

const productId = ref(props.filters?.product_id);
const warehouseId = ref(props.filters?.warehouse_id);
const startDate = ref(props.filters?.start_date ? new Date(props.filters.start_date) : new Date(new Date().setMonth(new Date().getMonth() - 1)));
const endDate = ref(props.filters?.end_date ? new Date(props.filters.end_date) : new Date());
const selectedProduct = computed(() => (
    props.products.find((item) => item.id === productId.value) || props.product || null
));

const applyFilters = () => {
    if (!productId.value) {
        alert('Debe seleccionar un producto');
        return;
    }
    
    router.get(route('reports.kardex'), {
        product_id: productId.value,
        warehouse_id: warehouseId.value,
        start_date: startDate.value.toISOString().split('T')[0],
        end_date: endDate.value.toISOString().split('T')[0],
    });
};

const formatNumber = (value) => {
    return new Intl.NumberFormat('es-PE').format(value);
};

const formatDate = (date) => {
    return new Date(date).toLocaleString('es-PE');
};

const exportUrl = (format) => {
    if (!productId.value) {
        alert('Debe seleccionar un producto');
        return null;
    }

    const params = new URLSearchParams({
        product_id: productId.value,
        start_date: startDate.value.toISOString().split('T')[0],
        end_date: endDate.value.toISOString().split('T')[0],
    });
    if (warehouseId.value) params.set('warehouse_id', warehouseId.value);

    return `/reports/kardex/${format}?${params.toString()}`;
};

const exportPDF = () => {
    const url = exportUrl('pdf');
    if (url) window.open(url, '_blank');
};

const exportExcel = () => {
    const url = exportUrl('excel');
    if (url) window.location.href = url;
};
</script>

<template>
    <Head title="Kardex de Productos" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Kardex de Productos
                </h2>
                <div class="flex gap-2">
                    <Button label="Exportar Excel" icon="pi pi-file-excel" severity="success" size="small" @click="exportExcel" />
                    <Button label="Exportar PDF" icon="pi pi-file-pdf" severity="danger" size="small" @click="exportPDF" />
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Filtros -->
                <Card>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Producto *</label>
                                <Dropdown v-model="productId" :options="products" optionLabel="name" optionValue="id" placeholder="Seleccionar producto" class="w-full" filter>
                                    <template #value>
                                        <ProductIdentity
                                            v-if="selectedProduct"
                                            :image-url="selectedProduct.main_image_url"
                                            :name="selectedProduct.name"
                                            :sku="selectedProduct.sku"
                                            size="sm"
                                        />
                                        <span v-else class="text-slate-500">Seleccionar producto</span>
                                    </template>
                                    <template #option="{ option }">
                                        <ProductIdentity
                                            :image-url="option.main_image_url"
                                            :name="option.name"
                                            :sku="option.sku"
                                            size="sm"
                                        />
                                    </template>
                                </Dropdown>
                            </div>
                            <div v-if="warehouses && warehouses.length > 0">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Almacén</label>
                                <Dropdown v-model="warehouseId" :options="warehouses" optionLabel="name" optionValue="id" placeholder="Todos" class="w-full" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Inicio</label>
                                <Calendar v-model="startDate" dateFormat="dd/mm/yy" class="w-full" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Fin</label>
                                <Calendar v-model="endDate" dateFormat="dd/mm/yy" class="w-full" />
                            </div>
                            <div class="flex items-end">
                                <Button label="Consultar" icon="pi pi-search" @click="applyFilters" class="w-full" />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Información del Producto -->
                <Card v-if="product">
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-box text-blue-500"></i>
                            Información del Producto
                        </div>
                    </template>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-center">
                            <ProductIdentity
                                :image-url="product.main_image_url"
                                :name="product.name"
                                :sku="product.sku"
                                size="lg"
                            />
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">SKU</div>
                                <div class="text-lg font-semibold">{{ product.sku }}</div>
                            </div>
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Nombre</div>
                                <div class="text-lg font-semibold">{{ product.name }}</div>
                            </div>
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Categoría</div>
                                <div class="text-lg font-semibold">{{ product.category ? product.category.name : 'Sin categoría' }}</div>
                            </div>
                            <div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Total Movimientos</div>
                                <div class="text-lg font-semibold">{{ movements.length }}</div>
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Tabla de Kardex -->
                <Card v-if="product && movements.length > 0">
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-list text-purple-500"></i>
                            Movimientos de Inventario
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="movements" stripedRows paginator :rows="20">
                            <Column header="Fecha">
                                <template #body="{ data }">
                                    {{ formatDate(data.date) }}
                                </template>
                            </Column>
                            <Column header="Tipo">
                                <template #body="{ data }">
                                    <span v-if="data.type === 'entrada'" class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        <i class="pi pi-arrow-down"></i> Entrada
                                    </span>
                                    <span v-else class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        <i class="pi pi-arrow-up"></i> Salida
                                    </span>
                                </template>
                            </Column>
                            <Column header="Referencia" field="reference" />
                            <Column header="Almacén" field="warehouse" />
                            <Column header="Entrada" sortable>
                                <template #body="{ data }">
                                    <span v-if="data.quantity_in > 0" class="text-green-600 font-semibold">
                                        {{ formatNumber(data.quantity_in) }}
                                    </span>
                                    <span v-else>-</span>
                                </template>
                            </Column>
                            <Column header="Salida" sortable>
                                <template #body="{ data }">
                                    <span v-if="data.quantity_out > 0" class="text-red-600 font-semibold">
                                        {{ formatNumber(data.quantity_out) }}
                                    </span>
                                    <span v-else>-</span>
                                </template>
                            </Column>
                            <Column header="Saldo" sortable>
                                <template #body="{ data }">
                                    <span class="font-bold text-blue-600">
                                        {{ formatNumber(data.balance) }}
                                    </span>
                                </template>
                            </Column>
                            <Column header="Notas" field="notes">
                                <template #body="{ data }">
                                    {{ data.notes || '-' }}
                                </template>
                            </Column>
                            <Column header="Usuario" field="user" />
                        </DataTable>
                    </template>
                </Card>

                <!-- Mensaje cuando no hay producto seleccionado -->
                <Card v-if="!product">
                    <template #content>
                        <div class="text-center py-12">
                            <i class="pi pi-search text-6xl text-gray-400 mb-4"></i>
                            <p class="text-lg text-gray-600 dark:text-gray-400">
                                Seleccione un producto y haga clic en "Consultar" para ver el kardex
                            </p>
                        </div>
                    </template>
                </Card>

                <!-- Mensaje cuando no hay movimientos -->
                <Card v-if="product && movements.length === 0">
                    <template #content>
                        <div class="text-center py-12">
                            <i class="pi pi-inbox text-6xl text-gray-400 mb-4"></i>
                            <p class="text-lg text-gray-600 dark:text-gray-400">
                                No hay movimientos registrados para este producto en el período seleccionado
                            </p>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
