<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Card from 'primevue/card';
import Tag from 'primevue/tag';

defineProps({
    user: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const canEdit = page.props.auth.permissions.includes('users.edit');

const formatDateTime = (value) => {
    if (!value) return 'Sin registro';

    return new Intl.DateTimeFormat('es-CL', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
};

const actionSeverity = (action) => ({
    create: 'success',
    update: 'info',
    delete: 'danger',
    login: 'secondary',
}[action] || 'secondary');
</script>

<template>
    <Head :title="`Usuario · ${user.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <Link :href="route('users.index')">
                        <Button icon="pi pi-arrow-left" severity="secondary" text rounded aria-label="Volver" />
                    </Link>
                    <div>
                        <h2 class="text-xl font-semibold leading-tight text-gray-700 dark:text-gray-200">
                            Detalle del usuario
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">Información de cuenta y accesos al sistema</p>
                    </div>
                </div>
                <Link v-if="canEdit" :href="route('users.edit', user.id)">
                    <Button label="Editar usuario" icon="pi pi-pencil" severity="success" />
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="page-shell space-y-6">
                <Card>
                    <template #content>
                        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-50 ring-1 ring-gray-200 dark:bg-blue-950/40 dark:ring-gray-700">
                                <img
                                    v-if="user.avatar_url"
                                    :src="user.avatar_url"
                                    :alt="`Foto de ${user.name}`"
                                    class="h-full w-full object-cover"
                                />
                                <i v-else class="pi pi-user text-3xl text-blue-500" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-3">
                                    <h3 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
                                        {{ user.name }}
                                    </h3>
                                    <Tag
                                        :value="user.is_active ? 'Activo' : 'Inactivo'"
                                        :severity="user.is_active ? 'success' : 'danger'"
                                    />
                                </div>
                                <p class="mt-1 text-gray-500">{{ user.email }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <Tag
                                        v-for="role in user.roles"
                                        :key="role"
                                        :value="role"
                                        severity="info"
                                    />
                                </div>
                            </div>
                        </div>
                    </template>
                </Card>

                <div class="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <template #title>
                            <span class="text-lg text-gray-700 dark:text-gray-200">Datos de la cuenta</span>
                        </template>
                        <template #content>
                            <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Nombre</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">{{ user.name }}</dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Correo</dt>
                                    <dd class="break-all text-sm text-gray-700 dark:text-gray-200">{{ user.email }}</dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Teléfono</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">{{ user.phone || 'Sin registrar' }}</dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Empresa</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">{{ user.company || 'Sin asignar' }}</dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Creado</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">{{ formatDateTime(user.created_at) }}</dd>
                                </div>
                            </dl>
                        </template>
                    </Card>

                    <Card>
                        <template #title>
                            <span class="text-lg text-gray-700 dark:text-gray-200">Acceso al sistema</span>
                        </template>
                        <template #content>
                            <div class="mb-5 rounded-xl border border-blue-100 bg-blue-50 p-4 dark:border-blue-900 dark:bg-blue-950/30">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Último acceso</p>
                                <p class="mt-1 text-lg font-semibold text-gray-700 dark:text-gray-200">
                                    {{ formatDateTime(user.last_login_at) }}
                                </p>
                            </div>
                            <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Última actividad</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">
                                        {{ formatDateTime(user.session?.last_activity_at) }}
                                    </dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Dirección IP</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">
                                        {{ user.session?.ip_address || 'Sin sesión activa' }}
                                    </dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Correo verificado</dt>
                                    <dd class="text-sm text-gray-700 dark:text-gray-200">
                                        {{ formatDateTime(user.email_verified_at) }}
                                    </dd>
                                </div>
                                <div class="grid grid-cols-[9rem_1fr] gap-4 py-3">
                                    <dt class="text-sm font-medium text-gray-500">Navegador</dt>
                                    <dd class="break-words text-sm text-gray-700 dark:text-gray-200">
                                        {{ user.session?.user_agent || 'Sin información' }}
                                    </dd>
                                </div>
                            </dl>
                        </template>
                    </Card>
                </div>

                <Card>
                    <template #title>
                        <span class="text-lg text-gray-700 dark:text-gray-200">Actividad reciente</span>
                    </template>
                    <template #content>
                        <div v-if="user.activity_logs.length" class="overflow-x-auto">
                            <table class="w-full min-w-[700px] border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/70">
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Fecha</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Acción</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Módulo</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">Detalle</th>
                                        <th class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-500">IP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="log in user.activity_logs"
                                        :key="log.id"
                                        class="border-b border-gray-100 last:border-0 dark:border-gray-800"
                                    >
                                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600 dark:text-gray-300">
                                            {{ formatDateTime(log.created_at) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <Tag :value="log.action" :severity="actionSeverity(log.action)" />
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ log.module }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ log.description }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-500">{{ log.ip_address || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="rounded-xl bg-gray-50 px-5 py-8 text-center text-sm text-gray-500 dark:bg-gray-800/60">
                            Este usuario todavía no tiene actividad registrada.
                        </div>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
