<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import Timeline from 'primevue/timeline';
import Textarea from 'primevue/textarea';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    customer: Object,
});

const noteContent = ref('');
const submittingNote = ref(false);

const formatCurrency = (value) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('es-PE', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const addNote = () => {
    if (!noteContent.value.trim()) return;

    submittingNote.value = true;
    router.post(route('customers.notes.store', props.customer.id), {
        content: noteContent.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            noteContent.value = '';
            submittingNote.value = false;
        },
        onError: () => {
            submittingNote.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Cliente: ${customer.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ customer.name }}
                </h2>
                <div class="flex gap-2">
                    <Link :href="route('customers.edit', customer.id)">
                        <Button label="Editar" icon="pi pi-pencil" severity="warning" />
                    </Link>
                    <Link :href="route('customers.index')">
                        <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Información General -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información General</h3>
                        </template>
                        <template #content>
                            <div class="space-y-4">
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Tipo</div>
                                    <Tag
                                        :value="customer.type === 'empresa' ? 'Empresa' : 'Persona'"
                                        :severity="customer.type === 'empresa' ? 'info' : 'secondary'"
                                    />
                                </div>
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Documento</div>
                                    <div class="font-semibold dark:text-white">
                                        {{ customer.document_type }}: {{ customer.document_number }}
                                    </div>
                                </div>
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Estado</div>
                                    <Tag
                                        :value="customer.is_active ? 'Activo' : 'Inactivo'"
                                        :severity="customer.is_active ? 'success' : 'danger'"
                                    />
                                </div>
                            </div>
                        </template>
                    </Card>

                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Contacto</h3>
                        </template>
                        <template #content>
                            <div class="space-y-3">
                                <div v-if="customer.email">
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Email</div>
                                    <div class="dark:text-white">
                                        <i class="pi pi-envelope mr-2"></i>{{ customer.email }}
                                    </div>
                                </div>
                                <div v-if="customer.phone">
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Teléfono</div>
                                    <div class="dark:text-white">
                                        <i class="pi pi-phone mr-2"></i>{{ customer.phone }}
                                    </div>
                                </div>
                                <div v-if="customer.mobile">
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Celular</div>
                                    <div class="dark:text-white">
                                        <i class="pi pi-mobile mr-2"></i>{{ customer.mobile }}
                                    </div>
                                </div>
                                <div v-if="customer.address">
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Dirección</div>
                                    <div class="dark:text-white">{{ customer.address }}</div>
                                    <div class="text-sm dark:text-gray-400">
                                        {{ customer.city }}, {{ customer.state }}, {{ customer.country }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información Financiera</h3>
                        </template>
                        <template #content>
                            <div class="space-y-4">
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Límite de Crédito</div>
                                    <div class="text-xl font-bold text-blue-600 dark:text-blue-400">
                                        {{ formatCurrency(customer.credit_limit) }}
                                    </div>
                                </div>
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Saldo Actual</div>
                                    <div class="text-2xl font-bold" :class="customer.current_balance > 0 ? 'text-red-600' : 'text-green-600'">
                                        {{ formatCurrency(customer.current_balance) }}
                                    </div>
                                </div>
                                <div v-if="customer.credit_limit > 0">
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Crédito Disponible</div>
                                    <div class="text-lg font-semibold text-green-600 dark:text-green-400">
                                        {{ formatCurrency(customer.credit_limit - customer.current_balance) }}
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- Notas -->
                <Card>
                    <template #title>
                        <h3 class="text-lg font-semibold dark:text-white">Notas</h3>
                    </template>
                    <template #content>
                        <div class="space-y-4">
                            <!-- Agregar nueva nota -->
                            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg">
                                <Textarea
                                    v-model="noteContent"
                                    rows="3"
                                    placeholder="Agregar una nota..."
                                    class="w-full mb-2"
                                />
                                <Button
                                    label="Agregar Nota"
                                    icon="pi pi-plus"
                                    size="small"
                                    :loading="submittingNote"
                                    @click="addNote"
                                />
                            </div>

                            <!-- Timeline de notas -->
                            <Timeline v-if="customer.notes && customer.notes.length > 0" :value="customer.notes" class="customized-timeline">
                                <template #marker="slotProps">
                                    <span class="flex w-8 h-8 items-center justify-center text-white rounded-full bg-blue-500 shadow">
                                        <i class="pi pi-comment"></i>
                                    </span>
                                </template>
                                <template #content="slotProps">
                                    <Card>
                                        <template #content>
                                            <div class="dark:text-white">{{ slotProps.item.content }}</div>
                                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                                                {{ formatDate(slotProps.item.created_at) }}
                                            </div>
                                        </template>
                                    </Card>
                                </template>
                            </Timeline>
                            <div v-else class="text-center text-gray-500 dark:text-gray-400 py-4">
                                No hay notas registradas
                            </div>
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.customized-timeline .p-timeline-event-opposite) {
    flex: 0;
}
</style>
