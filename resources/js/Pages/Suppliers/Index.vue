<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Card from 'primevue/card';
import Tag from 'primevue/tag';
import ConfirmDialog from 'primevue/confirmdialog';
import { useConfirm } from 'primevue/useconfirm';
import TabView from 'primevue/tabview';
import TabPanel from 'primevue/tabpanel';

const confirm = useConfirm();

const props = defineProps({
    suppliers: Object,
    filters: Object,
    stats: Object,
});

const search = ref(props.filters?.search || '');
const type = ref(props.filters?.type || '');
const isActive = ref(props.filters?.is_active || '');

const typeOptions = [
    { label: 'Todos', value: '' },
    { label: 'Persona', value: 'persona' },
    { label: 'Empresa', value: 'empresa' },
];

const statusOptions = [
    { label: 'Todos', value: '' },
    { label: 'Activo', value: '1' },
    { label: 'Inactivo', value: '0' },
];

const filterSuppliers = () => {
    router.get(route('suppliers.index'), {
        search: search.value,
        type: type.value,
        is_active: isActive.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const deleteSupplier = (supplier) => {
    confirm.require({
        message: `¿Estás seguro de eliminar a ${supplier.name}?`,
        header: 'Confirmar eliminación',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Sí, eliminar',
        rejectLabel: 'Cancelar',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('suppliers.destroy', supplier.id), {
                preserveScroll: true,
            });
        },
    });
};

const getStatusSeverity = (isActive) => {
    return isActive ? 'success' : 'danger';
};

const getTypeSeverity = (type) => {
    return type === 'empresa' ? 'info' : 'secondary';
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};
</script>

<template>
    <Head title="Proveedores" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Módulo de Compras
                </h2>
                <Link :href="route('suppliers.create')">
                    <Button label="Nuevo Proveedor" icon="pi pi-plus" />
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="text-sm opacity-90">Total Proveedores</div>
                                    <div class="text-3xl font-bold mt-2">{{ stats.total }}</div>
                                </div>
                                <i class="pi pi-building text-4xl opacity-30"></i>
                            </div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-green-500 to-green-600 text-white">
                        <template #content>
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="text-sm opacity-90">Activos</div>
                                    <div class="text-3xl font-bold mt-2">{{ stats.active }}</div>
                                </div>
                                <i class="pi pi-check-circle text-4xl opacity-30"></i>
                            </div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-orange-500 to-orange-600 text-white">
                        <template #content>
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="text-sm opacity-90">Con Deuda</div>
                                    <div class="text-3xl font-bold mt-2">{{ stats.with_debt }}</div>
                                </div>
                                <i class="pi pi-exclamation-circle text-4xl opacity-30"></i>
                            </div>
                        </template>
                    </Card>

                    <Card class="bg-gradient-to-br from-purple-500 to-purple-600 text-white">
                        <template #content>
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="text-sm opacity-90">Deuda Total</div>
                                    <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.total_debt) }}</div>
                                </div>
                                <i class="pi pi-dollar text-4xl opacity-30"></i>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- Tabs Navigation -->
                <Card>
                    <template #content>
                        <TabView>
                            <TabPanel header="Proveedores">
                                <!-- Filters -->
                                <div class="mb-6">
                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar</label>
                                            <InputText
                                                v-model="search"
                                                placeholder="Nombre, documento, email..."
                                                @input="filterSuppliers"
                                                class="w-full"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo</label>
                                            <Dropdown
                                                v-model="type"
                                                :options="typeOptions"
                                                optionLabel="label"
                                                optionValue="value"
                                                @change="filterSuppliers"
                                                class="w-full"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Estado</label>
                                            <Dropdown
                                                v-model="isActive"
                                                :options="statusOptions"
                                                optionLabel="label"
                                                optionValue="value"
                                                @change="filterSuppliers"
                                                class="w-full"
                                            />
                                        </div>
                                        <div class="flex items-end">
                                            <Button
                                                label="Limpiar"
                                                icon="pi pi-filter-slash"
                                                severity="secondary"
                                                @click="search = ''; type = ''; isActive = ''; filterSuppliers();"
                                                class="w-full"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Table -->
                                <DataTable
                                    :value="suppliers.data"
                                    paginator
                                    :rows="20"
                                    :rowsPerPageOptions="[10, 20, 50]"
                                    stripedRows
                                    responsiveLayout="scroll"
                                    class="dark:bg-gray-800"
                                >
                                    <Column field="name" header="Nombre" sortable>
                                        <template #body="slotProps">
                                            <div>
                                                <div class="font-semibold dark:text-white">{{ slotProps.data.name }}</div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                                    {{ slotProps.data.document_type }}: {{ slotProps.data.document_number }}
                                                </div>
                                            </div>
                                        </template>
                                    </Column>

                                    <Column field="type" header="Tipo" sortable>
                                        <template #body="slotProps">
                                            <Tag
                                                :value="slotProps.data.type === 'empresa' ? 'Empresa' : 'Persona'"
                                                :severity="getTypeSeverity(slotProps.data.type)"
                                            />
                                        </template>
                                    </Column>

                                    <Column field="email" header="Contacto" sortable>
                                        <template #body="slotProps">
                                            <div class="text-sm dark:text-gray-300">
                                                <div v-if="slotProps.data.email">
                                                    <i class="pi pi-envelope mr-2"></i>{{ slotProps.data.email }}
                                                </div>
                                                <div v-if="slotProps.data.phone">
                                                    <i class="pi pi-phone mr-2"></i>{{ slotProps.data.phone }}
                                                </div>
                                            </div>
                                        </template>
                                    </Column>

                                    <Column field="credit_days" header="Crédito" sortable>
                                        <template #body="slotProps">
                                            <span class="text-sm dark:text-gray-300">
                                                {{ slotProps.data.credit_days }} días
                                            </span>
                                        </template>
                                    </Column>

                                    <Column field="current_balance" header="Saldo" sortable>
                                        <template #body="slotProps">
                                            <span :class="slotProps.data.current_balance > 0 ? 'text-red-600 font-semibold' : 'text-gray-500 dark:text-gray-400'">
                                                {{ formatCurrency(slotProps.data.current_balance) }}
                                            </span>
                                        </template>
                                    </Column>

                                    <Column field="is_active" header="Estado" sortable>
                                        <template #body="slotProps">
                                            <Tag
                                                :value="slotProps.data.is_active ? 'Activo' : 'Inactivo'"
                                                :severity="getStatusSeverity(slotProps.data.is_active)"
                                            />
                                        </template>
                                    </Column>

                                    <Column header="Acciones">
                                        <template #body="slotProps">
                                            <div class="flex gap-2">
                                                <Link :href="route('suppliers.show', slotProps.data.id)">
                                                    <Button icon="pi pi-eye" severity="info" size="small" text />
                                                </Link>
                                                <Link :href="route('suppliers.edit', slotProps.data.id)">
                                                    <Button icon="pi pi-pencil" severity="warning" size="small" text />
                                                </Link>
                                                <Button
                                                    icon="pi pi-trash"
                                                    severity="danger"
                                                    size="small"
                                                    text
                                                    @click="deleteSupplier(slotProps.data)"
                                                />
                                            </div>
                                        </template>
                                    </Column>
                                </DataTable>
                            </TabPanel>

                            <TabPanel header="Órdenes de Compra">
                                <div class="text-center py-12">
                                    <i class="pi pi-shopping-cart text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 dark:text-gray-400 mb-4">Gestión de Órdenes de Compra</p>
                                    <Link :href="route('purchase-orders.index')">
                                        <Button label="Ver Órdenes de Compra" icon="pi pi-arrow-right" />
                                    </Link>
                                </div>
                            </TabPanel>

                            <TabPanel header="Recepciones">
                                <div class="text-center py-12">
                                    <i class="pi pi-inbox text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 dark:text-gray-400 mb-4">Gestión de Recepciones de Mercancía</p>
                                    <Link :href="route('receptions.index')">
                                        <Button label="Ver Recepciones" icon="pi pi-arrow-right" />
                                    </Link>
                                </div>
                            </TabPanel>

                            <TabPanel header="Gastos">
                                <div class="text-center py-12">
                                    <i class="pi pi-money-bill text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 dark:text-gray-400 mb-4">Gestión de Gastos Operativos</p>
                                    <Link :href="route('expenses.index')">
                                        <Button label="Ver Gastos" icon="pi pi-arrow-right" />
                                    </Link>
                                </div>
                            </TabPanel>

                            <TabPanel header="Cuentas por Pagar">
                                <div class="text-center py-12">
                                    <i class="pi pi-wallet text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 dark:text-gray-400 mb-4">Gestión de Cuentas por Pagar</p>
                                    <Link :href="route('accounts-payable.index')">
                                        <Button label="Ver Cuentas por Pagar" icon="pi pi-arrow-right" />
                                    </Link>
                                </div>
                            </TabPanel>
                        </TabView>
                    </template>
                </Card>
            </div>
        </div>

        <ConfirmDialog />
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.p-datatable .p-datatable-tbody > tr:nth-child(even)) {
    background-color: rgba(0, 0, 0, 0.02);
}

:deep(.dark .p-datatable .p-datatable-tbody > tr:nth-child(even)) {
    background-color: rgba(255, 255, 255, 0.02);
}

:deep(.p-datatable .p-datatable-thead > tr > th) {
    background-color: #f3f4f6;
    color: #374151;
    font-weight: 600;
}

:deep(.dark .p-datatable .p-datatable-thead > tr > th) {
    background-color: #1f2937;
    color: #e5e7eb;
}
</style>
