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
import LoadingSpinner from '@/Components/LoadingSpinner.vue';

const props = defineProps({
    customer: Object,
});

const form = useForm({
    name: props.customer.name,
    type: props.customer.type,
    document_type: props.customer.document_type,
    document_number: props.customer.document_number,
    email: props.customer.email,
    phone: props.customer.phone,
    mobile: props.customer.mobile,
    address: props.customer.address,
    city: props.customer.city,
    state: props.customer.state,
    country: props.customer.country,
    postal_code: props.customer.postal_code,
    credit_limit: props.customer.credit_limit,
    current_balance: props.customer.current_balance,
    notes: props.customer.notes,
    is_active: props.customer.is_active,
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
    form.put(route('customers.update', props.customer.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Editar Cliente" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Editar Cliente: {{ customer.name }}
                </h2>
                <Link :href="route('customers.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" ></Button>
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
                                <!-- Tipo -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Tipo *
                                        </label>
                                        <Dropdown
                                            v-model="form.type"
                                            :options="typeOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.type }"
                                        />
                                        <span v-if="form.errors.type" class="text-red-500 text-sm">{{ form.errors.type }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Estado
                                        </label>
                                        <div class="flex items-center h-10">
                                            <Checkbox v-model="form.is_active" :binary="true" inputId="is_active" />
                                            <label for="is_active" class="ml-2 dark:text-gray-300">Activo</label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Nombre -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Nombre / Razón Social *
                                    </label>
                                    <InputText
                                        v-model="form.name"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.name }"
                                    />
                                    <span v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</span>
                                </div>

                                <!-- Documento -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Tipo de Documento *
                                        </label>
                                        <Dropdown
                                            v-model="form.document_type"
                                            :options="documentTypes"
                                            optionLabel="label"
                                            optionValue="value"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.document_type }"
                                        />
                                        <span v-if="form.errors.document_type" class="text-red-500 text-sm">{{ form.errors.document_type }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Número de Documento *
                                        </label>
                                        <InputText
                                            v-model="form.document_number"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.document_number }"
                                        />
                                        <span v-if="form.errors.document_number" class="text-red-500 text-sm">{{ form.errors.document_number }}</span>
                                    </div>
                                </div>

                                <!-- Contacto -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Email
                                        </label>
                                        <InputText
                                            v-model="form.email"
                                            type="email"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.email }"
                                        />
                                        <span v-if="form.errors.email" class="text-red-500 text-sm">{{ form.errors.email }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Teléfono
                                        </label>
                                        <InputText
                                            v-model="form.phone"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.phone }"
                                        />
                                        <span v-if="form.errors.phone" class="text-red-500 text-sm">{{ form.errors.phone }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Celular
                                        </label>
                                        <InputText
                                            v-model="form.mobile"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.mobile }"
                                        />
                                        <span v-if="form.errors.mobile" class="text-red-500 text-sm">{{ form.errors.mobile }}</span>
                                    </div>
                                </div>

                                <!-- Dirección -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Dirección
                                    </label>
                                    <Textarea
                                        v-model="form.address"
                                        rows="2"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.address }"
                                    ></Textarea>
                                    <span v-if="form.errors.address" class="text-red-500 text-sm">{{ form.errors.address }}</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Ciudad
                                        </label>
                                        <InputText
                                            v-model="form.city"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.city }"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Departamento
                                        </label>
                                        <InputText
                                            v-model="form.state"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.state }"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            País
                                        </label>
                                        <InputText
                                            v-model="form.country"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.country }"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Código Postal
                                        </label>
                                        <InputText
                                            v-model="form.postal_code"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.postal_code }"
                                        />
                                    </div>
                                </div>

                                <!-- Información Financiera -->
                                <div class="border-t dark:border-gray-700 pt-6">
                                    <h4 class="text-md font-semibold mb-4 dark:text-white">Información Financiera</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Límite de Crédito
                                            </label>
                                            <InputNumber
                                                v-model="form.credit_limit"
                                                mode="currency"
                                                currency="CLP"
                                                locale="es-CL"
                                                class="w-full"
                                                :class="{ 'border-red-500': form.errors.credit_limit }"
                                            />
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Saldo Actual
                                            </label>
                                            <InputNumber
                                                v-model="form.current_balance"
                                                mode="currency"
                                                currency="CLP"
                                                locale="es-CL"
                                                class="w-full"
                                                :class="{ 'border-red-500': form.errors.current_balance }"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Notas -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Notas
                                    </label>
                                    <Textarea
                                        v-model="form.notes"
                                        rows="3"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.notes }"
                                    ></Textarea>
                                </div>
                            </div>
                        </template>
                        <template #footer>
                            <div class="flex justify-end gap-2">
                                <Link :href="route('customers.index')">
                                    <Button label="Cancelar" severity="secondary" ></Button>
                                </Link>
                                <Button
                                    label="Actualizar Cliente"
                                    icon="pi pi-save"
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
