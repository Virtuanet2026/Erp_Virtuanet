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
import SkeletonLoader from '@/Components/SkeletonLoader.vue';

// Estado de carga local
const isLoading = ref(false);

// El "motor" que activa/desactiva el Skeleton
router.on('start', () => (isLoading.value = true));
router.on('finish', () => (isLoading.value = false));

const confirm = useConfirm();

const props = defineProps({
    customers: Object,
    filters: Object,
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

const filterCustomers = () => {
    router.get(route('customers.index'), {
        search: search.value,
        type: type.value,
        is_active: isActive.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const deleteCustomer = (customer) => {
    confirm.require({
        message: `¿Estás seguro de eliminar a ${customer.name}?`,
        header: 'Confirmar eliminación',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Sí, eliminar',
        rejectLabel: 'Cancelar',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('customers.destroy', customer.id), {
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

// Stats
const stats = computed(() => {
    const data = props.customers.data || [];
    return {
        total: props.customers.total || 0,
        active: data.filter(c => c.is_active).length,
        withDebt: data.filter(c => c.current_balance > 0).length,
        totalDebt: data.reduce((sum, c) => sum + parseFloat(c.current_balance || 0), 0),
    };
});
</script>

<template>
    <Head title="Clientes" ></Head>

    <AuthenticatedLayout>
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Gestión de Clientes
                </h2>
                <Link :href="route('customers.create')">
                    <Button label="Nuevo Cliente" icon="pi pi-plus" severity="success" raised :disabled="isLoading" />
                </Link>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card v-for="(stat, index) in [
                        { label: 'Total Clientes', val: stats.total, color: 'text-blue-600 dark:text-blue-400', icon: 'pi-users', bg: 'bg-blue-50 dark:bg-blue-900/20' },
                        { label: 'Activos', val: stats.active, color: 'text-green-600 dark:text-green-400', icon: 'pi-check-circle', bg: 'bg-green-50 dark:bg-green-900/20' },
                        { label: 'Con Deuda', val: stats.withDebt, color: 'text-orange-600 dark:text-orange-400', icon: 'pi-exclamation-circle', bg: 'bg-orange-50 dark:bg-orange-900/20' },
                        { label: 'Deuda Total', val: formatCurrency(stats.totalDebt), color: 'text-purple-600 dark:text-purple-400', icon: 'pi-dollar', bg: 'bg-purple-50 dark:bg-purple-900/20' }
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

                <Card class="border dark:border-gray-700 shadow-sm">
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Nombre, documento, email..."
                                    @input="filterCustomers"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo</label>
                                <Dropdown
                                    v-model="type"
                                    :options="typeOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    @change="filterCustomers"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Estado</label>
                                <Dropdown
                                    v-model="isActive"
                                    :options="statusOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    @change="filterCustomers"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                            <div class="flex items-end">
                                <Button
                                    label="Limpiar Filtros"
                                    icon="pi pi-filter-slash"
                                    severity="secondary"
                                    outlined
                                    @click="search = ''; type = ''; isActive = ''; filterCustomers();"
                                    class="w-full"
                                    :disabled="isLoading"
                                />
                            </div>
                        </div>
                    </template>
                </Card>

                <Card class="border dark:border-gray-700 shadow-sm overflow-hidden">
                    <template #content>
                        <div v-if="isLoading">
                            <SkeletonLoader :rows="10" :columns="6" />
                        </div>

                        <DataTable
                            v-else
                            :value="customers.data"
                            paginator
                            :rows="20"
                            :rowsPerPageOptions="[10, 20, 50]"
                            stripedRows
                            responsiveLayout="scroll"
                            class="p-datatable-sm"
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

                            <Column field="type" header="Tipo" sortable>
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

                            <Column field="current_balance" header="Saldo" sortable>
                                <template #body="slotProps">
                                    <span :class="slotProps.data.current_balance > 0 ? 'text-red-600 dark:text-red-400 font-bold text-lg' : 'text-gray-500 dark:text-gray-400'">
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
                                    <div class="flex gap-1">
                                        <Link :href="route('customers.show', slotProps.data.id)">
                                            <Button icon="pi pi-eye" severity="info" text rounded />
                                        </Link>
                                        <Link :href="route('customers.edit', slotProps.data.id)">
                                            <Button icon="pi pi-pencil" severity="warning" text rounded />
                                        </Link>
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            @click="deleteCustomer(slotProps.data)"
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>
        </div>

        <ConfirmDialog />
    </AuthenticatedLayout>
</template>