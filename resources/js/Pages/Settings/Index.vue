<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SettingSection from '@/Components/SettingSection.vue';
import FormField from '@/Components/FormField.vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Checkbox from 'primevue/checkbox';
import Dropdown from 'primevue/dropdown';
import TabView from 'primevue/tabview';
import TabPanel from 'primevue/tabpanel';
import FileUpload from 'primevue/fileupload';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import MultiSelect from 'primevue/multiselect';

const props = defineProps({
    settings: Object,
    warehouses: Array,
    categories: Array,
});

const form = useForm({
    business_name: props.settings?.business_name || '',
    ruc: props.settings?.ruc || '',
    address: props.settings?.address || '',
    phone: props.settings?.phone || '',
    email: props.settings?.email || '',
    website: props.settings?.website || '',
    tax_rate: props.settings?.tax_rate || 18,
    tax_included: props.settings?.tax_included || false,
    invoice_series: props.settings?.invoice_series || 'F001',
    invoice_number: props.settings?.invoice_number || 1,
    ticket_series: props.settings?.ticket_series || 'B001',
    ticket_number: props.settings?.ticket_number || 1,
    quotation_series: props.settings?.quotation_series || 'C001',
    quotation_number: props.settings?.quotation_number || 1,
    purchase_series: props.settings?.purchase_series || 'OC',
    purchase_number: props.settings?.purchase_number || 1,
    default_currency: props.settings?.default_currency || 'PEN',
    exchange_rate: props.settings?.exchange_rate || 1.0,
    payment_methods: props.settings?.payment_methods || ['efectivo', 'transferencia'],
    cashier_commission_rate: Number(props.settings?.cashier_commission_rate ?? 1),
    low_stock_alert: props.settings?.low_stock_alert ?? true,
    low_stock_threshold: props.settings?.low_stock_threshold || 10,
    allow_negative_stock: props.settings?.allow_negative_stock || false,
    multi_warehouse: props.settings?.multi_warehouse ?? true,
    backup_frequency: props.settings?.backup_frequency || 'weekly',
});

const currencyOptions = [
    { label: 'Pesos Chilenos (CLP)', value: 'CLP' },
    { label: 'Dólares (USD)', value: 'USD' },
    { label: 'Euros (EUR)', value: 'EUR' },
];

const paymentMethodOptions = [
    { label: 'Efectivo', value: 'efectivo' },
    { label: 'Transferencia', value: 'transferencia' },
    { label: 'Tarjeta', value: 'tarjeta' },
    { label: 'Cheque', value: 'cheque' },
    { label: 'Crédito', value: 'credito' },
];

const backupFrequencyOptions = [
    { label: 'Diario', value: 'daily' },
    { label: 'Semanal', value: 'weekly' },
    { label: 'Mensual', value: 'monthly' },
];

const submit = () => {
    form.post(route('settings.update'), {
        preserveScroll: true,
    });
};

const onUploadLogo = (event) => {
    const formData = new FormData();
    formData.append('logo', event.files[0]);
    
    router.post(route('settings.upload-logo'), formData, {
        preserveScroll: true,
    });
};

