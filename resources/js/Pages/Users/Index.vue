<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Card from 'primevue/card';
import Tag from 'primevue/tag';
import ConfirmDialog from 'primevue/confirmdialog';
import { useConfirm } from "primevue/useconfirm";
import { useToast } from "primevue/usetoast";
import SkeletonLoader from '@/Components/SkeletonLoader.vue';

// Estado de carga local
const isLoading = ref(false);

// Escuchamos los eventos de Inertia para activar/desactivar el esqueleto
router.on('start', () => (isLoading.value = true));
router.on('finish', () => (isLoading.value = false));

const props = defineProps({
    users: Object,
    filters: Object,
});

const confirm = useConfirm();
const toast = useToast();
const search = ref(props.filters.search || '');

const searchUsers = () => {
    router.get(route('users.index'), { search: search.value }, {
        preserveState: true,
        replace: true,
    });
};

const deleteUser = (user) => {
    confirm.require({
        message: `¿Estás seguro de eliminar al usuario ${user.name}?`,
        header: 'Confirmar Eliminación',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('users.destroy', user.id), {
                onSuccess: () => {
                    toast.add({ 
                        severity: 'success', 
                        summary: 'Éxito', 
                        detail: 'Usuario eliminado correctamente', 
                        life: 3000 
                    });
                },
            });
        },
    });
};

const getSeverity = (isActive) => {
    return isActive ? 'success' : 'danger';
};
</script>

<template>
    <Head title="Usuarios" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Gestión de Usuarios
                </h2>
                <Link :href="route('users.create')">
                    <Button label="Nuevo Usuario" icon="pi pi-plus" ></Button>
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <Card>
                    <template #content>
                        <div class="mb-4">
                            <div class="p-inputgroup">
                                <InputText 
                                    v-model="search" 
                                    placeholder="Buscar usuarios..." 
                                    @keyup.enter="searchUsers"
                                    :disabled="isLoading"
                                />
                                <Button 
                                    icon="pi pi-search" 
                                    @click="searchUsers" 
                                    :loading="isLoading"
                                ></Button>
                            </div>
                        </div>

                        <div v-if="isLoading">
                            <SkeletonLoader :rows="users.per_page || 5" :columns="6" />
                        </div>

                        <div v-else>
                            <DataTable 
                                :value="users.data" 
                                stripedRows
                                responsiveLayout="scroll"
                                :paginator="false" 
                            >
                                <Column field="id" header="ID" sortable style="width: 5%"></Column>
                                <Column field="name" header="Nombre" sortable>
                                    <template #body="slotProps">
                                        <div class="flex items-center gap-3">
                                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900">
                                                <i class="pi pi-user text-blue-600 dark:text-blue-300"></i>
                                            </div>
                                            <div>
                                                <div class="font-semibold">{{ slotProps.data.name }}</div>
                                                <div class="text-sm text-gray-500">{{ slotProps.data.email }}</div>
                                            </div>
                                        </div>
                                    </template>
                                </Column>
                                <Column field="phone" header="Teléfono">
                                    <template #body="slotProps">
                                        {{ slotProps.data.phone || 'N/A' }}
                                    </template>
                                </Column>
                                <Column field="roles" header="Rol">
                                    <template #body="slotProps">
                                        <Tag 
                                            v-for="role in slotProps.data.roles" 
                                            :key="role.id"
                                            :value="role.name"
                                            severity="info"
                                            class="mr-1"
                                        />
                                    </template>
                                </Column>
                                <Column field="is_active" header="Estado" sortable>
                                    <template #body="slotProps">
                                        <Tag 
                                            :value="slotProps.data.is_active ? 'Activo' : 'Inactivo'"
                                            :severity="getSeverity(slotProps.data.is_active)"
                                        />
                                    </template>
                                </Column>
                                <Column header="Acciones" style="width: 15%">
                                    <template #body="slotProps">
                                        <div class="flex gap-2">
                                            <Link :href="route('users.show', slotProps.data.id)">
                                                <Button icon="pi pi-eye" severity="info" size="small" text rounded />
                                            </Link>
                                            <Link :href="route('users.edit', slotProps.data.id)">
                                                <Button icon="pi pi-pencil" severity="warning" size="small" text rounded />
                                            </Link>
                                            <Button 
                                                icon="pi pi-trash" 
                                                severity="danger" 
                                                size="small" 
                                                text rounded
                                                @click="deleteUser(slotProps.data)"
                                            ></Button>
                                        </div>
                                    </template>
                                </Column>
                            </DataTable>

                            <div v-if="users.last_page > 1" class="mt-4 flex justify-between items-center">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    Mostrando {{ users.from }} a {{ users.to }} de {{ users.total }} usuarios
                                </div>
                                <div class="flex gap-2">
                                    <Link 
                                        v-for="link in users.links" 
                                        :key="link.label"
                                        :href="link.url"
                                        :class="[
                                            'px-3 py-2 rounded-md text-sm',
                                            link.active 
                                                ? 'bg-blue-600 text-white' 
                                                : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600',
                                            !link.url && 'opacity-50 cursor-not-allowed'
                                        ]"
                                        :disabled="!link.url"
                                        v-html="link.label"
                                    ></Link>
                                </div>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>

        <ConfirmDialog />
    </AuthenticatedLayout>
</template>