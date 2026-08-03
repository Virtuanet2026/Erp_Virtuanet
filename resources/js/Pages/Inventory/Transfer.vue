<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Dropdown from 'primevue/dropdown';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import ProductIdentity from '@/Components/ProductIdentity.vue';

const props = defineProps({
    products: Array,
    warehouses: Array,
});

const form = useForm({
    product_id: null,
    from_warehouse_id: null,
    to_warehouse_id: null,
    quantity: 0,
    reference: '',
    notes: '',
});

const selectedProduct = computed(() => (
    props.products.find((product) => product.id === form.product_id) || null
));

const submit = () => {
    form.post(route('inventory.transfer.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Transferir Stock" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Transferir Stock entre Almacenes
                </h2>
                <Link :href="route('inventory.movements')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" ></Button>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información de la Transferencia</h3>
                        </template>
                        <template #content>
                            <div class="space-y-6">
                                <!-- Producto -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Producto *
                                    </label>
                                    <Dropdown
                                        v-model="form.product_id"
                                        :options="products"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Seleccionar producto"
                                        filter
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.product_id }"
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
                                    <span v-if="form.errors.product_id" class="text-red-500 text-sm">{{ form.errors.product_id }}</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <!-- Almacén Origen -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Desde Almacén *
                                        </label>
                                        <Dropdown
                                            v-model="form.from_warehouse_id"
                                            :options="warehouses"
                                            optionLabel="name"
                                            optionValue="id"
                                            placeholder="Almacén origen"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.from_warehouse_id }"
                                        />
                                        <span v-if="form.errors.from_warehouse_id" class="text-red-500 text-sm">{{ form.errors.from_warehouse_id }}</span>
                                    </div>

                                    <!-- Almacén Destino -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Hacia Almacén *
                                        </label>
                                        <Dropdown
                                            v-model="form.to_warehouse_id"
                                            :options="warehouses"
                                            optionLabel="name"
                                            optionValue="id"
                                            placeholder="Almacén destino"
                                            class="w-full"
                                            :class="{ 'border-red-500': form.errors.to_warehouse_id }"
                                        />
                                        <span v-if="form.errors.to_warehouse_id" class="text-red-500 text-sm">{{ form.errors.to_warehouse_id }}</span>
                                    </div>
                                </div>

                                <!-- Cantidad -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Cantidad *
                                    </label>
                                    <InputNumber
                                        v-model="form.quantity"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.quantity }"
                                        :min="1"
                                        :max="10000"
                                    />
                                    <span v-if="form.errors.quantity" class="text-red-500 text-sm">{{ form.errors.quantity }}</span>
                                </div>

                                <!-- Referencia -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Referencia
                                    </label>
                                    <Textarea
                                        v-model="form.reference"
                                        rows="2"
                                        class="w-full"
                                        placeholder="Número de guía, orden, etc."
                                    ></Textarea>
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
                                        placeholder="Observaciones adicionales"
                                    ></Textarea>
                                </div>
                            </div>
                        </template>
                        <template #footer>
                            <div class="flex justify-end gap-2">
                                <Link :href="route('inventory.movements')">
                                    <Button label="Cancelar" severity="secondary" ></Button>
                                </Link>
                                <Button
                                    label="Realizar Transferencia"
                                    icon="pi pi-arrow-right-arrow-left"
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