const createBackup = () => {
    router.post(route('settings.backup'), {}, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Configuración del Sistema" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Configuración del Sistema
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <TabView>
                    <!-- Datos de la Empresa -->
                    <TabPanel header="Empresa">
                        <form @submit.prevent="submit" class="space-y-6">
                            <SettingSection 
                                title="Datos de la Empresa" 
                                description="Información general de tu empresa"
                                icon="pi-building"
                                icon-color="text-blue-500"
                            >
                                <div class="space-y-6">
                                    <!-- Logo -->
                                    <FormField label="Logo de la Empresa" description="Formatos: JPG, PNG, GIF. Máximo 2MB">
                                        <div v-if="settings?.logo" class="mb-4">
                                            <img :src="`/storage/${settings.logo}`" alt="Logo" class="h-24 w-auto rounded-lg border border-gray-200 dark:border-gray-700" />
                                        </div>
                                        <FileUpload 
                                            mode="basic" 
                                            accept="image/*" 
                                            :maxFileSize="2000000"
                                            @select="onUploadLogo"
                                            chooseLabel="Subir Logo"
                                        />
                                    </FormField>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <FormField label="Razón Social" :required="true">
                                            <InputText v-model="form.business_name" class="w-full" required />
                                        </FormField>

                                        <FormField label="RUC" :required="true">
                                            <InputText v-model="form.ruc" class="w-full" required />
                                        </FormField>

                                        <FormField label="Dirección">
                                            <InputText v-model="form.address" class="w-full" />
                                        </FormField>

                                        <FormField label="Teléfono">
                                            <InputText v-model="form.phone" class="w-full" />
                                        </FormField>

                                        <FormField label="Email">
                                            <InputText v-model="form.email" type="email" class="w-full" />
                                        </FormField>

                                        <FormField label="Sitio Web">
                                            <InputText v-model="form.website" class="w-full" />
                                        </FormField>
                                    </div>
                                </div>
                            </SettingSection>

                            <div class="flex justify-end">
                                <Button type="submit" label="Guardar Cambios" icon="pi pi-save" :loading="form.processing" />
                            </div>
                        </form>
                    </TabPanel>

                    <!-- Facturación -->
                    <TabPanel header="Facturación">
                        <form @submit.prevent="submit" class="space-y-6">
                            <SettingSection 
                                title="Impuestos" 
                                description="Configuración de impuestos y precios"
                                icon="pi-percentage"
                                icon-color="text-green-500"
                            >
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <FormField label="Tasa de Impuesto (%)" :required="true" description="IVA en Chile: 19%">
                                        <InputNumber v-model="form.tax_rate" :min="0" :max="100" :minFractionDigits="2" class="w-full" />
                                    </FormField>

                                    <div class="flex items-center pt-8">
                                        <Checkbox v-model="form.tax_included" :binary="true" inputId="tax_included" />
                                        <label for="tax_included" class="ml-2 text-sm text-gray-700 dark:text-gray-300">
                                            Los precios incluyen impuesto
                                        </label>
                                    </div>
                                </div>
                            </SettingSection>

                            <SettingSection 
                                title="Series de Comprobantes" 
                                description="Numeración de documentos"
                                icon="pi-file"
                                icon-color="text-purple-500"
                            >
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <FormField label="Serie de Facturas">
                                        <InputText v-model="form.invoice_series" class="w-full" />
                                    </FormField>
                                    <FormField label="Siguiente Número">
                                        <InputNumber v-model="form.invoice_number" :min="1" class="w-full" disabled />
                                    </FormField>

                                    <FormField label="Serie de Boletas">
                                        <InputText v-model="form.ticket_series" class="w-full" />
                                    </FormField>
                                    <FormField label="Siguiente Número">
                                        <InputNumber v-model="form.ticket_number" :min="1" class="w-full" disabled />
                                    </FormField>

                                    <FormField label="Serie de Cotizaciones">
                                        <InputText v-model="form.quotation_series" class="w-full" />
                                    </FormField>
                                    <FormField label="Siguiente Número">
                                        <InputNumber v-model="form.quotation_number" :min="1" class="w-full" disabled />
                                    </FormField>

                                    <FormField label="Serie de Órdenes de Compra">
                                        <InputText v-model="form.purchase_series" class="w-full" />
                                    </FormField>
                                    <FormField label="Siguiente Número">
                                        <InputNumber v-model="form.purchase_number" :min="1" class="w-full" disabled />
                                    </FormField>
                                </div>
                            </SettingSection>

                            <div class="flex justify-end">
                                <Button type="submit" label="Guardar Cambios" icon="pi pi-save" :loading="form.processing" />
                            </div>
                        </form>
                    </TabPanel>

                    <!-- Monedas y Pagos -->
                    <TabPanel header="Monedas y Pagos">
                        <form @submit.prevent="submit" class="space-y-6">
                            <SettingSection 
                                title="Configuración de Monedas" 
                                description="Moneda predeterminada y tipo de cambio"
                                icon="pi-dollar"
                                icon-color="text-teal-500"
                            >
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <FormField label="Moneda Principal">
                                        <Dropdown v-model="form.default_currency" :options="currencyOptions" optionLabel="label" optionValue="value" class="w-full" />
                                    </FormField>

                                    <FormField label="Tipo de Cambio (USD → CLP)" :description="`1 USD = ${form.exchange_rate} CLP`">
                                        <InputNumber v-model="form.exchange_rate" :minFractionDigits="4" :maxFractionDigits="4" class="w-full" />
                                    </FormField>
                                </div>
                            </SettingSection>

                            <SettingSection 
                                title="Métodos de Pago" 
                                description="Métodos de pago disponibles en el sistema"
                                icon="pi-credit-card"
                                icon-color="text-orange-500"
                            >
                                <FormField label="Métodos de Pago Disponibles">
                                    <MultiSelect 
                                        v-model="form.payment_methods" 
                                        :options="paymentMethodOptions" 
                                        optionLabel="label" 
                                        optionValue="value"
                                        placeholder="Seleccionar métodos"
                                        class="w-full"
                                    />
                                </FormField>
                            </SettingSection>

                            <SettingSection
                                title="Comisión de Caja"
                                description="Porcentaje calculado sobre el dinero efectivamente cobrado en el cierre diario"
                                icon="pi-percentage"
                                icon-color="text-emerald-500"
                            >
                                <FormField
                                    label="Comisión para cajeras/os (%)"
                                    description="Este porcentaje queda fijado por la empresa y no puede ser modificado durante el cierre"
                                >
                                    <InputNumber
                                        v-model="form.cashier_commission_rate"
                                        suffix="%"
                                        :min="0"
                                        :max="100"
                                        :minFractionDigits="2"
                                        :maxFractionDigits="2"
                                        class="w-full"
                                    />
                                </FormField>
                            </SettingSection>

                            <div class="flex justify-end">
                                <Button type="submit" label="Guardar Cambios" icon="pi pi-save" :loading="form.processing" />
                            </div>
                        </form>
                    </TabPanel>

                    <!-- Inventario -->
                    <TabPanel header="Inventario">
                        <form @submit.prevent="submit" class="space-y-6">
                            <SettingSection 
                                title="Configuración de Inventario" 
                                description="Gestión de stock y almacenes"
                                icon="pi-box"
                                icon-color="text-indigo-500"
                            >
                                <div class="space-y-4">
                                    <div class="flex items-center gap-2">
                                        <Checkbox v-model="form.low_stock_alert" :binary="true" inputId="low_stock_alert" />
                                        <label for="low_stock_alert" class="text-sm text-gray-700 dark:text-gray-300">
                                            Alertas de stock bajo
                                        </label>
                                    </div>

                                    <FormField v-if="form.low_stock_alert" label="Umbral de Stock Bajo">
                                        <InputNumber v-model="form.low_stock_threshold" :min="0" class="w-full" />
                                    </FormField>

                                    <div class="flex items-center gap-2">
                                        <Checkbox v-model="form.allow_negative_stock" :binary="true" inputId="allow_negative_stock" />
                                        <label for="allow_negative_stock" class="text-sm text-gray-700 dark:text-gray-300">
                                            Permitir stock negativo
                                        </label>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <Checkbox v-model="form.multi_warehouse" :binary="true" inputId="multi_warehouse" />
                                        <label for="multi_warehouse" class="text-sm text-gray-700 dark:text-gray-300">
                                            Múltiples almacenes
                                        </label>
                                    </div>
                                </div>
                            </SettingSection>

                            <SettingSection 
                                title="Almacenes" 
                                description="Gestión de almacenes y sucursales"
                                icon="pi-warehouse"
                                icon-color="text-cyan-500"
                            >
                                <div class="mb-4">
                                    <Button 
                                        label="Nuevo Almacén" 
                                        icon="pi pi-plus" 
                                        size="small"
                                        @click="router.visit(route('warehouses.create'))"
                                    />
                                </div>
                                <DataTable :value="warehouses" stripedRows>
                                    <Column header="Nombre" field="name" />
                                    <Column header="Dirección" field="address" />
                                    <Column header="Estado">
                                        <template #body="{ data }">
                                            <span v-if="data.is_active" class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                                Activo
                                            </span>
                                            <span v-else class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                                Inactivo
                                            </span>
                                        </template>
                                    </Column>
                                </DataTable>
                            </SettingSection>

                            <SettingSection 
                                title="Categorías de Productos" 
                                description="Clasificación de productos"
                                icon="pi-tags"
                                icon-color="text-pink-500"
                            >
                                <div class="mb-4">
                                    <Button 
                                        label="Nueva Categoría" 
                                        icon="pi pi-plus"
                                        size="small" 
                                        @click="router.visit(route('categories.create'))"
                                    />
                                </div>
                                <DataTable :value="categories" stripedRows>
                                    <Column header="Nombre" field="name" />
                                    <Column header="Descripción" field="description" />
                                    <Column header="Estado">
                                        <template #body="{ data }">
                                            <span v-if="data.is_active" class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                                Activa
                                            </span>
                                            <span v-else class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                                Inactiva
                                            </span>
                                        </template>
                                    </Column>
                                </DataTable>
                            </SettingSection>

                            <div class="flex justify-end">
                                <Button type="submit" label="Guardar Cambios" icon="pi pi-save" :loading="form.processing" />
                            </div>
                        </form>
                    </TabPanel>

                    <!-- Backup -->
                    <TabPanel header="Backup">
                        <SettingSection 
                            title="Backup de Base de Datos" 
                            description="Respaldo y recuperación de información"
                            icon="pi-database"
                            icon-color="text-red-500"
                        >
                            <div class="space-y-6">
                                <div>
                                    <h4 class="font-semibold mb-3">Crear Backup Manual</h4>
                                    <Button 
                                        label="Crear Backup Ahora" 
                                        icon="pi pi-download" 
                                        severity="success"
                                        @click="createBackup"
                                    />
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                                        Último backup: {{ settings?.last_backup_at ? new Date(settings.last_backup_at).toLocaleString('es-PE') : 'Nunca' }}
                                    </p>
                                </div>

                                <form @submit.prevent="submit">
                                    <FormField label="Frecuencia de Backup Automático">
                                        <Dropdown v-model="form.backup_frequency" :options="backupFrequencyOptions" optionLabel="label" optionValue="value" class="w-full" />
                                    </FormField>

                                    <div class="flex justify-end mt-4">
                                        <Button type="submit" label="Guardar Configuración" icon="pi pi-save" :loading="form.processing" />
                                    </div>
                                </form>

                                <div class="bg-yellow-50 dark:bg-yellow-900/20 border-l-4 border-yellow-400 p-4 mt-6">
                                    <div class="flex">
                                        <i class="pi pi-exclamation-triangle text-yellow-700 dark:text-yellow-300 mr-3"></i>
                                        <div>
                                            <h5 class="text-sm font-semibold text-yellow-700 dark:text-yellow-300">Nota Importante</h5>
                                            <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                                Los backups se almacenan en el servidor. Se recomienda descargarlos y guardarlos en un lugar seguro externo periódicamente.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </SettingSection>
                    </TabPanel>
                </TabView>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
