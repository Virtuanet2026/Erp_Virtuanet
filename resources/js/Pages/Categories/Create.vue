<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Textarea from 'primevue/textarea';
import Checkbox from 'primevue/checkbox';
import Button from 'primevue/button';

const props = defineProps({
    parentCategories: Array,
});

const form = useForm({
    name: '',
    slug: '',
    parent_id: null,
    description: '',
    is_active: true,
});

const submit = () => {
    form.post(route('categories.store'), {
        preserveScroll: true,
    });
};

// Auto-generar slug desde el nombre
const generateSlug = () => {
    if (form.name && !form.slug) {
        form.slug = form.name
            .toLowerCase()
            .replace(/[áàäâ]/g, 'a')
            .replace(/[éèëê]/g, 'e')
            .replace(/[íìïî]/g, 'i')
            .replace(/[óòöô]/g, 'o')
            .replace(/[úùüû]/g, 'u')
            .replace(/ñ/g, 'n')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
};
</script>

<template>
    <Head title="Nueva Categoría" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Organización del catálogo</p>
                    <h1 class="page-title">Nueva categoría</h1>
                    <p class="page-description">
                        Crea una categoría para ordenar y encontrar tus productos con facilidad.
                    </p>
                </div>
                <Link :href="route('categories.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" />
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <h3 class="text-lg font-semibold dark:text-white">Información de la Categoría</h3>
                        </template>
                        <template #content>
                            <div class="space-y-6">
                                <!-- Nombre -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Nombre *
                                    </label>
                                    <InputText
                                        v-model="form.name"
                                        @blur="generateSlug"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.name }"
                                    />
                                    <span v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</span>
                                </div>

                                <!-- Slug -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Slug (URL amigable)
                                    </label>
                                    <InputText
                                        v-model="form.slug"
                                        class="w-full"
                                        :class="{ 'border-red-500': form.errors.slug }"
                                    />
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                        Se genera automáticamente si se deja vacío
                                    </p>
                                    <span v-if="form.errors.slug" class="text-red-500 text-sm">{{ form.errors.slug }}</span>
                                </div>

                                <!-- Categoría Padre -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Categoría Padre
                                    </label>
                                    <Dropdown
                                        v-model="form.parent_id"
                                        :options="parentCategories"
                                        optionLabel="name"
                                        optionValue="id"
                                        placeholder="Ninguna (categoría principal)"
                                        class="w-full"
                                        showClear
                                    />
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                        Deja vacío para crear una categoría principal
                                    </p>
                                </div>

                                <!-- Descripción -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Descripción
                                    </label>
                                    <Textarea
                                        v-model="form.description"
                                        rows="3"
                                        class="w-full"
                                    />
                                </div>

                                <!-- Estado -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Estado
                                    </label>
                                    <div class="flex items-center">
                                        <Checkbox v-model="form.is_active" :binary="true" inputId="is_active" />
                                        <label for="is_active" class="ml-2 dark:text-gray-300">Activo</label>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template #footer>
                            <div class="flex justify-end gap-2">
                                <Link :href="route('categories.index')">
                                    <Button label="Cancelar" severity="secondary" />
                                </Link>
                                <Button
                                    label="Guardar Categoría"
                                    icon="pi pi-save"
                                    type="submit"
                                    :loading="form.processing"
                                />
                            </div>
                        </template>
                    </Card>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
