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
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Módulo de Compras
                </h2>
                <Link :href="route('suppliers.create')">
                    <Button label="Nuevo Proveedor" icon="pi pi-plus" severity="success" raised />
                </Link>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card v-for="(stat, index) in [
                        { label: 'Total Proveedores', val: stats.total, color: 'text-blue-600 dark:text-blue-400', icon: 'pi-building', bg: 'bg-blue-50 dark:bg-blue-900/20' },
                        { label: 'Activos', val: stats.active, color: 'text-green-600 dark:text-green-400', icon: 'pi-check-circle', bg: 'bg-green-50 dark:bg-green-900/20' },
                        { label: 'Con Deuda', val: stats.with_debt, color: 'text-orange-600 dark:text-orange-400', icon: 'pi-exclamation-circle', bg: 'bg-orange-50 dark:bg-orange-900/20' },
                        { label: 'Deuda Total', val: formatCurrency(stats.total_debt), color: 'text-purple-600 dark:text-purple-400', icon: 'pi-dollar', bg: 'bg-purple-50 dark:bg-purple-900/20' }
                    ]" :key="index" class="border dark:border-gray-700 shadow-sm bg-white dark:bg-gray-800/50 transition-all hover:shadow-md">
                        <template #content>
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="text-gray-500 dark:text-gray-400 text-sm font-medium mb-1">{{ stat.label }}</div>
                                    <div :class="['text-3xl font-bold', stat.color]">
                                        {{ stat.val }}
                                    </div>
                                </div>
                                <div :class="['p-3 rounded-xl', stat.bg, stat.color]">
                                    <i :class="['pi text-2xl', stat.icon]"></i>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <Card class="border dark:border-gray-700 shadow-sm overflow-hidden bg-white dark:bg-gray-800/40">
                    <template #content>
                        <TabView class="custom-tabs">
                            <TabPanel header="Proveedores">
                                <div class="mb-6 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border dark:border-gray-700">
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
                                                label="Limpiar Filtros"
                                                icon="pi pi-filter-slash"
                                                severity="secondary"
                                                outlined
                                                @click="search = ''; type = ''; isActive = ''; filterSuppliers();"
                                                class="w-full"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <DataTable
                                    :value="suppliers.data"
                                    paginator
                                    :rows="20"
                                    :rowsPerPageOptions="[10, 20, 50]"
                                    stripedRows
                                    class="p-datatable-sm"
                                    responsiveLayout="scroll"
                                >
                                    <Column field="name" header="Nombre" sortable>
                                        <template #body="slotProps">
                                            <div>
                                                <div class="font-semibold dark:text-white">{{ slotProps.data.name }}</div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400 uppercase">
                                                    {{ slotProps.data.document_type }}: {{ slotProps.data.document_number }}
                                                </div>
                                            </div>
                                        </template>
                                    </Column>

                                    <Column field="type" header="Tipo">
                                        <template #body="slotProps">
                                            <Tag
                                                :value="slotProps.data.type === 'empresa' ? 'Empresa' : 'Persona'"
                                                :severity="getTypeSeverity(slotProps.data.type)"
                                            />
                                        </template>
                                    </Column>

                                    <Column field="email" header="Contacto">
                                        <template #body="slotProps">
                                            <div class="text-sm dark:text-gray-300 space-y-1">
                                                <div v-if="slotProps.data.email" class="flex items-center gap-2">
                                                    <i class="pi pi-envelope text-blue-500 text-xs"></i>{{ slotProps.data.email }}
                                                </div>
                                                <div v-if="slotProps.data.phone" class="flex items-center gap-2">
                                                    <i class="pi pi-phone text-green-500 text-xs"></i>{{ slotProps.data.phone }}
                                                </div>
                                            </div>
                                        </template>
                                    </Column>

                                    <Column field="credit_days" header="Crédito">
                                        <template #body="slotProps">
                                            <span class="dark:text-gray-300">{{ slotProps.data.credit_days }} días</span>
                                        </template>
                                    </Column>

                                    <Column field="current_balance" header="Saldo" sortable>
                                        <template #body="slotProps">
                                            <span :class="slotProps.data.current_balance > 0 ? 'text-red-600 dark:text-red-400 font-bold' : 'text-gray-500 dark:text-gray-400'">
                                                {{ formatCurrency(slotProps.data.current_balance) }}
                                            </span>
                                        </template>
                                    </Column>

                                    <Column field="is_active" header="Estado">
                                        <template #body="slotProps">
                                            <Tag
                                                :value="slotProps.data.is_active ? 'Activo' : 'Inactivo'"
                                                :severity="getStatusSeverity(slotProps.data.is_active)"
                                            />
                                        </template>
                                    </Column>

                                    <Column header="Acciones">
                                        <template #body="slotProps">
                                            <div class="flex gap-1">
                                                <Link :href="route('suppliers.show', slotProps.data.id)">
                                                    <Button icon="pi pi-eye" severity="info" text rounded />
                                                </Link>
                                                <Link :href="route('suppliers.edit', slotProps.data.id)">
                                                    <Button icon="pi pi-pencil" severity="warning" text rounded />
                                                </Link>
                                                <Button icon="pi pi-trash" severity="danger" text rounded @click="deleteSupplier(slotProps.data)" />
                                            </div>
                                        </template>
                                    </Column>
                                </DataTable>
                            </TabPanel>

                            <TabPanel header="Órdenes de Compra">
                                <div class="text-center py-20 bg-gray-50 dark:bg-gray-800/20 rounded-xl border-2 border-dashed dark:border-gray-700">
                                    <i class="pi pi-shopping-cart text-6xl text-gray-300 dark:text-gray-600 mb-4 block"></i>
                                    <p class="text-gray-500 dark:text-gray-400 mb-6">Gestión de Órdenes de Compra</p>
                                    <Link :href="route('purchase-orders.index')">
                                        <Button label="Ver Órdenes de Compra" icon="pi pi-arrow-right" raised />
                                    </Link>
                                </div>
                            </TabPanel>

                            <TabPanel header="Otros (Recepciones, Gastos, Cuentas)">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div v-for="link in [
                                        { label: 'Recepciones', route: 'receptions.index', icon: 'pi-inbox' },
                                        { label: 'Gastos', route: 'expenses.index', icon: 'pi-money-bill' },
                                        { label: 'Cuentas x Pagar', route: 'accounts-payable.index', icon: 'pi-wallet' }
                                    ]" :key="link.label" class="p-6 text-center border dark:border-gray-700 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                        <i :class="['pi text-3xl mb-3 text-blue-500', link.icon]"></i>
                                        <p class="text-sm font-medium dark:text-white mb-4">{{ link.label }}</p>
                                        <Link :href="route(link.route)">
                                            <Button label="Acceder" size="small" text />
                                        </Link>
                                    </div>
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