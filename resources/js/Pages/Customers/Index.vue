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
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Gestión de Clientes
                </h2>
                <Link :href="route('customers.create')">
                    <Button label="Nuevo Cliente" icon="pi pi-plus" :disabled="isLoading" ></Button>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <Card class="bg-gradient-to-br from-blue-500 to-blue-600 text-white">
                        <template #content>
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="text-sm opacity-90">Total Clientes</div>
                                    <div class="text-3xl font-bold mt-2">{{ stats.total }}</div>
                                </div>
                                <i class="pi pi-users text-4xl opacity-30"></i>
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
                                    <div class="text-3xl font-bold mt-2">{{ stats.withDebt }}</div>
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
                                    <div class="text-2xl font-bold mt-2">{{ formatCurrency(stats.totalDebt) }}</div>
                                </div>
                                <i class="pi pi-dollar text-4xl opacity-30"></i>
                            </div>
                        </template>
                    </Card>
                </div>

                <Card>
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
                                    label="Limpiar"
                                    icon="pi pi-filter-slash"
                                    severity="secondary"
                                    @click="search = ''; type = ''; isActive = ''; filterCustomers();"
                                    class="w-full"
                                    :disabled="isLoading"
                                ></Button>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card>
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
                                        <Link :href="route('customers.show', slotProps.data.id)">
                                            <Button icon="pi pi-eye" severity="info" size="small" text ></Button>
                                        </Link>
                                        <Link :href="route('customers.edit', slotProps.data.id)">
                                            <Button icon="pi pi-pencil" severity="warning" size="small" text ></Button>
                                        </Link>
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            size="small"
                                            text
                                            @click="deleteCustomer(slotProps.data)"
                                        ></Button>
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
