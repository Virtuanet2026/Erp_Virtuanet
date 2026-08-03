<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Dropdown from 'primevue/dropdown';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';
import FormField from '@/Components/FormField.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import ProductIdentity from '@/Components/ProductIdentity.vue';

const props = defineProps({
    products: Array,
    warehouses: Array,
});

const form = useForm({
    product_id: null,
    warehouse_id: null,
    quantity: 0,
    type: 'ajuste',
    reason: '',
    reference: '',
});

const adjustTypes = [
    { label: 'Ajuste', value: 'ajuste' },
    { label: 'Entrada', value: 'entrada' },
    { label: 'Salida', value: 'salida' },
    { label: 'Merma', value: 'merma' },
];

const selectedProduct = computed(() => (
    props.products.find((product) => product.id === form.product_id) || null
));

const submit = () => {
    form.post(route('inventory.adjust.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Ajustar Stock" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Ajustar Stock
                </h2>
                <Link :href="route('inventory.movements')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary"></Button>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información del Ajuste</h3>
                        </template>
                        <template #content>
                            <div class="space-y-6">
                                <FormField 
                                    label="Producto" 
                                    :required="true" 
                                    :error="form.errors.product_id"
                                    helpText="Seleccione el producto al que desea modificar el stock">
                                    <Dropdown
                                        v-model="form.product_id"
                                        :options="products"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Seleccionar producto"
                                        filter
                                        class="w-full"
                                        :class="{ 'p-invalid': form.errors.product_id }"
                                    >
                                        <template #value>
                                            <ProductIdentity
                                                v-if="selectedProduct"
                                                :image-url="selectedProduct.main_image_url"
                                                :name="selectedProduct.name"
                                                :sku="selectedProduct.sku"
                                                size="sm"
                                            />
                                            <span v-else class="text-slate-500">Seleccionar producto</span>
                                        </template>
                                        <template #option="{ option }">
                                            <ProductIdentity
                                                :image-url="option.main_image_url"
                                                :name="option.name"
                                                :sku="option.sku"
                                                size="sm"
                                            />
                                        </template>
                                    </Dropdown>
                                </FormField>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <FormField 
                                        label="Almacén" 
                                        :required="true" 
                                        :error="form.errors.warehouse_id">
                                        <Dropdown
                                            v-model="form.warehouse_id"
                                            :options="warehouses"
                                            optionLabel="name"
                                            optionValue="id"
                                            placeholder="Seleccionar almacén"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.warehouse_id }"
                                        ></Dropdown>
                                    </FormField>

                                    <FormField 
                                        label="Tipo de Movimiento" 
                                        :required="true" 
                                        :error="form.errors.type"
                                        helpText="Seleccione la naturaleza del ajuste">
                                        <Dropdown
                                            v-model="form.type"
                                            :options="adjustTypes"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="Seleccionar tipo"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.type }"
                                        ></Dropdown>
                                    </FormField>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <FormField 
                                        label="Cantidad" 
                                        :required="true" 
                                        :error="form.errors.quantity"
                                        description="Usa números negativos para reducir stock">
                                        <InputNumber
                                            v-model="form.quantity"
                                            class="w-full"
                                            :class="{ 'p-invalid': form.errors.quantity }"
                                            :min="-10000"
                                            :max="10000"
                                            placeholder="0"
                                        ></InputNumber>
                                    </FormField>

                                    <FormField label="Referencia (Opcional)" :error="form.errors.reference">
                                        <InputText
                                            v-model="form.reference"
                                            class="w-full"
                                            placeholder="Ej: Factura #123"
                                        ></InputText>
                                    </FormField>
                                </div>

                                <FormField 
                                    label="Motivo del Ajuste" 
                                    :required="true" 
                                    :error="form.errors.reason"
                                    helpText="Explique brevemente por qué se realiza este cambio">
                                    <Textarea
                                        v-model="form.reason"
                                        rows="3"
                                        class="w-full"
                                        placeholder="Describa el motivo del ajuste..."
                                        :class="{ 'p-invalid': form.errors.reason }"
                                    ></Textarea>
                                </FormField>
                            </div>
                        </template>
                        <template #footer>
                            <div class="flex justify-end gap-3 mt-4">
                                <Link :href="route('inventory.movements')">
                                    <Button label="Cancelar" severity="danger" text :disabled="form.processing"></Button>
                                </Link>
                                <Button
                                    label="Guardar Ajuste"
                                    icon="pi pi-save"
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
            message="Actualizando niveles de stock..." 
        />
    </AuthenticatedLayout>
</template>
