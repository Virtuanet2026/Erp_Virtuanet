<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/FormField.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import Button from 'primevue/button';
import Card from 'primevue/card';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';

const props = defineProps({
    customers: {
        type: Array,
        default: () => [],
    },
    customer: {
        type: Object,
        default: null,
    },
    history: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isEditing = computed(() => Boolean(props.customer));

const form = useForm({
    customer_id: props.customer?.id ?? null,
    credit_limit: props.customer ? Number(props.customer.credit_limit) : null,
    credit_days: props.customer ? Number(props.customer.credit_days) : 30,
    credit_due_date: props.customer?.credit_due_date ?? '',
    adjustment_type: 'increase',
    adjustment_amount: 0,
});

const selectedCustomer = computed(() => {
    if (props.customer) return props.customer;
    return props.customers.find((customer) => customer.id === form.customer_id) || null;
});

const signedAdjustment = computed(() => {
    const amount = Number(form.adjustment_amount) || 0;
    return form.adjustment_type === 'decrease' ? -amount : amount;
});

const newUsedAmount = computed(() =>
    Math.max((Number(props.customer?.used_amount) || 0) + signedAdjustment.value, 0),
);

const newAvailableAmount = computed(() =>
    Math.max((Number(form.credit_limit) || 0) - newUsedAmount.value, 0),
);

const formatCurrency = (value) =>
    new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const formatDate = (value) => {
    if (!value) return 'Sin definir';
    const [year, month, day] = value.split('-');
    return `${day}-${month}-${year}`;
};

const applyCustomerDefaults = () => {
    if (!selectedCustomer.value || isEditing.value) return;

    form.credit_limit = Number(selectedCustomer.value.credit_limit) || null;
    form.credit_days = Number(selectedCustomer.value.credit_days) || 30;
};

const submit = () => {
    const options = { preserveScroll: true };

    if (isEditing.value) {
        form.put(route('collections.update', props.customer.id), options);
        return;
    }

    form.post(route('collections.store'), options);
};
</script>

<template>
    <Head :title="isEditing ? 'Editar línea de crédito' : 'Registrar crédito'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Gestión financiera</p>
                    <h1 class="page-title">
                        {{ isEditing ? 'Editar línea de crédito' : 'Registrar crédito' }}
                    </h1>
                    <p class="page-description">
                        <template v-if="isEditing">
                            Actualiza el cupo y las condiciones de crédito de {{ customer.name }}.
                        </template>
                        <template v-else>
                            Define el límite, plazo y condiciones de crédito para un cliente.
                        </template>
                    </p>
                </div>
                <Link :href="isEditing ? route('collections.show', customer.id) : route('collections.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
                                {{ isEditing ? customer.name : 'Información de la línea de crédito' }}
                            </h3>
                        </template>

                        <template #subtitle>
                            <span v-if="isEditing">
                                {{ customer.document_type }}: {{ customer.document_number || 'Sin registrar' }}
                            </span>
                            <span v-else>
                                Define el cupo disponible y el plazo habitual de cobro del cliente.
                            </span>
                        </template>

                        <template #content>
                            <div v-if="isEditing" class="space-y-7">
                                <section class="grid gap-5 rounded-xl border border-gray-200 bg-gray-50 p-5 sm:grid-cols-2 dark:border-gray-700 dark:bg-gray-800/60">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Línea de crédito
                                        </p>
                                        <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatCurrency(form.credit_limit) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Monto usado
                                        </p>
                                        <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatCurrency(customer.used_amount) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Saldo disponible
                                        </p>
                                        <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatCurrency(newAvailableAmount) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Día que se va a cobrar
                                        </p>
                                        <p class="mt-1 text-xl font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatDate(form.credit_due_date) }}
                                        </p>
                                    </div>
                                </section>

                                <section>
                                    <h4 class="mb-3 font-semibold text-gray-700 dark:text-gray-200">
                                        Ajustar monto usado
                                    </h4>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <button
                                            type="button"
                                            class="flex items-center justify-center gap-2 rounded-xl border px-4 py-3 font-semibold transition"
                                            :class="form.adjustment_type === 'increase'
                                                ? 'border-green-500 bg-green-50 text-green-700 dark:bg-green-950/30 dark:text-green-300'
                                                : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'"
                                            @click="form.adjustment_type = 'increase'"
                                        >
                                            <i class="pi pi-plus" />
                                            Agregar monto
                                        </button>
                                        <button
                                            type="button"
                                            class="flex items-center justify-center gap-2 rounded-xl border px-4 py-3 font-semibold transition"
                                            :class="form.adjustment_type === 'decrease'
                                                ? 'border-blue-500 bg-blue-50 text-blue-700 dark:bg-blue-950/30 dark:text-blue-300'
                                                : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'"
                                            @click="form.adjustment_type = 'decrease'"
                                        >
                                            <i class="pi pi-minus" />
                                            Disminuir monto
                                        </button>
                                    </div>
                                    <InputNumber
                                        v-model="form.adjustment_amount"
                                        input-class="w-full"
                                        class="mt-3 w-full"
                                        mode="currency"
                                        currency="CLP"
                                        locale="es-CL"
                                        :min="0"
                                        :max-fraction-digits="0"
                                        placeholder="$0"
                                        :class="{ 'p-invalid': form.errors.adjustment_amount }"
                                    />
                                    <p v-if="form.errors.adjustment_type" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.adjustment_type }}
                                    </p>
                                    <p v-if="form.errors.adjustment_amount" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.adjustment_amount }}
                                    </p>
                                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                        Nuevo monto usado:
                                        <strong class="font-semibold text-gray-700 dark:text-gray-200">
                                            {{ formatCurrency(newUsedAmount) }}
                                        </strong>
                                    </p>
                                </section>

                                <FormField
                                    label="Día que se va a cobrar (vencimiento)"
                                    :error="form.errors.credit_due_date"
                                >
                                    <input
                                        v-model="form.credit_due_date"
                                        type="date"
                                        class="field-control"
                                        :class="{ 'border-red-500': form.errors.credit_due_date }"
                                    />
                                </FormField>

                                <section class="border-t border-gray-200 pt-6 dark:border-gray-700">
                                    <h4 class="mb-4 font-semibold text-gray-700 dark:text-gray-200">
                                        Configuración de la línea
                                    </h4>
                                    <div class="grid gap-4 md:grid-cols-2">
                                        <FormField
                                            label="Línea de crédito"
                                            :required="true"
                                            :error="form.errors.credit_limit"
                                        >
                                            <InputNumber
                                                v-model="form.credit_limit"
                                                input-class="w-full"
                                                class="w-full"
                                                mode="currency"
                                                currency="CLP"
                                                locale="es-CL"
                                                :min="0"
                                                :max-fraction-digits="0"
                                                :class="{ 'p-invalid': form.errors.credit_limit }"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Días para el cobro"
                                            :required="true"
                                            :error="form.errors.credit_days"
                                        >
                                            <InputNumber
                                                v-model="form.credit_days"
                                                input-class="w-full"
                                                class="w-full"
                                                :min="1"
                                                :max="3650"
                                                suffix=" días"
                                                :class="{ 'p-invalid': form.errors.credit_days }"
                                            />
                                        </FormField>
                                    </div>
                                </section>

                                <div class="rounded-lg bg-blue-50 p-4 text-sm text-blue-800 dark:bg-blue-950/30 dark:text-blue-300">
                                    <i class="pi pi-user mr-2" />
                                    Responsable registrado automáticamente:
                                    <strong>{{ page.props.auth.user.name }}</strong>
                                </div>

                                <section>
                                    <h4 class="mb-3 font-semibold text-gray-700 dark:text-gray-200">
                                        Historial de la línea
                                    </h4>
                                    <div class="overflow-x-auto">
                                        <table class="w-full min-w-[620px] border-collapse text-left">
                                            <thead>
                                                <tr class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/70">
                                                    <th class="px-3 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Fecha</th>
                                                    <th class="px-3 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Evento</th>
                                                    <th class="px-3 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Línea</th>
                                                    <th class="px-3 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Monto usado</th>
                                                    <th class="px-3 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Responsable</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="entry in history"
                                                    :key="entry.id"
                                                    class="border-b border-gray-100 even:bg-gray-50/60 last:border-0 dark:border-gray-800 dark:even:bg-gray-800/30"
                                                >
                                                    <td class="px-3 py-3 text-sm text-gray-600 dark:text-gray-300">{{ formatDate(entry.date) }}</td>
                                                    <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-200">{{ entry.event }}</td>
                                                    <td class="px-3 py-3 font-semibold text-gray-700 dark:text-gray-200">{{ formatCurrency(entry.credit_limit) }}</td>
                                                    <td class="px-3 py-3 font-semibold text-gray-700 dark:text-gray-200">{{ formatCurrency(entry.used_amount) }}</td>
                                                    <td class="px-3 py-3 text-sm text-gray-600 dark:text-gray-300">{{ entry.responsible }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            </div>

                            <div v-else class="space-y-6">
                                <FormField
                                    label="Nombre del cliente"
                                    :required="true"
                                    :error="form.errors.customer_id"
                                    help-text="Selecciona un cliente registrado en el módulo Clientes"
                                >
                                    <Select
                                        v-model="form.customer_id"
                                        :options="customers"
                                        option-label="name"
                                        option-value="id"
                                        filter
                                        class="w-full"
                                        placeholder="Selecciona o busca un cliente"
                                        :class="{ 'p-invalid': form.errors.customer_id }"
                                        @change="applyCustomerDefaults"
                                    >
                                        <template #option="{ option }">
                                            <div>
                                                <p class="font-medium text-gray-700 dark:text-gray-200">
                                                    {{ option.name }}
                                                </p>
                                                <p class="text-xs text-gray-500">
                                                    {{ option.document_type }}:
                                                    {{ option.document_number || 'Sin registrar' }}
                                                </p>
                                            </div>
                                        </template>
                                    </Select>
                                </FormField>

                                <FormField label="RUT / documento">
                                    <InputText
                                        :model-value="selectedCustomer?.document_number || ''"
                                        class="w-full"
                                        placeholder="Se completa al seleccionar el cliente"
                                        disabled
                                    />
                                </FormField>

                                <div class="grid gap-4 md:grid-cols-2">
                                    <FormField
                                        label="Línea de crédito"
                                        :required="true"
                                        :error="form.errors.credit_limit"
                                    >
                                        <InputNumber
                                            v-model="form.credit_limit"
                                            input-class="w-full"
                                            class="w-full"
                                            mode="currency"
                                            currency="CLP"
                                            locale="es-CL"
                                            :min="0"
                                            :max-fraction-digits="0"
                                            :class="{ 'p-invalid': form.errors.credit_limit }"
                                        />
                                    </FormField>
                                    <FormField
                                        label="Días para el cobro"
                                        :required="true"
                                        :error="form.errors.credit_days"
                                    >
                                        <InputNumber
                                            v-model="form.credit_days"
                                            input-class="w-full"
                                            class="w-full"
                                            :min="1"
                                            :max="3650"
                                            suffix=" días"
                                            :class="{ 'p-invalid': form.errors.credit_days }"
                                        />
                                    </FormField>
                                </div>

                                <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-800/70 dark:text-gray-300">
                                    <i class="pi pi-info-circle mr-2 text-blue-500" />
                                    El responsable será el usuario que tiene la sesión iniciada.
                                </div>
                            </div>
                        </template>

                        <template #footer>
                            <div class="flex justify-end gap-3">
                                <Link :href="isEditing ? route('collections.show', customer.id) : route('collections.index')">
                                    <Button label="Cancelar" severity="secondary" :disabled="form.processing" />
                                </Link>
                                <Button
                                    :label="isEditing ? 'Guardar cambios' : 'Registrar crédito'"
                                    icon="pi pi-check"
                                    severity="success"
                                    type="submit"
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                />
                            </div>
                        </template>
                    </Card>
                </form>
            </div>
        </div>

        <LoadingSpinner
            :show="form.processing"
            overlay
            :message="isEditing ? 'Actualizando crédito...' : 'Registrando crédito...'"
        />
    </AuthenticatedLayout>
</template>
