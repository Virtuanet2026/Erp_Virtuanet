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
        <div class="bg-white dark:bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white leading-tight">
                    Gestión de Usuarios
                </h2>
                <Link :href="route('users.create')">
                    <Button label="Nuevo Usuario" icon="pi pi-plus" severity="success" raised />
                </Link>
            </div>
        </div>

        <div class="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <Card v-for="(stat, index) in [
                        { label: 'Total Usuarios', val: users.total, color: 'text-blue-600 dark:text-blue-400', icon: 'pi-users', bg: 'bg-blue-50 dark:bg-blue-900/20' },
                        { label: 'Usuarios Activos', val: users.data.filter(u => u.is_active).length, color: 'text-green-600 dark:text-green-400', icon: 'pi-check-circle', bg: 'bg-green-50 dark:bg-green-900/20' },
                        { label: 'Administradores', val: users.data.filter(u => u.roles.some(r => r.name.includes('Admin'))).length, color: 'text-purple-600 dark:text-purple-400', icon: 'pi-shield', bg: 'bg-purple-50 dark:bg-purple-900/20' }
                    ]" :key="index" class="border dark:border-gray-700 shadow-sm bg-white dark:bg-gray-800/50">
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

                <Card class="border dark:border-gray-700 shadow-sm mb-6">
                    <template #content>
                        <div class="max-w-md">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar Usuario</label>
                            <div class="p-inputgroup">
                                <InputText 
                                    v-model="search" 
                                    placeholder="Nombre, email o teléfono..." 
                                    @keyup.enter="searchUsers"
                                    :disabled="isLoading"
                                    class="w-full font-normal"
                                />
                                <Button 
                                    icon="pi pi-search" 
                                    @click="searchUsers" 
                                    :loading="isLoading"
                                    severity="primary"
                                ></Button>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card class="border dark:border-gray-700 shadow-sm overflow-hidden">
                    <template #content>
                        <div v-if="isLoading">
                            <SkeletonLoader :rows="users.per_page || 5" :columns="6" />
                        </div>

                        <div v-else>
                            <DataTable 
                                :value="users.data" 
                                stripedRows
                                :paginator="false" 
                                responsiveLayout="scroll"
                                class="p-datatable-sm"
                            >
                                <Column field="id" header="ID" sortable style="width: 5%" class="dark:text-gray-400"></Column>
                                
                                <Column field="name" header="Nombre" sortable>
                                    <template #body="slotProps">
                                        <div class="flex items-center gap-3">
                                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/40 border dark:border-blue-800">
                                                <i class="pi pi-user text-blue-600 dark:text-blue-400"></i>
                                            </div>
                                            <div>
                                                <div class="font-semibold dark:text-gray-200">{{ slotProps.data.name }}</div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ slotProps.data.email }}</div>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <Column field="phone" header="Teléfono">
                                    <template #body="slotProps">
                                        <span class="text-sm dark:text-gray-300">{{ slotProps.data.phone || 'N/A' }}</span>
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
                                            :severity="slotProps.data.is_active ? 'success' : 'danger'"
                                        />
                                    </template>
                                </Column>

                                <Column header="Acciones" style="width: 15%">
                                    <template #body="slotProps">
                                        <div class="flex gap-1">
                                            <Link :href="route('users.show', slotProps.data.id)">
                                                <Button icon="pi pi-eye" severity="info" text rounded />
                                            </Link>
                                            <Link :href="route('users.edit', slotProps.data.id)">
                                                <Button icon="pi pi-pencil" severity="warning" text rounded />
                                            </Link>
                                            <Button 
                                                icon="pi pi-trash" 
                                                severity="danger" 
                                                text rounded
                                                @click="deleteUser(slotProps.data)"
                                            />
                                        </div>
                                    </template>
                                </Column>
                            </DataTable>

                            <div v-if="users.last_page > 1" class="mt-4 flex justify-between items-center p-4 border-t dark:border-gray-700">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    Mostrando {{ users.from }} a {{ users.to }} de {{ users.total }} usuarios
                                </div>
                                <div class="flex gap-1">
                                    <template v-for="(link, index) in users.links" :key="index">
                                        <Link 
                                            v-if="link.url"
                                            :href="link.url"
                                            :class="[
                                                'px-3 py-2 rounded-md text-sm transition-colors',
                                                link.active 
                                                    ? 'bg-blue-600 text-white shadow-sm' 
                                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 border dark:border-gray-600'
                                            ]"
                                            v-html="link.label"
                                        ></Link>
                                    </template>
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