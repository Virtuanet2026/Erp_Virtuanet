<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Tag from 'primevue/tag';
import Card from 'primevue/card';
import PrintPreviewModal from '@/Components/PrintPreviewModal.vue';

const props = defineProps({
    quotations: Object,
    filters: Object,
});

// Vista previa del PDF de una cotización
const printPreview = ref({ visible: false, url: null, title: '' });

const openPdfPreview = (quotation) => {
    printPreview.value = {
        visible: true,
        url: route('quotations.pdf', quotation.id),
        title: `Cotización ${quotation.quotation_number}`,
    };
};

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');

const statuses = [
    { label: 'Todos', value: '' },
    { label: 'Borrador', value: 'draft' },
    { label: 'Enviado', value: 'sent' },
    { label: 'Aceptado', value: 'accepted' },
    { label: 'Rechazado', value: 'rejected' },
    { label: 'Vencido', value: 'expired' },
    { label: 'Convertido', value: 'converted' },
];

const applyFilters = () => {
    router.get(route('quotations.index'), {
        search: search.value,
        status: status.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    search.value = '';
    status.value = '';
    applyFilters();
};

const getStatusSeverity = (status) => {
    const severities = {
        draft: 'secondary',
        sent: 'info',
        accepted: 'success',
        rejected: 'danger',
        expired: 'warning',
        converted: 'success',
    };
    return severities[status] || 'secondary';
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (value) => {
    return new Date(value).toLocaleDateString('es-PE');
};
</script>

<template>
    <Head title="Cotizaciones" />

    <AuthenticatedLayout>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="mb-6 flex justify-between items-center">
                    <h2 class="text-3xl font-bold text-gray-800">Cotizaciones</h2>
                    <Link :href="route('quotations.create')">
                        <Button label="Nueva Cotización" icon="pi pi-plus" />
                    </Link>
                </div>

                <!-- Filtros -->
                <Card class="mb-6">
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Número, cliente..."
                                    class="w-full"
                                    @keyup.enter="applyFilters"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                                <Dropdown
                                    v-model="status"
                                    :options="statuses"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Estado"
                                    class="w-full"
                                />
                            </div>
                            <div class="flex items-end gap-2">
                                <Button label="Filtrar" icon="pi pi-search" @click="applyFilters" class="flex-1" />
                                <Button label="Limpiar" icon="pi pi-times" @click="clearFilters" severity="secondary" outlined />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Tabla -->
                <Card>
                    <template #content>
                        <DataTable
                            :value="quotations.data"
                            :rows="15"
                            stripedRows
                            :paginator="false"
                            responsiveLayout="scroll"
                        >
                            <Column field="quotation_number" header="Número" sortable>
                                <template #body="slotProps">
                                    <Link
                                        :href="route('quotations.show', slotProps.data.id)"
                                        class="text-blue-600 hover:underline font-medium"
                                    >
                                        {{ slotProps.data.quotation_number }}
                                    </Link>
                                </template>
                            </Column>
                            <Column field="customer.name" header="Cliente" sortable />
                            <Column field="quotation_date" header="Fecha" sortable>
                                <template #body="slotProps">
                                    {{ formatDate(slotProps.data.quotation_date) }}
                                </template>
                            </Column>
                            <Column field="valid_until" header="Válido Hasta" sortable>
                                <template #body="slotProps">
                                    {{ formatDate(slotProps.data.valid_until) }}
                                </template>
                            </Column>
                            <Column field="total" header="Total" sortable>
                                <template #body="slotProps">
                                    <span class="font-semibold">{{ formatCurrency(slotProps.data.total) }}</span>
                                </template>
                            </Column>
                            <Column field="status" header="Estado" sortable>
                                <template #body="slotProps">
                                    <Tag
                                        :value="slotProps.data.status === 'draft' ? 'Borrador' : slotProps.data.status === 'sent' ? 'Enviado' : slotProps.data.status === 'accepted' ? 'Aceptado' : slotProps.data.status === 'rejected' ? 'Rechazado' : slotProps.data.status === 'expired' ? 'Vencido' : 'Convertido'"
                                        :severity="getStatusSeverity(slotProps.data.status)"
                                    />
                                </template>
                            </Column>
                            <Column header="Acciones">
                                <template #body="slotProps">
                                    <div class="flex gap-2">
                                        <Link :href="route('quotations.show', slotProps.data.id)">
                                            <Button icon="pi pi-eye" severity="info" text rounded />
                                        </Link>
                                        <Button
                                            icon="pi pi-file-pdf"
                                            severity="danger"
                                            text
                                            rounded
                                            v-tooltip.top="'Ver PDF'"
                                            @click="openPdfPreview(slotProps.data)"
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>

                        <!-- Paginación -->
                        <div class="flex justify-between items-center mt-4" v-if="quotations.links.length > 3">
                            <div class="text-sm text-gray-600">
                                Mostrando {{ quotations.from }} - {{ quotations.to }} de {{ quotations.total }} resultados
                            </div>
                            <div class="flex gap-1">
                                <template v-for="(link, index) in quotations.links" :key="index">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        :class="[
                                            'px-3 py-2 text-sm rounded',
                                            link.active
                                                ? 'bg-blue-600 text-white'
                                                : 'bg-white text-gray-700 hover:bg-gray-100'
                                        ]"
                                        v-html="link.label"
                                    />
                                </template>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
        <!-- Vista previa del PDF -->
        <PrintPreviewModal
            v-model:visible="printPreview.visible"
            mode="pdf"
            :url="printPreview.url"
            :title="printPreview.title"
        />
    </AuthenticatedLayout>
</template>
