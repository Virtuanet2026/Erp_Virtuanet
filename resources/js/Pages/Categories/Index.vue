<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Card from 'primevue/card';
import Tag from 'primevue/tag';
import ConfirmDialog from 'primevue/confirmdialog';
import { useConfirm } from 'primevue/useconfirm';

const confirm = useConfirm();

const props = defineProps({
    categories: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');

const filterCategories = () => {
    router.get(route('categories.index'), {
        search: search.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const deleteCategory = (category) => {
    confirm.require({
        message: `¿Estás seguro de eliminar la categoría ${category.name}?`,
        header: 'Confirmar eliminación',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Sí, eliminar',
        rejectLabel: 'Cancelar',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('categories.destroy', category.id), {
                preserveScroll: true,
            });
        },
    });
};

const getStatusSeverity = (isActive) => {
    return isActive ? 'success' : 'danger';
};
</script>

<template>
    <Head title="Categorías" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Categorías de Productos
                </h2>
                <div class="flex gap-2">
                    <Link :href="route('products.index')">
                        <Button label="Ver Productos" icon="pi pi-box" severity="secondary" />
                    </Link>
                    <Link :href="route('categories.create')">
                        <Button label="Nueva Categoría" icon="pi pi-plus" />
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Filters -->
                <Card>
                    <template #content>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar</label>
                                <InputText
                                    v-model="search"
                                    placeholder="Nombre de categoría..."
                                    @input="filterCategories"
                                    class="w-full"
                                />
                            </div>
                            <div class="flex items-end">
                                <Button
                                    label="Limpiar"
                                    icon="pi pi-filter-slash"
                                    severity="secondary"
                                    @click="search = ''; filterCategories();"
                                    class="w-full"
                                />
                            </div>
                        </div>
                    </template>
                </Card>

                <!-- Table -->
                <Card>
                    <template #content>
                        <DataTable
                            :value="categories.data"
                            paginator
                            :rows="20"
                            :rowsPerPageOptions="[10, 20, 50]"
                            stripedRows
                            class="dark:bg-gray-800"
                        >
                            <Column field="name" header="Nombre" sortable>
                                <template #body="slotProps">
                                    <div>
                                        <div class="font-semibold dark:text-white">{{ slotProps.data.name }}</div>
                                        <div v-if="slotProps.data.description" class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ slotProps.data.description }}
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <Column field="parent.name" header="Categoría Padre" sortable>
                                <template #body="slotProps">
                                    <span class="dark:text-gray-300">
                                        {{ slotProps.data.parent?.name || '-' }}
                                    </span>
                                </template>
                            </Column>

                            <Column field="products_count" header="Productos" sortable>
                                <template #body="slotProps">
                                    <Tag :value="slotProps.data.products_count" severity="info" />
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
                                        <Link :href="route('categories.edit', slotProps.data.id)">
                                            <Button icon="pi pi-pencil" severity="warning" size="small" text />
                                        </Link>
                                        <Button
                                            icon="pi pi-trash"
                                            severity="danger"
                                            size="small"
                                            text
                                            @click="deleteCategory(slotProps.data)"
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
