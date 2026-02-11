<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Dropdown from 'primevue/dropdown'

const props = defineProps({
    supplier: {
        type: Object,
        default: null,
    },
    submitUrl: {
        type: String,
        required: true,
    },
    method: {
        type: String,
        default: 'post',
    },
})

const typeOptions = [
    { label: 'Persona', value: 'persona' },
    { label: 'Empresa', value: 'empresa' },
]

const documentTypeOptions = [
    { label: 'RUT', value: 'RUT' },
    { label: 'DNI', value: 'DNI' },
    { label: 'NIT', value: 'NIT' },
    { label: 'Otro', value: 'OTRO' },
]

const form = useForm({
    name: props.supplier?.name || '',
    type: props.supplier?.type || 'empresa',
    document_type: props.supplier?.document_type || 'RUT',
    document_number: props.supplier?.document_number || '',
    email: props.supplier?.email || '',
    phone: props.supplier?.phone || '',
    mobile: props.supplier?.mobile || '',
    address: props.supplier?.address || '',
    city: props.supplier?.city || '',
    state: props.supplier?.state || '',
    country: props.supplier?.country || '',
    postal_code: props.supplier?.postal_code || '',
    website: props.supplier?.website || '',
    credit_days: props.supplier?.credit_days || 0,
    is_active: props.supplier?.is_active ?? true,
})

const submit = () => {
    if (props.method === 'put') {
        form.put(props.submitUrl, { preserveScroll: true })
        return
    }

    form.post(props.submitUrl, { preserveScroll: true })
}
</script>

<template>
    <Card>
        <template #title>
            Información del proveedor
        </template>
        <template #content>
            <form @submit.prevent="submit" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nombre *
                        </label>
                        <InputText
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.name }"
                            placeholder="Nombre del proveedor"
                        />
                        <small v-if="form.errors.name" class="p-error">{{ form.errors.name }}</small>
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Tipo *
                        </label>
                        <Dropdown
                            id="type"
                            v-model="form.type"
                            :options="typeOptions"
                            option-label="label"
                            option-value="value"
                            class="w-full"
                        />
                        <small v-if="form.errors.type" class="p-error">{{ form.errors.type }}</small>
                    </div>

                    <div>
                        <label for="document_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Tipo de Documento *
                        </label>
                        <Dropdown
                            id="document_type"
                            v-model="form.document_type"
                            :options="documentTypeOptions"
                            option-label="label"
                            option-value="value"
                            class="w-full"
                        />
                        <small v-if="form.errors.document_type" class="p-error">{{ form.errors.document_type }}</small>
                    </div>

                    <div>
                        <label for="document_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Documento
                        </label>
                        <InputText
                            id="document_number"
                            v-model="form.document_number"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.document_number }"
                            placeholder="RUT/NIT/DNI"
                        />
                        <small v-if="form.errors.document_number" class="p-error">{{ form.errors.document_number }}</small>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Email
                        </label>
                        <InputText
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.email }"
                            placeholder="correo@ejemplo.com"
                        />
                        <small v-if="form.errors.email" class="p-error">{{ form.errors.email }}</small>
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Teléfono
                        </label>
                        <InputText
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.phone }"
                            placeholder="Teléfono"
                        />
                        <small v-if="form.errors.phone" class="p-error">{{ form.errors.phone }}</small>
                    </div>

                    <div>
                        <label for="mobile" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Celular
                        </label>
                        <InputText
                            id="mobile"
                            v-model="form.mobile"
                            type="tel"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.mobile }"
                            placeholder="Celular"
                        />
                        <small v-if="form.errors.mobile" class="p-error">{{ form.errors.mobile }}</small>
                    </div>

                    <div class="md:col-span-2">
                        <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Dirección
                        </label>
                        <InputText
                            id="address"
                            v-model="form.address"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.address }"
                            placeholder="Dirección completa"
                        />
                        <small v-if="form.errors.address" class="p-error">{{ form.errors.address }}</small>
                    </div>

                    <div>
                        <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Ciudad
                        </label>
                        <InputText
                            id="city"
                            v-model="form.city"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.city }"
                            placeholder="Ciudad"
                        />
                        <small v-if="form.errors.city" class="p-error">{{ form.errors.city }}</small>
                    </div>

                    <div>
                        <label for="state" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Región/Estado
                        </label>
                        <InputText
                            id="state"
                            v-model="form.state"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.state }"
                            placeholder="Región"
                        />
                        <small v-if="form.errors.state" class="p-error">{{ form.errors.state }}</small>
                    </div>

                    <div>
                        <label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            País
                        </label>
                        <InputText
                            id="country"
                            v-model="form.country"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.country }"
                            placeholder="País"
                        />
                        <small v-if="form.errors.country" class="p-error">{{ form.errors.country }}</small>
                    </div>

                    <div>
                        <label for="postal_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Código Postal
                        </label>
                        <InputText
                            id="postal_code"
                            v-model="form.postal_code"
                            type="text"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.postal_code }"
                            placeholder="Código Postal"
                        />
                        <small v-if="form.errors.postal_code" class="p-error">{{ form.errors.postal_code }}</small>
                    </div>

                    <div>
                        <label for="website" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Sitio Web
                        </label>
                        <InputText
                            id="website"
                            v-model="form.website"
                            type="url"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.website }"
                            placeholder="https://ejemplo.com"
                        />
                        <small v-if="form.errors.website" class="p-error">{{ form.errors.website }}</small>
                    </div>

                    <div>
                        <label for="credit_days" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Días de Crédito
                        </label>
                        <InputNumber
                            id="credit_days"
                            v-model="form.credit_days"
                            class="w-full"
                            :class="{ 'p-invalid': form.errors.credit_days }"
                            :min="0"
                            placeholder="0"
                        />
                        <small v-if="form.errors.credit_days" class="p-error">{{ form.errors.credit_days }}</small>
                    </div>
                </div>

                <div class="flex gap-4 pt-6">
                    <Button
                        type="submit"
                        :label="supplier ? 'Actualizar' : 'Crear'"
                        icon="pi pi-check"
                        :loading="form.processing"
                    />
                    <Link :href="route('suppliers.index')">
                        <Button
                            type="button"
                            label="Cancelar"
                            icon="pi pi-times"
                            severity="secondary"
                        />
                    </Link>
                </div>
            </form>
        </template>
    </Card>
</template>

<style scoped>
.p-error {
    color: var(--red-600);
    display: block;
    margin-top: 0.25rem;
    font-size: 0.875rem;
}
</style>
