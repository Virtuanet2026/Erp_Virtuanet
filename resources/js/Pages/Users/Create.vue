<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Dropdown from 'primevue/dropdown';
import Button from 'primevue/button';
import Message from 'primevue/message';

const props = defineProps({
    roles: Array,
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    phone: '',
    role: null,
});

const submit = () => {
    form.post(route('users.store'), {
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <Head title="Crear Usuario" ></Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="eyebrow">Administración y seguridad</p>
                    <h1 class="page-title">Nuevo usuario</h1>
                    <p class="page-description">
                        Registra un usuario y define su rol, acceso y datos de contacto.
                    </p>
                </div>
                <Link :href="route('users.index')">
                    <Button label="Volver" icon="pi pi-arrow-left" severity="secondary" ></Button>
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <Card>
                    <template #content>
                        <form @submit.prevent="submit" class="space-y-6">
                            <!-- Nombre -->
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Nombre Completo *
                                </label>
                                <InputText 
                                    id="name"
                                    v-model="form.name" 
                                    placeholder="Ingrese el nombre completo"
                                    class="w-full"
                                    :class="{ 'p-invalid': form.errors.name }"
                                    :disabled="form.processing"
                                />
                                <small v-if="form.errors.name" class="text-red-600 mt-1">
                                    {{ form.errors.name }}
                                </small>
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Correo Electrónico *
                                </label>
                                <InputText 
                                    id="email"
                                    v-model="form.email" 
                                    type="email"
                                    placeholder="correo@ejemplo.com"
                                    class="w-full"
                                    :class="{ 'p-invalid': form.errors.email }"
                                    :disabled="form.processing"
                                />
                                <small v-if="form.errors.email" class="text-red-600 mt-1">
                                    {{ form.errors.email }}
                                </small>
                            </div>

                            <!-- Teléfono -->
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Teléfono
                                </label>
                                <InputText 
                                    id="phone"
                                    v-model="form.phone" 
                                    placeholder="Ingrese el teléfono"
                                    class="w-full"
                                    :class="{ 'p-invalid': form.errors.phone }"
                                    :disabled="form.processing"
                                />
                                <small v-if="form.errors.phone" class="text-red-600 mt-1">
                                    {{ form.errors.phone }}
                                </small>
                            </div>

                            <!-- Rol -->
                            <div>
                                <label for="role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Rol *
                                </label>
                                <Dropdown 
                                    v-model="form.role" 
                                    :options="roles" 
                                    optionLabel="name"
                                    optionValue="name"
                                    placeholder="Seleccione un rol"
                                    class="w-full"
                                    :class="{ 'p-invalid': form.errors.role }"
                                    :disabled="form.processing"
                                ></Dropdown>
                                <small v-if="form.errors.role" class="text-red-600 mt-1">
                                    {{ form.errors.role }}
                                </small>
                            </div>

                            <!-- Contraseña -->
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Contraseña *
                                </label>
                                <Password 
                                    id="password"
                                    v-model="form.password" 
                                    placeholder="Ingrese la contraseña"
                                    toggleMask
                                    :feedback="true"
                                    class="w-full"
                                    :inputClass="{ 'p-invalid': form.errors.password }"
                                    inputStyle="width: 100%"
                                />
                                <small v-if="form.errors.password" class="text-red-600 mt-1">
                                    {{ form.errors.password }}
                                </small>
                            </div>

                            <!-- Confirmar Contraseña -->
                            <div>
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Confirmar Contraseña *
                                </label>
                                <Password 
                                    id="password_confirmation"
                                    v-model="form.password_confirmation" 
                                    placeholder="Confirme la contraseña"
                                    toggleMask
                                    :feedback="false"
                                    class="w-full"
                                    inputStyle="width: 100%"
                                />
                            </div>

                            <!-- Mensaje de información -->
                            <Message severity="info" :closable="false">
                                Los campos marcados con (*) son obligatorios
                            </Message>

                            <!-- Botones -->
                            <div class="flex justify-end gap-3">
                                <Link :href="route('users.index')">
                                    <Button 
                                        label="Cancelar" 
                                        severity="secondary" 
                                        type="button"
                                    ></Button>
                                </Link>
                                <Button 
                                    type="submit" 
                                    :label="form.processing ? 'Creando...' : 'Crear Usuario'" 
                                    :icon="form.processing ? 'pi pi-spin pi-spinner' : 'pi pi-save'" 
                                    :disabled="form.processing"
                                    class="p-button-lg"
                                ></Button>
                            </div>
                        </form>
                    </template>
                </Card>
            </div>
        </div>
        <LoadingSpinner 
            :show="form.processing" 
            overlay 
            message="Guardando información, por favor espere..." 
        />
    </AuthenticatedLayout>
</template>
