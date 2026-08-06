<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Textarea from 'primevue/textarea';
import InputNumber from 'primevue/inputnumber';
import Checkbox from 'primevue/checkbox';
import Button from 'primevue/button';
import FormField from '@/Components/FormField.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';

const form = useForm({
    name: '',
    type: 'persona',
    document_type: 'DNI',
    document_number: '',
    email: '',
    phone: '',
    mobile: '',
    address: '',
    city: '',
    state: '',
    country: 'Chile',
    postal_code: '',
    credit_limit: 0,
    current_balance: 0,
    notes: '',
    is_active: true,
});

const typeOptions = [
    { label: 'Persona', value: 'persona' },
    { label: 'Empresa', value: 'empresa' },
];

const documentTypes = ref([
    { label: 'DNI', value: 'DNI' },
    { label: 'RUC', value: 'RUC' },
    { label: 'Carné de Extranjería', value: 'CE' },
    { label: 'Pasaporte', value: 'Pasaporte' },
]);

const submit = () => {
    form.post(route('customers.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Nuevo Cliente" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Gestión comercial</p>
                    <h1 class="page-title">Nuevo cliente</h1>
                    <p class="page-description">
                        Registra sus datos de identificación, contacto y condiciones comerciales.
                    </p>
                </div>
                <Link :href="route('customers.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary"></Button>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información del Cliente</h3>
                        </template>
                        <template #content>
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <FormField 
                                        label="Tipo de Cliente" 
                                        :required="true" 
                                        :error="form.errors.type"
                                        helpText="Persona Natural o Empresa">
                                        <Dropdown
                                            v-model="form.type"
                                            :options="typeOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="Seleccionar tipo"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.type }"
                                        ></Dropdown>
                                    </FormField>

                                    <FormField label="Estado">
                                        <div class="flex items-center h-10">
                                            <Checkbox v-model="form.is_active" :binary="true" inputId="is_active" />
                                            <label for="is_active" class="ml-2 dark:text-gray-300 cursor-pointer">Activo</label>
                                        </div>
                                    </FormField>
                                </div>

                                <FormField 
                                    label="Nombre / Razón Social" 
                                    :required="true" 
                                    :error="form.errors.name"
                                    helpText="Nombre completo o razón social legal">
                                    <InputText
                                        v-model="form.name"
                                        class="w-full"
                                        :class="{ 'p-invalid': form.errors.name }"
                                    />
                                </FormField>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <FormField 
                                        label="Tipo de Documento" 
                                        :required="true" 
                                        :error="form.errors.document_type">
                                        <Dropdown
                                            v-model="form.document_type"
                                            :options="documentTypes"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="Seleccionar documento"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.document_type }"
                                        ></Dropdown>
                                    </FormField>

                                    <FormField 
                                        label="Número de Documento" 
                                        :required="true" 
                                        :error="form.errors.document_number"
                                        helpText="Ingrese RUT sin puntos y con guion">
                                        <InputText
                                            v-model="form.document_number"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.document_number }"
                                        />
                                    </FormField>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <FormField label="Email" :error="form.errors.email">
                                        <InputText v-model="form.email" type="email" class="w-full" :class="{ 'p-invalid': form.errors.email }" />
                                    </FormField>

                                    <FormField label="Teléfono" :error="form.errors.phone">
                                        <InputText v-model="form.phone" class="w-full" :class="{ 'p-invalid': form.errors.phone }" />
                                    </FormField>

                                    <FormField label="Celular" :error="form.errors.mobile">
                                        <InputText v-model="form.mobile" class="w-full" :class="{ 'p-invalid': form.errors.mobile }" />
                                    </FormField>
                                </div>

                                <FormField label="Dirección" :error="form.errors.address">
                                    <Textarea v-model="form.address" rows="2" class="w-full" :class="{ 'p-invalid': form.errors.address }"></Textarea>
                                </FormField>

                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <FormField label="Ciudad" :error="form.errors.city">
                                        <InputText v-model="form.city" class="w-full" :class="{ 'p-invalid': form.errors.city }" />
                                    </FormField>
                                    <FormField label="Región" :error="form.errors.state">
                                        <InputText v-model="form.state" class="w-full" :class="{ 'p-invalid': form.errors.state }" />
                                    </FormField>
                                    <FormField label="País" :error="form.errors.country">
                                        <InputText v-model="form.country" class="w-full" :class="{ 'p-invalid': form.errors.country }" />
                                    </FormField>
                                    <FormField label="Cód. Postal" :error="form.errors.postal_code">
                                        <InputText v-model="form.postal_code" class="w-full" :class="{ 'p-invalid': form.errors.postal_code }" />
                                    </FormField>
                                </div>

                                <div class="border-t dark:border-gray-700 pt-6">
                                    <h4 class="text-md font-semibold mb-4 dark:text-white flex items-center gap-2">
                                        <i class="pi pi-money-bill"></i> Información Financiera
                                    </h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <FormField label="Límite de Crédito" :error="form.errors.credit_limit">
                                            <InputNumber v-model="form.credit_limit" mode="currency" currency="CLP" locale="es-CL" class="w-full" :class="{ 'p-invalid': form.errors.credit_limit }" />
                                        </FormField>
                                        <FormField label="Saldo Actual" :error="form.errors.current_balance">
                                            <InputNumber v-model="form.current_balance" mode="currency" currency="CLP" locale="es-CL" class="w-full" :class="{ 'p-invalid': form.errors.current_balance }" />
                                        </FormField>
                                    </div>
                                </div>

                                <FormField label="Notas" :error="form.errors.notes">
                                    <Textarea v-model="form.notes" rows="3" class="w-full" :class="{ 'p-invalid': form.errors.notes }"></Textarea>
                                </FormField>
                            </div>
                        </template>
                        <template #footer>
                            <div class="flex justify-end gap-3">
                                <Link :href="route('customers.index')">
                                    <Button label="Cancelar" severity="danger" text :disabled="form.processing"></Button>
                                </Link>
                                <Button
                                    label="Guardar Cliente"
                                    icon="pi pi-check"
                                    severity="success"
                                    type="submit"
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                ></Button>
                            </div>
                        </template>
                    </Card>
                </form>
            </div>
        </div>
        <LoadingSpinner 
            :show="form.processing" 
            overlay 
            message="Guardando cliente..." 
        />
    </AuthenticatedLayout>
</template>
