<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Dropdown from 'primevue/dropdown';
import ProductIdentity from '@/Components/ProductIdentity.vue';

const props = defineProps({
    inventory: Array,
    stats: Object,
    warehouses: Array,
    filters: Object,
});

const warehouseId = ref(props.filters.warehouse_id);

const applyFilters = () => {
    router.get(route('reports.inventory'), {
        warehouse_id: warehouseId.value,
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0,
    }).format(value);
};

const formatNumber = (value) => {
    return new Intl.NumberFormat('es-CL').format(value);
};

const exportPDF = () => {
    const params = new URLSearchParams();
    if (warehouseId.value) params.set('warehouse_id', warehouseId.value);
    window.open(`/reports/inventory/pdf?${params.toString()}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams();
    if (warehouseId.value) params.set('warehouse_id', warehouseId.value);
    window.location.href = `/reports/inventory/excel?${params.toString()}`;
};

</script>

<template>
    <Head title="Inventario Valorizado" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Inventario Valorizado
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
                <Card v-if="warehouses && warehouses.length > 0">
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Almacén</label>
                                <Dropdown v-model="warehouseId" :options="warehouses" optionLabel="name" optionValue="id" placeholder="Todos los almacenes" class="w-full" />
                            </div>
                            <div class="flex items-end">
                                <Button label="Filtrar" icon="pi pi-filter" @click="applyFilters" class="w-full" />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- KPIs -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Total Productos</div>
                            <div class="text-2xl font-bold mt-2">{{ formatNumber(stats.total_products) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Valor Costo</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_cost_value) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-purple-500 to-purple-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Valor Venta</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_sale_value) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-teal-500 to-teal-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Utilidad Potencial</div>
                            <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_potential_profit) }}</div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-orange-500 to-orange-600 text-white">
                        <template #content>
                            <div class="text-sm opacity-90">Stock Bajo</div>
                            <div class="text-2xl font-bold mt-2">{{ formatNumber(stats.low_stock_products) }}</div>
                        </template>
                    </Card>
                </div>

                <!-- Tabla de Inventario -->
                <Card>
                    <template #title>
                        <div class="flex items-center gap-2">
                            <i class="pi pi-box text-blue-500"></i>
                            Detalle de Inventario Valorizado
                        </div>
                    </template>
                    <template #content>
                        <DataTable :value="inventory" stripedRows paginator :rows="20" filterDisplay="row">
                            <Column header="SKU" field="sku" sortable>
                                <template #body="{ data }">
                                    <div class="flex items-center gap-2">
                                        <span v-if="data.stock_status === 'low'" class="pi pi-exclamation-triangle text-orange-500" title="Stock bajo"></span>
                                        {{ data.sku }}
                                    </div>
                                </template>
                            </Column>
                            <Column header="Producto" field="name" sortable>
                                <template #body="{ data }">
                                    <ProductIdentity
                                        :image-url="data.main_image_url"
                                        :name="data.name"
                                        :sku="data.sku"
                                    />
                                </template>
                            </Column>
                            <Column header="Categoría" field="category" sortable />
                            <Column header="Almacén" field="warehouse" sortable />
                            <Column header="Stock" field="quantity" sortable>
                                <template #body="{ data }">
                                    <span :class="data.stock_status === 'low' ? 'text-orange-600 font-semibold' : ''">
                                        {{ formatNumber(data.quantity) }}
                                    </span>
                                </template>
                            </Column>
                            <Column header="Stock Mín." field="min_stock" sortable />
                            <Column header="Costo Unit." sortable>
                                <template #body="{ data }">
                                    {{ formatCurrency(data.cost_price) }}
                                </template>
                            </Column>
                            <Column header="Precio Venta" sortable>
                                <template #body="{ data }">
                                    {{ formatCurrency(data.sale_price) }}
                                </template>
                            </Column>
                            <Column header="Valor Costo" sortable>
                                <template #body="{ data }">
                                    {{ formatCurrency(data.cost_value) }}
                                </template>
                            </Column>
                            <Column header="Valor Venta" sortable>
                                <template #body="{ data }">
                                    {{ formatCurrency(data.sale_value) }}
                                </template>
                            </Column>
                            <Column header="Utilidad Potencial" sortable>
                                <template #body="{ data }">
                                    <span class="text-green-600 font-semibold">
                                        {{ formatCurrency(data.potential_profit) }}
                                    </span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
