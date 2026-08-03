<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/FormField.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Select from 'primevue/select';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
    roles: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    phone: props.user.phone || '',
    role: props.user.role,
    is_active: Boolean(props.user.is_active),
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put(route('users.update', props.user.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="`Editar usuario · ${user.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('users.show', user.id)">
                    <Button icon="pi pi-arrow-left" severity="secondary" text rounded aria-label="Volver" />
                </Link>
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-700 dark:text-gray-200">
                        Editar usuario
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Actualiza sus datos, rol o restablece su contraseña.
                    </p>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <Card>
                        <template #title>
                            <span class="text-lg text-gray-700 dark:text-gray-200">{{ user.name }}</span>
                        </template>
                        <template #content>
                            <div class="space-y-8">
                                <section>
                                    <h3 class="mb-4 font-semibold text-gray-700 dark:text-gray-200">
                                        Información de la cuenta
                                    </h3>
                                    <div class="grid gap-5 md:grid-cols-2">
                                        <FormField label="Nombre completo" required :error="form.errors.name">
                                            <InputText v-model="form.name" class="w-full" autocomplete="name" />
                                        </FormField>
                                        <FormField label="Correo electrónico" required :error="form.errors.email">
                                            <InputText v-model="form.email" class="w-full" type="email" autocomplete="email" />
                                        </FormField>
                                        <FormField label="Teléfono" :error="form.errors.phone">
                                            <InputText v-model="form.phone" class="w-full" autocomplete="tel" />
                                        </FormField>
                                        <FormField label="Rol" required :error="form.errors.role">
                                            <Select
                                                v-model="form.role"
                                                :options="roles"
                                                option-label="name"
                                                option-value="name"
                                                class="w-full"
                                                placeholder="Selecciona un rol"
                                            />
                                        </FormField>
                                    </div>

                                    <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                                        <label class="flex cursor-pointer items-center gap-3">
                                            <input
                                                v-model="form.is_active"
                                                type="checkbox"
                                                class="h-5 w-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                            />
                                            <span>
                                                <span class="block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                                    Usuario activo
                                                </span>
                                                <span class="block text-xs text-gray-500">
                                                    Si se desactiva, no podrá ingresar al sistema.
                                                </span>
                                            </span>
                                        </label>
                                        <p v-if="form.errors.is_active" class="mt-2 text-sm text-red-600">
                                            {{ form.errors.is_active }}
                                        </p>
                                    </div>
                                </section>

                                <section class="border-t border-gray-200 pt-7 dark:border-gray-700">
                                    <div class="mb-4">
                                        <h3 class="font-semibold text-gray-700 dark:text-gray-200">
                                            Restablecer contraseña
                                        </h3>
                                        <p class="mt-1 text-sm text-gray-500">
                                            Déjala vacía si no deseas cambiarla. El usuario podrá ingresar inmediatamente con la nueva contraseña.
                                        </p>
                                    </div>
                                    <div class="grid gap-5 md:grid-cols-2">
                                        <FormField
                                            label="Nueva contraseña"
                                            :error="form.errors.password"
                                            description="Debe contener al menos 8 caracteres."
                                        >
                                            <Password
                                                v-model="form.password"
                                                class="w-full"
                                                input-class="w-full"
                                                autocomplete="new-password"
                                                toggle-mask
                                                :feedback="true"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Confirmar nueva contraseña"
                                            :error="form.errors.password_confirmation"
                                        >
                                            <Password
                                                v-model="form.password_confirmation"
                                                class="w-full"
                                                input-class="w-full"
                                                autocomplete="new-password"
                                                toggle-mask
                                                :feedback="false"
                                            />
                                        </FormField>
                                    </div>
                                    <div class="mt-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-950/30 dark:text-amber-300">
                                        <i class="pi pi-shield mr-2" />
                                        Por seguridad, el sistema registra qué administrador realizó el cambio, pero nunca guarda la contraseña visible.
                                    </div>
                                </section>
                            </div>
                        </template>

                        <template #footer>
                            <div class="flex justify-end gap-3">
                                <Link :href="route('users.show', user.id)">
                                    <Button label="Cancelar" severity="secondary" :disabled="form.processing" />
                                </Link>
                                <Button
                                    label="Guardar cambios"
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

        <LoadingSpinner :show="form.processing" overlay message="Actualizando usuario..." />
    </AuthenticatedLayout>
</template>
