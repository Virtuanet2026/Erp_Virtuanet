<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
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
        <div class="customer-view">
            <div class="page-shell">
                <section class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="customer-eyebrow eyebrow">Gestión comercial</p>
                        <h1 class="customer-page-title page-title mt-1">Gestión de clientes</h1>
                        <p class="customer-description page-description">
                            Administra los datos, saldos y estado comercial de tus clientes.
                        </p>
                    </div>

                    <Link
                        :href="route('customers.create')"
                        class="customer-new-link btn-primary shrink-0 px-5 py-3"
                        :class="{ 'pointer-events-none opacity-50': isLoading }"
                    >
                        <i class="pi pi-plus" />
                        Nuevo cliente
                    </Link>
                </section>

                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="customer-stat customer-panel p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="customer-stat-label stat-label">Total clientes</p>
                                <p class="customer-stat-value stat-value mt-3">{{ stats.total }}</p>
                            </div>
                            <span class="customer-stat-icon customer-stat-total"><i class="pi pi-users"></i></span>
                        </div>
                    </article>

                    <article class="customer-stat customer-panel p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="customer-stat-label stat-label">Activos</p>
                                <p class="customer-stat-value stat-value mt-3">{{ stats.active }}</p>
                            </div>
                            <span class="customer-stat-icon customer-stat-active"><i class="pi pi-check-circle"></i></span>
                        </div>
                    </article>

                    <article class="customer-stat customer-panel p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="customer-stat-label stat-label">Con deuda</p>
                                <p class="customer-stat-value stat-value mt-3">{{ stats.withDebt }}</p>
                            </div>
                            <span class="customer-stat-icon customer-stat-debt"><i class="pi pi-exclamation-circle"></i></span>
                        </div>
                    </article>

                    <article class="customer-stat customer-panel p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="customer-stat-label stat-label">Deuda total</p>
                                <p class="customer-stat-value stat-value mt-3">{{ formatCurrency(stats.totalDebt) }}</p>
                            </div>
                            <span class="customer-stat-icon customer-stat-balance"><i class="pi pi-dollar"></i></span>
                        </div>
                    </article>
                </section>

                <section class="customer-panel customer-filters p-5">
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(190px,.7fr)_minmax(190px,.7fr)_auto] lg:items-end">
                        <div>
                            <label for="customer-search" class="customer-label field-label">Buscar cliente</label>
                            <InputText
                                id="customer-search"
                                v-model="search"
                                placeholder="Nombre, RUT o documento..."
                                @input="filterCustomers"
                                class="w-full"
                                :disabled="isLoading"
                            />
                        </div>
                        <div>
                            <label for="customer-type" class="customer-label field-label">Tipo</label>
                            <Dropdown
                                id="customer-type"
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
                            <label for="customer-status" class="customer-label field-label">Estado</label>
                            <Dropdown
                                id="customer-status"
                                v-model="isActive"
                                :options="statusOptions"
                                optionLabel="label"
                                optionValue="value"
                                @change="filterCustomers"
                                class="w-full"
                                :disabled="isLoading"
                            />
                        </div>
                        <Button
                            label="Limpiar"
                            icon="pi pi-filter-slash"
                            severity="secondary"
                            @click="search = ''; type = ''; isActive = ''; filterCustomers();"
                            class="w-full lg:w-auto"
                            :disabled="isLoading"
                        ></Button>
                    </div>
                </section>

                <section class="customer-panel customer-table-panel overflow-hidden">
                    <div v-if="isLoading" class="p-5">
                        <SkeletonLoader :rows="10" :columns="6" />
                    </div>

                        <DataTable
                            v-else
                            :value="customers.data"
                            paginator
                            :rows="20"
                            :rowsPerPageOptions="[10, 20, 50]"
                            stripedRows
                        >
                            <Column field="name" header="Nombre" sortable>
                                <template #body="slotProps">
                                    <div>
                                        <div class="customer-name font-semibold">{{ slotProps.data.name }}</div>
                                        <div class="customer-document text-sm">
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
                                    <div class="customer-contact text-sm">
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
                </section>
            </div>
        </div>

        <ConfirmDialog />
    </AuthenticatedLayout>
</template>

<style scoped>
.customer-view {
    min-height: calc(100vh - 4.5rem);
    background:
        radial-gradient(circle at 90% 8%, rgba(216, 90, 48, 0.1), transparent 28rem),
        radial-gradient(circle at 5% 0%, rgba(13, 61, 46, 0.06), transparent 24rem),
        #f1e8d9;
}

.customer-panel {
    border-radius: 1rem;
    border: 1px solid #ddd2bd;
    background: #fffdf9;
    box-shadow: 0 12px 28px -24px rgba(67, 48, 25, 0.55);
}

.customer-eyebrow {
    color: #b94a26;
}

.customer-page-title,
.customer-name,
.customer-stat-value {
    color: #0d3d2e;
}

.customer-description,
.customer-stat-label,
.customer-document {
    color: #6b6a63;
}

.customer-new-link {
    border-color: #d85a30;
    background: #d85a30;
    color: #fbf8f1;
}

.customer-new-link:hover {
    border-color: #b94a26;
    background: #b94a26;
}

.customer-stat-icon {
    display: grid;
    width: 3rem;
    height: 3rem;
    place-items: center;
    border-radius: 0.75rem;
    font-size: 1.25rem;
}

.customer-stat-total,
.customer-stat-active {
    background: #eaf3de;
    color: #3b6d11;
}

.customer-stat-debt {
    background: #faece7;
    color: #993c1d;
}

.customer-stat-balance {
    background: #faeeda;
    color: #854f0b;
}

.customer-label,
.customer-contact {
    color: #4f4c43;
}

:deep(.customer-filters .p-inputtext),
:deep(.customer-filters .p-select) {
    border-color: #d8cdb8;
    background: #fbf8f1;
    color: #26251f;
}

:deep(.customer-filters .p-inputtext:focus),
:deep(.customer-filters .p-select.p-focus) {
    border-color: #d85a30;
    box-shadow: 0 0 0 1px #d85a30;
}

:deep(.customer-filters .p-button-secondary) {
    border-color: #d8cdb8;
    background: #fffdf9;
    color: #0d3d2e;
}

:deep(.customer-table-panel .p-datatable) {
    border-radius: 0;
}

:deep(.customer-table-panel .p-datatable-thead > tr > th) {
    border-color: #e5dfd0;
    background: #f6f0e5;
    color: #6b6a63;
    font-weight: 700;
    padding: 1rem 1.25rem;
}

:deep(.customer-table-panel .p-datatable-tbody > tr) {
    background: #fffdf9;
    color: #26251f;
}

:deep(.customer-table-panel .p-datatable-tbody > tr:nth-child(even)) {
    background: #fbf8f1;
}

:deep(.customer-table-panel .p-datatable-tbody > tr > td),
:deep(.customer-table-panel .p-paginator) {
    border-color: #eee8da;
}

:deep(.customer-table-panel .p-datatable-tbody > tr > td) {
    padding: 1.25rem;
}

:deep(.customer-table-panel .p-paginator) {
    background: #fffdf9;
    color: #6b6a63;
}

</style>
